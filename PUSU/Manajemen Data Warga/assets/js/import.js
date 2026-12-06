/**
 * import.js - Dataset sync actions
 */

document.addEventListener('DOMContentLoaded', function () {
  const syncForms = document.querySelectorAll('form[action="upload_excel_json"]');
  syncForms.forEach(form => {
    form.addEventListener('submit', function (e) {
      if (!confirm('Apakah Anda yakin ingin mensinkronkan SELURUH data JSON ini ke Database secara massal?')) {
        e.preventDefault();
      }
    });
  });
});
