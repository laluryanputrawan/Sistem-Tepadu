</div><!-- /.app-container -->

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebar-backdrop" onclick="window.toggleMobileSidebar(event)"></div>

    <!-- Screen Loading Overlay (Full Light Green & Dark Green Theme) -->
    <div id="screen-loading" onclick="if(event.target === this) AppUtils.hideLoading();">
        <div class="relative bg-emerald-50 border-2 border-emerald-600 rounded-2xl shadow-2xl p-6 w-[310px] max-w-[90vw] flex flex-col items-center text-center gap-4 transition-all fade-in">
            <!-- Close Button Top-Right (Dark Green) -->
            <button type="button" onclick="AppUtils.hideLoading()" class="absolute top-3 right-3 text-emerald-800 hover:text-emerald-950 hover:bg-emerald-200/80 p-1.5 rounded-full text-xs font-black transition-colors leading-none" title="Tutup Loading">
                ✕
            </button>

            <!-- Light Green & Dark Green Continuous Spin Ring with Center Icon -->
            <div class="relative w-14 h-14 flex items-center justify-center mt-1">
                <div class="loading-spinner-ring"></div>
                <div class="w-8 h-8 rounded-full bg-emerald-200/90 text-emerald-950 flex items-center justify-center shadow-xs absolute">
                    <svg class="w-4 h-4 text-emerald-950 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                </div>
            </div>

            <!-- Clean Light Green & Dark Green Typography -->
            <div class="space-y-1">
                <h4 class="text-sm font-black text-emerald-950 leading-snug">
                    <span class="loading-text">Sedang Memproses Data</span>
                </h4>
                <p class="text-xs text-emerald-900 font-extrabold leading-relaxed">
                    Mohon tunggu sebentar, sistem sedang memproses permintaan Anda...
                </p>
            </div>

            <!-- Light Green & Dark Green Dismiss Button -->
            <button type="button" onclick="AppUtils.hideLoading()" class="w-full py-2 px-3 bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold text-xs rounded-xl shadow-xs transition-all border border-emerald-800 mt-1">
                Batal / Tutup Loading
            </button>
        </div>
    </div>

    <!-- Core Modular JS Utilities -->
    <script src="assets/js/utils.js"></script>
    <script src="assets/js/api.js"></script>
    <script src="assets/js/toast.js"></script>
    <script src="assets/js/modal.js"></script>
    <script src="assets/js/upload.js"></script>
    <script src="assets/js/import.js"></script>
    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/datatable.js"></script>
    <script src="assets/js/preview.js"></script>
    <script src="assets/js/anti-duplicate-live.js"></script>
    <script src="assets/js/date-helper.js"></script>
    
</body>
</html>
