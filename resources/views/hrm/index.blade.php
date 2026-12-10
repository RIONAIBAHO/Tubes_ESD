@extends('layouts.app')
@section('judul', 'SDM & Presensi (HRM)')

@section('konten')
@php
    $F = \App\Support\Fmt::class;
    $user = auth()->user();
@endphp
<div class="page-head">
    <div>
        <h1 class="title">SDM & Presensi (HRM)</h1>
        <p class="subtitle">Presensi harian berbasis waktu server, pengajuan cuti/lembur berjenjang, dan payroll.</p>
    </div>
    <div class="controls">
        @if ($user->id_cabang)
            @if (! $presensiHariIni)
                <form method="POST" action="{{ route('hrm.checkin') }}">@csrf<button type="submit" class="btn-primary"><x-icon name="user-check" :size="16" /> Check-In Hari Ini</button></form>
            @elseif (! $presensiHariIni->jam_pulang)
                <form method="POST" action="{{ route('hrm.checkout') }}">@csrf<button type="submit" class="btn-primary"><x-icon name="clock" :size="16" /> Check-Out</button></form>
            @else
                <span class="badge green">Presensi hari ini selesai ({{ $presensiHariIni->jam_masuk }} – {{ $presensiHariIni->jam_pulang }})</span>
            @endif
        @endif
        <button type="button" class="btn btn-lg" data-open="modal-cuti"><x-icon name="plus" :size="15" /> Ajukan Cuti/Lembur</button>
    </div>
</div>

<div class="grid-main">
    <section class="card">
        <div class="card-head pad" style="margin-bottom:0;padding-bottom:14px">
            <div><div class="card-title">Riwayat Presensi</div><div class="card-sub">Waktu server & validasi jaringan cabang</div></div>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th scope="col">Karyawan</th><th scope="col">Cabang</th><th scope="col">Tanggal</th><th scope="col">Masuk</th><th scope="col">Pulang</th><th scope="col">Status</th></tr></thead>
                <tbody>
                @forelse ($riwayatPresensi as $r)
                    <tr>
                        <td class="strong">{{ $r->user->nama_lengkap ?? '-' }}</td>
                        <td>{{ $r->cabang->nama_cabang ?? '-' }}</td>
                        <td class="num">{{ $F::tanggal($r->tanggal) }}</td>
                        <td class="num">{{ $r->jam_masuk ?? '—' }}</td>
                        <td class="num">{{ $r->jam_pulang ?? '—' }}</td>
                        <td><span class="badge {{ $r->status_hadir === 'Hadir' ? 'green' : 'amber' }}">{{ $r->status_hadir }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--muted)">Belum ada data presensi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head pad" style="margin-bottom:0;padding-bottom:14px">
            <div><div class="card-title">Pengajuan Cuti & Lembur</div><div class="card-sub">Verifikasi Supervisor Cabang → Persetujuan Owner</div></div>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th scope="col">Karyawan</th><th scope="col">Jenis</th><th scope="col">Mulai</th><th scope="col">Durasi</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                @forelse ($pengajuan as $p)
                    @php
                        $tone = ['Menunggu' => 'amber', 'Diverifikasi_Supervisor' => 'blue', 'Disetujui' => 'green', 'Ditolak' => 'red'][$p->status_approval] ?? 'amber';
                        $bisaProses = ($user->isSupervisor() && $p->status_approval === 'Menunggu')
                            || ($user->isOwner() && in_array($p->status_approval, ['Menunggu', 'Diverifikasi_Supervisor'], true));
                    @endphp
                    <tr>
                        <td><div class="strong">{{ $p->karyawan->nama_lengkap ?? '-' }}</div><div class="sku">{{ $p->alasan }}</div></td>
                        <td>{{ $p->jenis }}</td>
                        <td class="num">{{ $F::tanggal($p->tgl_mulai) }}</td>
                        <td class="num">{{ $p->durasi }} {{ $p->jenis === 'Cuti' ? 'hari' : 'jam' }}</td>
                        <td><span class="badge {{ $tone }}">{{ str_replace('_', ' ', $p->status_approval) }}</span></td>
                        <td>
                            @if ($bisaProses)
                                <div style="display:flex;gap:6px">
                                    <form method="POST" action="{{ route('hrm.cuti.proses', $p) }}">@csrf @method('PATCH')<input type="hidden" name="setuju" value="1"><button type="submit" class="btn" style="height:26px;padding:0 8px;font-size:10px">Setujui</button></form>
                                    <form method="POST" action="{{ route('hrm.cuti.proses', $p) }}">@csrf @method('PATCH')<input type="hidden" name="setuju" value="0"><button type="submit" class="btn" style="height:26px;padding:0 8px;font-size:10px;color:#dc2626">Tolak</button></form>
                                </div>
                            @else
                                <span style="color:var(--muted);font-size:12px">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--muted)">Belum ada pengajuan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@if ($user->isOwner())
<section class="card" style="margin-top:18px">
    <div class="card-head pad" style="margin-bottom:0;padding-bottom:14px">
        <div><div class="card-title">Rekapitulasi Penggajian (Payroll) · {{ $periodeBulan }}</div><div class="card-sub">Gaji pokok + tunjangan lembur disetujui + komisi penjualan 1%</div></div>
        <form method="POST" action="{{ route('hrm.payroll.hitung') }}" style="display:flex;gap:8px;align-items:center">
            @csrf
            <input type="month" name="periode_bulan" value="{{ $periodeBulan }}" style="height:34px;border:1px solid var(--line);border-radius:8px;padding:0 10px;font-size:12.5px">
            <button type="submit" class="btn-primary">Hitung Payroll</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">Karyawan</th><th scope="col">Cabang</th><th scope="col">Gaji Pokok</th><th scope="col">Lembur</th><th scope="col">Komisi (1%)</th><th scope="col">Total Gaji</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            @forelse ($payroll as $pay)
                <tr>
                    <td class="strong">{{ $pay->karyawan->nama_lengkap ?? '-' }}</td>
                    <td>{{ $pay->karyawan->cabang->nama_cabang ?? '-' }}</td>
                    <td class="num">{{ $F::rupiah($pay->gaji_pokok) }}</td>
                    <td class="num">{{ $F::rupiah($pay->tunjangan_lembur) }}</td>
                    <td class="num">{{ $F::rupiah($pay->komisi_penjualan) }}</td>
                    <td class="strong num">{{ $F::rupiah($pay->total_gaji) }}</td>
                    <td><span class="badge {{ $pay->status === 'Disetujui' ? 'green' : 'amber' }}">{{ $pay->status }}</span></td>
                    <td>
                        @if ($pay->status !== 'Disetujui')
                            <form method="POST" action="{{ route('hrm.payroll.setujui', $pay) }}" data-confirm="Setujui payroll {{ $pay->karyawan->nama_lengkap }} dan catat ke keuangan?">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn" style="height:26px;padding:0 10px;font-size:11px">Setujui & Catat Kas</button>
                            </form>
                        @else
                            <span style="color:var(--muted);font-size:12px">Tercatat di Kas</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--muted)">Klik "Hitung Payroll" untuk membuat rekap bulan {{ $periodeBulan }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection

@push('modals')
<x-modal id="modal-cuti" judul="Pengajuan Cuti / Lembur" lead="Pengajuan akan diverifikasi oleh Supervisor Cabang dan disetujui oleh Owner." ukuran="narrow">
    <form method="POST" action="{{ route('hrm.cuti.store') }}">
        @csrf <input type="hidden" name="_modal" value="modal-cuti">
        <div class="form-grid">
            <div class="f"><label for="h-jenis">Jenis pengajuan</label><select id="h-jenis" name="jenis" required><option value="Cuti">Cuti (hari)</option><option value="Lembur">Lembur (jam)</option></select></div>
            <div class="f"><label for="h-tgl">Tanggal mulai</label><input id="h-tgl" type="date" name="tgl_mulai" value="{{ old('tgl_mulai', now()->toDateString()) }}" required></div>
            <div class="f"><label for="h-durasi">Durasi (hari / jam)</label><input id="h-durasi" type="number" min="1" name="durasi" value="{{ old('durasi', 1) }}" required></div>
            <div class="f"><label for="h-alasan">Alasan / keterangan</label><input id="h-alasan" name="alasan" value="{{ old('alasan') }}" required></div>
        </div>
        <div class="modal-actions"><button type="button" class="btn btn-lg" data-close>Batal</button><button type="submit" class="btn-save">Kirim Pengajuan</button></div>
    </form>
</x-modal>
@endpush
