@extends('layouts.app')
@section('judul', 'Beranda')

@section('konten')
@php
    $user = auth()->user();
    $maksStok = max((int) $stokCabang->max('total'), 1);
@endphp
<div class="page-head">
    <div>
        <div class="eyebrow">{{ \App\Support\Fmt::tanggalPanjang(now()) }}</div>
        <h1 class="title">{{ \App\Support\Fmt::sapaan() }}, {{ $user->nama_lengkap }}</h1>
        <p class="subtitle">Berikut ringkasan performa toko Bels Fashion hari ini.</p>
    </div>
    <x-filter :periode="$periode" :cabang-list="$cabangList" :id-cabang="$idCabang" />
</div>

<div class="grid-3">
    <div class="card stat">
        <div class="label">Total penjualan</div>
        <div class="value num">{{ \App\Support\Fmt::angka($ringkas['barang']) }} barang</div>
        <div class="hint">{{ $periode->label }} · {{ $namaCabang }}</div>
        <span class="ico tone-blue"><x-icon name="receipt" :size="18" /></span>
    </div>
    <div class="card stat">
        <div class="label">Total omzet</div>
        <div class="value num">{{ \App\Support\Fmt::ringkas($ringkas['omzet']) }}</div>
        <div class="hint">{{ $periode->label }} · {{ $namaCabang }}</div>
        <span class="ico tone-green"><x-icon name="wallet" :size="18" /></span>
    </div>
    <div class="card stat">
        <div class="label">Stok tersedia</div>
        <div class="value num">{{ \App\Support\Fmt::angka($totalStok) }} barang</div>
        <div class="hint">Seluruh ukuran · {{ $namaCabang }}</div>
        <span class="ico tone-amber"><x-icon name="package" :size="18" /></span>
    </div>
</div>

<div class="grid-main">
    <section class="card pad" aria-labelledby="h-tren">
        <div class="card-head">
            <div>
                <div class="card-title" id="h-tren">Tren penjualan</div>
                <div class="card-sub">Jumlah barang terjual 6 bulan terakhir</div>
            </div>
            <div class="legend"><span><i style="background:var(--primary)"></i>Penjualan</span></div>
        </div>
        {!! \App\Support\Chart::garis($deret['label'], $deret['barang'], 'Tren penjualan 6 bulan terakhir') !!}
    </section>

    <section class="card pad top-list" aria-labelledby="h-top">
        <div class="card-head">
            <div class="card-title" id="h-top">Produk terlaris</div>
            @if ($user->isOwner())<a class="link-more" href="{{ route('analisis.index') }}">Lihat analisis <x-icon name="arrow-right" :size="12" /></a>@endif
        </div>
        <div class="card-sub" style="margin:-12px 0 8px">Periode: {{ $periode->label }}</div>
        @forelse ($terlaris as $i => $p)
            <div class="item">
                <span class="no">{{ $i + 1 }}</span>
                <x-thumb :nama="$p->nama_produk" :foto="$p->foto" />
                <div>
                    <div style="font-size:11.5px;font-weight:650;color:var(--ink)">{{ $p->nama_produk }}</div>
                    <div style="font-size:9.5px;color:var(--muted);margin-top:2px">{{ $p->kategori }}</div>
                </div>
                <div class="qty num">{{ \App\Support\Fmt::angka($p->qty) }}<small>terjual</small></div>
            </div>
        @empty
            <p class="card-sub">Belum ada penjualan pada periode ini.</p>
        @endforelse
    </section>
</div>

<div class="grid-main">
    <section class="card pad" aria-labelledby="h-perhatian">
        <div class="card-head">
            <div>
                <div class="card-title" id="h-perhatian">Perlu perhatian</div>
                <div class="card-sub">Pengingat otomatis dari data stok</div>
            </div>
            <a class="link-more" href="{{ route('peringatan.index') }}">Lihat semua <x-icon name="arrow-right" :size="12" /></a>
        </div>
        <div class="alert-list">
            @if ($jumlahTidakBergerak > 0)
                <div class="alert amber">
                    <span class="ic" style="color:#d68a2e"><x-icon name="clock" :size="15" /></span>
                    <div><div class="t">{{ $jumlahTidakBergerak }} produk tidak bergerak lebih dari 3 bulan</div><div class="d">Pertimbangkan diskon, bundling, atau pindah cabang</div></div>
                    <a href="{{ route('peringatan.index', ['jenis' => 'tidak_bergerak']) }}" class="badge amber">Tinjau</a>
                </div>
            @endif
            @if ($jumlahMenipis > 0)
                <div class="alert red">
                    <span class="ic" style="color:#d1666c"><x-icon name="alert" :size="15" /></span>
                    <div><div class="t">{{ $jumlahMenipis }} produk memiliki stok menipis/habis</div><div class="d">Segera restok agar penjualan tetap lancar</div></div>
                    <a href="{{ route('peringatan.index', ['jenis' => 'menipis']) }}" class="badge red">Restok</a>
                </div>
            @endif
            @if ($jumlahTidakBergerak === 0 && $jumlahMenipis === 0)
                <p class="card-sub">Semua stok dalam kondisi baik. 🎉</p>
            @endif
        </div>
    </section>

    <section class="card pad" aria-labelledby="h-stokcab">
        <div class="card-head">
            <div>
                <div class="card-title" id="h-stokcab">Stok per cabang</div>
                <div class="card-sub">Total {{ \App\Support\Fmt::angka($totalStok) }} barang</div>
            </div>
        </div>
        @foreach ($stokCabang as $c)
            <div class="bar-row">
                <div class="bar-top"><span>{{ $c->nama_cabang }}</span><span class="num">{{ \App\Support\Fmt::angka($c->total) }} barang</span></div>
                <div class="bar"><i style="width: {{ round($c->total / $maksStok * 82) }}%"></i></div>
            </div>
        @endforeach
    </section>
</div>
@endsection
