<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Sistem Desa Terpadu') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('dw_styles')

    <style>
        html, body { height: 100%; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            background: var(--bg);
            color: #1e293b;
        }

        /* ── SIDEBAR ── */
        #sidebar {
            position: fixed; top: 0; left: 0; bottom: 0;
            width: var(--sidebar-w);
            background: var(--green-dark);
            display: flex; flex-direction: column;
            z-index: 40;
            transition: transform .25s ease;
        }
        #sidebar .brand {
            display: flex; align-items: center; gap: 10px;
            padding: 20px 20px 16px;
            border-bottom: 1px solid rgba(255,255,255,.1);
        }
        #sidebar .brand-icon {
            width: 38px; height: 38px; background: var(--yellow);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        #sidebar .brand-name { color: #fff; font-weight: 800; font-size: .85rem; line-height: 1.3; }
        #sidebar .brand-sub { color: rgba(255,255,255,.55); font-size: .68rem; }

        #sidebar nav { flex: 1; overflow-y: auto; padding: 12px 0; }
        #sidebar nav::-webkit-scrollbar { width: 0; }

        .nav-group-label {
            padding: 10px 20px 4px;
            font-size: .65rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .08em;
            color: rgba(255,255,255,.38);
        }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 20px;
            color: rgba(255,255,255,.74);
            text-decoration: none;
            font-size: .82rem; font-weight: 500;
            transition: all .15s;
            border-left: 3px solid transparent;
            cursor: pointer;
        }
        .nav-item:hover { color: #fff; background: rgba(255,255,255,.08); }
        .nav-item.active {
            color: #fff; background: rgba(255,255,255,.12);
            border-left-color: var(--yellow);
            font-weight: 600;
        }
        .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }
        .nav-item .badge {
            margin-left: auto; background: var(--yellow);
            color: #713f12; font-size: .6rem; font-weight: 800;
            padding: 1px 6px; border-radius: 999px;
        }

        .nav-sep { border: none; border-top: 1px solid rgba(255,255,255,.08); margin: 6px 0; }

        #sidebar .user-card {
            padding: 12px 16px;
            border-top: 1px solid rgba(255,255,255,.1);
            display: flex; align-items: center; gap: 10px;
        }
        #sidebar .user-avatar {
            width: 34px; height: 34px; background: var(--yellow);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: .85rem; font-weight: 800; color: var(--green-dark); flex-shrink: 0;
        }
        #sidebar .user-name { color: #fff; font-size: .78rem; font-weight: 600; }
        #sidebar .user-role { color: rgba(255,255,255,.48); font-size: .68rem; }
        #sidebar .logout-btn {
            margin-left: auto; color: rgba(255,255,255,.5);
            background: none; border: none; cursor: pointer; padding: 5px;
            border-radius: 6px; transition: color .15s, background .15s;
        }
        #sidebar .logout-btn:hover { color: #fca5a5; background: rgba(239,68,68,.15); }

        /* ── TOPBAR ── */
        #topbar {
            position: fixed; top: 0; left: var(--sidebar-w); right: 0;
            height: 60px; background: #fff;
            border-bottom: 1px solid #e5e7eb;
            display: flex; align-items: center;
            padding: 0 28px;
            z-index: 30;
            box-shadow: 0 1px 3px rgba(0,0,0,.05);
        }
        #topbar .page-title {
            font-size: .95rem; font-weight: 700; color: #111827;
            display: flex; align-items: center; gap: 8px;
        }
        #topbar .spacer { flex: 1; }
        #topbar .tb-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 12px; border-radius: 8px;
            background: var(--green-light);
            font-size: .72rem; font-weight: 700; color: var(--green-mid);
        }
        #topbar .tb-badge .dot { width: 7px; height: 7px; background: var(--green-mid); border-radius: 50%; }

        /* ── MAIN CONTENT ── */
        #main {
            margin-left: var(--sidebar-w);
            padding-top: 60px;
            min-height: 100vh;
        }
        .page-body { padding: 26px 28px; max-width: 1440px; }

        #mob-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 35; }
        @media (max-width: 767px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
            #mob-overlay.show { display: block; }
            #topbar { left: 0; padding: 0 16px; }
            #main { margin-left: 0; }
            .page-body { padding: 18px 16px; }
        }
    </style>
</head>
<body>

<aside id="sidebar">
    <div class="brand">
        <div class="brand-icon">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="#15803d"><path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01.25-3.762zM9.3 16.573A9.026 9.026 0 007 14.935v-3.957l1.818.78a3 3 0 002.364 0l5.508-2.361a11.026 11.026 0 01.25 3.762 1 1 0 01-.89.89 8.968 8.968 0 00-5.35 2.524 1 1 0 01-1.4 0z"/></svg>
        </div>
        <div>
            <div class="brand-name">{{ in_array(Auth::user()->role, ['admin', 'staf_desa'], true) ? 'Sistem Desa Terpadu' : 'Desa Karombo' }}</div>
            <div class="brand-sub">{{ match(Auth::user()->role) { 'admin' => 'Admin Layanan Surat', 'staf_desa' => 'Staf Desa · Warga & Surat', 'kepala_desa' => 'Panel Kepala Desa', default => 'Layanan Surat Digital' } }}</div>
        </div>
    </div>

    <nav>
        @if(Auth::user()->role === 'admin')
        <a href="{{ route('admin.dashboard') }}"
           class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard Admin
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Data Warga (Lihat Saja)</div>

        <a href="{{ route('admin.warga.dashboard') }}"
           class="nav-item {{ request()->routeIs('admin.warga.dashboard') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            Beranda Data Warga
        </a>

        <a href="{{ route('admin.warga.list') }}"
           class="nav-item {{ request()->routeIs('admin.warga.list') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Data Penduduk
        </a>

        <a href="{{ route('admin.warga.export') }}" download
           class="nav-item" onclick="if(window.AppUtils) AppUtils.hideLoading();">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Unduh Data Excel
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Manajemen Surat (Karombo)</div>

        <a href="{{ route('admin.pengajuan_surat.index') }}"
           class="nav-item {{ request()->routeIs('admin.pengajuan_surat.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Pengajuan Surat
            @php
                $pendingAdmin = \App\Models\PengajuanSurat::where('status', 'Menunggu')->count();
            @endphp
            @if($pendingAdmin > 0)
                <span class="badge">{{ $pendingAdmin }}</span>
            @endif
        </a>

        <a href="{{ route('admin.template_surat.index') }}"
           class="nav-item {{ request()->routeIs('admin.template_surat.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            Template Surat
        </a>

        <a href="{{ route('admin.jenis_surat.index') }}"
           class="nav-item {{ request()->routeIs('admin.jenis_surat.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5l4.586 4.586A2 2 0 0117 8.914V19a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
            Jenis Surat
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Pengaturan</div>

        <a href="{{ route('admin.kop_surat.edit') }}"
           class="nav-item {{ request()->routeIs('admin.kop_surat.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
            Kop Surat
        </a>

        <a href="{{ route('admin.tanda_tangan.edit') }}"
           class="nav-item {{ request()->routeIs('admin.tanda_tangan.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
            Tanda Tangan &amp; QR
        </a>

        <a href="{{ route('admin.portal_setting.edit') }}"
           class="nav-item {{ request()->routeIs('admin.portal_setting.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Konfigurasi Portal
        </a>

        <a href="{{ route('admin.users.index') }}"
           class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Kelola Pengguna
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Laporan</div>

        <a href="{{ route('admin.laporan.index') }}"
           class="nav-item {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Laporan Surat
        </a>
        @elseif(Auth::user()->role === 'kepala_desa')
        <a href="{{ route('kades.dashboard') }}"
           class="nav-item {{ request()->routeIs('kades.dashboard') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard Kades
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Layanan &amp; Persetujuan</div>

        <a href="{{ route('kades.persetujuan.index') }}"
           class="nav-item {{ request()->routeIs('kades.persetujuan.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Persetujuan Surat
            @php
                $pendingKades = \App\Models\PengajuanSurat::where('status', 'Menunggu Kades')->count();
            @endphp
            @if($pendingKades > 0)
                <span class="badge">{{ $pendingKades }}</span>
            @endif
        </a>

        <a href="{{ route('kades.template_surat.index') }}"
           class="nav-item {{ request()->routeIs('kades.template_surat.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            Template Surat
        </a>

        <a href="{{ route('kades.laporan.index') }}"
           class="nav-item {{ request()->routeIs('kades.laporan.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Laporan Surat
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Data Kependudukan</div>

        <a href="{{ route('kades.warga.list') }}"
           class="nav-item {{ request()->routeIs('kades.warga.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Data Penduduk
        </a>
        @elseif(Auth::user()->role === 'staf_desa')
        <a href="{{ route('staf.dashboard') }}"
           class="nav-item {{ request()->routeIs('staf.dashboard') || request()->routeIs('staf.warga.dashboard') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard Staf Desa
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Manajemen Data Warga</div>

        <a href="{{ route('staf.warga.list') }}"
           class="nav-item {{ request()->routeIs('staf.warga.list') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Data Penduduk
        </a>

        <a href="{{ route('staf.warga.upload') }}"
           class="nav-item {{ request()->routeIs('staf.warga.upload') || request()->routeIs('staf.warga.dataset') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Unggah File Excel
        </a>

        <a href="{{ route('staf.warga.export') }}" download
           class="nav-item" onclick="if(window.AppUtils) AppUtils.hideLoading();">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Unduh Data Excel
        </a>

        <div class="nav-sep"></div>

        <div class="nav-group-label">Master Surat</div>

        <a href="{{ route('staf.template_surat.index') }}"
           class="nav-item {{ request()->routeIs('staf.template_surat.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            Template Surat
        </a>

        <a href="{{ route('staf.jenis_surat.index') }}"
           class="nav-item {{ request()->routeIs('staf.jenis_surat.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5l4.586 4.586A2 2 0 0117 8.914V19a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
            Jenis Surat
        </a>
        @else
        <a href="{{ route('dashboard') }}"
           class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Beranda
        </a>
        <div class="nav-sep"></div>
        <a href="{{ route('pengajuan.index') }}"
           class="nav-item {{ request()->routeIs('pengajuan.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Pengajuan Surat Saya
        </a>
        @endif
    </nav>

    <div class="user-card">
        <div class="user-avatar">{{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}</div>
        <div style="overflow:hidden">
            <div class="user-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ Auth::user()->name ?? 'Administrator' }}</div>
            <div class="user-role">{{ match(Auth::user()->role) { 'admin' => 'Administrator', 'staf_desa' => 'Staf Desa', 'kepala_desa' => 'Kepala Desa', default => 'Masyarakat' } }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-btn" title="Keluar">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </button>
        </form>
    </div>
</aside>

<div id="topbar">
    <button id="mob-toggle" class="btn btn-outline btn-sm mr-3" style="display:none"
            onclick="document.getElementById('sidebar').classList.toggle('open'); document.getElementById('mob-overlay').classList.toggle('show')">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>

    <div class="page-title">
        @isset($header){{ $header }}@endisset
    </div>
    <div class="spacer"></div>

    <div class="tb-badge">
        <span class="dot"></span>
        Sistem Aktif
    </div>
</div>

<div id="mob-overlay" onclick="document.getElementById('sidebar').classList.remove('open'); this.classList.remove('show')"></div>

<div id="main">
    <div class="page-body">
        {{ $slot }}
    </div>
</div>

@stack('dw_scripts')

<script>
if (window.innerWidth < 768) {
    document.getElementById('mob-toggle').style.display = 'flex';
}
window.addEventListener('resize', function() {
    const btn = document.getElementById('mob-toggle');
    if (window.innerWidth < 768) {
        btn.style.display = 'flex';
    } else {
        btn.style.display = 'none';
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('mob-overlay').classList.remove('show');
    }
});
</script>

</body>
</html>
