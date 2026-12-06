/**
 * datatable.js - Form calculations & confirmation dialogs for Resident List page
 */

function toggleAddForm() {
  const panel = document.getElementById('addFormPanel');
  if (panel) {
    panel.classList.toggle('hidden');
    if (!panel.classList.contains('hidden')) {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }
}

function hitungUmurAdd() {
  const tglVal = document.getElementById('add_tgl_lahir')?.value;
  const inputUmur = document.getElementById('add_umur');
  if (inputUmur) {
    inputUmur.value = tglVal ? AppUtils.calculateAge(tglVal) : '';
  }
}

function hitungUmurEdit() {
  const tglVal = document.getElementById('edit_tgl_lahir')?.value;
  const inputUmur = document.getElementById('edit_umur');
  if (inputUmur) {
    inputUmur.value = tglVal ? AppUtils.calculateAge(tglVal) : '';
  }
}

function cekJumlahJiwa(no_kk) {
  const inputJumlahJiwa = document.getElementById('add_jumlah_jiwa');
  if (!inputJumlahJiwa) return;

  if (no_kk && no_kk.trim() !== '') {
    AppApi.get(`?ajax=get_jumlah_jiwa&no_kk=${encodeURIComponent(no_kk.trim())}`)
      .then(data => {
        inputJumlahJiwa.value = data.jumlah_jiwa || 1;
      })
      .catch(error => {
        console.error('Error fetching jumlah jiwa:', error);
      });
  } else {
    inputJumlahJiwa.value = 1;
  }
}

function confirmDeleteAll() {
  const firstConfirm = confirm("⚠️ PERINGATAN!\n\nAnda akan menghapus SEMUA data penduduk di database.\nTindakan ini TIDAK BISA DIBATALKAN!\n\nApakah Anda yakin ingin melanjutkan?");
  if (!firstConfirm) return false;

  return confirm("Konfirmasi terakhir:\n\nKlik OK jika Anda BENAR-BENAR yakin ingin menghapus SEMUA data.");
}
