<?php
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<aside class="app-sidebar bg-emerald-50 border-r border-emerald-200 text-emerald-950">
    <div class="sidebar-header bg-emerald-100/80 border-b border-emerald-200">
        <div class="sidebar-logo bg-emerald-600 text-white shadow-sm">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m0 0h4m-4 0V11m0 0h4m-4 0v4m4-4h2"></path>
            </svg>
        </div>
        <div>
            <span class="font-extrabold text-emerald-950 text-base block leading-none">Data Warga</span>
            <span class="text-[11px] text-emerald-700 font-bold tracking-wide">Desa Gegerung</span>
        </div>
    </div>

    <nav class="sidebar-menu">
        <div class="menu-label text-emerald-800 font-extrabold">Menu Utama</div>
        
        <a href="index.php" class="nav-link <?= $currentFile === 'index.php' ? 'active bg-emerald-600 text-white font-bold shadow-md' : 'text-emerald-900 hover:bg-emerald-100 hover:text-emerald-950' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            Beranda
        </a>

        <a href="upload_excel.php" class="nav-link <?= $currentFile === 'upload_excel.php' ? 'active bg-emerald-600 text-white font-bold shadow-md' : 'text-emerald-900 hover:bg-emerald-100 hover:text-emerald-950' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
            Unggah File Excel
        </a>

        <div class="menu-label text-emerald-800 font-extrabold mt-3">Kelola Data</div>

        <a href="list.php" class="nav-link <?= $currentFile === 'list.php' ? 'active bg-emerald-600 text-white font-bold shadow-md' : 'text-emerald-900 hover:bg-emerald-100 hover:text-emerald-950' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            Data Penduduk
        </a>

        <a href="export.php" download onclick="if(window.AppUtils) AppUtils.hideLoading();" class="nav-link <?= $currentFile === 'export.php' ? 'active bg-emerald-600 text-white font-bold shadow-md' : 'text-emerald-900 hover:bg-emerald-100 hover:text-emerald-950' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Unduh Data Excel
        </a>
    </nav>
</aside>
