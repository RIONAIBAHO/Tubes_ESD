@extends('layouts.app')
@section('judul', 'Manajemen Stok')

@section('konten')
@php $owner = auth()->user()->isOwner(); @endphp
<div class="page-head">
    <div>
        <h1 class="title">Manajemen Stok</h1>
        <p class="subtitle">Pantau ketersediaan produk dan distribusi stok di seluruh cabang.</p>
    </div>
    <div class="controls">
        @if ($owner)
            <button type="button" class="btn-primary" data-open="modal-tambah"><x-icon name="plus" :size="16" /> Tambah Produk</button>
        @endif
        @if ($owner || auth()->user()->isSupervisor())
            <button type="button" class="btn btn-lg" data-open="modal-mutasi"><x-icon name="truck" :size="15" /> Mutasi Cabang</button>
            <button type="button" class="btn btn-lg" data-open="modal-opname"><x-icon name="shield" :size="15" /> Stock Opname</button>
        @endif
        <button type="button" class="btn btn-lg" data-open="modal-terima"><x-icon name="download" :size="15" /> Penerimaan Stok</button>
    </div>
</div>

<div class="grid-3">
    <div class="card stat"><div class="label">Total produk</div><div class="value">{{ $totalProduk }} produk</div><div class="hint">{{ $totalKategori }} kategori aktif</div><span class="ico tone-blue"><x-icon name="package" :size="18" /></span></div>
    <div class="card stat"><div class="label">Total stok tersedia</div><div class="value num">{{ \App\Support\Fmt::angka($totalStok) }} barang</div><div class="hint">{{ $owner ? 'Dari pusat dan 3 cabang' : 'Di cabang Anda' }}</div><span class="ico tone-green"><x-icon name="store" :size="18" /></span></div>
    <div class="card stat"><div class="label">Produk menipis</div><div class="value">{{ $jumlahMenipis }} produk</div><div class="hint">Perlu ditinjau hari ini</div><span class="ico tone-amber"><x-icon name="alert" :size="18" /></span></div>
</div>

<section class="card">
    <form method="GET" class="tbl-tools" data-auto>
        <label class="search"><span class="sr-only">Cari produk</span><x-icon name="search" :size="15" /><input type="search" name="q" value="{{ $q }}" placeholder="Cari nama produk..."></label>
        <div class="controls">
            <label class="select sm"><select name="kategori" aria-label="Kategori"><option value="">Semua kategori</option>@foreach ($kategoriList as $k)<option value="{{ $k->id_kategori }}" @selected($idKategori === $k->id_kategori)>{{ $k->nama_kategori }}</option>@endforeach</select><x-icon name="chevron-down" :size="13" class="chev" /></label>
            @if ($owner)
                <label class="select sm"><select name="cabang" aria-label="Cabang"><option value="">Semua cabang</option>@foreach ($cabangList as $c)<option value="{{ $c->id_cabang }}" @selected((int) $idCabang === $c->id_cabang)>{{ $c->nama_cabang }}</option>@endforeach</select><x-icon name="chevron-down" :size="13" class="chev" /></label>
            @endif
            <label class="select sm"><select name="status" aria-label="Status"><option value="">Semua status</option>@foreach (['Aman', 'Normal', 'Menipis', 'Habis'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>@endforeach</select><x-icon name="chevron-down" :size="13" class="chev" /></label>
        </div>
    </form>

    <div class="table-wrap">
        <table class="tbl">
            <thead><tr>
                <th scope="col">Produk</th><th scope="col">Kategori</th><th scope="col">Ukuran</th>
                @if ($owner)<th scope="col">Stok Pusat</th>@endif
                <th scope="col">Stok Cabang</th><th scope="col">Status</th><th scope="col">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse ($paginator as $r)
                @php
                    $p = $r->produk;
                    $tone = ['Aman' => 'green', 'Normal' => 'blue', 'Menipis' => 'red', 'Habis' => 'red'][$r->status];
                    $detailModal = json_encode($r->detail, JSON_HEX_APOS | JSON_HEX_QUOT);
                @endphp
                <tr>
                    <td><div class="cell-prod"><x-thumb :nama="$p->nama_produk" :foto="$p->foto" /><div><div class="nm">{{ $p->nama_produk }}</div><div class="sku">{{ $p->kode_produk }}</div></div></div></td>
                    <td>{{ $p->kategori->nama_kategori }}</td>
                    <td>{{ $r->rentang }}</td>
                    @if ($owner)<td class="num">{{ $r->stok_pusat }}</td>@endif
                    <td class="num">{{ $r->stok_cabang }}</td>
                    <td><span class="badge {{ $tone }}">{{ $r->status }}</span></td>
                    <td>
                        <div class="row-actions">
                            <button type="button" aria-label="Lihat detail {{ $p->nama_produk }}" data-detail="{{ $detailModal }}"><x-icon name="eye" :size="15" /></button>
                            @if ($owner)
                                @php
                                    $ubahModal = json_encode([
                                        'action' => route('stok.update', $p),
                                        'fill' => [
                                            'nama_produk' => $p->nama_produk,
                                            'kode_produk' => $p->kode_produk,
                                            'id_kategori' => $p->id_kategori,
                                            'warna' => $p->warna,
                                            'harga_beli' => (float) $p->harga_beli,
                                            'harga_jual' => (float) $p->harga_jual,
                                            'batas_minimum' => $p->batas_minimum,
                                        ],
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT);
                                    $terimaModal = json_encode([
                                        'fill' => ['id_produk' => $p->id_produk],
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT);
                                @endphp
                                <button type="button" aria-label="Ubah {{ $p->nama_produk }}" data-open="modal-ubah" data-modal="{{ $ubahModal }}"><x-icon name="pencil" :size="15" /></button>
                                <button type="button" aria-label="Aksi lainnya" data-menu><x-icon name="more" :size="15" /></button>
                                <div class="menu" hidden>
                                    <button type="button" data-open="modal-terima" data-modal="{{ $terimaModal }}"><x-icon name="download" :size="14" /> Terima stok</button>
                                    <form method="POST" action="{{ route('stok.destroy', $p) }}" data-confirm="Hapus produk {{ $p->nama_produk }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="danger"><x-icon name="trash" :size="14" /> Hapus produk</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:36px;color:var(--muted)">Tidak ada produk yang cocok dengan filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pager :paginator="$paginator" />
</section>
@endsection

@push('modals')
@if ($owner)
<x-modal id="modal-tambah" judul="Tambah Produk" lead="Lengkapi semua bidang. Bila SKU sudah ada, stok ditambahkan sebagai varian ukuran/cabang baru.">
    <form method="POST" action="{{ route('stok.store') }}">
        @csrf <input type="hidden" name="_modal" value="modal-tambah">
        <div class="sim-row"><span>Data simulasi · semua bidang wajib diisi</span><button type="button" class="btn btn-tint btn-lg" data-sample>Isi data contoh</button></div>
        <div class="form-grid">
            @foreach ([['nama_produk', 'Nama produk', 'Mis. Kaos Dino Adventure'], ['kode_produk', 'SKU', 'Mis. BL-KAO-031']] as [$n, $l, $ph])
                <div class="f @error($n) invalid @enderror"><label for="t-{{ $n }}">{{ $l }}</label><input id="t-{{ $n }}" name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $ph }}" required>@error($n)<div class="err">{{ $message }}</div>@enderror</div>
            @endforeach
            <div class="f @error('id_kategori') invalid @enderror"><label for="t-kat">Kategori</label>
                <select id="t-kat" name="id_kategori" data-baru required><option value="">Pilih kategori</option>@foreach ($kategoriList as $k)<option value="{{ $k->id_kategori }}" @selected(old('id_kategori') == $k->id_kategori)>{{ $k->nama_kategori }}</option>@endforeach<option value="__baru">＋ Kategori baru…</option></select>
                @error('id_kategori')<div class="err">{{ $message }}</div>@enderror
                <div data-kategori-baru hidden style="margin-top:8px"><input name="kategori_baru" value="{{ old('kategori_baru') }}" placeholder="Nama kategori baru">@error('kategori_baru')<div class="err">{{ $message }}</div>@enderror</div>
            </div>
            <div class="f"><label for="t-ukuran">Ukuran</label><select id="t-ukuran" name="ukuran" required><option value="">Pilih ukuran</option>@foreach ($ukuranList as $u)<option @selected(old('ukuran') === $u)>{{ $u }}</option>@endforeach</select></div>
            <div class="f"><label for="t-warna">Warna</label><input id="t-warna" name="warna" value="{{ old('warna') }}" placeholder="Mis. Abu-abu"></div>
            <div class="f"><label for="t-cabang">Cabang</label><select id="t-cabang" name="id_cabang" required><option value="">Pilih cabang</option>@foreach ($cabangSemua as $c)<option value="{{ $c->id_cabang }}" @selected(old('id_cabang') == $c->id_cabang)>{{ $c->nama_cabang }}</option>@endforeach</select></div>
            <div class="f @error('harga_beli') invalid @enderror"><label for="t-beli">Harga beli (Rp)</label><input id="t-beli" type="number" min="0" step="500" name="harga_beli" value="{{ old('harga_beli') }}" required>@error('harga_beli')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f @error('harga_jual') invalid @enderror"><label for="t-jual">Harga jual (Rp)</label><input id="t-jual" type="number" min="0" step="500" name="harga_jual" value="{{ old('harga_jual') }}" required>@error('harga_jual')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f @error('stok_awal') invalid @enderror"><label for="t-stok">Stok awal (pcs)</label><input id="t-stok" type="number" min="0" name="stok_awal" value="{{ old('stok_awal') }}" required>@error('stok_awal')<div class="err">{{ $message }}</div>@enderror</div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Simpan</button></div>
    </form>
</x-modal>

<x-modal id="modal-ubah" judul="Ubah Produk" lead="Perbarui data master produk. Stok diubah lewat penerimaan stok atau penjualan.">
    <form method="POST" action="#">
        @csrf @method('PUT') <input type="hidden" name="_modal" value="modal-ubah">
        <div class="form-grid">
            <div class="f"><label>Nama produk</label><input name="nama_produk" required></div>
            <div class="f"><label>SKU</label><input name="kode_produk" required></div>
            <div class="f"><label>Kategori</label><select name="id_kategori" required>@foreach ($kategoriList as $k)<option value="{{ $k->id_kategori }}">{{ $k->nama_kategori }}</option>@endforeach</select></div>
            <div class="f"><label>Warna</label><input name="warna"></div>
            <div class="f"><label>Harga beli (Rp)</label><input type="number" min="0" step="500" name="harga_beli" required></div>
            <div class="f"><label>Harga jual (Rp)</label><input type="number" min="0" step="500" name="harga_jual" required></div>
            <div class="f"><label>Batas minimum stok (pcs)</label><input type="number" min="0" name="batas_minimum" required><div class="help">Stok ≤ batas ini ditandai menipis.</div></div>
        </div>
        @if ($errors->any() && old('_modal') === 'modal-ubah')<div class="err" style="color:var(--red);font-size:11px;margin-top:10px">{{ $errors->first() }}</div>@endif
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Simpan</button></div>
    </form>
</x-modal>
@endif

<x-modal id="modal-detail" judul="Detail Produk" lead="Informasi produk dan stok per cabang saat ini.">
    <div class="form-grid">
        @foreach ([['nama', 'Nama produk'], ['sku', 'SKU'], ['kategori', 'Kategori'], ['ukuran', 'Ukuran'], ['warna', 'Warna'], ['cabang', 'Cabang'], ['harga_beli', 'Harga beli'], ['harga_jual', 'Harga jual'], ['batas', 'Batas minimum'], ['total', 'Total stok']] as [$k, $l])
            <div class="f"><label>{{ $l }}</label><div style="height:40px;display:flex;align-items:center;padding:0 12px;background:var(--field);border:1px solid var(--line);border-radius:9px;font-size:12.5px;color:var(--soft)" data-d="{{ $k }}">—</div></div>
        @endforeach
    </div>
    <table class="mini-matrix"><thead><tr><th>Cabang</th><th>Stok per ukuran</th><th>Total</th></tr></thead><tbody data-d="matriks"></tbody></table>
    <div class="modal-actions"><button type="button" class="btn-save" data-close>Tutup</button></div>
</x-modal>

@include('partials.modal-terima', ['cabangForm' => $owner ? $cabangSemua : $cabangList, 'suppliers' => $suppliers, 'semuaProduk' => $semuaProduk, 'ukuranList' => $ukuranList])

@if ($owner || auth()->user()->isSupervisor())
<x-modal id="modal-mutasi" judul="Mutasi Stok Antar Cabang" lead="Pembuatan surat jalan digital. Stok tujuan bertambah setelah cabang tujuan mengonfirmasi penerimaan." ukuran="narrow">
    <form method="POST" action="{{ route('audit.mutasi.store') }}">
        @csrf <input type="hidden" name="_modal" value="modal-mutasi">
        <div class="form-grid">
            <div class="f"><label for="m-prod">Produk</label><select id="m-prod" name="id_produk" required>@foreach ($semuaProduk as $sp)<option value="{{ $sp->id_produk }}">{{ $sp->nama_produk }} ({{ $sp->kode_produk }})</option>@endforeach</select></div>
            <div class="f"><label for="m-uk">Ukuran</label><select id="m-uk" name="ukuran" required>@foreach ($ukuranList as $u)<option>{{ $u }}</option>@endforeach</select></div>
            <div class="f"><label for="m-asal">Cabang asal</label><select id="m-asal" name="id_cabang_asal" required @if (! $owner) style="pointer-events:none" @endif>@foreach ($cabangList as $c)<option value="{{ $c->id_cabang }}" @selected(auth()->user()->id_cabang === $c->id_cabang)>{{ $c->nama_cabang }}</option>@endforeach</select></div>
            <div class="f"><label for="m-tujuan">Cabang tujuan</label><select id="m-tujuan" name="id_cabang_tujuan" required>@foreach ($cabangList as $c)<option value="{{ $c->id_cabang }}">{{ $c->nama_cabang }}</option>@endforeach</select></div>
            <div class="f"><label for="m-qty">Jumlah (pcs)</label><input id="m-qty" type="number" min="1" name="qty" value="1" required></div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Buat Surat Jalan</button></div>
    </form>
</x-modal>

<x-modal id="modal-opname" judul="Ajukan Stock Opname" lead="Penyesuaian stok fisik akan berlaku setelah disetujui oleh Owner." ukuran="narrow">
    <form method="POST" action="{{ route('audit.opname.store') }}">
        @csrf <input type="hidden" name="_modal" value="modal-opname">
        <div class="form-grid">
            <div class="f"><label for="o-stok">Item stok (Produk · Cabang · Ukuran)</label><select id="o-stok" name="id_stok" required>@foreach ($stokOpnameList as $so)<option value="{{ $so->id_stok }}">{{ $so->produk->nama_produk }} · {{ $so->cabang->nama_cabang }} ({{ $so->ukuran }}: {{ $so->jumlah_stok }} pcs)</option>@endforeach</select></div>
            <div class="f"><label for="o-fisik">Stok fisik aktual (pcs)</label><input id="o-fisik" type="number" min="0" name="stok_fisik" required></div>
            <div class="f"><label for="o-alasan">Alasan selisih</label><input id="o-alasan" name="alasan" required placeholder="Mis. Hasil hitung ulang rak"></div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Ajukan Opname</button></div>
    </form>
</x-modal>
@endif
@endpush
