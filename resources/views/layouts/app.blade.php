<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul') · Bels Fashion Distro Kids</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @yield('body-attr')>
@php
    $user = auth()->user();
    $menu = [
        ['beranda', 'Beranda', 'home', 'beranda', ['Owner', 'Supervisor_Cabang', 'Admin_Cabang']],
        ['stok.index', 'Manajemen Stok', 'package', 'stok.*', ['Owner', 'Supervisor_Cabang', 'Admin_Cabang']],
        ['penjualan.index', 'Penjualan', 'receipt', 'penjualan.*', ['Owner', 'Supervisor_Cabang', 'Admin_Cabang']],
        ['crm.index', 'Pelanggan (CRM)', 'users', 'crm.*', ['Owner', 'Supervisor_Cabang', 'Admin_Cabang']],
        ['hrm.index', 'SDM & Presensi', 'user-check', 'hrm.*', ['Owner', 'Supervisor_Cabang', 'Admin_Cabang']],
        ['keuangan.index', 'Keuangan', 'wallet', 'keuangan.*', ['Owner']],
        ['peringatan.index', 'Peringatan Stok', 'alert', 'peringatan.*', ['Owner', 'Supervisor_Cabang', 'Admin_Cabang']],
        ['analisis.index', 'Analisis Terlaris', 'trending-up', 'analisis.*', ['Owner']],
        ['audit.index', 'Persetujuan & Audit', 'shield', 'audit.*', ['Owner', 'Supervisor_Cabang']],
        ['laporan.index', 'Laporan', 'file', 'laporan.*', ['Owner']],
    ];
@endphp
<div class="app">
    <aside class="sidebar">
        <a href="{{ route('beranda') }}" class="brand">
            <span class="brand-mark">B</span>
            <span><span class="brand-name" style="display:block">Bels Fashion</span><span class="brand-sub" style="display:block">Distro Kids</span></span>
        </a>
        <nav class="nav" aria-label="Menu utama">
            @foreach ($menu as [$rute, $label, $ikon, $pola, $peranDiizinkan])
                @continue(! in_array($user->role, $peranDiizinkan, true))
                <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'active' : '' }}" @if (request()->routeIs($pola)) aria-current="page" @endif>
                    <x-icon :name="$ikon" :size="18" />
                    {{ $label }}
                    @if ($rute === 'peringatan.index' && $lencana['tidak_bergerak'] > 0)
                        <span class="count" title="Item tidak bergerak ≥ 90 hari">{{ $lencana['tidak_bergerak'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="profile">
            <div class="popup" id="profile-popup" hidden>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"><x-icon name="logout" :size="15" /> Keluar</button>
                </form>
            </div>
            <button class="profile-btn" type="button" data-profile aria-label="Menu akun">
                <span class="avatar">{{ $user->inisial() }}</span>
                <span style="flex:1;min-width:0">
                    <span class="profile-name" style="display:block">{{ $user->nama_lengkap }}</span>
                    <span class="profile-role" style="display:block">{{ $user->labelPeran() }}</span>
                </span>
                <x-icon name="more" :size="16" style="color: var(--soft)" />
            </button>
        </div>
    </aside>

    <div>
        <header class="topbar">
            <div class="crumb">Bels Fashion <x-icon name="chevron-right" :size="13" /> <strong>@yield('judul')</strong></div>
            <div class="top-right">
                <button type="button" class="icon-btn" data-open="modal-notifikasi" aria-label="Notifikasi">
                    <x-icon name="bell" :size="17" />
                    @if ($lencana['total'] > 0)<span class="dot"></span>@endif
                </button>
                <span class="sim"><i></i> Data simulasi</span>
            </div>
        </header>

        <main class="main">
            @yield('konten')
        </main>
    </div>
</div>

<x-modal id="modal-notifikasi" judul="Notifikasi" ukuran="tiny">
    <p style="font-size:12.5px;color:var(--body);margin:10px 0 0">
        @if ($lencana['total'] > 0)
            Peringatan stok membutuhkan perhatian: {{ $lencana['menipis_habis'] }} item menipis/habis dan {{ $lencana['tidak_bergerak'] }} item tidak bergerak ≥ 90 hari.
        @else
            Tidak ada peringatan stok saat ini.
        @endif
    </p>
    <div class="modal-actions">
        @if ($lencana['total'] > 0)
            <a href="{{ route('peringatan.index') }}" class="btn btn-lg">Lihat peringatan</a>
        @endif
        <button type="button" class="btn btn-lg btn-tint" data-close>Tutup</button>
    </div>
</x-modal>

@stack('modals')

<div class="toasts" role="status" aria-live="polite">
    @if (session('sukses'))
        <div class="toast ok"><x-icon name="check-circle" :size="18" /> {{ session('sukses') }}</div>
    @endif
    @if ($errors->any() && ! old('_modal'))
        <div class="toast bad"><x-icon name="alert" :size="18" /> {{ $errors->first() }}</div>
    @endif
</div>
<script>window.BELS_OPEN = @json(old('_modal'));</script>
@stack('scripts')
</body>
</html>
