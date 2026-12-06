/**
 * dashboard.js - Client side search & dashboard events
 */

document.addEventListener('DOMContentLoaded', function () {
  const searchInput = document.getElementById('search-input');
  const rows = document.querySelectorAll('.dataset-row');

  if (searchInput && rows.length > 0) {
    searchInput.addEventListener('keyup', AppUtils.debounce(function () {
      const query = this.value.toLowerCase().trim();

      rows.forEach(row => {
        const nameEl = row.querySelector('.dataset-name');
        if (nameEl) {
          const name = nameEl.textContent.toLowerCase();
          row.style.display = name.includes(query) ? '' : 'none';
        }
      });
    }, 200));
  }
});
