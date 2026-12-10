@props(['nama', 'foto' => null, 'ukuran' => ''])
@php
    $palet = [['#e6eef7', '#376e9f'], ['#fdf1d9', '#b2772f'], ['#e5f3ec', '#2f7a5c'], ['#f6e8ee', '#a8506e'], ['#ece9f7', '#5b4ea0'], ['#e3f1f3', '#2c7a86']];
    $w = $palet[abs(crc32($nama)) % count($palet)];
    $kata = preg_split('/\s+/', trim($nama));
    $ini = mb_strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? '', 0, 1));
@endphp
<span class="thumb {{ $ukuran }}" style="background: {{ $w[0] }}; color: {{ $w[1] }}">
    @if ($foto)
        <img src="{{ asset('images/produk/'.$foto) }}" alt="{{ $nama }}">
    @else
        {{ $ini }}
    @endif
</span>
