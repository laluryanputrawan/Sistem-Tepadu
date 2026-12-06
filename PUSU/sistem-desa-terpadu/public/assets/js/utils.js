/**
 * utils.js - Utility Functions (Debounce, Formatters, Global Page Navigation & Mobile Sidebar Controller)
 */

window.AppUtils = {
  /**
   * Show Screen Loading Overlay
   */
  showLoading(message = 'Sedang Memproses Data...') {
    const loader = document.getElementById('screen-loading');
    if (loader) {
      const msgEl = loader.querySelector('.loading-text');
      if (msgEl && message) msgEl.textContent = message;
      loader.classList.add('active');
    }
  },

  /**
   * Hide Screen Loading Overlay
   */
  hideLoading() {
    const loader = document.getElementById('screen-loading');
    if (loader) {
      loader.classList.remove('active');
    }
  },

  /**
   * Debounce function for live search input
   */
  debounce(func, wait = 300) {
    let timeout;
    return function (...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => func.apply(this, args), wait);
    };
  },

  /**
   * Format bytes to readable size
   */
  formatBytes(bytes, decimals = 1) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
  },

  /**
   * Calculate age from birthdate YYYY-MM-DD
   */
  calculateAge(birthdateStr) {
    if (!birthdateStr) return '';
    const birthDate = new Date(birthdateStr);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
      age--;
    }
    return age >= 0 ? age : 0;
  }
};

/**
 * Global Fail-Safe Mobile Sidebar Toggle Function
 */
window.toggleMobileSidebar = function (event) {
  if (event) {
    if (typeof event.stopPropagation === 'function') event.stopPropagation();
  }
  const sidebar = document.querySelector('.app-sidebar');
  const backdrop = document.getElementById('sidebar-backdrop');
  if (!sidebar) return;

  const isShowing = sidebar.classList.contains('show');
  if (isShowing) {
    sidebar.classList.remove('show');
    if (backdrop) backdrop.classList.remove('active');
  } else {
    sidebar.classList.add('show');
    if (backdrop) backdrop.classList.add('active');
  }
};

// GLOBAL BROWSER NAVIGATION & FORM LOADING SPINNER CONTROLLER
document.addEventListener('DOMContentLoaded', function () {
  // 1. Ensure loading screen is hidden on initial page ready
  AppUtils.hideLoading();

  // 2. Show loading screen on Form Submission (bypassed for export/download)
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function (e) {
      const action = (form.getAttribute('action') || '').toLowerCase();
      const submitter = e.submitter ? (e.submitter.getAttribute('formaction') || '').toLowerCase() : '';
      if (action.includes('export') || submitter.includes('export')) {
        AppUtils.hideLoading();
        return; // Bypass loading screen on export form submission
      }
      AppUtils.showLoading('Memproses Data...');
    });
  });

  // 3. Show loading screen on internal Link Navigation (Anchor <a> clicks)
  document.addEventListener('click', function (e) {
    const anchor = e.target.closest('a');
    if (!anchor) return;

    const href = (anchor.getAttribute('href') || '').toLowerCase();
    const target = anchor.getAttribute('target');

    // Skip empty links, fragments (#), javascript: pseudo-protocol, new tab links, or EXPORT/DOWNLOAD links
    if (
      !href ||
      href === '#' ||
      href.startsWith('#') ||
      href.startsWith('javascript:') ||
      target === '_blank' ||
      e.ctrlKey ||
      e.metaKey ||
      href.includes('export') ||
      anchor.hasAttribute('download')
    ) {
      AppUtils.hideLoading(); // Force hide loading screen instantly if clicked
      return; // Direct download without showing full-screen loading overlay
    }

    AppUtils.showLoading('Memuat Halaman...');
  });

  // 4. Hide loading screen on BFCache restore or Window Focus
  window.addEventListener('pageshow', function () {
    AppUtils.hideLoading();
  });
  window.addEventListener('focus', function () {
    AppUtils.hideLoading();
  });
});
