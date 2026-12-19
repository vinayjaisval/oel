(() => {
    const root = document.querySelector('#add-lead');
    if (!root) return;

    const forms = [...root.querySelectorAll('.lead-form')];
    const steps = [...root.querySelectorAll('.steps button')];
    const country = root.querySelector('[name="country_id"]');
    const province = root.querySelector('[name="province_id"]');
    const interested = root.querySelector('[name="interested"]');
    let availableStep = 1;
    let saving = false;
    let statesRequest;

    function showStep(step) {
        forms.forEach((form, index) => { form.hidden = index !== step - 1; });
        steps.forEach((button, index) => {
            const current = index === step - 1;
            button.disabled = index >= availableStep;
            button.classList.toggle('cur', current);
            button.classList.toggle('done', index < step - 1);
            button.toggleAttribute('aria-current', current);
            if (current) button.setAttribute('aria-current', 'step');
            button.querySelector('.n').textContent = index < step - 1 ? '\u2713' : index + 1;
        });
        steps[step - 1].focus({ preventScroll: true });
    }

    function syncPreferences() {
        root.querySelectorAll('[data-preference]').forEach(field => {
            field.hidden = interested.value !== '2';
        });
    }

    async function loadStates(selected = '') {
        statesRequest?.abort();
        const request = new AbortController();
        statesRequest = request;
        const error = root.querySelector('#add-lead-states-error');
        error.hidden = true;
        province.replaceChildren(new Option('Select state / province', ''));
        if (!country.value) return;

        const url = new URL(root.dataset.statesUrl, location.href);
        url.searchParams.set('country_id', country.value);
        try {
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok || response.redirected) throw new Error('Could not load states.');
            const states = Object.entries(await response.json());
            if (request.signal.aborted) return;
            if (!states.length) province.options[0].text = 'No records found';
            states.forEach(([id, name]) => province.add(new Option(name, id)));
            if (selected && states.some(([id]) => id === selected)) province.value = selected;
        } catch {
            if (request.signal.aborted) return;
            error.hidden = false;
        }
    }

    function showFormErrors(form, response) {
        const alert = form.querySelector('[data-form-error]');
        const errors = response.errors || {};
        let firstInvalid;
        form.querySelectorAll('[data-field-error]').forEach(error => {
            const name = error.dataset.fieldError;
            const field = form.elements.namedItem(name);
            const messages = errors[name];
            error.textContent = Array.isArray(messages) ? messages.join(' ') : (messages || '');
            if (error.textContent) {
                field.setAttribute('aria-invalid', 'true');
                if (!field.closest('[hidden]')) firstInvalid ||= field;
            } else {
                field.removeAttribute('aria-invalid');
            }
        });
        alert.textContent = firstInvalid
            ? 'Check the highlighted fields and try again.'
            : (response.message || 'Could not save this step. Try again.');
        alert.hidden = false;
        (firstInvalid || alert).focus();
    }

    root.addEventListener('click', event => {
        const button = event.target.closest('[data-add-step]');
        if (button && !saving) showStep(Number(button.dataset.addStep));
    });

    root.addEventListener('input', event => {
        const field = event.target;
        if (field.matches('[data-digits]')) {
            field.value = field.value.replace(/\D/g, '').slice(0, field.maxLength);
        }
        if (field.name === 'email') {
            const error = root.querySelector('[data-field-error="email"]');
            error.textContent = field.validity.valid ? '' : field.validationMessage;
            if (error.textContent) field.setAttribute('aria-invalid', 'true');
            else field.removeAttribute('aria-invalid');
        }
    });

    root.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('.lead-form')) return;
        event.preventDefault();
        if (saving) return;
        const step = Number(form.dataset.step);
        const saveOnly = event.submitter?.hasAttribute('data-save-only');
        const buttons = [...form.querySelectorAll('button[type=submit]')];
        const payload = new FormData(form);
        saving = true;
        buttons.forEach(button => { button.disabled = true; });
        form.querySelector('[data-form-error]').hidden = true;
        try {
            const response = await fetch(form.action, {
                method: form.method,
                body: payload,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || result.status !== true) {
                showFormErrors(form, result);
                return;
            }
            if (result.id) forms.forEach(item => { item.elements.namedItem('id').value = result.id; });
            form.querySelectorAll('[data-field-error]').forEach(error => { error.textContent = ''; });
            form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
            availableStep = Math.max(availableStep, Math.min(4, step + 1));

            if (window.Swal) {
                await window.Swal.fire({ title: 'Success!', text: result.message, icon: 'success' });
            } else {
                window.alert(result.message);
            }
            if (step === 4) location.assign(root.dataset.listUrl);
            else showStep(saveOnly ? step : step + 1);
        } catch {
            showFormErrors(form, {});
        } finally {
            saving = false;
            buttons.forEach(button => { button.disabled = false; });
        }
    });

    country.addEventListener('change', () => loadStates());
    interested.addEventListener('change', syncPreferences);
    loadStates(province.dataset.selected);
    syncPreferences();
})();
