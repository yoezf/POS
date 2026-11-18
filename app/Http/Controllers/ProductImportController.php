<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksOutlet;
use App\Services\ProductImport;
use Illuminate\Http\Request;

class ProductImportController extends Controller
{
    use PicksOutlet;

    public function show(Request $request)
    {
        return view('products.import', ['outlets' => $this->myOutlets($request)]);
    }

    /** Example file with every column, opened by Excel as columns (semicolon + BOM). */
    public function template()
    {
        $rows = [
            ProductImport::COLUMNS,
            ['Es Kopi Susu', 'menu', 'Kopi', 'Cup', '18000', '', 'KS01', '', 'tidak', 'ya', '', ''],
            ['Air Mineral', 'menu', 'Minuman', 'Pcs', '5000', '2500', '', '8999999012342', 'ya', 'tidak', '12', '48'],
            ['Extra Shot', 'topping', '', 'Porsi', '5000', '', '', '', 'tidak', '', '', ''],
            ['Susu UHT', 'bahan', '', 'Liter', '', '18000', '', '', 'ya', '', '5', '20'],
            ['Gula Aren', 'bahan', '', 'Kg', '', '35000', '', '', 'ya', '', '1', '2,5'],
        ];
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $r) {
                fputcsv($out, $r, ';', '"', '');
            }
            fclose($out);
        }, 'contoh-impor-produk.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, ProductImport $import)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
            'outlet' => ['nullable', 'integer'],
        ], ['file.mimes' => 'File harus CSV. Di Excel: File > Save As > CSV.', 'file.required' => 'Pilih file CSV dulu.']);

        $outletId = $request->filled('outlet') ? $this->pickOutlet($request)->id : null;
        $result = $import->import($import->read($request->file('file')->getRealPath()), $outletId);
        if ($result['errors']) {
            return back()->with('importErrors', $result['errors']);
        }
        return redirect()->route('products.index')
            ->with('ok', "Impor selesai: {$result['created']} produk baru, {$result['updated']} diperbarui. Resep dan topping diatur di halaman tiap produk.");
    }
}
