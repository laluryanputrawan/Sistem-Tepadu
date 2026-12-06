<header class="app-navbar">
    <div class="flex items-center gap-3">
        <button id="sidebar-toggle" onclick="window.toggleMobileSidebar(event)" class="p-1.5 text-slate-600 hover:text-slate-900 bg-emerald-100 hover:bg-emerald-200 rounded-lg lg:hidden transition-colors" aria-label="Toggle Sidebar">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <div>
            <h2 class="font-bold text-slate-800 text-sm sm:text-base leading-tight"><?= htmlspecialchars($headerTitle ?? 'Beranda') ?></h2>
            <p class="text-xs text-slate-500 font-medium hidden sm:block"><?= htmlspecialchars($headerSubtitle ?? 'Sistem Pengolahan Data Warga & File Excel Desa Gegerung') ?></p>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <a href="upload_excel.php" class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span class="hidden sm:inline">Unggah File Baru</span>
        </a>
    </div>
</header>
