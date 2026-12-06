@push('dw_scripts')
    <div id="screen-loading" onclick="if(event.target === this) AppUtils.hideLoading();">
        <div class="relative bg-white border-2 border-green-700 rounded-2xl shadow-2xl p-6 w-[310px] max-w-[90vw] flex flex-col items-center text-center gap-4">
            <button type="button" onclick="AppUtils.hideLoading()" class="absolute top-3 right-3 text-slate-500 hover:text-slate-900 p-1.5 rounded-full text-xs font-bold leading-none" title="Tutup Loading">✕</button>
            <div class="relative w-14 h-14 flex items-center justify-center mt-1">
                <div class="loading-spinner-ring"></div>
            </div>
            <div class="space-y-1">
                <h4 class="text-sm font-bold text-slate-900">
                    <span class="loading-text">Sedang Memproses Data</span>
                </h4>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Mohon tunggu sebentar, sistem sedang memproses permintaan Anda...
                </p>
            </div>
            <button type="button" onclick="AppUtils.hideLoading()" class="btn btn-primary w-full justify-center text-xs">
                Batal / Tutup Loading
            </button>
        </div>
    </div>

    <script>
        window.DATA_WARGA_LIVE_CHECK_URL = @json($liveCheckUrl ?? url()->current());
    </script>
    <script src="{{ asset('assets/js/utils.js') }}"></script>
    <script src="{{ asset('assets/js/api.js') }}"></script>
    <script src="{{ asset('assets/js/toast.js') }}"></script>
    <script src="{{ asset('assets/js/modal.js') }}"></script>
    <script src="{{ asset('assets/js/upload.js') }}"></script>
    <script src="{{ asset('assets/js/import.js') }}"></script>
    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
    <script src="{{ asset('assets/js/datatable.js') }}"></script>
    <script src="{{ asset('assets/js/preview.js') }}"></script>
    <script src="{{ asset('assets/js/anti-duplicate-live.js') }}"></script>
    <script src="{{ asset('assets/js/date-helper.js') }}"></script>
@endpush
