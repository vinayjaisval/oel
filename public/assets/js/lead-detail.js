(() => {
    const root = document.querySelector('.oel-leads[data-lead-id]');
    if (!root) return;

    const cardWrap = root.querySelector('#lead-card-wrap');
    const errorEl = root.querySelector('#ll-error');
    const toastEl = root.querySelector('#toast');
    let toastTimer;
    let cardRequest;

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    function toast(message) {
        if (!toastEl || !message) return;
        toastEl.textContent = message;
        toastEl.classList.add('on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('on'), 2200);
    }

    function loadCard(url, mode) {
        cardRequest?.abort();
        const request = new AbortController();
        cardRequest = request;
        return fetch(url, { signal: request.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(response => {
                if (!response.ok || response.redirected) throw new Error('load failed');
                return response.text();
            })
            .then(html => {
                if (request.signal.aborted) return;
                cardWrap.innerHTML = html;
                syncPaybox();
                errorEl.hidden = true;
                if (mode === 'push') history.pushState(null, '', url);
                else if (mode === 'replace') history.replaceState(null, '', url);
            })
            .catch(() => { if (!request.signal.aborted) errorEl.hidden = false; });
    }

    function refreshCurrent() {
        return loadCard(location.href, 'none');
    }

    function postForm(url, formData) {
        return fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: formData,
        }).then(async response => {
            const data = await response.json().catch(() => ({}));
            return { ok: response.ok && !response.redirected, data };
        });
    }

    function postJson(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json', 'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        }).then(async response => {
            const data = await response.json().catch(() => ({}));
            return { ok: response.ok, data };
        });
    }

    let savingFollowup = false;

    function showFollowupErrors(form, errors = {}, message = '') {
        const summary = form.querySelector('#ld-fuerr');
        const unmatched = { ...errors };
        let firstInvalid;
        form.querySelectorAll('[data-followup-error]').forEach(error => {
            const name = error.dataset.followupError;
            const field = form.elements.namedItem(name);
            const messages = errors[name];
            error.textContent = Array.isArray(messages) ? messages.join(' ') : messages || '';
            if (error.textContent && !field.closest('[hidden]')) {
                field.setAttribute('aria-invalid', 'true');
                firstInvalid ||= field;
                delete unmatched[name];
            } else {
                field.removeAttribute('aria-invalid');
            }
        });
        summary.textContent = [message, ...Object.values(unmatched).flat()].filter(Boolean).join(' ');
        summary.hidden = !summary.textContent;
        if (firstInvalid || !summary.hidden) (firstInvalid || summary).focus();
    }

    function syncPaybox() {
        const form = root.querySelector('#ld-followup-form');
        if (!form) return;
        const fields = form.elements;
        const closed = fields.lead_status.value === '7';
        const mode = fields.paymentMode.value;
        const box = form.querySelector('#ld-paybox-inner');
        box.hidden = !closed;
        fields.next_calling_date.required = !closed && fields.lead_status.value !== '5';
        fields.comment.required = closed;
        fields.comment.labels[0].classList.toggle('req', closed);
        box.querySelectorAll('input, select').forEach(field => { field.disabled = !closed; });
        for (const name of ['paymentType', 'amount', 'paymentMode']) fields[name].required = closed;
        box.querySelectorAll('[data-payment-details]').forEach(section => {
            const visible = closed && (section.dataset.paymentDetails === 'bank'
                ? mode === 'Bank' : ['Cash', 'Cheque', 'COD'].includes(mode));
            section.hidden = !visible;
            const field = section.querySelector('input');
            field.required = visible;
            field.disabled = !visible;
        });
        form.querySelector('#fu-via-hint').hidden = mode !== 'Online';
    }

    function validateFollowup(form) {
        const fields = form.elements;
        const errors = {};
        form.querySelectorAll('[data-followup-error]').forEach(error => {
            const field = fields.namedItem(error.dataset.followupError);
            if (field.disabled) return;
            if (field.required && !field.value.trim()) {
                const label = field.labels[0].textContent.trim();
                errors[field.name] = `${label} is required.`;
            } else if (!field.validity.valid) {
                errors[field.name] = field.validationMessage;
            }
        });
        if (fields.lead_status.value === '7' && !errors.amount) {
            const amount = Number(fields.amount.value);
            const discount = Number(fields.discount.value);
            if (!Number.isSafeInteger(amount) || amount <= 0) errors.amount = 'Enter a positive whole-rupee service amount.';
            else if (!errors.discount && discount >= amount) errors.discount = 'The discount must leave a positive payment amount.';
        }
        return errors;
    }

    async function submitFollowup(form) {
        if (savingFollowup) return;
        const errors = validateFollowup(form);
        showFollowupErrors(form, errors);
        if (Object.keys(errors).length) return;
        const formData = new FormData(form);
        formData.set('comment', form.elements.comment.value.trim());
        const button = form.querySelector('[type=submit]');
        savingFollowup = true;
        button.disabled = true;
        try {
            const { ok, data } = await postForm(form.dataset.endpoint, formData);
            if (!ok) {
                showFollowupErrors(form, data.errors, data.message || 'Could not save follow-up.');
                return;
            }
            toast(data.message || 'Follow-up saved');
            await refreshCurrent();
        } catch {
            showFollowupErrors(form, {}, 'Could not save follow-up. Check your connection.');
        } finally {
            savingFollowup = false;
            button.disabled = false;
        }
    }

    function submitQuality(form) {
        postForm(form.dataset.endpoint ?? form.closest('#ld-quality-card').dataset.endpoint, new FormData(form)).then(({ ok, data }) => {
            toast(ok ? (data.message || 'Lead quality saved') : (data.message || 'Could not save quality.'));
            if (ok) refreshCurrent();
        }).catch(() => toast('Could not save quality — check your connection.'));
    }

    function submitEditStep(form) {
        const container = root.querySelector('#ld-edit-form');
        form.querySelectorAll('[data-err]').forEach(el => el.textContent = '');
        postForm(container.dataset.endpoint, new FormData(form)).then(({ ok, data }) => {
            if (!ok) {
                if (data.errors) {
                    Object.entries(data.errors).forEach(([key, messages]) => {
                        const el = form.querySelector(`[data-err="${key}"]`);
                        if (el) el.textContent = messages[0];
                    });
                }
                toast(data.message || 'Could not save — check the fields.');
                return;
            }
            toast(data.message || 'Saved');
            const tab = form.dataset.tab;
            if (tab === 'tab4') {
                refreshCurrent();
            } else {
                const nextStep = { tab1: 2, tab2: 3, tab3: 4 }[tab];
                goToStep(nextStep);
            }
        }).catch(() => toast('Could not save — check your connection.'));
    }

    function goToStep(step) {
        root.querySelectorAll('.ld-edit-step').forEach(el => { el.hidden = Number(el.id.split('-').pop()) !== step; });
        root.querySelectorAll('.steps [data-step-goto]').forEach(btn => {
            const buttonStep = Number(btn.dataset.stepGoto);
            btn.setAttribute('aria-current', buttonStep === step ? 'step' : 'false');
            btn.classList.toggle('cur', buttonStep === step);
            btn.classList.toggle('done', buttonStep < step);
            btn.querySelector('.n').textContent = buttonStep < step ? '\u2713' : buttonStep;
        });
    }

    function createProfile(url) {
        fetch(url, { redirect: 'follow' }).then(response => {
            const succeeded = response.redirected && response.url.includes('leads-lists');
            toast(succeeded ? 'Profile created' : 'Something went wrong');
            refreshCurrent();
        }).catch(() => toast('Something went wrong'));
    }

    root.addEventListener('submit', event => {
        const form = event.target;
        if (form.id === 'ld-followup-form') { event.preventDefault(); submitFollowup(form); return; }
        if (form.id === 'ld-quality-form') { event.preventDefault(); submitQuality(form); return; }
        if (form.classList.contains('ld-edit-step')) { event.preventDefault(); submitEditStep(form); }
    });

    root.addEventListener('change', event => {
        const target = event.target;
        if (target.id === 'fu-status' || target.id === 'fu-mode') { syncPaybox(); return; }
        if (target.id === 'fu-service') {
            target.form.elements.amount.value = target.selectedOptions[0]?.dataset.amount || '';
            return;
        }
        if (target.id === 'e-country') {
            const province = root.querySelector('#e-province');
            const endpoint = root.querySelector('#ld-edit-form')?.dataset.statesEndpoint;
            if (!province || !endpoint) return;
            province.innerHTML = '';
            fetch(endpoint + '?country_id=' + encodeURIComponent(target.value))
                .then(r => r.json())
                .then(data => {
                    Object.entries(data).forEach(([id, name]) => {
                        const opt = document.createElement('option');
                        opt.value = id; opt.textContent = name;
                        province.appendChild(opt);
                    });
                });
            return;
        }
        if (target.id === 'e-interested') {
            root.querySelectorAll('.ld-programoption').forEach(el => { el.hidden = target.value !== '2'; });
        }
    });

    root.addEventListener('click', event => {
        const tabBtn = event.target.closest('[data-tab-url]');
        if (tabBtn) { event.preventDefault(); loadCard(tabBtn.dataset.tabUrl, 'push'); return; }

        const stepBtn = event.target.closest('[data-step-goto]');
        if (stepBtn) { event.preventDefault(); goToStep(Number(stepBtn.dataset.stepGoto)); return; }

        const mkProfile = event.target.closest('#ld-mkprofile');
        if (mkProfile) { createProfile(mkProfile.dataset.url); return; }

        const resend = event.target.closest('.ld-resend');
        if (resend) {
            postJson(root.dataset.resendUrl, { payment_id: resend.dataset.id })
                .then(({ data }) => { toast(data.message); refreshCurrent(); });
            return;
        }

        const copy = event.target.closest('.ld-copylink');
        if (copy) {
            navigator.clipboard?.writeText(copy.dataset.link || '').catch(() => {});
            toast('Payment link copied');
            return;
        }

        const markPaid = event.target.closest('.ld-markpaid');
        if (markPaid) {
            postJson(root.dataset.markPaidUrl, { payment_id: markPaid.dataset.id })
                .then(({ data }) => { toast(data.message); refreshCurrent(); });
        }
    });

    window.addEventListener('popstate', () => loadCard(location.href, 'none'));

    syncPaybox();
})();
