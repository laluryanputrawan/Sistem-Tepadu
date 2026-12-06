/**
 * preview.js - Preview table instant high-performance filter & search controller
 */

document.addEventListener('DOMContentLoaded', function () {
  const searchInput = document.getElementById('preview-search');
  const statusSelect = document.getElementById('preview-filter-status');
  const genderSelect = document.getElementById('preview-filter-gender');
  const rows = document.querySelectorAll('.preview-row');
  const recordCountEl = document.getElementById('visible-record-count');

  if (!rows.length) return;

  // Cache row search texts for instant filtering without layout thrashing
  const rowCache = Array.from(rows).map(row => ({
    element: row,
    text: row.textContent.toLowerCase(),
    status: (row.dataset.status || '').toLowerCase(),
    gender: (row.dataset.gender || '').toLowerCase()
  }));

  let animationFrameId = null;

  function filterPreviewRows() {
    if (animationFrameId) cancelAnimationFrame(animationFrameId);

    const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const status = statusSelect ? statusSelect.value.toLowerCase().trim() : '';
    const gender = genderSelect ? genderSelect.value.toLowerCase().trim() : '';

    animationFrameId = requestAnimationFrame(() => {
      let visibleCount = 0;

      for (let i = 0; i < rowCache.length; i++) {
        const item = rowCache[i];
        const matchQuery  = !query || item.text.includes(query);
        const matchStatus = !status || item.status.includes(status);
        const matchGender = !gender || item.gender === gender;

        if (matchQuery && matchStatus && matchGender) {
          item.element.style.display = '';
          visibleCount++;
        } else {
          item.element.style.display = 'none';
        }
      }

      if (recordCountEl) {
        recordCountEl.textContent = visibleCount;
      }
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', AppUtils.debounce(filterPreviewRows, 100));
  }
  if (statusSelect) {
    statusSelect.addEventListener('change', filterPreviewRows);
  }
  if (genderSelect) {
    genderSelect.addEventListener('change', filterPreviewRows);
  }
});
