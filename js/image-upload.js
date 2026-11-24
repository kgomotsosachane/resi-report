(() => {

    'use strict';

    const photo = document.getElementById('photo');
    const camera = document.getElementById('photoCamera');
    const gallery = document.getElementById('photoGallery');

    const preview = document.getElementById('photoPreview');
    const previewImg = document.getElementById('photoImg');
    const photoName = document.getElementById('photoName');
    const photoError = document.getElementById('photoError');

    const choosePhoto = document.getElementById('choosePhoto');
    const takePhoto = document.getElementById('takePhoto');
    const removePhoto = document.getElementById('photoRemove');

    // Ensure all required elements exist
    if (
        !photo ||
        !camera ||
        !gallery ||
        !preview ||
        !previewImg ||
        !photoName ||
        !photoError ||
        !choosePhoto ||
        !takePhoto ||
        !removePhoto
    ) {
        return;
    }

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    const maxSize = Number(photo.dataset.maxBytes) || 5 * 1024 * 1024;
    const maxSide = 1600;

    let previewUrl = null;

    // Clear existing preview
    function clearPreview() {

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;
        }

        previewImg.removeAttribute('src');

        photoName.textContent = '';

        preview.hidden = true;
    }

    // Display error
    function showError(message) {

        photoError.textContent = message;

        photoError.hidden = false;
    }

    // Reset errors
    function clearError() {

        photoError.textContent = '';

        photoError.hidden = true;
    }

    // Shrink large photos, phone cameras often go over the size limit
    async function shrinkPhoto(file) {

        if (!window.createImageBitmap) return file;

        try {

            const bitmap = await createImageBitmap(file);

            const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));

            if (scale === 1 && file.size <= maxSize) {

                bitmap.close();

                return file;
            }

            const canvas = document.createElement('canvas');

            canvas.width = Math.round(bitmap.width * scale);

            canvas.height = Math.round(bitmap.height * scale);

            canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);

            bitmap.close();

            const blob = await new Promise((resolve) => {
                canvas.toBlob(resolve, 'image/jpeg', 0.85);
            });

            return blob ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file;

        } catch (error) {

            return file;
        }
    }

    // Process selected image
    async function selectPhoto(file) {

        clearError();

        if (!file) return;

        file = await shrinkPhoto(file);

        // Validate file type
        if (!allowedTypes.includes(file.type)) {

            photo.value = '';

            clearPreview();

            showError(
                'Unsupported image format. Please select a JPG, PNG or WEBP image.'
            );

            return;
        }

        // Validate file size
        if (file.size > maxSize) {

            photo.value = '';

            clearPreview();

            showError(
                'Image must be smaller than 5 MB.'
            );

            return;
        }

        // Transfer selected image to actual form input
        try {

            const dataTransfer = new DataTransfer();

            dataTransfer.items.add(file);

            photo.files = dataTransfer.files;

        } catch (error) {

            photo.value = '';

            clearPreview();

            showError(
                'Unable to process this image. Please try another image.'
            );

            console.error('Photo transfer error:', error);

            return;
        }

        // Display preview
        clearPreview();

        previewUrl = URL.createObjectURL(file);

        previewImg.src = previewUrl;

        photoName.textContent = file.name;

        preview.hidden = false;
    }

    // Open gallery picker
    choosePhoto.addEventListener('click', () => {

        clearError();

        gallery.click();

    });

    // Open camera picker
    takePhoto.addEventListener('click', () => {

        clearError();

        camera.click();

    });

    // Handle gallery selection
    gallery.addEventListener('change', () => {

        const file = gallery.files[0];

        selectPhoto(file);

        // Reset picker to allow selecting the same file again
        gallery.value = '';

    });

    // Handle camera selection
    camera.addEventListener('change', () => {

        const file = camera.files[0];

        selectPhoto(file);

        camera.value = '';

    });

    // Remove selected image
    removePhoto.addEventListener('click', () => {

        photo.value = '';

        gallery.value = '';

        camera.value = '';

        clearPreview();

        clearError();

    });

})();