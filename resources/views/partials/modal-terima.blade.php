{{-- Penerimaan Stok (Figma: produk & cabang terisi otomatis dari baris) — PRD proses 2.0 --}}
@php $owner = auth()->user()->isOwner(); @endphp
<x-modal id="modal-terima" judul="Penerimaan Stok" lead="Produk dan cabang terisi otomatis saat dibuka dari baris." ukuran="narrow">
    <form method="POST" action="{{ route('stok.terima') }}" enctype="multipart/form-data">
        @csrf <input type="hidden" name="_modal" value="modal-terima">
        <div class="form-grid">
            <div class="f @error('id_produk') invalid @enderror"><label>Produk</label>
                <select name="id_produk" required><option value="">Pilih produk</option>@foreach ($semuaProduk as $p)<option value="{{ $p->id_produk }}" @selected(old('id_produk') == $p->id_produk)>{{ $p->nama_produk }}</option>@endforeach</select>
                @error('id_produk')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f @error('id_cabang') invalid @enderror"><label>Cabang tujuan</label>
                <select name="id_cabang" required @if (! $owner) style="pointer-events:none" @endif>@foreach ($cabangForm as $c)<option value="{{ $c->id_cabang }}" @selected(old('id_cabang') == $c->id_cabang)>{{ $c->nama_cabang }}</option>@endforeach</select>
                @error('id_cabang')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f"><label>Ukuran</label><select name="ukuran" required>@foreach ($ukuranList as $u)<option @selected(old('ukuran') === $u)>{{ $u }}</option>@endforeach</select></div>
            <div class="f @error('jumlah') invalid @enderror"><label>Jumlah stok masuk</label><input type="number" min="1" name="jumlah" value="{{ old('jumlah') }}" required>@error('jumlah')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f"><label>Tanggal penerimaan</label><input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required></div>
            <div class="f"><label>Sumber stok</label>
                <div class="seg" style="height:40px;align-items:center">
                    <label><input type="radio" name="sumber" value="supplier" @checked(old('sumber', 'supplier') === 'supplier')> Supplier</label>
                    <label><input type="radio" name="sumber" value="pusat" @checked(old('sumber') === 'pusat')> Transfer pusat</label>
                </div></div>
            <div class="f @error('id_supplier') invalid @enderror" data-supplier-only><label>Supplier</label>
                <select name="id_supplier">@foreach ($suppliers as $s)<option value="{{ $s->id_supplier }}" @selected(old('id_supplier') == $s->id_supplier)>{{ $s->nama_supplier }}</option>@endforeach</select>
                @error('id_supplier')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f" data-supplier-only><label>Total bayar (Rp)</label><input type="number" min="0" step="500" name="total_bayar" value="{{ old('total_bayar') }}" placeholder="Kosongkan = harga beli × jumlah"></div>
            <div class="f full @error('bukti_transfer') invalid @enderror" data-supplier-only><label>Bukti transfer full payment</label><input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf"><div class="help">.jpg, .png, atau .pdf — maksimal 2 MB. Tanpa bukti, catatan kas berstatus Menunggu verifikasi.</div>@error('bukti_transfer')<div class="err">{{ $message }}</div>@enderror</div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Simpan</button></div>
    </form>
</x-modal>
