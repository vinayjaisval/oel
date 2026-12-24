(() => {
    const form = document.querySelector('#lead-bulk-upload');
    if (!form) return;

    const dropZone = form.querySelector('[data-drop-zone]');
    const input = form.elements.namedItem('file');
    const submit = form.querySelector('[type=submit]');
    const feedback = form.querySelector('[data-file-error]');
    const selected = form.querySelector('[data-selected-file]');
    const status = form.querySelector('[data-upload-status]');
    const allowedExtension = /\.(csv|xlsx|xls)$/i;
    let submitting = false;

    function showSelection() {
        const file = input.files[0];
        selected.textContent = file ? file.name : '';
        input.setCustomValidity('');
        input.removeAttribute('aria-invalid');
        feedback.hidden = true;
        if (file) form.querySelectorAll('[data-upload-server-error]').forEach(error => { error.hidden = true; });
        if (file && !allowedExtension.test(file.name)) {
            showError('Choose a .csv, .xlsx or .xls file.');
        }
    }

    function showError(message) {
        feedback.textContent = message;
        feedback.hidden = false;
        input.setCustomValidity(message);
        input.setAttribute('aria-invalid', 'true');
    }

    input.addEventListener('change', showSelection);
    input.addEventListener('invalid', event => {
        event.preventDefault();
        showError(input.validity.valueMissing ? 'Choose a file to upload.' : input.validationMessage);
        input.focus();
    });

    dropZone.addEventListener('dragover', event => {
        if (!event.dataTransfer.types.includes('Files')) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = submitting ? 'none' : 'copy';
        dropZone.classList.toggle('is-dragging', !submitting);
    });
    dropZone.addEventListener('dragleave', event => {
        if (!dropZone.contains(event.relatedTarget)) dropZone.classList.remove('is-dragging');
    });
    dropZone.addEventListener('drop', event => {
        if (!event.dataTransfer.files.length) return;
        event.preventDefault();
        dropZone.classList.remove('is-dragging');
        if (submitting) return;
        if (event.dataTransfer.files.length !== 1) {
            input.value = '';
            selected.textContent = '';
            showError('Choose one file at a time.');
            return;
        }
        input.files = event.dataTransfer.files;
        showSelection();
    });

    form.addEventListener('submit', event => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        submit.disabled = true;
        submit.textContent = 'Uploading...';
        status.textContent = 'Import in progress.';
    });

    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
        submit.textContent = 'Upload';
        status.textContent = '';
    });
})();
