(() => {
    const root = document.querySelector('[data-oel-page]');
    const page = root?.dataset.oelPage;
    if (!page || root.dataset.workspaceBound) return;
    root.dataset.workspaceBound = 'true';

    function run(name, init, container) {
        try {
            init(container);
        } catch (error) {
            console.error('[OEL workspace] ' + name, error);
        }
    }

    let caseRequest;
    const casePanel = root.querySelector('[data-case-panel]');
    const toastEl = root.querySelector('[data-toast]');
    let toastTimer;

    function toast(message) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.add('on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('on'), 1800);
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
    }

    async function loadUniversityCourses(select, universityId, selectedId) {
        if (!select || !universityId) return;
        try {
            const response = await fetch(root.dataset.coursesEndpoint, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({university_id: universityId}),
            });
            const data = await response.json().catch(() => ({}));
            select.innerHTML = '<option value="">Select course</option>' + (data.program || []).map(item => `<option value="${item.id}"${String(item.id) === String(selectedId) ? ' selected' : ''}>${escapeHtml(item.name)}</option>`).join('');
        } catch (error) {
            select.innerHTML = '<option value="">Select course</option>';
        }
    }

    async function loadOfferCourses(form, universityId, selectedId) {
        const select = form?.querySelector('[data-offer-course]');
        if (!select) return;
        select.innerHTML = '<option value="">Select</option>';
        if (!universityId) return;
        try {
            const url = new URL(root.dataset.offerCoursesEndpoint);
            url.searchParams.set('university_id', universityId);
            url.searchParams.set('sba_id', form?.dataset.sbaId || '');
            const response = await fetch(url, {headers: {'Accept': 'application/json'}});
            const data = await response.json().catch(() => ({}));
            select.innerHTML = '<option value="">Select</option>' + (data.courses || []).map(item => `<option value="${item.id}"${String(item.id) === String(selectedId) ? ' selected' : ''}>${escapeHtml(item.name)}</option>`).join('');
        } catch (error) {
            select.innerHTML = '<option value="">Select</option>';
        }
    }

    function initTab(container) {
        const content = container?.querySelector('[data-tab-content]');
        if (!content) return;
        switch (content.dataset.tabContent) {
            case 'journey': run('journey', initStepForm, content); break;
            case 'payments': run('payments', initPayments, content); break;
            case 'documents': run('documents', initDocuments, content); break;
            // Overview and applications have no controls to initialize.
        }
    }

    function initDocuments(container) {
        const table = container?.querySelector('table');
        if (!table) return;
        table.querySelectorAll('a[target="_blank"]').forEach(link => {
            const name = link.closest('tr')?.querySelector('[data-l="Document"]')?.textContent;
            if (name) link.setAttribute('aria-label', 'View ' + name);
        });
    }

    function initPayments(container) {
        const form = container?.querySelector('[data-add-payment-form]');
        if (!form) return;
        paymentSummary(form);
    }

    function initStepForm(container) {
        const form = container?.querySelector('[data-journey-form]');
        if (!form) return;
        form.querySelectorAll('[data-course-select]').forEach(select => {
            loadUniversityCourses(select, select.dataset.university, select.dataset.selected);
        });
        const offerUniversity = form.querySelector('[data-offer-university]');
        const offerCourse = form.querySelector('[data-offer-course]');
        if (offerUniversity?.value && offerCourse) {
            loadOfferCourses(form, offerUniversity.value, offerCourse.dataset.selected || '');
        }
    }

    function addUniversityChip(id, name) {
        const chips = casePanel.querySelector('[data-uni-chips]');
        if (!chips || !id || chips.querySelector(`[data-chip-uni="${id}"]`)) return;
        chips.querySelector('[data-uni-empty]')?.remove();
        const chip = document.createElement('span');
        chip.className = 'chip';
        chip.dataset.chipUni = id;
        chip.innerHTML = `${escapeHtml(name)}<button type="button" data-rmuni="${id}" aria-label="Remove ${escapeHtml(name)}">&#10005;</button><input type="hidden" name="collegeValues[]" value="${id}">`;
        chips.append(chip);
    }

    let uniTimer;
    let uniRequest;

    async function searchUniversities(input) {
        const results = input?.closest('.fld')?.querySelector('[data-uni-results]');
        if (!results) return;
        uniRequest?.abort();
        const active = new AbortController();
        uniRequest = active;
        try {
            const url = new URL(root.dataset.universitySearchEndpoint);
            url.searchParams.set('q', input.value.trim());
            const response = await fetch(url, {signal: active.signal, headers: {'Accept': 'application/json'}});
            const data = await response.json().catch(() => ({}));
            if (active.signal.aborted) return;
            const chips = casePanel.querySelector('[data-uni-chips]');
            const added = new Set([...(chips?.querySelectorAll('[data-chip-uni]') || [])].map(el => el.dataset.chipUni));
            const items = (data.results || []).filter(item => !added.has(String(item.id)));
            results.innerHTML = items.length
                ? items.map(item => `<button type="button" class="it" style="width:100%" data-pick-uni="${item.id}" data-name="${escapeHtml(item.text)}">${escapeHtml(item.text)}</button>`).join('')
                : '<p class="empty">No matches.</p>';
            results.hidden = false;
        } catch (error) {
            if (error.name !== 'AbortError') results.hidden = true;
        }
    }

    function removeUniversityChip(button) {
        const chip = button?.closest('[data-chip-uni]');
        if (!chip) return;
        chip.remove();
        const chips = casePanel.querySelector('[data-uni-chips]');
        if (chips && !chips.querySelector('[data-chip-uni]')) {
            const empty = document.createElement('div');
            empty.className = 'note n-info';
            empty.dataset.uniEmpty = '';
            empty.textContent = 'No university selected yet.';
            chips.append(empty);
        }
    }

    function showJourneyErrors(form, errors) {
        if (!form) return;
        form.querySelectorAll('[data-field-error]').forEach(el => el.remove());
        const ferr = form.querySelector('[data-ferr]');
        let shown = false;
        Object.keys(errors || {}).forEach(key => {
            const field = form.querySelector(`[name="${key}"], [name="${key}[]"]`);
            const message = Array.isArray(errors[key]) ? errors[key][0] : errors[key];
            if (field) {
                const note = document.createElement('div');
                note.className = 'hint';
                note.dataset.fieldError = '';
                note.style.color = 'var(--bad)';
                note.textContent = message;
                (field.closest('.fld') || field.parentElement)?.append(note);
                shown = true;
            }
        });
        if (ferr) {
            ferr.hidden = shown;
            if (!shown) ferr.textContent = 'Check the fields and try again.';
        }
    }

    async function saveJourneyStep(form) {
        const button = form?.querySelector('button[type="submit"]');
        if (!form?.elements || button?.disabled) return;
        button?.setAttribute('disabled', '');
        const ferr = form.querySelector('[data-ferr]');
        if (ferr) ferr.hidden = true;
        form.querySelectorAll('[data-field-error]').forEach(el => el.remove());
        try {
            const response = await fetch(root.dataset.saveEndpoint, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json'},
                body: new FormData(form),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                showJourneyErrors(form, data.errors);
                toast(data.message || 'Save failed');
                return;
            }
            const step = Number(form.dataset.step);
            let stay = step === 3 && data.status === 'Rejected';
            let message = 'Saved';
            if (step === 7) {
                const visaStatus = new FormData(form).get('visa_application');
                if (visaStatus === 'Rejected') { stay = true; message = 'Saved — travel steps locked'; }
                else if (visaStatus === 'Inprogress') { stay = true; message = 'Saved — waiting for visa decision'; }
            }
            toast(message);
            document.dispatchEvent(new CustomEvent('apply360:saved'));
            const url = new URL(location.href);
            url.searchParams.set('step', stay ? step : step + 1);
            loadCase(url);
        } catch (error) {
            toast('Save failed');
        } finally {
            button?.removeAttribute('disabled');
        }
    }

    async function uploadOfferDocument(form) {
        if (!form) return;
        const files = form.querySelector('#document')?.files || [];
        const formData = new FormData(form);
        for (const file of files) formData.append('images[]', file);
        const errorEl = casePanel.querySelector('[data-offer-upload-error]');
        if (errorEl) errorEl.hidden = true;
        try {
            const response = await fetch(root.dataset.saveEndpoint, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json'},
                body: formData,
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error('upload failed');
            document.dispatchEvent(new CustomEvent('apply360:saved'));
            toast('Document uploaded');
            const rows = casePanel.querySelector('[data-offer-doc-rows]');
            if (rows && Array.isArray(data.table_three_sixtee_image)) {
                rows.innerHTML = data.table_three_sixtee_image.length
                    ? data.table_three_sixtee_image.map(row => `<tr><td data-l="#">${row.id}</td><td data-l="Document">${escapeHtml(row.program_name || '')}</td><td data-l="File"><a href="${root.dataset.assetBase}${row.image || ''}" target="_blank">View</a></td></tr>`).join('')
                    : '<tr><td colspan="3" class="empty">No documents uploaded yet.</td></tr>';
            }
        } catch (error) {
            if (errorEl) { errorEl.hidden = false; errorEl.textContent = 'Upload failed. Check the file and try again.'; }
            toast('Upload failed');
        }
    }

    async function loadVisaSubDocuments(select, documentTypeId) {
        if (!select) return;
        select.innerHTML = '<option value="">Select</option>';
        if (!documentTypeId) return;
        try {
            const url = new URL(root.dataset.visaSubDocumentEndpoint);
            url.searchParams.set('visa_document_id', documentTypeId);
            const response = await fetch(url, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            const data = await response.json().catch(() => ({}));
            select.innerHTML = '<option value="">Select</option>' + (data.data || []).map(item => `<option value="${item.id}">${escapeHtml(item.name)}</option>`).join('');
        } catch (error) {
            select.innerHTML = '<option value="">Select</option>';
        }
    }

    async function deleteVisaDocument(button) {
        if (!button || !confirm('Delete this document? This cannot be undone.')) return;
        const row = button.closest('[data-doc-row]');
        try {
            const url = new URL(root.dataset.deleteVisaDocumentEndpoint);
            url.searchParams.set('id', button.dataset.delVisaDoc);
            const sbaId = button.closest('form')?.dataset.sbaId;
            if (sbaId) url.searchParams.set('sba_id', sbaId);
            const response = await fetch(url, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) throw new Error('delete failed');
            row?.remove();
            document.dispatchEvent(new CustomEvent('apply360:saved'));
            toast('Document deleted');
        } catch (error) {
            toast('Delete failed');
        }
    }

    function refreshCase() {
        document.dispatchEvent(new CustomEvent('apply360:saved'));
        loadCase(new URL(location.href));
    }

    async function addPayment(form) {
        const button = form?.querySelector('button[type="submit"]');
        if (!form?.elements || button?.disabled) return;
        const errorEl = form.querySelector('[data-pay-error]');
        const {master_service, paymentMode, amount, discount} = form.elements;
        if (!master_service || !paymentMode || !amount || !discount || !errorEl) return;
        const errors = [];
        if (!master_service.value) errors.push('Choose a service.');
        if (!paymentMode.value) errors.push('Choose a payment mode.');
        if (!amount.checkValidity()) errors.push('Enter an amount above zero with up to two decimal places.');
        if (!discount.checkValidity() || Number(discount.value) > Number(amount.value)) {
            errors.push('Enter a discount in whole rupees between zero and the amount.');
        }
        if (errors.length) {
            errorEl.hidden = false;
            errorEl.textContent = errors.join(' ');
            return;
        }
        button?.setAttribute('disabled', '');
        if (errorEl) errorEl.hidden = true;
        try {
            const response = await fetch(root.dataset.savePaymentEndpoint, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json'},
                body: new FormData(form),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.status) {
                const message = (data.errors && Object.values(data.errors).flat().join(' ')) || data.message || 'Check the fields and try again.';
                if (errorEl) { errorEl.hidden = false; errorEl.textContent = message; }
                toast(message);
                return;
            }
            toast('Payment added');
            refreshCase();
        } catch (error) {
            if (errorEl) { errorEl.hidden = false; errorEl.textContent = 'Save failed. Try again.'; }
            toast('Save failed');
        } finally {
            button?.removeAttribute('disabled');
        }
    }

    async function markPaymentPaid(button) {
        if (!button || button.disabled) return;
        button.setAttribute('disabled', '');
        try {
            const response = await fetch(root.dataset.markPaidEndpoint, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json'},
                body: new URLSearchParams({id: button.dataset.markPaid}),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) throw new Error(data.message || 'Failed');
            toast('Marked as paid');
            refreshCase();
        } catch (error) {
            toast(error.message || 'Could not mark as paid');
            button.removeAttribute('disabled');
        }
    }

    async function deletePayment(button) {
        if (!button || button.disabled || !confirm('Delete this payment entry? This cannot be undone.')) return;
        button.setAttribute('disabled', '');
        try {
            const url = new URL(root.dataset.deletePaymentEndpoint);
            url.searchParams.set('score_id', button.dataset.deletePayment);
            const response = await fetch(url, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) throw new Error(data.message || 'Failed');
            toast('Entry deleted');
            refreshCase();
        } catch (error) {
            toast(error.message || 'Delete failed');
            button.removeAttribute('disabled');
        }
    }

    async function loadCase(url) {
        if (!casePanel || !url?.searchParams.has('student')) return;
        caseRequest?.abort();
        const active = new AbortController();
        caseRequest = active;
        casePanel.setAttribute('aria-busy', 'true');
        const endpoint = new URL(root.dataset.caseEndpoint.replace('STUDENT', url.searchParams.get('student')));
        endpoint.search = url.search;
        endpoint.searchParams.delete('back');
        try {
            const response = await fetch(endpoint, {signal: active.signal});
            if (!response.ok || response.redirected) throw Error('Unable to open tab');
            const html = await response.text();
            if (active.signal.aborted) return;
            history.replaceState(null, '', url);
            casePanel.innerHTML = html;
            root.querySelectorAll('.nav2 a').forEach(link => {
                const next = new URL(link.href);
                next.searchParams.set('tab', url.searchParams.get('tab') || 'overview');
                link.href = next;
            });
            run('tab', initTab, casePanel);
        } catch (error) {
            if (!active.signal.aborted) toast('Unable to open tab. Try again.');
        } finally {
            if (!active.signal.aborted) casePanel.removeAttribute('aria-busy');
        }
    }

    function initPagination(container) {
        const pager = container?.querySelector('[data-current]');
        if (!pager) return;
        const current = Number(pager.dataset.current);
        for (const button of pager.querySelectorAll('[data-page]')) {
            if (Number(button.dataset.page) === current) button.setAttribute('aria-label', 'Current page ' + current);
        }
    }

    function initList(container) {
        const list = container?.querySelector('[data-oel-page="student-list"]');
        const results = list?.querySelector('[data-results]');
        if (!results) return;
        const filters = list.querySelector('[data-list-filters]');
        const error = list.querySelector('[data-list-error]');
        let pending, timer;
        let desired = new URL(location.href);

        function sync(url, counts) {
            for (const field of filters?.elements || []) {
                if (field.name) field.value = url.searchParams.get(field.name) || (field.name === 'sort' ? 'new' : '');
            }
            root.querySelectorAll('[data-view]').forEach(chip => {
                chip.setAttribute('aria-pressed', chip.dataset.view === (url.searchParams.get('view') || 'all'));
                const badge = chip.querySelector('b');
                if (counts && badge) badge.textContent = (counts[chip.dataset.view] || 0).toLocaleString('en-IN');
            });
        }

        async function load(url, mode) {
            clearTimeout(timer);
            pending?.abort();
            const active = new AbortController();
            pending = active;
            desired = url;
            const endpoint = new URL(root.dataset.listEndpoint);
            endpoint.search = url.search;
            results.inert = true;
            results.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(endpoint, {signal: active.signal, headers: {Accept:'application/json'}});
                if (!response.ok || response.redirected) throw Error('List unavailable');
                const data = await response.json();
                if (active.signal.aborted) return;
                if (data.page !== Number(url.searchParams.get('page') || 1)) url.searchParams.set('page', data.page);
                if (mode) history[mode](null, '', url);
                results.innerHTML = data.html;
                run('pagination', initPagination, results);
                sync(url, data.counts);
                if (error) error.hidden = true;
            } catch (e) {
                if (active.signal.aborted) return;
                if (error) error.hidden = false;
                desired = new URL(location.href);
                sync(desired);
            } finally {
                if (pending === active) {
                    results.inert = false;
                    results.removeAttribute('aria-busy');
                }
            }
        }

        function apply(changes = {}, mode = 'pushState') {
            const url = new URL(desired);
            url.searchParams.delete('page');
            for (const [key, value] of (filters ? new FormData(filters) : [])) {
                if (value.trim()) url.searchParams.set(key, value.trim());
                else url.searchParams.delete(key);
            }
            for (const [key, value] of Object.entries(changes)) url.searchParams.set(key, value);
            load(url, mode);
        }

        function openStudent(row) {
            const target = new URL(filters?.action || location.pathname, location.origin);
            target.searchParams.set('student', row.dataset.student);
            target.searchParams.set('tab', row.dataset.tab);
            target.searchParams.set('back', location.href);
            location.assign(target);
        }
        window.addEventListener('popstate', () => load(new URL(location.href), null));
        window.addEventListener('pageshow', event => {
            if (event.persisted) load(new URL(location.href), null);
        });
        function initFilters(container) {
            const form = container?.querySelector('[data-list-filters]');
            if (!form?.elements) return;
            form.addEventListener('submit', event => { event.preventDefault(); apply(); });
            form.elements.q?.addEventListener('input', () => {
                pending?.abort();
                clearTimeout(timer);
                timer = setTimeout(() => apply({}, 'replaceState'), 250);
            });
        }
        run('filters', initFilters, list);
        run('pagination', initPagination, results);
        root.addEventListener('change', event => {
            if (event.target.name === 'size') apply({size:event.target.value});
            else if (event.target.matches('select')) apply();
        });
        results.addEventListener('keydown', event => {
            if (event.key === 'Enter' && event.target.matches('[data-student]')) openStudent(event.target);
        });
        root.addEventListener('click', event => {
            const el = event.target.closest('[data-student],[data-view],[data-page],[data-clear-filters]');
            if (!el) return;
            if (el.dataset.student) openStudent(el);
            else if (el.dataset.page) apply({page:el.dataset.page});
            else if (el.dataset.view) apply({view:el.dataset.view});
            else load(new URL(filters?.action || location.pathname, location.origin), 'pushState');
        });
    }

    const money = value => new Intl.NumberFormat('en-IN', {style:'currency', currency:'INR'}).format(value);
    function paymentSummary(form, usePrice = false) {
        const fields = form?.elements;
        if (!fields?.master_service || !fields.amount || !fields.discount || !fields.paymentMode) return;
        const option = fields.master_service.selectedOptions?.[0];
        const price = option?.dataset.price || '';
        if (usePrice && !fields.amount.dataset.manual) fields.amount.value = price;
        const amount = fields.amount.valueAsNumber || 0;
        const discount = fields.discount.valueAsNumber || 0;
        const mode = fields.paymentMode.value;
        const hint = form.querySelector('.price-hint');
        const label = hint?.querySelector('span');
        if (hint) hint.hidden = !price || !fields.amount.dataset.manual || amount === Number(price);
        if (label) label.textContent = 'Standard price ' + money(price) + ' \u00b7';
        const warning = form.querySelector('[data-duplicate]');
        if (warning) warning.hidden = option?.dataset.paid !== '1';
        const amountOutput = form.querySelector('[data-amount]');
        if (amountOutput) amountOutput.textContent = money(amount);
        const discountOutput = form.querySelector('[data-discount]');
        if (discountOutput) discountOutput.textContent = '\u2212 ' + money(discount);
        const totalOutput = form.querySelector('[data-total]');
        if (totalOutput) totalOutput.textContent = money((Math.round(amount * 100) - Math.round(discount * 100)) / 100);
        const modeOutput = form.querySelector('[data-mode]');
        if (modeOutput) modeOutput.textContent = !mode ? 'Choose a payment mode.' :
            mode === 'Pay later' ? 'Will be added as DUE.' : 'Will be recorded as PAID by ' + mode + '.';
    }

    function onReset(event) {
        const form = event.target;
        if (!form.matches('[data-add-payment-form]') || !form.elements?.amount) return;
        delete form.elements.amount.dataset.manual;
        const error = form.querySelector('[data-pay-error]');
        if (error) error.hidden = true;
        setTimeout(() => form.elements.master_service?.dispatchEvent(new Event('change', {bubbles:true})), 0);
    }

    function onInput(event) {
        if (event.target.matches('[data-uni-search]')) {
            clearTimeout(uniTimer);
            uniRequest?.abort();
            const input = event.target;
            uniTimer = setTimeout(() => searchUniversities(input), 300);
            return;
        }
        const form = event.target.closest('[data-add-payment-form]');
        if (!form) return;
        if (event.target.name === 'amount') {
            if (event.target.value) event.target.dataset.manual = 'true';
            else delete event.target.dataset.manual;
        }
        paymentSummary(form);
    }

    function onChange(event) {
        const target = event.target;
        if (target.matches('[data-status-select]')) {
            const wrap = casePanel.querySelector(`[data-remarks-wrap="${target.dataset.course}"]`);
            if (wrap) wrap.style.display = ['rejected', 'in_progress'].includes(target.value) ? '' : 'none';
            return;
        }
        if (target.matches('[data-offer-university]')) {
            loadOfferCourses(target.closest('form'), target.value, '');
            return;
        }
        if (target.name === 'fees_details' && target.closest('[data-journey-form]')) {
            casePanel.querySelectorAll('[data-fee-prepaid-fields]').forEach(el => el.style.display = target.value === 'Prepaid' ? '' : 'none');
            return;
        }
        if (target.id === 'fee_payment_by') {
            const field = casePanel.querySelector('[data-fee-agent-field]');
            if (field) field.style.display = target.value === 'agent' ? '' : 'none';
            return;
        }
        if (target.matches('[data-visa-agent-type]')) {
            const agentField = casePanel.querySelector('[data-visa-agent-field]');
            const manualField = casePanel.querySelector('[data-visa-manual-field]');
            if (agentField) agentField.style.display = target.value === 'agent' ? '' : 'none';
            if (manualField) manualField.style.display = target.value === 'manual' ? '' : 'none';
            return;
        }
        if (target.matches('[data-visa-document-type]')) {
            loadVisaSubDocuments(casePanel.querySelector('#visa_sub_document_type'), target.value);
            return;
        }
        if (target.name === 'hand_holding' && target.closest('[data-journey-form]')) {
            const field = casePanel.querySelector('[data-handholding-agent]');
            if (field) field.style.display = target.value === 'yes' ? '' : 'none';
            return;
        }
        if (target.name === 'visa_application' && target.closest('[data-journey-form]')) {
            const rejectedNote = casePanel.querySelector('[data-visa-rejected-note]');
            const rejectedReason = casePanel.querySelector('[data-visa-rejected-reason]');
            const acceptedNote = casePanel.querySelector('[data-visa-accepted-note]');
            if (rejectedNote) rejectedNote.style.display = target.value === 'Rejected' ? '' : 'none';
            if (rejectedReason) rejectedReason.style.display = target.value === 'Rejected' ? '' : 'none';
            if (acceptedNote) acceptedNote.style.display = target.value === 'Accepted' ? '' : 'none';
            return;
        }
        if (target.matches('[data-pay-service]')) {
            if (!target.form) return;
            const option = target.selectedOptions?.[0];
            paymentSummary(target.form, true);
            const needsUniversity = option?.dataset.name === 'University Application Fee';
            if (!needsUniversity) {
                target.form.querySelectorAll('[data-pay-university], [data-pay-program], #psvcprog')
                    .forEach(field => { field.value = ''; });
            }
            casePanel.querySelector('[data-pay-university-field]')?.toggleAttribute('hidden', !needsUniversity);
            casePanel.querySelector('[data-pay-program-field]')?.toggleAttribute('hidden', !needsUniversity);
            return;
        }
        if (target.matches('[data-pay-university]')) {
            const option = target.selectedOptions?.[0];
            const programField = casePanel.querySelector('#psvcprog');
            const programInput = casePanel.querySelector('[data-pay-program]');
            if (programField) programField.value = option?.dataset.programName || '';
            if (programInput) programInput.value = option?.dataset.program || '';
            return;
        }
        if (target.closest('[data-add-payment-form]')) paymentSummary(target.form);
    }

    function onSubmit(event) {
        if (event.target.matches('[data-journey-form]')) {
            event.preventDefault();
            saveJourneyStep(event.target);
            return;
        }
        if (event.target.matches('[data-add-payment-form]')) {
            event.preventDefault();
            addPayment(event.target);
        }
    }

    function onClick(event) {
        if (event.target.closest('[data-standard]')) {
            const form = event.target.closest('form');
            if (!form?.elements?.amount) return;
            delete form.elements.amount.dataset.manual;
            paymentSummary(form, true);
            return;
        }
        const pickUni = event.target.closest('[data-pick-uni]');
        if (pickUni) {
            addUniversityChip(pickUni.dataset.pickUni, pickUni.dataset.name);
            const field = pickUni.closest('.fld');
            if (field) {
                const search = field.querySelector('[data-uni-search]');
                if (search) search.value = '';
                const results = field.querySelector('[data-uni-results]');
                if (results) { results.hidden = true; results.innerHTML = ''; }
            }
            return;
        }
        if (!event.target.closest('[data-uni-search], [data-uni-results]')) {
            casePanel.querySelectorAll('[data-uni-results]').forEach(el => { el.hidden = true; });
        }
        const rmuni = event.target.closest('[data-rmuni]');
        if (rmuni) {
            removeUniversityChip(rmuni);
            return;
        }
        const uploadOffer = event.target.closest('[data-upload-offer]');
        if (uploadOffer) {
            uploadOfferDocument(uploadOffer.closest('form'));
            return;
        }
        const pwToggle = event.target.closest('[data-pw-toggle]');
        if (pwToggle) {
            const input = casePanel.querySelector('#' + pwToggle.dataset.pwToggle);
            if (input) {
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                pwToggle.textContent = showing ? 'Show' : 'Hide';
            }
            return;
        }
        const delVisaDoc = event.target.closest('[data-del-visa-doc]');
        if (delVisaDoc) {
            deleteVisaDocument(delVisaDoc);
            return;
        }
        const markPaid = event.target.closest('[data-mark-paid]');
        if (markPaid) {
            markPaymentPaid(markPaid);
            return;
        }
        const deletePay = event.target.closest('[data-delete-payment]');
        if (deletePay) {
            deletePayment(deletePay);
            return;
        }
        const viewPay = event.target.closest('[data-view-payment]');
        if (viewPay) {
            casePanel.querySelector(`[data-payment-detail="${viewPay.dataset.viewPayment}"]`)?.toggleAttribute('hidden');
            return;
        }
        const target = event.target.closest('[data-case-tab], [data-case-step]');
        if (!target) return;
        event.preventDefault();
        const url = new URL(location.href);
        if (target.dataset.caseTab) {
            url.searchParams.set('tab', target.dataset.caseTab);
            url.searchParams.delete('step');
        } else {
            url.searchParams.set('step', target.dataset.caseStep);
        }
        loadCase(url);
    }

    function initStudent(container) {
        const panel = container?.querySelector('[data-oel-page="student-show"] [data-case-panel]');
        if (!panel) return;
        // The panel survives tab swaps. Its child controls do not.
        panel.addEventListener('reset', onReset);
        panel.addEventListener('input', onInput);
        panel.addEventListener('change', onChange);
        panel.addEventListener('submit', onSubmit);
        panel.addEventListener('click', onClick);
        run('tab', initTab, panel);
    }

    if (page === 'student-list') run(page, initList, document);
    if (page === 'student-show') run(page, initStudent, document);
})();
