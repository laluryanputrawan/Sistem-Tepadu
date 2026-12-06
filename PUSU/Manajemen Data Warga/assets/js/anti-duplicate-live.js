/**
 * anti-duplicate-live.js - Real-time client-side live anti-duplicate validation with vivid border styling
 */

document.addEventListener('DOMContentLoaded', function () {
  const forms = document.querySelectorAll('form');

  forms.forEach(form => {
    const nikInput  = form.querySelector('input[name="no_nik"]');
    const kkInput   = form.querySelector('input[name="no_kk"]');
    const namaInput = form.querySelector('input[name="nama"]');
    const idInput   = form.querySelector('input[name="id"]');
    const submitBtn = form.querySelector('button[type="submit"]');

    // Only attach to forms containing resident inputs (Add/Edit forms)
    if (!nikInput && !namaInput && !kkInput) return;

    let lastShownToastKeys = { nik: '', kk: '', nama: '' };

    function getFeedbackEl(inputEl) {
      if (!inputEl) return null;
      let parent = inputEl.parentElement;
      let feedback = parent.querySelector('.live-duplicate-feedback');
      if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'live-duplicate-feedback mt-1.5 hidden';
        parent.appendChild(feedback);
      }
      return feedback;
    }

    const nikFeedback  = getFeedbackEl(nikInput);
    const kkFeedback   = getFeedbackEl(kkInput);
    const namaFeedback = getFeedbackEl(namaInput);

    function applyInputBorder(inputEl, levelType, active) {
      if (!inputEl) return;
      if (active) {
        inputEl.style.borderWidth = '2px';
        inputEl.style.borderStyle = 'solid';
        if (levelType === 'red') {
          inputEl.style.borderColor = '#e11d48'; // Rose Red 600
          inputEl.style.backgroundColor = '#fff1f2'; // Rose 50
        } else if (levelType === 'yellow') {
          inputEl.style.borderColor = '#f59e0b'; // Amber Yellow 500
          inputEl.style.backgroundColor = '#fffbeb'; // Amber 50
        } else if (levelType === 'green') {
          inputEl.style.borderColor = '#059669'; // Emerald Green 600
          inputEl.style.backgroundColor = '#ecfdf5'; // Emerald 50
        }
      } else {
        inputEl.style.borderWidth = '';
        inputEl.style.borderStyle = '';
        inputEl.style.borderColor = '';
        inputEl.style.backgroundColor = '';
      }
    }

    function renderPopupCard(feedbackEl, inputEl, data, levelType) {
      if (!feedbackEl || !inputEl) return;

      if (data && data.exists) {
        let bgStyle = '';
        let iconSvg = '';

        if (levelType === 'red') {
          // LEVEL 1: MERAH (NIK Ganda / Blocked)
          bgStyle = 'bg-rose-50 border-rose-300 text-rose-950';
          iconSvg = `<svg class="w-4 h-4 text-rose-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
          applyInputBorder(inputEl, 'red', true);
        } else if (levelType === 'yellow') {
          // LEVEL 2: KUNING (Nama Sama / Warning)
          bgStyle = 'bg-amber-50 border-amber-300 text-amber-950';
          iconSvg = `<svg class="w-4 h-4 text-amber-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>`;
          applyInputBorder(inputEl, 'yellow', true);
        } else {
          // LEVEL 3: HIJAU (No KK Info / Success)
          bgStyle = 'bg-emerald-50 border-emerald-300 text-emerald-950';
          iconSvg = `<svg class="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
          applyInputBorder(inputEl, 'green', true);
        }

        feedbackEl.className = `live-duplicate-feedback mt-1.5 p-2.5 rounded-xl border text-[11px] font-semibold leading-relaxed shadow-xs flex items-start justify-between gap-2 transition-all fade-in ${bgStyle}`;
        feedbackEl.innerHTML = `
          <div class="flex items-start gap-2">
            ${iconSvg}
            <div class="flex-1">${data.message}</div>
          </div>
          <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xs font-black p-0.5 rounded transition-colors shrink-0" title="Tutup Notifikasi">
            ✕
          </button>
        `;
        feedbackEl.classList.remove('hidden');
      } else {
        feedbackEl.classList.add('hidden');
        feedbackEl.innerHTML = '';
        applyInputBorder(inputEl, levelType, false);
      }
    }

    function checkLiveDuplicates() {
      const nikVal  = nikInput ? nikInput.value.trim() : '';
      const kkVal   = kkInput ? kkInput.value.trim() : '';
      const namaVal = namaInput ? namaInput.value.trim() : '';
      const idVal   = idInput ? idInput.value.trim() : '';

      if (!nikVal && !kkVal && !namaVal) {
        resetLiveFeedback();
        return;
      }

      const params = new URLSearchParams({
        ajax: 'check_duplicate_live',
        no_nik: nikVal,
        no_kk: kkVal,
        nama: namaVal,
        id: idVal
      });

      const endpointUrl = window.location.pathname.includes('list.php') ? 'list.php' : 'index.php';

      fetch(endpointUrl + '?' + params.toString())
        .then(res => res.json())
        .then(data => {
          let hasRedBlock = false;

          // 1. LEVEL 1: NIK Check (RED if duplicate NIK)
          if (nikInput && nikFeedback) {
            renderPopupCard(nikFeedback, nikInput, data.nik, 'red');
            if (data.nik && data.nik.exists && data.nik.color === 'red') {
              hasRedBlock = true;
              if (lastShownToastKeys.nik !== nikVal && typeof AppToast !== 'undefined') {
                lastShownToastKeys.nik = nikVal;
                AppToast.show(data.nik.message, 'red', 6000);
              }
            } else {
              lastShownToastKeys.nik = '';
            }
          }

          // 2. LEVEL 3: No. KK Check (GREEN if family members exist)
          if (kkInput && kkFeedback) {
            renderPopupCard(kkFeedback, kkInput, data.kk, 'green');
            if (data.kk && data.kk.exists && data.kk.color === 'green') {
              if (lastShownToastKeys.kk !== kkVal && typeof AppToast !== 'undefined') {
                lastShownToastKeys.kk = kkVal;
                AppToast.show(data.kk.message, 'green', 6000);
              }
            } else {
              lastShownToastKeys.kk = '';
            }
          }

          // 3. LEVEL 2: Nama Check (YELLOW if duplicate name exists)
          if (namaInput && namaFeedback) {
            renderPopupCard(namaFeedback, namaInput, data.nama, 'yellow');
            if (data.nama && data.nama.exists && data.nama.color === 'yellow') {
              if (lastShownToastKeys.nama !== namaVal && typeof AppToast !== 'undefined') {
                lastShownToastKeys.nama = namaVal;
                AppToast.show(data.nama.message, 'yellow', 6000);
              }
            } else {
              lastShownToastKeys.nama = '';
            }
          }

          // Block or enable submit button based on LEVEL 1 RED NIK status
          if (submitBtn) {
            if (hasRedBlock) {
              submitBtn.disabled = true;
              submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
              submitBtn.disabled = false;
              submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
          }
        })
        .catch(() => {});
    }

    function resetLiveFeedback() {
      [nikFeedback, kkFeedback, namaFeedback].forEach(fb => {
        if (fb) {
          fb.classList.add('hidden');
          fb.innerHTML = '';
        }
      });
      applyInputBorder(nikInput, 'red', false);
      applyInputBorder(kkInput, 'green', false);
      applyInputBorder(namaInput, 'yellow', false);

      lastShownToastKeys = { nik: '', kk: '', nama: '' };
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
      }
    }

    const debouncedCheck = typeof AppUtils !== 'undefined' && AppUtils.debounce 
      ? AppUtils.debounce(checkLiveDuplicates, 200)
      : checkLiveDuplicates;

    if (nikInput) {
      nikInput.addEventListener('input', debouncedCheck);
      nikInput.addEventListener('keyup', debouncedCheck);
    }
    if (kkInput) {
      kkInput.addEventListener('input', debouncedCheck);
      kkInput.addEventListener('keyup', debouncedCheck);
    }
    if (namaInput) {
      namaInput.addEventListener('input', debouncedCheck);
      namaInput.addEventListener('keyup', debouncedCheck);
    }
  });
});
