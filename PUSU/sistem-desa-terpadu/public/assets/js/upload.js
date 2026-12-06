/**
 * upload.js - Multi-file Drag & Drop Upload Handler
 */

document.addEventListener('DOMContentLoaded', function () {
  const fileInput = document.getElementById('file-input');
  const previewList = document.getElementById('file-preview-list');
  const previewItems = document.getElementById('preview-items');
  const selectedCount = document.getElementById('selected-count');
  const clearAllBtn = document.getElementById('clear-all-btn');
  const dropZone = document.getElementById('drop-zone');
  const uploadForm = document.getElementById('upload-form');

  if (!fileInput || !dropZone) return;

  let selectedFilesContainer = new DataTransfer();

  function updatePreviewUI() {
    if (!previewItems) return;
    previewItems.innerHTML = '';
    const files = selectedFilesContainer.files;
    if (selectedCount) selectedCount.textContent = files.length;

    if (files.length > 0) {
      if (previewList) previewList.classList.remove('hidden');

      Array.from(files).forEach((file, index) => {
        const item = document.createElement('div');
        item.className = 'bg-slate-50 border border-slate-200 rounded-lg p-2.5 flex items-center justify-between text-xs hover:bg-slate-100/80 transition-colors';
        item.innerHTML = `
          <div class="flex items-center gap-2 truncate pr-2">
            <span class="p-1 bg-emerald-100 text-emerald-700 rounded text-[10px] font-bold uppercase">Excel</span>
            <span class="font-medium text-slate-700 truncate">${file.name}</span>
            <span class="text-slate-400 text-[10px]">(${AppUtils.formatBytes(file.size)})</span>
          </div>
          <button type="button" onclick="window.removeFileAt(${index})" class="p-1 hover:bg-rose-100 text-slate-400 hover:text-rose-600 rounded transition-colors flex items-center gap-1 font-medium text-[11px]" title="Hapus file ini">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            Hapus
          </button>
        `;
        previewItems.appendChild(item);
      });

      fileInput.files = selectedFilesContainer.files;
    } else {
      if (previewList) previewList.classList.add('hidden');
      fileInput.files = new DataTransfer().files;
    }
  }

  fileInput.addEventListener('change', function () {
    if (this.files && this.files.length > 0) {
      Array.from(this.files).forEach(file => {
        let isDuplicate = Array.from(selectedFilesContainer.files).some(
          f => f.name === file.name && f.size === file.size
        );
        if (!isDuplicate) {
          selectedFilesContainer.items.add(file);
        }
      });
      updatePreviewUI();
    }
  });

  window.removeFileAt = function (indexToRemove) {
    const newDT = new DataTransfer();
    Array.from(selectedFilesContainer.files).forEach((file, index) => {
      if (index !== indexToRemove) {
        newDT.items.add(file);
      }
    });
    selectedFilesContainer = newDT;
    updatePreviewUI();
  };

  if (clearAllBtn) {
    clearAllBtn.addEventListener('click', function () {
      selectedFilesContainer = new DataTransfer();
      updatePreviewUI();
    });
  }

  if (uploadForm) {
    uploadForm.addEventListener('submit', function (e) {
      if (selectedFilesContainer.files.length === 0) {
        e.preventDefault();
        alert('Pilih minimal satu file Excel sebelum mengunggah.');
      }
    });
  }

  ['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, (e) => {
      e.preventDefault();
      dropZone.classList.add('border-blue-500', 'bg-blue-50/50');
    }, false);
  });

  ['dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, (e) => {
      e.preventDefault();
      dropZone.classList.remove('border-blue-500', 'bg-blue-50/50');
    }, false);
  });

  dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      Array.from(e.dataTransfer.files).forEach(file => {
        let ext = file.name.split('.').pop().toLowerCase();
        if (ext === 'xlsx' || ext === 'xls') {
          let isDuplicate = Array.from(selectedFilesContainer.files).some(
            f => f.name === file.name && f.size === file.size
          );
          if (!isDuplicate) {
            selectedFilesContainer.items.add(file);
          }
        }
      });
      updatePreviewUI();
    }
  });
});
