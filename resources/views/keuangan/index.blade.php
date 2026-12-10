@extends('layouts.app')
@section('judul', 'Keuangan')

@section('konten')
@php $F = \App\Support\Fmt::class; @endphp
<div class="page-head">
    <div><h1 class="title">Keuangan</h1><p class="subtitle">Pantau pemasukan, pengeluaran, dan laba bersih bisnis.</p></div>
    <x-filter :periode="$periode" :cabang-list="$cabangList" :id-cabang="$idCabang">
        <button type="button" class="btn-primary" data-open="modal-keuangan"><x-icon name="plus" :size="16" /> Catat Transaksi</button>
    </x-filter>
</div>

<div class="grid-3">
    <div class="card stat"><div class="label">Total pemasukan</div><div class="value num">{{ $F::ringkas($ringkas['masuk']) }}</div><div class="hint">{{ $periode->label }} · {{ $idCabang ? 'Satu cabang' : 'Semua cabang' }}</div><span class="ico tone-green"><x-icon name="wallet" :size="18" /></span></div>
    <div class="card stat"><div class="label">Total pengeluaran</div><div class="value num">{{ $F::ringkas($ringkas['keluar']) }}</div><div class="hint">Stok, gaji, dan operasional</div><span class="ico tone-red"><x-icon name="trending-down" :size="18" /></span></div>
    <div class="card stat"><div class="label">Laba bersih</div><div class="value num">{{ $F::ringkas($ringkas['laba']) }}</div><div class="hint">Margin laba {{ $F::persen($ringkas['margin']) }}</div><span class="ico tone-blue"><x-icon name="trending-up" :size="18" /></span></div>
</div>

<div class="grid-main">
    <section class="card pad">
        <div class="card-head"><div><div class="card-title">Pemasukan vs pengeluaran</div><div class="card-sub">Dalam juta rupiah (6 bulan)</div></div>
            <div class="legend"><span><i style="background:#477eaf"></i>Pemasukan</span><span><i style="background:#d99b49"></i>Pengeluaran</span></div></div>
        {!! \App\Support\Chart::batang($deret['label'], [$deret['masuk'], $deret['keluar']], 'Pemasukan vs pengeluaran 6 bulan') !!}
    </section>
    <section class="card pad">
        <div class="card-head"><div><div class="card-title">Rincian pengeluaran</div><div class="card-sub">Total {{ $F::ringkas($ringkas['keluar']) }} · {{ strtolower($periode->label) }}</div></div></div>
        @forelse ($rincian as $pos => $nominal)
            <div class="bar-row"><div class="bar-top"><span>{{ $pos }}</span><span class="num">{{ $F::ringkas($nominal) }}</span></div><div class="bar"><i style="width: {{ round($nominal / $maksRincian * 82) }}%"></i></div></div>
        @empty
            <p class="card-sub">Belum ada pengeluaran pada periode ini.</p>
        @endforelse
    </section>
</div>

<section class="card">
    <div class="card-head pad" style="margin-bottom:0;padding-bottom:16px">
        <div><div class="card-title">{{ $semua ? 'Riwayat transaksi keuangan' : 'Transaksi keuangan terbaru' }}</div><div class="card-sub">{{ $semua ? $periode->label.' · '.$periode->rentangTeks() : '5 catatan terakhir' }}</div></div>
        @if (! $semua)<a class="link-more" href="{{ route('keuangan.index', array_merge(request()->query(), ['semua' => 1])) }}">Lihat semua <x-icon name="arrow-right" :size="12" /></a>
        @else<a class="link-more" href="{{ route('keuangan.index', request()->except(['semua', 'page'])) }}"><x-icon name="chevron-left" :size="12" /> Kembali</a>@endif
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">Tanggal</th><th scope="col">Keterangan</th><th scope="col">Jenis</th><th scope="col">Cabang</th><th scope="col">Jumlah</th><th scope="col">Status</th></tr></thead>
            <tbody>
            @forelse ($catatan as $k)
                @php $masuk = $k->jenis_arus === 'Masuk'; @endphp
                <tr>
                    <td class="num">{{ $F::tanggal($k->tgl_catat) }}</td>
                    <td class="strong">{{ $k->keterangan }}</td>
                    <td><span class="badge {{ $masuk ? 'green' : 'amber' }}">{{ $masuk ? 'Pemasukan' : 'Pengeluaran' }}</span></td>
                    <td>{{ $k->cabang->nama_cabang ?? 'Semua cabang' }}</td>
                    <td class="num {{ $masuk ? 'money-in' : 'money-out' }}">{{ $masuk ? '+' : '−' }}{{ $F::rupiah($k->nominal) }}</td>
                    <td>
                        @if ($k->status === 'Tercatat')<span class="badge blue">Tercatat</span>
                        @else
                            <form method="POST" action="{{ route('keuangan.setujui', $k) }}" style="display:flex;align-items:center;gap:7px" data-confirm="Verifikasi catatan ini? Setelah itu data dikunci.">
                                @csrf @method('PATCH')<span class="badge amber">Menunggu</span><button class="btn" style="height:24px;padding:0 8px;font-size:9.5px" type="submit">Verifikasi</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:36px;color:var(--muted)">Belum ada catatan keuangan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($semua)<x-pager :paginator="$catatan" />@endif
</section>
@endsection

@push('modals')
<x-modal id="modal-keuangan" judul="Catat Transaksi" lead="Catat modal usaha, modal kerja, atau biaya operasional." ukuran="narrow">
    <form method="POST" action="{{ route('keuangan.store') }}">
        @csrf <input type="hidden" name="_modal" value="modal-keuangan">
        <div class="form-grid">
            <div class="f"><label>Tanggal</label><input type="date" name="tgl_catat" value="{{ old('tgl_catat', now()->toDateString()) }}" required></div>
            <div class="f"><label>Jenis</label><select name="jenis_arus" required><option value="Keluar" @selected(old('jenis_arus') === 'Keluar')>Pengeluaran</option><option value="Masuk" @selected(old('jenis_arus') === 'Masuk')>Pemasukan</option></select></div>
            <div class="f"><label>Kategori kas</label><select name="kategori_kas" required>@foreach (['Operasional' => 'Operasional', 'Modal_Usaha' => 'Modal usaha', 'Modal_Kerja' => 'Modal kerja', 'Pembelian_Stok' => 'Pembelian stok', 'Penjualan' => 'Penjualan'] as $v => $l)<option value="{{ $v }}" @selected(old('kategori_kas') === $v)>{{ $l }}</option>@endforeach</select></div>
            <div class="f"><label>Pos operasional</label><select name="sub_kategori">@foreach ($posOperasional as $p)<option @selected(old('sub_kategori') === $p)>{{ $p }}</option>@endforeach</select><div class="help">Dipakai bila kategori = Operasional.</div></div>
            <div class="f"><label>Cabang</label><select name="id_cabang"><option value="">Semua cabang</option>@foreach ($cabangSemua as $c)<option value="{{ $c->id_cabang }}" @selected(old('id_cabang') == $c->id_cabang)>{{ $c->nama_cabang }}</option>@endforeach</select></div>
            <div class="f @error('nominal') invalid @enderror"><label>Jumlah (Rp)</label><input type="number" min="1" step="1" name="nominal" value="{{ old('nominal') }}" required>@error('nominal')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f full @error('keterangan') invalid @enderror"><label>Keterangan</label><input name="keterangan" value="{{ old('keterangan') }}" placeholder="Mis. Biaya listrik cabang Marelan" required>@error('keterangan')<div class="err">{{ $message }}</div>@enderror</div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Simpan</button></div>
    </form>
</x-modal>
@endpush
