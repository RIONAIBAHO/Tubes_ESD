@extends('layouts.app')
@section('judul', 'Laporan')

@section('konten')
@php
    $F = \App\Support\Fmt::class;
    $tones = ['penjualan' => 'tone-blue', 'stok' => 'tone-amber', 'keuangan' => 'tone-green', 'terlaris' => 'tone-blue', 'per_cabang' => 'tone-amber', 'peringatan' => 'tone-red'];
@endphp
<div class="page-head">
    <div><h1 class="title">Laporan</h1><p class="subtitle">Buat dan unduh laporan bisnis Bels Fashion.</p></div>
    <form method="GET" class="controls" data-auto>
        <label class="select"><x-icon name="calendar" :size="15" /><select name="periode" aria-label="Periode">@foreach (\App\Support\Periode::PILIHAN as $k => $l)<option value="{{ $k }}" @selected($periode->kunci === $k)>{{ $l }}</option>@endforeach</select><x-icon name="chevron-down" :size="14" class="chev" /></label>
        <button type="button" class="btn-primary" data-open="modal-laporan"><x-icon name="plus" :size="16" /> Buat Laporan</button>
    </form>
</div>

<div class="grid-3" style="grid-template-columns: repeat(3, minmax(0,1fr))">
    @foreach ($jenis as $kunci => [$nama, $desk, $ikon])
        <div class="card report-card">
            <span class="ico {{ $tones[$kunci] }}"><x-icon :name="$ikon" :size="18" /></span>
            <h3>{{ $nama }}</h3>
            <p>{{ $desk }}</p>
            <div class="acts">
                <a class="btn" href="{{ route('laporan.unduh', ['jenis' => $kunci, 'periode' => $periode->kunci, 'format' => 'PDF']) }}" target="_blank" rel="noopener"><x-icon name="download" :size="13" /> PDF</a>
                <a class="btn" href="{{ route('laporan.unduh', ['jenis' => $kunci, 'periode' => $periode->kunci, 'format' => 'Excel']) }}"><x-icon name="sheet" :size="13" /> Excel</a>
            </div>
        </div>
    @endforeach
</div>

<section class="card">
    <div class="card-head pad" style="margin-bottom:0;padding-bottom:16px">
        <div><div class="card-title">Riwayat laporan</div><div class="card-sub">Laporan yang pernah dibuat</div></div>
        @if (! $semua)<a class="link-more" href="{{ route('laporan.index', ['semua' => 1]) }}">Lihat semua <x-icon name="arrow-right" :size="12" /></a>
        @else<a class="link-more" href="{{ route('laporan.index') }}"><x-icon name="chevron-left" :size="12" /> Kembali</a>@endif
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">Nama laporan</th><th scope="col">Periode</th><th scope="col">Dibuat oleh</th><th scope="col">Tanggal dibuat</th><th scope="col">Format</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            @forelse ($riwayat as $r)
                <tr>
                    <td class="strong">{{ $r->nama_laporan }}</td>
                    <td class="num">{{ $r->periode_awal->isSameDay($r->periode_akhir) ? $F::tanggal($r->periode_awal) : $r->periode_awal->day.'–'.$F::tanggal($r->periode_akhir) }}</td>
                    <td>{{ $r->pembuat->nama_lengkap }}</td>
                    <td class="num">{{ $F::tanggalJam($r->created_at) }}</td>
                    <td><span class="badge {{ $r->format === 'PDF' ? 'blue' : 'green' }}">{{ $r->format }}</span></td>
                    <td><a class="btn" href="{{ route('laporan.riwayat', $r) }}" @if ($r->format === 'PDF') target="_blank" rel="noopener" @endif><x-icon name="download" :size="13" /> Unduh</a></td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:36px;color:var(--muted)">Belum ada laporan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($semua)<x-pager :paginator="$riwayat" />@endif
</section>
@endsection

@push('modals')
<x-modal id="modal-laporan" judul="Buat Laporan" lead="Pilih jenis, periode, dan format laporan yang ingin diunduh." ukuran="narrow">
    <form method="GET" action="{{ route('laporan.unduh') }}">
        <div class="form-grid">
            <div class="f full"><label>Jenis laporan</label><select name="jenis" required>@foreach ($jenis as $k => $j)<option value="{{ $k }}">{{ $j[0] }}</option>@endforeach</select></div>
            <div class="f"><label>Periode</label><select name="periode">@foreach (\App\Support\Periode::PILIHAN as $k => $l)<option value="{{ $k }}" @selected($periode->kunci === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="f"><label>Cabang</label><select name="cabang"><option value="">Semua cabang</option>@foreach ($cabangList as $c)<option value="{{ $c->id_cabang }}">{{ $c->nama_cabang }}</option>@endforeach</select></div>
            <div class="f full"><label>Format</label><div class="seg" style="height:40px;align-items:center"><label><input type="radio" name="format" value="PDF" checked> PDF (cetak)</label><label><input type="radio" name="format" value="Excel"> Excel (.csv)</label></div></div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Buat &amp; unduh</button></div>
    </form>
</x-modal>
@endpush
