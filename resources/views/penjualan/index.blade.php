@extends('layouts.app')
@section('judul', 'Penjualan')

@section('konten')
@php $F = \App\Support\Fmt::class; @endphp
<div class="page-head">
    <div>
        <h1 class="title">Penjualan</h1>
        <p class="subtitle">Pantau transaksi dan performa penjualan di semua cabang.</p>
    </div>
    <x-filter :periode="$periode" :cabang-list="$cabangList" :id-cabang="$idCabang">
        <button type="button" class="btn-primary" data-open="modal-penjualan"><x-icon name="plus" :size="16" /> Catat Penjualan</button>
    </x-filter>
</div>

<div class="grid-3">
    <div class="card stat"><div class="label">Total penjualan</div><div class="value num">{{ $F::angka($ringkas['barang']) }} barang</div><div class="hint">{{ $periode->label }} · {{ $idCabang ? 'Satu cabang' : 'Semua cabang' }}</div><span class="ico tone-blue"><x-icon name="receipt" :size="18" /></span></div>
    <div class="card stat"><div class="label">Total omzet</div><div class="value num">{{ $F::ringkas($ringkas['omzet']) }}</div><div class="hint">@if ($tumbuh !== null){{ $F::perubahan($tumbuh) }} dari {{ $periode->labelSebelumnya }}@else{{ $periode->label }}@endif</div><span class="ico tone-green"><x-icon name="wallet" :size="18" /></span></div>
    <div class="card stat"><div class="label">Jumlah transaksi</div><div class="value num">{{ $F::angka($ringkas['transaksi']) }} transaksi</div><div class="hint">Rata-rata {{ $F::ringkas($ringkas['transaksi'] ? $ringkas['omzet'] / $ringkas['transaksi'] : 0) }} per transaksi</div><span class="ico tone-amber"><x-icon name="file" :size="18" /></span></div>
</div>

<div class="grid-main">
    <section class="card pad">
        <div class="card-head"><div><div class="card-title">Tren omzet</div><div class="card-sub">Omzet bulanan dalam juta rupiah (6 bulan)</div></div><div class="legend"><span><i style="background:var(--primary)"></i>Omzet</span></div></div>
        {!! \App\Support\Chart::garis($deret['label'], $deret['omzet'], 'Tren omzet 6 bulan', false, 4) !!}
    </section>
    <section class="card pad">
        <div class="card-head"><div><div class="card-title">Penjualan per cabang</div><div class="card-sub">Total {{ $F::angka($totalPerCabang) }} barang</div></div></div>
        @php $maks = max((int) $perCabang->max('qty'), 1); @endphp
        @foreach ($perCabang as $c)
            <div class="bar-row"><div class="bar-top"><span>{{ $c->nama_cabang }}</span><span class="num">{{ $F::angka($c->qty) }} barang</span></div><div class="bar"><i style="width: {{ round($c->qty / $maks * 82) }}%"></i></div></div>
        @endforeach
        @if ($perCabang->isNotEmpty() && $totalPerCabang > 0)
            <div class="note"><x-icon name="trending-up" :size="14" /> {{ $perCabang->first()->nama_cabang }} menyumbang {{ $F::persen($perCabang->first()->qty / $totalPerCabang * 100) }} dari total penjualan {{ strtolower($periode->label) }}.</div>
        @endif
    </section>
</div>

<section class="card">
    <div class="card-head pad" style="margin-bottom:0;padding-bottom:16px">
        <div><div class="card-title">{{ $semua ? 'Riwayat transaksi' : 'Transaksi terbaru' }}</div><div class="card-sub">{{ $semua ? $periode->label.' · '.$periode->rentangTeks() : 'Hari ini, '.$F::tanggalPanjang(now()) }}</div></div>
        @if (! $semua)<a class="link-more" href="{{ route('penjualan.index', array_merge(request()->query(), ['semua' => 1])) }}">Lihat semua <x-icon name="arrow-right" :size="12" /></a>
        @else<a class="link-more" href="{{ route('penjualan.index', request()->except(['semua', 'page'])) }}"><x-icon name="chevron-left" :size="12" /> Kembali</a>@endif
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">No. Transaksi</th><th scope="col">Produk</th><th scope="col">Cabang</th><th scope="col">Kanal</th><th scope="col">Jumlah</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Waktu</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            @forelse ($transaksi as $t)
                @php $d = $t->detail->first(); $p = $d?->stok->produk; $qty = $t->detail->sum('qty'); @endphp
                <tr>
                    <td class="strong num">{{ $t->no_transaksi }}</td>
                    <td><div class="cell-prod">@if ($p)<x-thumb :nama="$p->nama_produk" :foto="$p->foto" /><div><div class="nm">{{ $p->nama_produk }}@if ($t->detail->count() > 1) <span style="color:var(--muted);font-weight:500">+{{ $t->detail->count() - 1 }} lainnya</span>@endif</div><div class="sku">{{ $p->kode_produk }} · {{ $d->stok->ukuran }}</div></div>@endif</div></td>
                    <td>{{ $t->cabang->nama_cabang }}</td>
                    <td>{{ $t->labelKanal() }}</td>
                    <td class="num">{{ $qty }} pcs</td>
                    <td class="strong num">{{ $F::rupiah($t->total_omset) }}@if ($t->diskon_persen > 0)<div class="sku">Diskon {{ $t->diskon_persen }}%</div>@endif</td>
                    <td>
                        @if ($t->status === 'Lunas')<span class="badge green">Lunas</span>
                        @else
                            <form method="POST" action="{{ route('penjualan.lunas', $t) }}" style="display:flex;align-items:center;gap:7px" data-confirm="Tandai {{ $t->no_transaksi }} sebagai lunas? Dana marketplace sudah cair.">
                                @csrf @method('PATCH')<span class="badge amber">Menunggu</span><button class="btn" style="height:24px;padding:0 8px;font-size:9.5px" type="submit">Tandai lunas</button>
                            </form>
                        @endif
                    </td>
                    <td class="num">{{ $semua ? $F::tanggalJam($t->tgl_transaksi) : $F::jam($t->tgl_transaksi) }}</td>
                    <td>
                        @php $returModal = json_encode(['action' => route('penjualan.retur', $t)], JSON_HEX_APOS | JSON_HEX_QUOT); @endphp
                        <button type="button" class="btn" style="height:26px;padding:0 8px;font-size:10px" data-open="modal-retur" data-modal="{{ $returModal }}">Retur/Void</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;padding:36px;color:var(--muted)">Belum ada transaksi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($semua)<x-pager :paginator="$transaksi" />@endif
</section>
@endsection

@push('modals')
<x-modal id="modal-penjualan" judul="Catat Penjualan" lead="Pilih produk dan jumlah. Total dihitung dari harga satuan." ukuran="narrow">
    <form method="POST" action="{{ route('penjualan.store') }}" id="form-penjualan">
        @csrf <input type="hidden" name="_modal" value="modal-penjualan"><input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        @php $user = auth()->user(); @endphp
        <div class="form-grid">
            <div class="f @error('id_produk') invalid @enderror"><label for="p-produk">Produk</label>
                <select id="p-produk" name="id_produk" required><option value="">Pilih produk</option>@foreach ($katalog as $k)<option value="{{ $k['id'] }}" @selected(old('id_produk') == $k['id'])>{{ $k['nama'] }}</option>@endforeach</select>@error('id_produk')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f"><label for="p-ukuran">Ukuran</label><select id="p-ukuran" name="ukuran" required data-lama="{{ old('ukuran') }}"><option value="">—</option></select></div>
            <div class="f @error('jumlah') invalid @enderror"><label for="p-jumlah">Jumlah</label><input id="p-jumlah" type="number" min="1" name="jumlah" value="{{ old('jumlah', 1) }}" required><div class="help" id="info-stok"></div>@error('jumlah')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f"><label for="p-cabang">Cabang</label>
                <select id="p-cabang" name="id_cabang" required @if (! $user->isOwner()) style="pointer-events:none" @endif>@foreach ($cabangList as $c)<option value="{{ $c->id_cabang }}" @selected(old('id_cabang', $idCabang) == $c->id_cabang)>{{ $c->nama_cabang }}</option>@endforeach</select></div>
            <div class="f"><label for="p-kanal">Kanal penjualan</label><select id="p-kanal" name="kanal_penjualan" required>@foreach ($kanal as $k => $l)<option value="{{ $k }}" @selected(old('kanal_penjualan') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="f"><label for="p-pelanggan">Pelanggan (opsional)</label><select id="p-pelanggan" name="id_pelanggan"><option value="">Pelanggan umum</option>@foreach ($pelangganList as $pel)<option value="{{ $pel->id_pelanggan }}" @selected(old('id_pelanggan') == $pel->id_pelanggan)>{{ $pel->nama_pelanggan }} ({{ $pel->tipe_pembeli }})</option>@endforeach</select></div>
            <div class="f @error('kode_promo') invalid @enderror"><label for="p-promo">Kode promo (opsional)</label><input id="p-promo" name="kode_promo" value="{{ old('kode_promo') }}" placeholder="Mis. KIDS10">@error('kode_promo')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f @error('diskon_persen') invalid @enderror"><label for="p-diskon">Diskon khusus (%)</label><input id="p-diskon" type="number" min="0" max="100" step="0.5" name="diskon_persen" value="{{ old('diskon_persen') }}" placeholder="0">@error('diskon_persen')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f @error('pin_otorisasi') invalid @enderror"><label for="p-pin">PIN otorisasi (jika diskon khusus)</label><input id="p-pin" type="password" name="pin_otorisasi" placeholder="PIN Supervisor/Owner">@error('pin_otorisasi')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f"><label for="harga-satuan">Harga per barang</label><input id="harga-satuan" readonly tabindex="-1"><div class="help">Harga dikunci dari master produk.</div></div>
            <div class="f"><label for="total-harga">Total</label><input id="total-harga" readonly tabindex="-1"></div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Simpan</button></div>
    </form>
</x-modal>

<x-modal id="modal-retur" judul="Ajukan Retur / Void" lead="Transaksi tidak dapat dihapus langsung. Pengajuan akan diverifikasi Supervisor/Owner." ukuran="narrow">
    <form method="POST" action="#">
        @csrf <input type="hidden" name="_modal" value="modal-retur">
        <div class="form-grid">
            <div class="f"><label for="r-jenis">Jenis</label><select id="r-jenis" name="jenis" required><option value="Retur">Retur (Tukar/Kembali)</option><option value="Void">Void (Pembatalan)</option></select></div>
            <div class="f"><label for="r-alasan">Alasan</label><input id="r-alasan" name="alasan" required placeholder="Mis. Salah input ukuran"></div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Kirim Pengajuan</button></div>
    </form>
</x-modal>
@endpush

@push('scripts')
<script>window.BELS_KATALOG = @json($katalog);</script>
@endpush
