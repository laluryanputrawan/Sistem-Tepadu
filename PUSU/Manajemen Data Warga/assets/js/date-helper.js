/**
 * date-helper.js - Smart Date of Birth & Age helper with NIK Auto-Extraction & Quick Year Selector
 */

document.addEventListener('DOMContentLoaded', function () {
  const forms = document.querySelectorAll('form');

  const monthNamesIndo = [
    '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  forms.forEach(form => {
    const nikInput    = form.querySelector('input[name="no_nik"]');
    const tglInput    = form.querySelector('input[name="tgl_lahir"]');
    const umurInput   = form.querySelector('input[name="umur"]');
    const genderInput = form.querySelector('select[name="jenis_kelamin"]');

    if (!tglInput && !umurInput && !nikInput) return;

    // Remove restrictive min/max attributes if present to prevent browser native date mask bugs
    if (tglInput) {
      tglInput.removeAttribute('min');
      tglInput.removeAttribute('max');
    }

    // Helper: Calculate age from YYYY-MM-DD
    function calculateAge(dateString) {
      if (!dateString) return '';
      const parts = dateString.split('-');
      if (parts.length !== 3) return '';
      const year = parseInt(parts[0], 10);
      const month = parseInt(parts[1], 10) - 1;
      const day = parseInt(parts[2], 10);
      if (isNaN(year) || isNaN(month) || isNaN(day)) return '';

      const birthDate = new Date(year, month, day);
      const today = new Date();
      let age = today.getFullYear() - birthDate.getFullYear();
      const m = today.getMonth() - birthDate.getMonth();
      if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
      }
      return age >= 0 ? age : '';
    }

    // Attach Quick Year Selector Dropdown right above/next to tgl_lahir
    if (tglInput && !form.querySelector('.quick-year-selector')) {
      const yearWrapper = document.createElement('div');
      yearWrapper.className = 'quick-year-wrapper flex items-center gap-1.5 mt-1';
      
      const yearLabel = document.createElement('span');
      yearLabel.className = 'text-[10px] font-bold text-slate-500 shrink-0';
      yearLabel.textContent = 'Pilih Tahun:';

      const yearSelect = document.createElement('select');
      yearSelect.className = 'quick-year-selector form-select text-[11px] py-1 px-2 font-bold text-slate-800 bg-slate-100 rounded-md border-slate-300 cursor-pointer';
      
      let defaultOpt = document.createElement('option');
      defaultOpt.value = '';
      defaultOpt.textContent = '-- Pilih Tahun Lahir (1930 - 2026) --';
      yearSelect.appendChild(defaultOpt);

      const currentYear = new Date().getFullYear();
      for (let y = currentYear; y >= 1930; y--) {
        let opt = document.createElement('option');
        opt.value = y;
        opt.textContent = y;
        yearSelect.appendChild(opt);
      }

      yearWrapper.appendChild(yearLabel);
      yearWrapper.appendChild(yearSelect);

      if (tglInput.parentElement) {
        tglInput.parentElement.appendChild(yearWrapper);
      }

      // Sync yearSelect -> tglInput
      yearSelect.addEventListener('change', function () {
        const selectedYear = yearSelect.value;
        if (!selectedYear) return;

        let currentVal = tglInput.value;
        let monthStr = '01';
        let dayStr = '01';

        if (currentVal && currentVal.includes('-')) {
          const parts = currentVal.split('-');
          if (parts.length === 3) {
            monthStr = parts[1];
            dayStr = parts[2];
          }
        }

        const newDate = `${selectedYear}-${monthStr}-${dayStr}`;
        tglInput.value = newDate;
        delete tglInput.dataset.autoFilled;

        // Auto compute age
        const computedAge = calculateAge(newDate);
        if (umurInput && computedAge !== '') {
          umurInput.value = computedAge;
          delete umurInput.dataset.autoFilled;
        }
      });

      // Sync tglInput -> yearSelect
      function updateYearSelectFromTgl() {
        if (tglInput.value && tglInput.value.includes('-')) {
          const y = tglInput.value.split('-')[0];
          if (y && yearSelect.querySelector(`option[value="${y}"]`)) {
            yearSelect.value = y;
          }
        }
      }
      tglInput.addEventListener('change', updateYearSelectFromTgl);
      tglInput.addEventListener('input', updateYearSelectFromTgl);
    }

    // Dynamic NIK Auto Info Badge Container
    let nikInfoBadge = null;
    if (nikInput && nikInput.parentElement) {
      nikInfoBadge = document.createElement('div');
      nikInfoBadge.className = 'nik-auto-info-badge mt-1.5 p-2 bg-emerald-50 border border-emerald-300 rounded-lg text-emerald-900 text-xs font-semibold hidden flex items-center gap-1.5 shadow-2xs fade-in';
      nikInput.parentElement.appendChild(nikInfoBadge);
    }

    // Helper: Extract Date of Birth & Gender from 16-digit NIK
    function extractDataFromNik(nik) {
      const cleanNik = nik.replace(/\D/g, '').trim();
      if (cleanNik.length !== 16) return null;

      let rawDay = parseInt(cleanNik.substring(6, 8), 10);
      const rawMonth = parseInt(cleanNik.substring(8, 10), 10);
      let rawYear = parseInt(cleanNik.substring(10, 12), 10);

      let gender = 'Laki-laki';

      if (rawDay > 40) {
        gender = 'Perempuan';
        rawDay -= 40;
      }

      if (isNaN(rawDay) || isNaN(rawMonth) || isNaN(rawYear)) return null;
      if (rawDay < 1 || rawDay > 31 || rawMonth < 1 || rawMonth > 12) {
        return null;
      }

      const currentYear = new Date().getFullYear();
      const currentTwoDigitYear = currentYear % 100;

      let fullYear = 1900 + rawYear;
      if (rawYear <= currentTwoDigitYear) {
        fullYear = 2000 + rawYear;
      }

      // Check valid calendar date (e.g. Feb 30 check)
      const testDate = new Date(fullYear, rawMonth - 1, rawDay);
      if (testDate.getFullYear() !== fullYear || testDate.getMonth() !== rawMonth - 1 || testDate.getDate() !== rawDay) {
        return null;
      }

      const formattedDay = String(rawDay).padStart(2, '0');
      const formattedMonth = String(rawMonth).padStart(2, '0');
      const dobString = `${fullYear}-${formattedMonth}-${formattedDay}`;
      const monthName = monthNamesIndo[rawMonth] || formattedMonth;
      const formattedIndo = `${rawDay} ${monthName} ${fullYear}`;

      return {
        dob: dobString,
        gender: gender,
        year: fullYear,
        month: formattedMonth,
        day: formattedDay,
        formattedIndo: formattedIndo,
        age: calculateAge(dobString)
      };
    }

    // 1. Event: When NIK is typed/pasted
    if (nikInput) {
      let lastProcessedNik = '';

      function handleNikInput(isInitialLoad = false) {
        const nikVal = nikInput.value.replace(/\D/g, '').trim();
        
        if (nikVal.length === 16) {
          if (nikVal === lastProcessedNik && !isInitialLoad) return;
          
          const extracted = extractDataFromNik(nikVal);
          if (extracted) {
            lastProcessedNik = nikVal;

            if (tglInput) {
              tglInput.value = extracted.dob;
              tglInput.dataset.autoFilled = 'true';

              const yearSelect = form.querySelector('.quick-year-selector');
              if (yearSelect && yearSelect.querySelector(`option[value="${extracted.year}"]`)) {
                yearSelect.value = extracted.year;
              }
            }

            if (umurInput) {
              umurInput.value = extracted.age;
              umurInput.dataset.autoFilled = 'true';
            }

            if (genderInput && !genderInput.dataset.manuallyChanged) {
              genderInput.value = extracted.gender;
            }

            // Show Info Badge below NIK
            if (nikInfoBadge) {
              nikInfoBadge.innerHTML = `✨ <strong>Ekstraksi NIK:</strong> Tgl Lahir <strong>${extracted.formattedIndo}</strong> (${extracted.dob}) | Umur <strong>${extracted.age} Thn</strong> | Gender <strong>${extracted.gender}</strong>`;
              nikInfoBadge.classList.remove('hidden');
            }

            if (!isInitialLoad && typeof AppToast !== 'undefined') {
              AppToast.show(`✨ <strong>Otomatis NIK:</strong> Tanggal Lahir (${extracted.formattedIndo}), Umur (${extracted.age} Thn), & Jenis Kelamin (${extracted.gender}) terisi otomatis!`, 'green', 4000);
            }
          } else if (nikInfoBadge) {
            nikInfoBadge.innerHTML = `⚠️ <strong>Peringatan NIK:</strong> Tanggal lahir pada NIK (Digit 7-12) tidak valid.`;
            nikInfoBadge.classList.remove('hidden');
          }
        } else {
          lastProcessedNik = '';
          if (nikInfoBadge) {
            nikInfoBadge.classList.add('hidden');
          }
        }
      }

      nikInput.addEventListener('input', () => handleNikInput(false));
      nikInput.addEventListener('keyup', () => handleNikInput(false));
      nikInput.addEventListener('change', () => handleNikInput(false));

      // Trigger on page load if NIK is prefilled (e.g. edit form)
      if (nikInput.value && nikInput.value.replace(/\D/g, '').length === 16) {
        handleNikInput(true);
      }
    }

    // 2. Event: When tgl_lahir changes -> calculate umur
    if (tglInput && umurInput) {
      tglInput.addEventListener('change', function () {
        delete tglInput.dataset.autoFilled;
        const computedAge = calculateAge(tglInput.value);
        if (computedAge !== '') {
          umurInput.value = computedAge;
          delete umurInput.dataset.autoFilled;
        }
      });
    }

    // 3. Event: When umur changes -> estimate birth year if tgl_lahir empty
    if (umurInput && tglInput) {
      umurInput.addEventListener('input', function () {
        delete umurInput.dataset.autoFilled;
        const ageVal = parseInt(umurInput.value, 10);
        if (!isNaN(ageVal) && ageVal >= 0 && !tglInput.value) {
          const estimatedYear = new Date().getFullYear() - ageVal;
          tglInput.value = `${estimatedYear}-01-01`;
          tglInput.dataset.autoFilled = 'true';

          const yearSelect = form.querySelector('.quick-year-selector');
          if (yearSelect && yearSelect.querySelector(`option[value="${estimatedYear}"]`)) {
            yearSelect.value = estimatedYear;
          }
        }
      });
    }

    if (genderInput) {
      genderInput.addEventListener('change', function () {
        genderInput.dataset.manuallyChanged = 'true';
      });
    }
  });
});

