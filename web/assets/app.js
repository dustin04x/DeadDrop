/**
 * BLACKVAULT File Exchange - Client Application Script
 * Vanilla JavaScript implementation for file upload, progress tracking,
 * and interface interactions.
 */

document.addEventListener('DOMContentLoaded', function () {
  // Mobile navigation toggle
  const navToggle = document.querySelector('.nav-toggle');
  const navMenu = document.querySelector('.nav-menu');
  if (navToggle && navMenu) {
    navToggle.addEventListener('click', function () {
      navMenu.classList.toggle('open');
    });
  }

  // Password visibility toggle on login page
  const passwordInput = document.getElementById('password');
  const togglePasswordBtn = document.getElementById('togglePassword');
  if (passwordInput && togglePasswordBtn) {
    togglePasswordBtn.addEventListener('click', function (e) {
      e.preventDefault();
      const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordInput.setAttribute('type', type);
      
      const svg = togglePasswordBtn.querySelector('svg');
      if (svg) {
        if (type === 'text') {
          // Eye off icon
          svg.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
        } else {
          // Eye icon
          svg.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
        }
      }
    });
  }

  // File Upload Handling
  const dropzone = document.getElementById('dropzone');
  const fileInput = document.getElementById('fileInput');
  const uploadForm = document.getElementById('uploadForm');
  const selectedFileBox = document.getElementById('selectedFileBox');
  const selectedFileName = document.getElementById('selectedFileName');
  const selectedFileSize = document.getElementById('selectedFileSize');
  const removeFileBtn = document.getElementById('removeFileBtn');
  const progressContainer = document.getElementById('progressContainer');
  const progressBarFill = document.getElementById('progressBarFill');
  const progressPercent = document.getElementById('progressPercent');
  const submitBtn = document.getElementById('submitUploadBtn');
  const uploadAlert = document.getElementById('uploadAlert');

  if (dropzone && fileInput) {
    // Helper to format bytes
    function formatBytes(bytes, decimals = 2) {
      if (!bytes || bytes === 0) return '0 Bytes';
      const k = 1024;
      const dm = decimals < 0 ? 0 : decimals;
      const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
      const i = Math.floor(Math.log(bytes) / Math.log(k));
      return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    // Update display when a file is selected
    function handleFileSelected(file) {
      if (!file) return;
      if (selectedFileName) selectedFileName.textContent = file.name;
      if (selectedFileSize) selectedFileSize.textContent = formatBytes(file.size);
      if (selectedFileBox) selectedFileBox.classList.add('active');
      if (submitBtn) submitBtn.removeAttribute('disabled');
      if (uploadAlert) uploadAlert.style.display = 'none';
    }

    // Clear selected file
    function resetFileSelection() {
      fileInput.value = '';
      if (selectedFileBox) selectedFileBox.classList.remove('active');
      if (submitBtn) submitBtn.setAttribute('disabled', 'disabled');
      if (progressContainer) progressContainer.classList.remove('active');
      if (progressBarFill) progressBarFill.style.width = '0%';
      if (progressPercent) progressPercent.textContent = '0%';
    }

    if (removeFileBtn) {
      removeFileBtn.addEventListener('click', function (e) {
        e.preventDefault();
        resetFileSelection();
      });
    }

    // Click on dropzone triggers file dialog
    dropzone.addEventListener('click', function (e) {
      if (e.target !== removeFileBtn && !removeFileBtn.contains(e.target)) {
        fileInput.click();
      }
    });

    fileInput.addEventListener('change', function () {
      if (fileInput.files.length > 0) {
        handleFileSelected(fileInput.files[0]);
      }
    });

    // Drag-and-drop event listeners
    ['dragenter', 'dragover'].forEach(eventName => {
      dropzone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('dragover');
      }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
      dropzone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('dragover');
      }, false);
    });

    dropzone.addEventListener('drop', function (e) {
      const dt = e.dataTransfer;
      const files = dt.files;
      if (files && files.length > 0) {
        fileInput.files = files;
        handleFileSelected(files[0]);
      }
    });

    // Handle AJAX upload with XMLHttpRequest to support progress tracking
    if (uploadForm) {
      uploadForm.addEventListener('submit', function (e) {
        // If modern FormData & XHR supported, use it for progress bar
        if (window.FormData && window.XMLHttpRequest && fileInput.files.length > 0) {
          e.preventDefault();

          const file = fileInput.files[0];
          const formData = new FormData();
          formData.append('file', file);
          formData.append('is_ajax', '1');

          if (progressContainer) progressContainer.classList.add('active');
          if (submitBtn) {
            submitBtn.setAttribute('disabled', 'disabled');
            submitBtn.innerHTML = '<span>Uploading...</span>';
          }

          const xhr = new XMLHttpRequest();
          xhr.open('POST', 'upload.php', true);

          // Upload progress event
          xhr.upload.addEventListener('progress', function (event) {
            if (event.lengthComputable) {
              const percent = Math.round((event.loaded / event.total) * 100);
              if (progressBarFill) progressBarFill.style.width = percent + '%';
              if (progressPercent) progressPercent.textContent = percent + '%';
            }
          });

          // Upload complete / response
          xhr.onload = function () {
            if (submitBtn) {
              submitBtn.removeAttribute('disabled');
              submitBtn.innerHTML = '<span>Upload to Vault</span>';
            }

            try {
              const res = JSON.parse(xhr.responseText);
              if (uploadAlert) {
                uploadAlert.style.display = 'flex';
                if (res.status === 'success') {
                  uploadAlert.className = 'alert alert-success';
                  uploadAlert.innerHTML = `
                    <div class="alert-icon">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <div>
                      <strong>Transfer Completed:</strong> ${escapeHtml(res.message)}<br>
                      <span style="font-family: var(--font-mono); font-size: 0.8rem; margin-top: 4px; display: inline-block;">
                        Location: <a href="${escapeHtml(res.filepath)}" target="_blank" style="text-decoration: underline;">${escapeHtml(res.filepath)}</a>
                      </span>
                    </div>
                  `;
                  resetFileSelection();
                } else {
                  uploadAlert.className = 'alert alert-danger';
                  uploadAlert.innerHTML = `
                    <div class="alert-icon">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    </div>
                    <div><strong>Upload Error:</strong> ${escapeHtml(res.message || 'An error occurred during transfer.')}</div>
                  `;
                }
              }
            } catch (err) {
              // Fallback to normal reload or text display
              if (uploadAlert) {
                uploadAlert.style.display = 'flex';
                uploadAlert.className = 'alert alert-info';
                uploadAlert.innerHTML = `<div>Server response received. Refreshing...</div>`;
              }
              window.location.reload();
            }
          };

          xhr.onerror = function () {
            if (submitBtn) {
              submitBtn.removeAttribute('disabled');
              submitBtn.innerHTML = '<span>Upload to Vault</span>';
            }
            if (uploadAlert) {
              uploadAlert.style.display = 'flex';
              uploadAlert.className = 'alert alert-danger';
              uploadAlert.innerHTML = `<div>Network error occurred while communicating with Node BV-SRV-04.</div>`;
            }
          };

          xhr.send(formData);
        }
      });
    }
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }
});
