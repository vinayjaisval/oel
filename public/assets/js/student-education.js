window.initStudentEducation = function (root) {
    if (!root || root.dataset.ready) return;
    root.dataset.ready = 'true';
    const form = root.querySelector('[data-education-form]');
    const highest = form.elements['program_sub_level[]'];
    const errorBox = form.querySelector('[data-education-error]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    async function request(url, data) {
        const response = await fetch(url, {
            method: data ? 'POST' : 'GET',
            body: data,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const error = new Error(response.status === 419
                ? 'Your session expired, please log in again.'
                : 'Could not save. Please try again.');
            error.fields = payload.errors || {};
            throw error;
        }
        return payload;
    }

    function syncCards() {
        const option = highest.selectedOptions[0];
        const diploma = ['2', '3'].includes(option.value);
        const advanced = option.value && option.value !== '13' && !diploma;
        form.elements.education_level_id.value = option.dataset.parent || '';
        form.querySelector('[data-path-option="diploma_instead"]').hidden = !advanced;
        form.querySelector('[data-path-option="also_class12"]').hidden = !diploma;
        const chain = (option.dataset.chain || '').split(',').filter(Boolean);
        const path = diploma && form.elements.also_class12.checked ? ['10', '12', 'diploma']
            : advanced && form.elements.diploma_instead.checked
                ? chain.map(key => key === '12' ? 'diploma' : key) : chain;
        const cards = form.querySelector('[data-education-cards]');
        for (const card of cards.children) {
            card.hidden = !path.includes(card.dataset.educationCard);
            for (const field of card.querySelectorAll('.inp')) field.disabled = card.hidden;
        }
        const levels = path.map(key => cards.querySelector('[data-education-card="' + key + '"]'));
        levels.forEach((card, index) => {
            card.querySelector('[data-level-number]').textContent = (index + 1) + '. ';
            cards.append(card);
        });
        const summary = root.querySelector('[data-education-path]');
        summary.hidden = !levels.length;
        summary.textContent = levels.map(card => card.dataset.cardTitle).join(' → ') + '. Upload a certificate in each card.';
        const otherSchools = root.querySelector('[data-other-schools]');
        if (otherSchools) {
            const otherRows = [...otherSchools.querySelectorAll('[data-other-school]')];
            for (const row of otherRows) row.hidden = path.includes(row.dataset.otherSchool);
            otherSchools.hidden = otherRows.every(row => row.hidden);
        }
        const banner = root.querySelector('[data-bachelor-note]');
        if (banner) banner.hidden = highest.value !== '13';
    }

    function showErrors(problem) {
        for (const message of form.querySelectorAll('[data-field-error]')) message.textContent = '';
        for (const field of form.querySelectorAll('[aria-invalid="true"]')) field.removeAttribute('aria-invalid');
        errorBox.textContent = problem ? Object.values(problem.fields || {}).flat().join(' ') || problem.message : '';
        errorBox.hidden = !problem;
        if (!problem) return;
        root.dispatchEvent(new Event('student-validation-error', { bubbles: true }));
        let first;
        for (const [key, errors] of Object.entries(problem.fields || {})) {
            const inline = [...form.querySelectorAll('[data-field-error]')].find(node => node.dataset.fieldError === key);
            if (inline) {
                inline.textContent = errors[0];
                const input = inline.parentElement.querySelector('input, select');
                if (input && !first) first = input;
                input?.setAttribute('aria-invalid', 'true');
            } else if (key.startsWith('program_sub_level') || key === 'education_level_id') {
                first ??= highest;
                highest.setAttribute('aria-invalid', 'true');
            }
        }
        first?.focus();
    }

    highest.addEventListener('change', syncCards);
    form.elements.also_class12.addEventListener('change', syncCards);
    form.elements.diploma_instead.addEventListener('change', syncCards);
    root.querySelector('[data-select-bachelor]')?.addEventListener('click', () => {
        highest.value = '4';
        highest.dispatchEvent(new Event('change', { bubbles: true }));
        highest.focus();
    });
    for (const scheme of form.querySelectorAll('select[id^="scheme-"]')) {
        const max = scheme.closest('[data-education-card]').querySelector('input[name$="[max_score]"]');
        function syncMaximum() {
            const label = scheme.selectedOptions[0]?.textContent || '';
            const scale = /percent|%/i.test(label) ? '100' : label.match(/(?:out of|scale of|\/)\s*(100|10|4)\b/i)?.[1];
            max.closest('.fld').hidden = !scheme.value || !!scale;
            if (scale) max.value = scale;
        }
        scheme.addEventListener('change', syncMaximum);
        syncMaximum();
    }
    syncCards();

    let saving = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        saving = true;
        showErrors();
        const buttons = form.querySelectorAll('button[type="submit"]');
        for (const button of buttons) button.disabled = true;
        try {
            const payload = await request(root.dataset.saveUrl, new FormData(form));
            root.querySelector('[data-education-saved]').textContent = payload.success;
            form.dispatchEvent(new Event('student-form-saved', { bubbles: true }));
            if (event.submitter?.value === 'continue' && root.closest('.tab-pane').classList.contains('active')) {
                bootstrap.Tab.getOrCreateInstance(document.getElementById('step3-tab')).show();
            }
        } catch (problem) {
            showErrors(problem);
        } finally {
            saving = false;
            for (const button of buttons) button.disabled = false;
        }
    });

    root.addEventListener('change', async event => {
        const input = event.target;
        if (!input.matches('[data-certificate]') || !input.files.length) return;
        const data = new FormData();
        data.set('tab6', 'tab6');
        data.set('visa_document_type', input.dataset.certificate);
        data.append('document[]', input.files[0]);
        showErrors();
        input.disabled = true;
        try {
            await request(root.dataset.saveUrl, data);
            root.dispatchEvent(new Event('student-record-changed', { bubbles: true }));
            const response = await request(root.dataset.documentUrl);
            const files = response.documents.concat(response.student_documents_data);
            const certificate = files.find(file => String(file.document_type) === input.dataset.certificate && file.view_url);
            const link = input.parentElement.querySelector('[data-certificate-link]');
            if (certificate) {
                input.parentElement.querySelector('[data-certificate-name]').textContent = certificate.image_name;
                input.parentElement.querySelector('[data-pick-certificate]').textContent = 'Replace';
                link.href = certificate.view_url;
                link.hidden = false;
                const remove = input.parentElement.querySelector('[data-certificate-delete]');
                remove.dataset.id = certificate.id;
                remove.hidden = false;
            }
        } catch (problem) {
            showErrors(problem);
        } finally {
            // Allow the same file to be selected again after a failed upload.
            input.value = '';
            input.disabled = false;
        }
    });

    root.addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (button?.matches('[data-school-edit]')) {
            const editor = button.closest('article').querySelector('form');
            editor.hidden = !editor.hidden;
            if (!editor.hidden) editor.elements.name.focus();
        }
        if (button?.matches('[data-school-remove]') && window.confirm('Remove this school?')) {
            try {
                await request(button.dataset.schoolRemove);
                root.dispatchEvent(new Event('student-record-changed', { bubbles: true }));
                button.closest('article').remove();
                syncCards();
            } catch (problem) {
                showErrors(problem);
            }
        }
        if (button?.matches('[data-profile-step="1"]')) {
            bootstrap.Tab.getOrCreateInstance(document.getElementById('step1-tab')).show();
        }
    });

    root.addEventListener('submit', async event => {
        const editor = event.target;
        if (!editor.matches('[data-other-school-form]')) return;
        event.preventDefault();
        const message = editor.querySelector('[data-other-school-error]');
        message.hidden = true;
        const submit = editor.querySelector('[type="submit"]');
        if (submit.disabled) return;
        submit.disabled = true;
        try {
            await request(editor.action, new FormData(editor));
            editor.dispatchEvent(new Event('student-form-saved', { bubbles: true }));
            const article = editor.closest('article');
            article.querySelector('.t').textContent = editor.elements.name.value;
            article.querySelector('.m').textContent = editor.elements.lead_documents_id.selectedOptions[0].textContent;
            article.querySelector('.m').classList.remove('miss');
            editor.hidden = true;
        } catch (problem) {
            message.textContent = Object.values(problem.fields || {}).flat().join(' ') || problem.message;
            message.hidden = false;
        } finally {
            submit.disabled = false;
        }
    });
};
