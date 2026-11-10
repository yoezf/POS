<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'Struk ' . $sale->number }}</title>
<style>
    @page { margin: 0; size: {{ $paper === '80' ? '80mm' : '58mm' }} auto; }
    body { margin: 0; background: #fff; color: #000; }
    pre { font: 12px/1.35 "Courier New", ui-monospace, monospace; margin: 0; padding: 4mm 2mm; white-space: pre; }
    .actions { font: 14px system-ui, sans-serif; padding: 12px; display: flex; gap: 8px; }
    .actions button { padding: 8px 14px; font: inherit; cursor: pointer; }
    @media print { .actions { display: none; } }
</style>
</head>
<body>
<div class="actions"><button type="button" onclick="window.print()">Cetak</button><button type="button" onclick="window.close()">Tutup</button></div>
<pre>{{ implode("\n", $lines) }}</pre>
<script>
    // Opened from the kasir to print: show the print dialog straight away.
    if (new URLSearchParams(location.search).has('print')) { window.addEventListener('load', () => window.print()); }
</script>
</body>
</html>
