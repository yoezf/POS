<?php

namespace App\Services\Ai;

use App\Models\AiFile;
use App\Models\Setting;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options as PdfOptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Turns the tables of a report into a PDF or an Excel file. The figures are the ones the report tools
 * produced; the AI only contributes the optional note, which the PDF labels as AI-written.
 */
class ReportExporter
{
    public const KEEP_HOURS = 24;
    private const NOTE_MAX = 700;

    /**
     * @param array{title: string, period: string, outlet: string, tables: list<array{title: string, columns: list<string>, rows: list<list<mixed>>}>} $set
     */
    public function make(User $user, array $set, string $format, ?string $note = null): AiFile
    {
        $format = $format === 'excel' || $format === 'xlsx' ? 'xlsx' : 'pdf';
        $name = Str::slug($set['title'] . ' ' . str_replace('/', '-', $set['period']) . ' ' . $set['outlet']) . '.' . $format;
        $path = 'ai-reports/' . Str::uuid() . '.' . $format;

        $disk = Storage::disk('local');
        $disk->makeDirectory('ai-reports');
        if ($format === 'pdf') {
            $disk->put($path, $this->pdf($set, $note));
        } else {
            $this->xlsx($set, $disk->path($path));
        }

        return AiFile::create([
            'user_id' => $user->id, 'name' => $name, 'format' => $format, 'path' => $path,
            'size' => (int) $disk->size($path), 'expires_at' => now()->addHours(self::KEEP_HOURS),
        ]);
    }

    private function pdf(array $set, ?string $note): string
    {
        $wide = collect($set['tables'])->contains(fn ($t) => count($t['columns']) > 6);
        $logo = Setting::get('logo');
        $logoUri = null;
        if ($logo && Storage::disk('public')->exists($logo)) {
            $logoUri = 'data:' . Storage::disk('public')->mimeType($logo) . ';base64,' . base64_encode(Storage::disk('public')->get($logo));
        }

        $options = new PdfOptions();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('ai.report-pdf', [
            'set' => $set, 'note' => $note ? Str::limit(trim($note), self::NOTE_MAX, '...') : null,
            'company' => Setting::get('business_name'), 'logo' => $logoUri, 'product' => config('pos.product.name'),
        ])->render());
        $pdf->setPaper('A4', $wide ? 'landscape' : 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    private function xlsx(array $set, string $file): void
    {
        $options = new XlsxOptions();
        $options->setColumnWidth(30, 1);
        $options->setColumnWidthForRange(18, 2, 12);
        $writer = new XlsxWriter($options);
        $writer->openToFile($file);

        $title = new Style(fontBold: true, fontSize: 14);
        $head = new Style(fontBold: true, backgroundColor: 'D6EBE2');
        $money = new Style(format: '"Rp"#,##0;[Red]-"Rp"#,##0');
        $used = [];

        foreach ($set['tables'] as $i => $t) {
            if ($i > 0) {
                $writer->addNewSheetAndMakeItCurrent();
            }
            $writer->getCurrentSheet()->setName($this->sheetName($t['title'], $used));
            $writer->addRow(Row::fromValuesWithStyle([$set['title']], $title));
            $writer->addRow(Row::fromValues([$set['outlet'] . ' · ' . $set['period']]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValuesWithStyle($t['columns'], $head));
            foreach ($t['rows'] as $row) {
                $writer->addRow(new Row(array_map(fn ($v) => $this->cell($v, $money), $row)));
            }
        }
        $writer->close();
    }

    /** shortcut: the tables hold text like "Rp1.250.000"; only that pattern becomes a number, other text stays text. */
    private function cell(mixed $v, Style $money): Cell
    {
        if (is_string($v) && preg_match('/^(-?)Rp([\d.]+)$/', $v, $m)) {
            return Cell::fromValue(($m[1] === '-' ? -1 : 1) * (float) str_replace('.', '', $m[2]), $money);
        }
        return Cell::fromValue($v);
    }

    private function sheetName(string $title, array &$used): string
    {
        $name = trim(substr(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $title), 0, 28)) ?: 'Data';
        $base = $name;
        for ($n = 2; in_array(mb_strtolower($name), $used, true); $n++) {
            $name = $base . ' ' . $n;
        }
        $used[] = mb_strtolower($name);
        return $name;
    }
}
