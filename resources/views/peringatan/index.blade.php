@extends('layouts.app')
@section('judul', 'Peringatan Stok')

@section('konten')
@php $owner = auth()->user()->isOwner(); $tones = ['Menipis' => 'red', 'Habis' => 'red', 'Tidak bergerak' => 'amber']; @endphp
<div class="page-head">
    <div><h1 class="title">Peringatan Stok</h1><p class="subtitle">Produk yang perlu segera ditindaklanjuti agar penjualan tetap lancar.</p></div>
    <x-filter :cabang-list="$cabangList" :id-cabang="$idCabang" :extra="['jenis' => $tab === 'semua' ? null : $tab]">
        <button type="button" class="btn-primary" data-open="modal-terima"><x-icon name="plus" :size="16" /> Buat Restok</button>
    </x-filter>
</div>

<div class="grid-3">
    <div class="card stat"><div class="label">Stok menipis</div><div class="value">{{ $jumlah['menipis'] }} produk</div><div class="hint">Di bawah batas minimum</div><span class="ico tone-red"><x-icon name="alert" :size="18" /></span></div>
    <div class="card stat"><div class="label">Tidak bergerak</div><div class="value">{{ $jumlah['tidak_bergerak'] }} produk</div><div class="hint">Tanpa penjualan lebih dari 3 bulan</div><span class="ico tone-amber"><x-icon name="clock" :size="18" /></span></div>
    <div class="card stat"><div class="label">Stok habis</div><div class="value">{{ $jumlah['habis'] }} produk</div><div class="hint">Perlu restok segera</div><span class="ico tone-blue"><x-icon name="package" :size="18" /></span></div>
</div>

<section class="card">
    <div class="card-head pad" style="margin-bottom:0;padding-bottom:16px">
        <div><div class="card-title">Daftar peringatan</div><div class="card-sub">Diurutkan berdasarkan tingkat kepentingan</div></div>
        <nav class="tabs" aria-label="Jenis peringatan">
            @foreach (['semua' => 'Semua', 'menipis' => 'Menipis', 'tidak_bergerak' => 'Tidak bergerak', 'habis' => 'Habis'] as $k => $l)
                <a class="tab {{ $tab === $k ? 'on' : '' }}" href="{{ route('peringatan.index', array_filter(['jenis' => $k === 'semua' ? null : $k, 'cabang' => $idCabang && $owner ? $idCabang : null])) }}">{{ $l }} <b>{{ $jumlah[$k] }}</b></a>
            @endforeach
        </nav>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">Produk</th><th scope="col">Cabang</th><th scope="col">Stok tersisa</th><th scope="col">Batas minimum</th><th scope="col">Jenis</th><th scope="col">Saran tindakan</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            @forelse ($paginator as $a)
                @php $s = $a->stok; $p = $s->produk; $rendah = $a->jenis !== 'Tidak bergerak'; @endphp
                <tr>
                    <td><div class="cell-prod"><x-thumb :nama="$p->nama_produk" :foto="$p->foto" /><div><div class="nm">{{ $p->nama_produk }}</div><div class="sku">{{ $p->kode_produk }} · {{ $s->ukuran }}</div></div></div></td>
                    <td>{{ $s->cabang->nama_cabang }}</td>
                    <td class="num {{ $rendah ? 'stok-low' : '' }}">{{ $s->jumlah_stok }} pcs</td>
                    <td class="num">{{ $rendah ? $a->batas.' pcs' : '—' }}</td>
                    <td><span class="badge {{ $tones[$a->jenis] }}">{{ $a->jenis }}</span></td>
                    <td><div class="strong">{{ $a->saran }}</div><div style="font-size:9.5px;color:var(--muted);margin-top:3px">{{ $a->sub }}</div></td>
                    <td>
                        @if ($a->aksi === 'Restok')
                            @php
                                $restokModal = json_encode([
                                    'fill' => [
                                        'id_produk' => $p->id_produk,
                                        'id_cabang' => $s->id_cabang,
                                        'ukuran' => $s->ukuran,
                                        'jumlah' => $a->qty_saran,
                                        'sumber' => $a->sumber,
                                    ],
                                ], JSON_HEX_APOS | JSON_HEX_QUOT);
                            @endphp
                            <button type="button" class="btn" data-open="modal-terima" data-modal="{{ $restokModal }}">Restok</button>
                        @else
                            <a class="btn" href="{{ route('stok.index', ['q' => $p->kode_produk]) }}">Tinjau</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:36px;color:var(--muted)">Tidak ada peringatan pada kategori ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pager :paginator="$paginator" />
</section>
@endsection

@push('modals')
@include('partials.modal-terima', ['cabangForm' => $cabangList, 'suppliers' => $suppliers, 'semuaProduk' => $semuaProduk, 'ukuranList' => $ukuranList])
@endpush
