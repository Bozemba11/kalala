// Bootstrap form validation
document.querySelectorAll('.needs-validation').forEach(form => {
  form.addEventListener('submit', event => {
    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
    }
    form.classList.add('was-validated');
  });
});

// Auto-dismiss alerts after 5s
document.querySelectorAll('.alert-dismissible').forEach(el => {
  setTimeout(() => {
    const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
    bsAlert?.close();
  }, 5000);
});

// Client-side image validation
function validateImageInput(inputEl, previewEl) {
  if (!inputEl) return;
  inputEl.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!allowed.includes(file.type)) {
      alert('Only JPG, PNG or WEBP images are allowed.');
      this.value = '';
      if (previewEl) previewEl.src = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      alert('Image must be under 5 MB.');
      this.value = '';
      return;
    }
    if (previewEl) {
      const reader = new FileReader();
      reader.onload = e => { previewEl.src = e.target.result; };
      reader.readAsDataURL(file);
    }
  });
}

// Init all image inputs with data-preview attr
document.querySelectorAll('input[type=file][data-preview]').forEach(input => {
  const preview = document.getElementById(input.dataset.preview);
  validateImageInput(input, preview);
});

// Confirm on destructive actions
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

// Image preview for report form
const imgInput = document.getElementById('imageInput');
if (imgInput) {
  imgInput.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    if (!['image/jpeg','image/png','image/webp'].includes(file.type)) {
      alert('Only JPG, PNG or WEBP images are allowed.');
      this.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      alert('Image must be under 5 MB.');
      this.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = e => {
      document.getElementById('preview-img').src = e.target.result;
      document.getElementById('preview-wrap').classList.remove('d-none');
    };
    reader.readAsDataURL(file);
  });
}
