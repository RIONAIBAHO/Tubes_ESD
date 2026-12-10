<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $laporan->nama_laporan }}</title>
    <style>
        body { font-family: Inter, Arial, sans-serif; color: #294765; margin: 32px; font-size: 12px; }
        h1 { font-size: 20px; margin: 0 0 4px; } .meta { color: #6d8093; font-size: 11px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; } th { text-align: left; background: #f1f5fa; font-size: 10px; text-transform: uppercase; letter-spacing: .4px; }
        th, td { border: 1px solid #dfe6ee; padding: 6px 8px; } tr:nth-child(even) td { background: #fafcfe; }
        .aksi { margin-bottom: 16px; } button { padding: 8px 14px; border: 0; background: #376e9f; color: #fff; border-radius: 8px; cursor: pointer; }
        @media print { .aksi { display: none; } body { margin: 12mm; } }
    </style>
</head>
<body>
    <div class="aksi"><button onclick="window.print()">Cetak / Simpan sebagai PDF</button></div>
    <h1>{{ $laporan->nama_laporan }}</h1>
    <div class="meta">Bels Fashion Distro Kids · Periode {{ $rentang }} · Dibuat {{ $dibuat }}</div>
    <table>
        <thead><tr>@foreach ($hasil['kolom'] as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($hasil['baris'] as $baris)
            <tr>@foreach ($baris as $sel)<td>{{ is_numeric($sel) && $sel > 9999 ? number_format($sel, 0, ',', '.') : $sel }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($hasil['kolom']) }}" style="text-align:center;padding:20px">Tidak ada data pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
