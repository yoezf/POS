<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Label barcode</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; color: #000; background: #f3f5f2; }
    .bar { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 10px 16px; background: #1f5242; color: #fff; font-size: 14px; }
    .bar button { background: #fff; color: #1f5242; border: 0; border-radius: 8px; padding: 8px 16px; font-weight: 700; cursor: pointer; }
    .sheet { padding: 12px; }
    .label { background: #fff; border: 1px dashed #bbb; padding: 3mm; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; text-align: center; break-inside: avoid; }
    .name { font-size: 9.5pt; font-weight: 700; line-height: 1.15; max-height: 2.3em; overflow: hidden; }
    .price { font-size: 9pt; }
    .code svg { width: 100%; height: auto; max-height: 14mm; display: block; margin: 0 auto; }
    .num { font: 8pt "Consolas", monospace; letter-spacing: .05em; }

    .a4 .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0; }
    .a4 .label { height: 38mm; }

    .kecil .grid { display: block; }
    .kecil .label { width: 50mm; height: 30mm; margin: 0 auto 6px; padding: 1.5mm 2mm; }
    .kecil .code svg { max-height: 12mm; }

    @page { margin: 0; }
    .a4 { --pad: 8mm; }
    @media print {
        body { background: #fff; }
        .bar { display: none; }
        .sheet { padding: 0; }
        .label { border-color: transparent; }
        .a4 .sheet { padding: 8mm; }
        .a4 { }
        .kecil .label { margin: 0; page-break-after: always; border: 0; }
        @page { size: {{ $layout === 'kecil' ? '50mm 30mm' : 'A4' }}; }
    }
</style>
</head>
<body class="{{ $layout }}">
    <div class="bar"><span>{{ count($labels) }} label. Atur ukuran kertas di jendela cetak: {{ $layout === 'kecil' ? '50 x 30 mm' : 'A4, skala 100%' }}.</span><button type="button" onclick="window.print()">Cetak</button></div>
    <div class="sheet">
        <div class="grid">
            @foreach($labels as $p)
                <div class="label">
                    <div class="name">{{ $p->name }}</div>
                    @if($price)<div class="price">Rp{{ number_format($p->price, 0, ',', '.') }}</div>@endif
                    <div class="code">{!! \App\Support\BarcodeImage::svg($p->barcode) !!}</div>
                    <div class="num">{{ $p->barcode }}</div>
                </div>
            @endforeach
        </div>
    </div>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
