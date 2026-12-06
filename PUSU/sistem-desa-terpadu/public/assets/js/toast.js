/**
 * toast.js - Top-Center Slide-Down/Up Toast & Submit Pop-up Engine with Level Colors
 */

window.AppToast = {
  container: null,

  initContainer() {
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.id = 'app-toast-container';
      this.container.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-[9999] flex flex-col items-center gap-3 max-w-md w-[92vw] sm:w-full pointer-events-none';
      document.body.appendChild(this.container);
    }
  },

  /**
   * Show Top-Center Toast (Slide Down from top, auto slide up after 6s, or close with ✕)
   * Types / Levels:
   * 1: 'red' / 'danger' (NIK Ganda Error / Blocked)
   * 2: 'yellow' / 'warning' (Nama Sama Warning)
   * 3: 'green' / 'success' (No KK Info / Success)
   */
  show(message, type = 'green', duration = 6000) {
    this.initContainer();

    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto flex items-start justify-between gap-3 p-4 rounded-2xl shadow-2xl border text-xs font-bold leading-relaxed w-full transform -translate-y-12 opacity-0 transition-all duration-500 ease-out';

    let iconSvg = '';
    let bgStyle = '';

    if (type === 'red' || type === 'danger') {
      // LEVEL 1: RED (NIK Ganda Error)
      bgStyle = 'bg-rose-600 text-white border-rose-700 shadow-rose-900/30';
      iconSvg = `<svg class="w-5 h-5 text-white shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
    } else if (type === 'yellow' || type === 'warning') {
      // LEVEL 2: YELLOW/AMBER (Nama Sama Warning)
      bgStyle = 'bg-amber-500 text-white border-amber-600 shadow-amber-900/30';
      iconSvg = `<svg class="w-5 h-5 text-white shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>`;
    } else {
      // LEVEL 3: GREEN (No KK Info / Success)
      bgStyle = 'bg-emerald-600 text-white border-emerald-700 shadow-emerald-900/30';
      iconSvg = `<svg class="w-5 h-5 text-white shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
    }

    toast.className += ` ${bgStyle}`;
    toast.innerHTML = `
      <div class="flex items-start gap-2.5 flex-1">
        ${iconSvg}
        <div class="flex-1 leading-relaxed">${message}</div>
      </div>
      <button type="button" class="close-toast-btn text-white/80 hover:text-white text-base font-black p-0.5 rounded hover:bg-white/20 transition-colors shrink-0 leading-none" title="Tutup Notifikasi">
        ✕
      </button>
    `;

    this.container.appendChild(toast);

    // Slide down animation
    requestAnimationFrame(() => {
      setTimeout(() => {
        toast.classList.remove('-translate-y-12', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
      }, 20);
    });

    const removeToast = () => {
      toast.classList.remove('translate-y-0', 'opacity-100');
      toast.classList.add('-translate-y-12', 'opacity-0'); // Slide up animation
      setTimeout(() => toast.remove(), 450);
    };

    toast.querySelector('.close-toast-btn').addEventListener('click', removeToast);

    // Auto dismiss after 6 seconds (or custom duration)
    if (duration > 0) {
      setTimeout(removeToast, duration);
    }
  },

  /**
   * Show Pop-up Modal Card on Submit Result
   */
  popup(title, message, type = 'green') {
    let backdrop = document.createElement('div');
    backdrop.className = 'fixed inset-0 z-[10000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 transition-all duration-300 opacity-0';

    let cardBg = 'bg-white border-slate-200';
    let headerBg = 'bg-emerald-600 text-white';
    let iconSvg = `<svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;

    if (type === 'red' || type === 'danger') {
      headerBg = 'bg-rose-600 text-white';
      iconSvg = `<svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
    } else if (type === 'yellow' || type === 'warning') {
      headerBg = 'bg-amber-500 text-white';
      iconSvg = `<svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>`;
    }

    backdrop.innerHTML = `
      <div class="bg-white rounded-2xl shadow-2xl border ${cardBg} max-w-md w-full overflow-hidden transform -translate-y-8 opacity-0 transition-all duration-400 ease-out">
        <div class="p-4 ${headerBg} flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            ${iconSvg}
            <h3 class="text-sm font-extrabold tracking-tight">${title}</h3>
          </div>
          <button type="button" onclick="this.closest('.fixed').remove()" class="text-white/80 hover:text-white text-base font-black p-1 rounded hover:bg-white/20 transition-colors shrink-0">
            ✕
          </button>
        </div>
        <div class="p-5 text-xs font-semibold leading-relaxed text-slate-800 space-y-4">
          <div>${message}</div>
          <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="this.closest('.fixed').remove()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-lg shadow-sm transition-all">
              OK, Mengerti
            </button>
          </div>
        </div>
      </div>
    `;

    document.body.appendChild(backdrop);

    requestAnimationFrame(() => {
      setTimeout(() => {
        backdrop.classList.remove('opacity-0');
        const card = backdrop.querySelector('.bg-white');
        card.classList.remove('-translate-y-8', 'opacity-0');
      }, 20);
    });
  }
};
