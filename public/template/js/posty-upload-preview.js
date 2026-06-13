document.addEventListener('DOMContentLoaded', function () {
  const fileInput = document.getElementById('img');
  const preview = document.getElementById('file-preview');
  const previewImage = document.getElementById('file-preview-image');
  const previewPlaceholder = document.getElementById('file-preview-placeholder');
  const previewName = document.getElementById('file-preview-name');
  const clearButton = document.getElementById('img-clear');

  if (
    !fileInput ||
    !preview ||
    !previewImage ||
    !previewPlaceholder ||
    !previewName ||
    !clearButton
  ) {
    return;
  }

  const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

  const hidePreview = function () {
    preview.hidden = false;
    previewImage.src = '';
    previewImage.hidden = true;
    previewPlaceholder.hidden = false;
    previewName.textContent = '';
    clearButton.disabled = true;
  };

  const updatePreview = function () {
    const file =
      fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
    if (!file) {
      hidePreview();
      return;
    }

    if (!allowedTypes.includes(file.type)) {
      hidePreview();
      return;
    }

    preview.hidden = false;
    previewPlaceholder.hidden = true;
    previewImage.hidden = false;
    previewName.textContent = file.name;
    clearButton.disabled = false;

    const reader = new FileReader();
    reader.onload = function (event) {
      previewImage.src =
        typeof event.target?.result === 'string' ? event.target.result : '';
    };
    reader.readAsDataURL(file);
  };

  fileInput.addEventListener('change', updatePreview);
  clearButton.addEventListener('click', function () {
    fileInput.value = '';
    hidePreview();
  });

  hidePreview();
});
