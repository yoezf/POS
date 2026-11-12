<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 18mm 14mm 16mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #1f2a25; }
    .head { border-bottom: 2px solid #1f6b52; padding-bottom: 8px; margin-bottom: 14px; }
    .head table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: middle; padding: 0; }
    .logo { width: 44px; height: 44px; }
    .biz { font-size: 9pt; color: #5f6e67; }
    h1 { font-size: 16pt; margin: 0; color: #17493a; }
    .period { color: #5f6e67; font-size: 9.5pt; margin-top: 3px; }
    h2 { font-size: 11.5pt; margin: 16px 0 6px; color: #17493a; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #1f6b52; color: #fff; text-align: left; padding: 5px 7px; font-size: 8.5pt; }
    table.data td { padding: 4px 7px; border-bottom: 1px solid #dfe7e2; font-size: 9pt; }
    table.data tr:nth-child(even) td { background: #f4f8f5; }
    .note { margin-top: 16px; border: 1px solid #e29a2c; background: #fdf3df; padding: 8px 10px; }
    .note b { color: #7a5200; }
    .note small { color: #7a5200; }
    .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5pt; color: #8a978f; text-align: center; }
</style>
</head>
<body>
    <div class="head">
        <table><tr>
            @if($logo)<td style="width:52px"><img class="logo" src="{{ $logo }}" alt=""></td>@endif
            <td>
                <div class="biz">{{ $company }}</div>
                <h1>{{ $set['title'] }}</h1>
                <div class="period">{{ $set['outlet'] }} · {{ $set['period'] }}</div>
            </td>
        </tr></table>
    </div>

    @foreach($set['tables'] as $t)
        <h2>{{ $t['title'] }}</h2>
        <table class="data">
            <thead><tr>@foreach($t['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($t['rows'] as $row)
                    <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($t['columns']) }}">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    @if($note)
        <div class="note">
            <b>Catatan AI</b><br>
            {{ $note }}<br>
            <small>Ditulis otomatis oleh asisten AI. Periksa angka pada tabel di atas.</small>
        </div>
    @endif

    <div class="foot">Dibuat {{ now()->format('d/m/Y H:i') }} · {{ $product }}</div>
</body>
</html>
