window.initStudentDocuments = function (editor, notify) {
    const list = editor.querySelector('[data-document-rows]');
    const forms = [...list.querySelectorAll('form')];
    const loadError = editor.querySelector('[data-document-load-error]');
    const groups = new Map();
    let version = 0;

    function status(row, present) {
        row.classList.toggle('has', present);
        row.classList.toggle('no', !present);
        row.querySelector('.ic').textContent = present ? '✓' : '!';
    }

    function error(form, message = '') {
        const field = form.querySelector('.err');
        if (message) notify(message, true);
        field.hidden = !message;
        field.textContent = message;
    }

    function button(label, click, danger = false) {
        const action = document.createElement('button');
        action.type = 'button';
        action.className = 'btn sm' + (danger ? ' danger' : '');
        action.textContent = label;
        action.onclick = click;
        return action;
    }

    function fileRow(form, file) {
        const row = document.createElement('div');
        row.className = 'file';
        const text = document.createElement('span');
        if (file.doc_label) {
            const label = document.createElement('b');
            label.textContent = file.doc_label;
            text.append(label, ' · ');
        }
        const size = file.size_bytes;
        const displaySize = size == null ? '—' : size > 1048576
            ? (size / 1048576).toFixed(1) + ' MB' : Math.round(size / 1024) + ' KB';
        const date = file.uploaded_at ? new Date(file.uploaded_at).toLocaleDateString('en-IN',
            { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
        text.append([file.image_name || file.file_client_name || file.name || 'Saved document', displaySize, date].join(' · '));
        row.append(text);
        if (file.view_url) {
            const view = document.createElement('a');
            Object.assign(view, { href: file.view_url, target: '_blank', rel: 'noopener', className: 'btn sm', textContent: 'View' });
            row.append(view);
        } else {
            text.append(' · File unavailable');
        }
        row.append(button('Delete', () => {
            row.replaceChildren('Delete this file?', button('Cancel', () => row.replaceWith(fileRow(form, file))),
                button('Delete', () => change(form, file.id), true));
        }, true));
        return row;
    }

    function render(form, files) {
        groups.set(form, files);
        const limit = Number(form.dataset.limit);
        const legacy = form.elements.visa_document_type.value === 'passport' && list.dataset.passport === '1';
        const count = files.length || Number(legacy);
        status(form, count > 0);
        form.querySelector('.m').textContent = count
            ? count + (limit > 1 ? ' of ' + limit : '') + ' uploaded' : 'Not uploaded';
        const pick = form.querySelector('[data-pick]');
        pick.textContent = !count ? 'Upload' : limit === 1 ? 'Replace' : 'Add more';
        pick.classList.toggle('navy', !count && !!form.querySelector('.p-bad'));
        pick.hidden = limit > 1 && count >= limit;
        pick.disabled = false;
        form.querySelector('.p-info').hidden = !pick.hidden;
        const saved = form.querySelector('[data-saved]');
        saved.replaceChildren(...files.map(file => fileRow(form, file)));
        saved.hidden = !files.length;
    }

    async function load(only) {
        const current = ++version;
        loadError.hidden = true;
        try {
            const response = await $.getJSON(list.dataset.list);
            const files = response.documents.concat(response.student_documents_data);
            const chain = [...editor.querySelectorAll('[data-education-card]:not([hidden])')];
            let missing = 0;
            const summary = chain.map(card => {
                const aliases = JSON.parse(card.dataset.certificateTypes);
                const found = files.some(file => aliases.includes(String(file.document_type)) && file.view_url);
                if (!found) missing++;
                const title = ['ug', 'pg'].includes(card.dataset.educationCard) ? card.dataset.cardTitle + ' degree' : card.dataset.cardTitle;
                return title + (found ? ' ✓' : ' — missing');
            });
            if (!only && current !== version) return;
            for (const form of only ? [only] : forms) {
                const types = JSON.parse(form.dataset.aliases);
                render(form, files.filter(file => types.includes(String(file.document_type))));
            }
            status(editor.querySelector('[data-education-summary]'), chain.length && !missing);
            editor.querySelector('[data-certificate-summary]').textContent = summary.join(' · ') || 'Choose your highest education first';
            missing += forms.filter(form => form.matches('.no') && form.querySelector('.p-bad')).length;
            const note = editor.querySelector('[data-required-document-count]');
            note.hidden = false;
            note.className = 'note ' + (missing ? 'n-warn' : 'n-ok');
            note.textContent = missing ? missing + ' required document' + (missing > 1 ? 's' : '') + ' still missing.' : 'All required documents uploaded.';
        } catch {
            loadError.hidden = false;
        }
    }

    async function change(form, id) {
        if (form.hasAttribute('aria-busy')) return;
        error(form);
        form.setAttribute('aria-busy', 'true');
        const controls = form.querySelectorAll('button');
        controls.forEach(button => button.disabled = true);
        try {
            if (id) {
                await $.getJSON(list.dataset.delete, { id });
            } else {
                await $.ajax({ url: form.action, type: 'POST', data: new FormData(form),
                    contentType: false, processData: false, dataType: 'json' });
                form.reset();
                const name = form.querySelector('[data-name]');
                if (name) name.hidden = true;
            }
            form.dispatchEvent(new Event(id ? 'student-record-changed' : 'student-form-saved', { bubbles: true }));
            notify(id ? 'Document deleted' : 'Document uploaded');
            await load(form);
        } catch (xhr) {
            error(form, Object.values(xhr.responseJSON?.errors || {}).flat().join(' ') ||
                (xhr.status === 419 ? 'Your session expired. Sign in again.' : 'Could not save changes. Please try again.'));
        } finally {
            controls.forEach(button => button.disabled = false);
            form.removeAttribute('aria-busy');
        }
    }

    for (const form of forms) {
        const input = form.elements['document[]'];
        const name = form.elements.doc_label;
        function pick() {
            error(form);
            if (name) {
                const field = form.querySelector('[data-name]');
                const first = field.hidden;
                field.hidden = false;
                const label = name.value.trim().toLowerCase();
                if (!label || groups.get(form).some(file => file.doc_label?.trim().toLowerCase() === label)) {
                    if (!first) error(form, label ? 'A document with this name is already uploaded.' : 'Enter a document name first.');
                    return name.focus();
                }
            }
            input.value = '';
            input.click();
        }
        form.querySelector('[data-pick]').onclick = pick;
        form.noValidate = true;
        form.onsubmit = event => { event.preventDefault(); pick(); };
        input.onchange = () => {
            const files = [...input.files];
            if (!files.length) return;
            const limit = Number(form.dataset.limit);
            if (limit > 1 && files.length + groups.get(form).length > limit) return error(form, 'Upload up to ' + limit + ' files.');
            if (files.some(file => !/\.(pdf|jpe?g|png)$/i.test(file.name))) return error(form, 'Choose a PDF, JPG or PNG file.');
            if (files.some(file => file.size > 5242880)) return error(form, 'Each file must be 5 MB or smaller.');
            change(form);
        };
    }
    editor.querySelectorAll('[data-certificate-delete]').forEach(remove => {
        const row = remove.closest('[data-certificate-row]');
        remove.onclick = () => {
            remove.hidden = true;
            const cancel = button('Cancel', reset);
            const confirm = button('Confirm delete', async () => {
                confirm.disabled = cancel.disabled = true;
                try {
                    await $.getJSON(list.dataset.delete, { id: remove.dataset.id });
                    row.querySelector('[data-certificate-name]').textContent = 'Not uploaded';
                    row.querySelector('[data-certificate-link]').hidden = true;
                    const pick = row.querySelector('[data-pick-certificate]');
                    if (pick) pick.textContent = 'Upload';
                    remove.dataset.id = '';
                    editor.dispatchEvent(new Event('student-record-changed', { bubbles: true }));
                    notify('Certificate deleted');
                } catch {
                    notify('Could not delete the certificate. Please try again.', true);
                } finally {
                    reset();
                }
            }, true);
            function reset() {
                cancel.remove();
                confirm.remove();
                remove.hidden = !remove.dataset.id;
            }
            row.append(cancel, confirm);
        };
    });
    editor.querySelector('[data-finish]').onclick = () => {
        const missing = forms.filter(form => form.matches('.no') && form.querySelector('.p-bad'));
        if (missing.length) {
            notify('Missing: ' + missing.map(form => form.getAttribute('aria-label')).join(', '), true);
        } else {
            notify('Profile complete — great!');
        }
    };
    editor.querySelector('[data-retry-documents]').onclick = () => load();
    $('#step6-tab').on('shown.bs.tab', () => load());
    if (editor.querySelector('#step6-tab').classList.contains('active')) load();
};
