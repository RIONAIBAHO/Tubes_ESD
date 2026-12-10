@extends('layouts.app')
@section('judul', 'Analisis Terlaris')

@section('konten')
@php $F = \App\Support\Fmt::class; @endphp
<div class="page-head">
    <div><h1 class="title">Analisis Terlaris</h1><p class="subtitle">Lihat produk dan kategori dengan performa penjualan terbaik.</p></div>
    <x-filter :periode="$periode" :cabang-list="$cabangList" :id-cabang="$idCabang" />
</div>

<div class="grid-3">
    <div class="card stat"><div class="label">Produk terlaris</div><div class="value num">{{ $teratas ? $F::angka($teratas->qty).' terjual' : '—' }}</div><div class="hint">{{ $teratas->nama_produk ?? 'Belum ada penjualan' }}</div><span class="ico tone-amber"><x-icon name="star" :size="18" /></span></div>
    <div class="card stat"><div class="label">Kategori terlaris</div><div class="value">{{ $kategoriTeratas->kategori ?? '—' }}</div><div class="hint">@if ($kategoriTeratas){{ $F::angka($kategoriTeratas->qty) }} barang · {{ $F::persen($kategoriTeratas->qty / $totalQty * 100) }} dari total @else Belum ada data @endif</div><span class="ico tone-blue"><x-icon name="package" :size="18" /></span></div>
    <div class="card stat"><div class="label">Pertumbuhan omzet</div><div class="value num">{{ $tumbuh === null ? '—' : ($tumbuh >= 0 ? '+' : '−').$F::persen(abs($tumbuh)) }}</div><div class="hint">Dibanding {{ $periode->labelSebelumnya }}</div><span class="ico tone-green"><x-icon name="trending-up" :size="18" /></span></div>
</div>

<div class="grid-main">
    <section class="card pad">
        <div class="card-head"><div><div class="card-title">Peringkat produk terlaris</div><div class="card-sub">Berdasarkan jumlah barang terjual · {{ strtolower($periode->label) }}</div></div>
            @if (! $semua)<a class="link-more" href="{{ route('analisis.index', array_merge(request()->query(), ['semua' => 1])) }}">Lihat semua <x-icon name="arrow-right" :size="12" /></a>
            @else<a class="link-more" href="{{ route('analisis.index', request()->except('semua')) }}">Ringkas</a>@endif</div>
        @forelse ($peringkat as $i => $p)
            <div class="rank">
                <span class="no">{{ $i + 1 }}</span>
                <div class="who"><x-thumb :nama="$p->nama_produk" :foto="$p->foto" /><div><div class="nm">{{ $p->nama_produk }}</div><div class="sub">{{ $p->kategori }}</div></div></div>
                <div class="bar"><i style="width: {{ round($p->qty / $maksQty * 90) }}%"></i></div>
                <div class="qty num">{{ $F::angka($p->qty) }} terjual<small>{{ $F::ringkas($p->omzet) }}</small></div>
            </div>
        @empty
            <p class="card-sub">Belum ada penjualan pada periode ini.</p>
        @endforelse
    </section>
    <section class="card pad">
        <div class="card-head"><div><div class="card-title">Penjualan per kategori</div><div class="card-sub">Total {{ $F::angka($totalQty) }} barang</div></div></div>
        {!! $donat !!}
        <div class="legend-list">
            @foreach ($irisan as $i => $s)
                <div><i style="background: {{ \App\Support\Chart::WARNA_DONUT[$i % 5] }}"></i>{{ $s['label'] }}<span class="s num">{{ $F::angka($s['qty']) }} barang</span><span class="p num">{{ $F::persen($s['qty'] / $totalQty * 100) }}</span></div>
            @endforeach
        </div>
    </section>
</div>

<section class="card pad">
    <div class="card-head"><div><div class="card-title">Wawasan {{ strtolower($periode->label) }}</div><div class="card-sub">Ringkasan otomatis dari data penjualan</div></div></div>
    <div class="insights">
        <div class="insight blue"><h4><x-icon name="star" :size="15" style="color:var(--primary)" />{{ $teratas ? $teratas->nama_produk : 'Produk' }} paling diminati</h4><p>{{ $wawasan['teratas'] }}</p></div>
        <div class="insight green"><h4><x-icon name="trending-up" :size="15" style="color:#3f9272" />{{ $wawasan['naikNama'] }} terus naik</h4><p>{{ $wawasan['naik'] }}</p></div>
        <div class="insight amber"><h4><x-icon name="alert" :size="15" style="color:#d68a2e" />Peluang promosi</h4><p>{{ $wawasan['promo'] }}</p></div>
    </div>
</section>
@endsection
