<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Support\Barcode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Products from a CSV saved by Excel or Google Sheets. Every row is checked first; if any row is wrong
 * nothing is saved and the errors are returned with their row number. A row matches an existing
 * product by SKU, else by name, and updates it; a barcode is kept unique and must be readable (EAN-13 check digit). Stok awal is only put on products created by the import.
 */
class ProductImport
{
    public const COLUMNS = ['nama', 'jenis', 'kategori', 'satuan', 'harga_jual', 'hpp', 'sku', 'barcode', 'stok_dihitung', 'ke_dapur', 'stok_minimum', 'stok_awal'];

    public const MAX_ROWS = 2000;

    public function __construct(private StockService $stock)
    {
    }

    /** Rows keyed by column name; the separator (; or ,) is taken from the header line. */
    public function read(string $path): array
    {
        $text = (string) file_get_contents($path);
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252'); // older Excel "CSV" saves
        }
        $lines = preg_split('/\r\n|\n|\r/', $text);
        $first = $lines[0] ?? '';
        $sep = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $text);
        rewind($handle);
        $header = array_map(fn ($h) => Str::of((string) $h)->lower()->replaceMatches('/\(.*?\)|\*/', '')->trim()->replace([' ', '-'], '_')->toString(), fgetcsv($handle, null, $sep, '"', '') ?: []);
        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle, null, $sep, '"', '')) !== false) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue; // blank line
            }
            $row = ['_line' => $line];
            foreach ($header as $i => $h) {
                $row[$h] = trim((string) ($cells[$i] ?? ''));
            }
            $rows[] = $row;
        }
        fclose($handle);
        return ['header' => $header, 'rows' => $rows];
    }

    /** "15.000", "Rp 15.000", "1,5", "1.5", "15000" -> float; '' -> null; anything else -> false. */
    public static function number(string $v): float|null|false
    {
        $v = trim(preg_replace('/^rp\.?\s*/i', '', trim($v)));
        if ($v === '') {
            return null;
        }
        if (str_contains($v, '.') && str_contains($v, ',')) {
            // whichever comes last is the decimal mark
            $v = strrpos($v, ',') > strrpos($v, '.') ? str_replace(['.', ','], ['', '.'], $v) : str_replace(',', '', $v);
        } elseif (str_contains($v, ',')) {
            $v = str_replace(',', '.', $v);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
            $v = str_replace('.', '', $v); // 15.000 is fifteen thousand
        }
        return is_numeric($v) ? (float) $v : false;
    }

    private static function yesNo(string $v, bool $default): ?bool
    {
        $v = Str::lower(trim($v));
        if ($v === '') {
            return $default;
        }
        return match ($v) { 'ya', 'y', 'yes', '1', 'true' => true, 'tidak', 'tdk', 't', 'no', 'n', '0', 'false' => false, default => null };
    }

    /**
     * @return array{errors: string[], created: int, updated: int}
     */
    public function import(array $parsed, ?int $outletId): array
    {
        if (!in_array('nama', $parsed['header'], true) || !in_array('satuan', $parsed['header'], true)) {
            return ['errors' => ['Kolom "nama" dan "satuan" wajib ada di baris pertama. Pakai file contoh supaya urutannya benar.'], 'created' => 0, 'updated' => 0];
        }
        if (!$parsed['rows']) {
            return ['errors' => ['File tidak berisi produk.'], 'created' => 0, 'updated' => 0];
        }
        if (count($parsed['rows']) > self::MAX_ROWS) {
            return ['errors' => ['Maksimal ' . self::MAX_ROWS . ' produk per file.'], 'created' => 0, 'updated' => 0];
        }

        $units = Unit::orderBy('id')->get()->keyBy(fn ($u) => Str::lower($u->name));
        $unitNames = $units->pluck('name')->implode(', ');
        $errors = [];
        $clean = [];
        $seen = [];
        $seenBarcode = [];
        foreach ($parsed['rows'] as $r) {
            $err = function (string $m) use (&$errors, $r) { $errors[] = "Baris {$r['_line']}: $m"; };
            $name = mb_substr($r['nama'] ?? '', 0, 200);
            $type = Str::lower($r['jenis'] ?? '') ?: 'menu';
            $unit = $units[Str::lower($r['satuan'] ?? '')] ?? null;
            $nums = [];
            foreach (['harga_jual', 'hpp', 'stok_minimum', 'stok_awal'] as $c) {
                $nums[$c] = self::number($r[$c] ?? '');
                if ($nums[$c] === false || ($nums[$c] !== null && ($nums[$c] < 0 || $nums[$c] > 999999999))) {
                    $err("\"$c\" harus angka 0 atau lebih (isi sekarang: \"{$r[$c]}\").");
                }
            }
            $track = self::yesNo($r['stok_dihitung'] ?? '', true);
            $kitchen = self::yesNo($r['ke_dapur'] ?? '', true);

            if ($name === '') {
                $err('nama kosong.');
            } elseif (mb_strlen($name) > 120) {
                $err('nama lebih dari 120 huruf.');
            }
            if (!isset(Product::TYPES[$type])) {
                $err("jenis \"{$r['jenis']}\" tidak dikenal, pakai menu, topping, atau bahan.");
            }
            if (!$unit) {
                $err('satuan "' . ($r['satuan'] ?? '') . '" tidak ada. Pilihan: ' . $unitNames . '.');
            }
            if ($track === null || $kitchen === null) {
                $err('"stok_dihitung" dan "ke_dapur" diisi ya atau tidak.');
            }
            if (mb_strlen($r['sku'] ?? '') > 40 || mb_strlen($r['kategori'] ?? '') > 60) {
                $err('sku maksimal 40 huruf, kategori maksimal 60.');
            }
            $key = ($r['sku'] ?? '') !== '' ? 'sku:' . Str::lower($r['sku']) : 'nama:' . Str::lower($name);
            if (isset($seen[$key])) {
                $err('produk yang sama sudah ada di baris ' . $seen[$key] . '.');
            }
            $seen[$key] = $r['_line'];

            $barcode = trim($r['barcode'] ?? '');
            if ($barcode !== '') {
                if (mb_strlen($barcode) > 40 || !preg_match('/^[A-Za-z0-9.\- ]+$/', $barcode)) {
                    $err('barcode hanya huruf, angka, titik, minus, atau spasi, maksimal 40.');
                } elseif (preg_match('/^\d{13}$/', $barcode) && !Barcode::validEan13($barcode)) {
                    $err("barcode $barcode (13 angka) digit terakhirnya tidak cocok dengan EAN-13, jadi tidak akan terbaca kamera.");
                } elseif (isset($seenBarcode[Str::lower($barcode)])) {
                    $err("barcode $barcode sudah dipakai di baris " . $seenBarcode[Str::lower($barcode)] . '.');
                } else {
                    // Taken by a different product than the one this row updates?
                    $row = ($r['sku'] ?? '') !== '' ? Product::where('sku', $r['sku'])->first() : null;
                    $row ??= Product::whereRaw('LOWER(name) = ?', [Str::lower($name)])->first();
                    $owner = Product::where('barcode', $barcode)->first();
                    if ($owner && $owner->id !== $row?->id) {
                        $err("barcode $barcode sudah dipakai produk \"{$owner->name}\".");
                    }
                }
                $seenBarcode[Str::lower($barcode)] = $r['_line'];
            }

            $clean[] = compact('name', 'type', 'unit', 'nums', 'track', 'kitchen') + ['sku' => ($r['sku'] ?? '') ?: null, 'barcode' => $barcode ?: null, 'category' => $r['kategori'] ?? '', 'line' => $r['_line']];
            if (count($errors) >= 50) {
                $errors[] = 'Berhenti memeriksa setelah 50 kesalahan.';
                break;
            }
        }
        if ($errors) {
            return ['errors' => $errors, 'created' => 0, 'updated' => 0];
        }

        $created = $updated = 0;
        DB::transaction(function () use ($clean, $outletId, &$created, &$updated) {
            $categories = Category::all()->keyBy(fn ($c) => Str::lower($c->name));
            foreach ($clean as $c) {
                $category = null;
                if ($c['category'] !== '') {
                    $category = $categories[Str::lower($c['category'])] ??= Category::create(['name' => $c['category']]);
                }
                $product = ($c['sku'] ? Product::where('sku', $c['sku'])->first() : null)
                    ?? Product::whereRaw('LOWER(name) = ?', [Str::lower($c['name'])])->first()
                    ?? new Product();
                $isNew = !$product->exists;
                $product->fill([
                    'name' => $c['name'], 'type' => $c['type'], 'unit_id' => $c['unit']->id,
                    'category_id' => $category?->id ?? ($isNew ? null : $product->category_id),
                    'price' => $c['type'] === 'bahan' ? 0 : ($c['nums']['harga_jual'] ?? ($isNew ? 0 : $product->price)),
                    'cost' => $c['nums']['hpp'] ?? ($isNew ? 0 : $product->cost),
                    'min_stock' => $c['nums']['stok_minimum'] ?? ($isNew ? 0 : $product->min_stock),
                    'track_stock' => $c['track'] && ($isNew || $product->recipeItems()->doesntExist()),
                    'to_kitchen' => $c['type'] === 'menu' && $c['kitchen'],
                ]);
                if ($c['sku']) {
                    $product->sku = $c['sku'];
                }
                if ($c['barcode']) {
                    $product->barcode = $c['barcode'];   // an empty cell keeps the barcode it has
                }
                $product->save();
                $isNew ? $created++ : $updated++;

                if ($isNew && $outletId && $product->track_stock && $c['nums']['stok_awal'] !== null) {
                    $this->stock->setTo($outletId, $product, $c['nums']['stok_awal'], 'opening', 'IMPOR');
                }
            }
        });

        return ['errors' => [], 'created' => $created, 'updated' => $updated];
    }
}
