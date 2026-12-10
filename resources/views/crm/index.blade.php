@extends('layouts.app')
@section('judul', 'Pelanggan (CRM)')

@section('konten')
@php
    $F = \App\Support\Fmt::class;
    $owner = auth()->user()->isOwner();
@endphp
<div class="page-head">
    <div>
        <h1 class="title">Pelanggan (CRM)</h1>
        <p class="subtitle">Kelola data pelanggan ritel & reseller, retensi, serta smart restock broadcast.</p>
    </div>
    <div class="controls">
        @if ($owner)
            <a href="{{ route('crm.export') }}" class="btn btn-lg"><x-icon name="download" :size="15" /> Ekspor CSV</a>
        @endif
        <button type="button" class="btn-primary" data-open="modal-pelanggan"><x-icon name="plus" :size="16" /> Tambah Pelanggan</button>
    </div>
</div>

@if (session('wa_url'))
    <div class="card pad" style="margin-bottom:18px;border-left:4px solid var(--primary);display:flex;align-items:center;justify-content:space-between;gap:12px">
        <div>
            <div style="font-weight:600;font-size:13.5px">Tautan WhatsApp Broadcast Siap</div>
            <div style="font-size:12px;color:var(--muted)">Klik tombol di samping untuk membuka WhatsApp dengan rekomendasi ukuran anak terbaru.</div>
        </div>
        <a href="{{ session('wa_url') }}" target="_blank" rel="noopener" class="btn-primary">Buka WhatsApp</a>
    </div>
@endif

<div class="grid-3">
    <div class="card stat"><div class="label">Total pelanggan</div><div class="value num">{{ $F::angka($kpi['total_pelanggan']) }} orang</div><div class="hint">Terdaftar lintas kanal</div><span class="ico tone-blue"><x-icon name="users" :size="18" /></span></div>
    <div class="card stat"><div class="label">Retention rate (60 hari)</div><div class="value num">{{ $kpi['retention_rate_60d'] }}%</div><div class="hint">Pelanggan melakukan repeat order</div><span class="ico tone-green"><x-icon name="trending-up" :size="18" /></span></div>
    <div class="card stat"><div class="label">CLV tertinggi</div><div class="value num">{{ $kpi['clv_teratas']->first() ? $F::ringkas($kpi['clv_teratas']->first()->clv) : 'Rp 0' }}</div><div class="hint">{{ $kpi['clv_teratas']->first()->nama_pelanggan ?? 'Belum ada transaksi' }}</div><span class="ico tone-amber"><x-icon name="star" :size="18" /></span></div>
</div>

<section class="card">
    <form method="GET" class="tbl-tools" data-auto>
        <label class="search"><span class="sr-only">Cari pelanggan</span><x-icon name="search" :size="15" /><input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau nomor WA..."></label>
        <div class="controls">
            <label class="select sm"><select name="tipe" aria-label="Tipe pembeli"><option value="">Semua tipe</option><option value="Ritel" @selected($tipe === 'Ritel')>Ritel</option><option value="Reseller" @selected($tipe === 'Reseller')>Reseller</option></select><x-icon name="chevron-down" :size="13" class="chev" /></label>
            <label class="select sm"><select name="kanal" aria-label="Kanal asal"><option value="">Semua kanal</option>@foreach ($kanalList as $k)<option value="{{ $k }}" @selected($kanal === $k)>{{ $k }}</option>@endforeach</select><x-icon name="chevron-down" :size="13" class="chev" /></label>
        </div>
    </form>

    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">Nama Pelanggan</th><th scope="col">No. WhatsApp</th><th scope="col">Tipe</th><th scope="col">Kanal Asal</th><th scope="col">Poin</th><th scope="col">Broadcast Terakhir</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            @forelse ($pelanggan as $p)
                <tr>
                    <td><div class="strong">{{ $p->nama_pelanggan }}</div>@if ($p->username_marketplace)<div class="sku">{{ $p->username_marketplace }}</div>@endif</td>
                    <td class="num">{{ $p->no_wa }}</td>
                    <td><span class="badge {{ $p->tipe_pembeli === 'Reseller' ? 'blue' : 'green' }}">{{ $p->tipe_pembeli }}</span></td>
                    <td>{{ $p->kanal_asal }}</td>
                    <td class="strong num">{{ $F::angka($p->total_poin) }}</td>
                    <td class="num">{{ $p->last_broadcast_at ? $F::tanggalJam($p->last_broadcast_at) : 'Belum pernah' }}</td>
                    <td>
                        <form method="POST" action="{{ route('crm.broadcast', $p) }}">
                            @csrf
                            <button type="submit" class="btn" style="height:28px;padding:0 10px;font-size:11px">Kirim Restock WA</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:36px;color:var(--muted)">Belum ada data pelanggan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pager :paginator="$pelanggan" />
</section>
@endsection

@push('modals')
<x-modal id="modal-pelanggan" judul="Tambah Pelanggan Baru" lead="Nomor WhatsApp otomatis dinormalisasi ke format +62 untuk mencegah duplikasi." ukuran="narrow">
    <form method="POST" action="{{ route('crm.store') }}">
        @csrf <input type="hidden" name="_modal" value="modal-pelanggan">
        <div class="form-grid">
            <div class="f @error('nama_pelanggan') invalid @enderror"><label for="c-nama">Nama pelanggan</label><input id="c-nama" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" required>@error('nama_pelanggan')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f @error('no_wa') invalid @enderror"><label for="c-wa">No. WhatsApp</label><input id="c-wa" name="no_wa" value="{{ old('no_wa') }}" placeholder="0812..." required>@error('no_wa')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="f"><label for="c-tipe">Tipe pembeli</label><select id="c-tipe" name="tipe_pembeli" required><option value="Ritel" @selected(old('tipe_pembeli') === 'Ritel')>Ritel</option><option value="Reseller" @selected(old('tipe_pembeli') === 'Reseller')>Reseller</option></select></div>
            <div class="f"><label for="c-kanal">Kanal asal</label><select id="c-kanal" name="kanal_asal" required>@foreach ($kanalList as $k)<option value="{{ $k }}" @selected(old('kanal_asal') === $k)>{{ $k }}</option>@endforeach</select></div>
            <div class="f @error('username_marketplace') invalid @enderror"><label for="c-user">Username marketplace (opsional)</label><input id="c-user" name="username_marketplace" value="{{ old('username_marketplace') }}">@error('username_marketplace')<div class="err">{{ $message }}</div>@enderror</div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Simpan</button></div>
    </form>
</x-modal>
@endpush
