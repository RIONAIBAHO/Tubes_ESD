@extends('layouts.app')
@section('judul', 'Persetujuan & Audit')

@section('konten')
@php
    $F = \App\Support\Fmt::class;
    $user = auth()->user();
    $owner = $user->isOwner();
@endphp
<div class="page-head">
    <div>
        <h1 class="title">Persetujuan & Audit Trail</h1>
        <p class="subtitle">Pusat verifikasi Stock Opname, Mutasi Antar Cabang, Retur/Void Penjualan, dan Log Audit.</p>
    </div>
</div>

<div class="grid-main">
    <section class="card">
        <div class="card-head pad" style="margin-bottom:0;padding-bottom:14px">
            <div><div class="card-title">Stock Opname (Selisih Stok)</div><div class="card-sub">Supervisor mengajukan, Owner menyetujui penyesuaian</div></div>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th scope="col">Produk</th><th scope="col">Cabang</th><th scope="col">Sistem / Fisik</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                @forelse ($opname as $o)
                    <tr>
                        <td><div class="strong">{{ $o->stok->produk->nama_produk ?? '-' }} ({{ $o->stok->ukuran ?? '-' }})</div><div class="sku">{{ $o->alasan }}</div></td>
                        <td>{{ $o->stok->cabang->nama_cabang ?? '-' }}</td>
                        <td class="num">{{ $o->stok_sistem }} → {{ $o->stok_fisik }} ({{ $o->selisih >= 0 ? '+'.$o->selisih : $o->selisih }})</td>
                        <td><span class="badge {{ $o->status_approval === 'Disetujui' ? 'green' : ($o->status_approval === 'Ditolak' ? 'red' : 'amber') }}">{{ $o->status_approval }}</span></td>
                        <td>
                            @if ($owner && $o->status_approval === 'Menunggu')
                                <div style="display:flex;gap:6px">
                                    <form method="POST" action="{{ route('audit.opname.proses', $o) }}">@csrf @method('PATCH')<input type="hidden" name="setuju" value="1"><button type="submit" class="btn" style="height:26px;padding:0 8px;font-size:10px">Setujui</button></form>
                                    <form method="POST" action="{{ route('audit.opname.proses', $o) }}">@csrf @method('PATCH')<input type="hidden" name="setuju" value="0"><button type="submit" class="btn" style="height:26px;padding:0 8px;font-size:10px;color:#dc2626">Tolak</button></form>
                                </div>
                            @else
                                <span style="color:var(--muted);font-size:12px">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:28px;color:var(--muted)">Belum ada pengajuan stock opname.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head pad" style="margin-bottom:0;padding-bottom:14px">
            <div><div class="card-title">Mutasi Stok Antar Cabang</div><div class="card-sub">Surat jalan digital & konfirmasi penerimaan</div></div>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th scope="col">Surat Jalan</th><th scope="col">Produk</th><th scope="col">Rute</th><th scope="col">Qty</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                @forelse ($mutasi as $m)
                    <tr>
                        <td class="strong num">{{ $m->no_surat_jalan }}</td>
                        <td>{{ $m->produk->nama_produk ?? '-' }} ({{ $m->ukuran }})</td>
                        <td>{{ $m->cabangAsal->nama_cabang ?? '-' }} → {{ $m->cabangTujuan->nama_cabang ?? '-' }}</td>
                        <td class="num">{{ $m->qty }} pcs</td>
                        <td><span class="badge {{ $m->status === 'Diterima' ? 'green' : 'amber' }}">{{ $m->status }}</span></td>
                        <td>
                            @if ($m->status === 'Dikirim' && ($owner || $user->id_cabang === $m->id_cabang_tujuan))
                                <form method="POST" action="{{ route('audit.mutasi.terima', $m) }}">@csrf @method('PATCH')<button type="submit" class="btn" style="height:26px;padding:0 8px;font-size:10px">Konfirmasi Terima</button></form>
                            @else
                                <span style="color:var(--muted);font-size:12px">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--muted)">Belum ada mutasi antar cabang.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="card" style="margin-top:18px">
    <div class="card-head pad" style="margin-bottom:0;padding-bottom:14px">
        <div><div class="card-title">Permintaan Retur & Void Penjualan</div><div class="card-sub">Stok dikembalikan otomatis setelah persetujuan Supervisor atau Owner</div></div>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">No. Transaksi</th><th scope="col">Cabang</th><th scope="col">Pemohon</th><th scope="col">Jenis & Alasan</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            @forelse ($retur as $r)
                <tr>
                    <td class="strong num">{{ $r->penjualan->no_transaksi ?? '-' }}</td>
                    <td>{{ $r->penjualan->cabang->nama_cabang ?? '-' }}</td>
                    <td>{{ $r->pemohon->nama_lengkap ?? '-' }}</td>
                    <td><strong>{{ $r->jenis }}</strong> · {{ $r->alasan }}</td>
                    <td><span class="badge {{ $r->status_approval === 'Disetujui' ? 'green' : ($r->status_approval === 'Ditolak' ? 'red' : 'amber') }}">{{ $r->status_approval }}</span></td>
                    <td>
                        @if ($r->status_approval === 'Menunggu')
                            <div style="display:flex;gap:6px">
                                <form method="POST" action="{{ route('audit.retur.proses', $r) }}">@csrf @method('PATCH')<input type="hidden" name="setuju" value="1"><button type="submit" class="btn" style="height:26px;padding:0 8px;font-size:10px">Setujui</button></form>
                                <form method="POST" action="{{ route('audit.retur.proses', $r) }}">@csrf @method('PATCH')<input type="hidden" name="setuju" value="0"><button type="submit" class="btn" style="height:26px;padding:0 8px;font-size:10px;color:#dc2626">Tolak</button></form>
                            </div>
                        @else
                            <span style="color:var(--muted);font-size:12px">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--muted)">Belum ada permintaan retur atau void.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

@if ($owner)
<section class="card" style="margin-top:18px">
    <div class="card-head pad" style="margin-bottom:0;padding-bottom:14px">
        <div><div class="card-title">Audit Trail Sistem (20 Aktivitas Terakhir)</div><div class="card-sub">Catatan persetujuan, penyesuaian stok, retur/void, dan pengesahan payroll</div></div>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">Waktu</th><th scope="col">Pengguna</th><th scope="col">Aksi</th><th scope="col">Entitas</th><th scope="col">IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="num">{{ $F::tanggalJam($l->created_at) }}</td>
                    <td class="strong">{{ $l->user->nama_lengkap ?? 'Sistem' }}</td>
                    <td><span class="badge blue">{{ $l->aksi }}</span></td>
                    <td>{{ $l->entitas }} #{{ $l->id_entitas }}</td>
                    <td class="num">{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:28px;color:var(--muted)">Belum ada catatan audit.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
