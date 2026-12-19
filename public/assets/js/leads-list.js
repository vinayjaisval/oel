(() => {
    const root = document.querySelector('.oel-leads[data-list-endpoint]');
    if (!root) return;

    const body = root.querySelector('#ll-body');
    const errorEl = root.querySelector('#ll-error');
    const toastEl = root.querySelector('#toast');
    const dialog = root.querySelector('#ll-assignment');
    const confirm = root.querySelector('#ll-assignment-confirm');
    const cancel = root.querySelector('#ll-assignment-cancel');
    const assignmentError = root.querySelector('#ll-assignment-error');
    const selected = new Set();
    const quickKeys = ['chip', 'uppcoming_leads', 'missed_leads', 'profile', 'link_status', 'lead_status', 'lead_quality', 'assigned_status'];
    let params = new URLSearchParams(location.search);
    let request;
    let qTimer;
    let toastTimer;
    let assignment;
    let assigning = false;

    function toast(message) {
        toastEl.textContent = message;
        toastEl.classList.add('on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('on'), 1800);
    }

    function revealChip(chip) {
        if (!chip) return;
        const row = chip.closest('.chips');
        const bounds = row.getBoundingClientRect();
        const item = chip.getBoundingClientRect();
        const left = bounds.left + row.clientLeft;
        const right = left + row.clientWidth;
        if (item.left < left) row.scrollLeft += item.left - left;
        else if (item.right > right) row.scrollLeft += item.right - right;
    }

    function revealActiveChip() {
        revealChip(body.querySelector('.chips .chip[aria-pressed="true"]:not([data-chip-query=""])'));
    }

    function setParam(key, value) {
        if (value) params.set(key, value);
        else params.delete(key);
    }

    async function loadList({ navigate = true, restoreHistory = false } = {}) {
        clearTimeout(qTimer);
        request?.abort();
        const active = new AbortController();
        request = active;
        const endpoint = new URL(root.dataset.listEndpoint);
        endpoint.search = params.toString();

        try {
            const response = await fetch(endpoint, { signal: active.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok || response.redirected) throw new Error('load failed');
            const html = await response.text();
            if (active.signal.aborted) return;

            const oldFocus = document.activeElement;
            const focusedSearch = oldFocus.id === 'll-q';
            const start = focusedSearch ? oldFocus.selectionStart : null;
            const end = focusedSearch ? oldFocus.selectionEnd : null;
            const scroll = body.querySelector('.chips').scrollLeft;
            const moreOpen = !body.querySelector('#ll-more').hidden;

            body.innerHTML = html;
            if (!restoreHistory && moreOpen) {
                body.querySelector('#ll-more').hidden = false;
                body.querySelector('#ll-morebtn').setAttribute('aria-expanded', 'true');
            }
            body.querySelector('.chips').scrollLeft = scroll;
            if (!dialog.open && oldFocus.id) {
                const newFocus = document.getElementById(oldFocus.id);
                if (newFocus && body.contains(newFocus) && !newFocus.closest('[hidden]')) {
                    newFocus.focus({ preventScroll: true });
                    if (focusedSearch) newFocus.setSelectionRange(start, end);
                }
            } else if (!dialog.open && oldFocus.matches('.chip')) {
                body.querySelector('.chip[aria-pressed="true"]')?.focus({ preventScroll: true });
            }
            revealActiveChip();
            applySelection();
            errorEl.hidden = true;

            const url = new URL(location.href);
            url.search = endpoint.search;
            if (navigate && url.href !== location.href) history.pushState(null, '', url);
        } catch (error) {
            if (!active.signal.aborted) errorEl.hidden = false;
        }
    }

    function applySelection() {
        const rows = [...body.querySelectorAll('[data-sel]')];
        rows.forEach(box => { box.checked = selected.has(box.dataset.sel); });
        body.querySelector('#ll-bulkbar').hidden = selected.size === 0;
        body.querySelector('#ll-bulk-count').textContent = selected.size + ' selected';
        const selAll = body.querySelector('#ll-selall');
        if (selAll) selAll.checked = rows.length > 0 && rows.every(box => box.checked);
    }

    function openAssignment(select) {
        if (!select.value || !selected.size || dialog.open) return;
        const leadIds = [...selected];
        const label = leadIds.length === 1 ? 'lead' : 'leads';
        const name = select.selectedOptions[0].textContent.trim();
        assignment = { agentId: select.value, leadIds };
        root.querySelector('#ll-assignment-message').textContent =
            `Are you sure you want to assign ${leadIds.length} ${label} to ${name}?`;
        assignmentError.hidden = true;
        dialog.showModal();
    }

    async function assignSelected() {
        if (!assignment || assigning) return;
        assigning = true;
        confirm.disabled = true;
        cancel.disabled = true;
        assignmentError.hidden = true;

        try {
            const response = await fetch(root.dataset.assignEndpoint, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(assignment),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || data.status !== true) throw new Error(data.message || 'Assignment failed. Try again.');

            toast(data.message || 'Leads assigned');
            assignment.leadIds.forEach(id => selected.delete(id));
            dialog.close();
            applySelection();
            loadList();
        } catch (error) {
            assignmentError.textContent = error.message || 'Assignment failed. Try again.';
            assignmentError.hidden = false;
        } finally {
            assigning = false;
            confirm.disabled = false;
            cancel.disabled = false;
            if (dialog.open) confirm.focus();
        }
    }

    confirm.addEventListener('click', assignSelected);
    cancel.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => {
        if (assigning) event.preventDefault();
    });
    dialog.addEventListener('close', () => {
        assignment = undefined;
        const select = body.querySelector('#ll-bassign');
        if (select) {
            select.value = '';
            if (!select.closest('[hidden]')) select.focus({ preventScroll: true });
        }
    });

    root.addEventListener('input', event => {
        if (event.target.id !== 'll-q') return;
        setParam('name', event.target.value);
        params.delete('page');
        // A response for an earlier search must not replace what is being typed.
        request?.abort();
        clearTimeout(qTimer);
        qTimer = setTimeout(loadList, 300);
    });

    root.addEventListener('change', event => {
        const target = event.target;
        if (target.matches('[data-f]')) {
            setParam(target.dataset.f, target.value);
            params.delete('page');
            loadList();
        } else if (target.matches('[data-sel]')) {
            target.checked ? selected.add(target.dataset.sel) : selected.delete(target.dataset.sel);
            applySelection();
        } else if (target.id === 'll-selall') {
            body.querySelectorAll('[data-sel]').forEach(box => {
                target.checked ? selected.add(box.dataset.sel) : selected.delete(box.dataset.sel);
            });
            applySelection();
        } else if (target.id === 'll-bassign') {
            openAssignment(target);
        }
    });

    root.addEventListener('focusin', event => revealChip(event.target.closest('.chips .chip')));

    root.addEventListener('wheel', event => {
        const row = event.target.closest('.chips');
        if (!row || event.ctrlKey || event.deltaX || !event.deltaY || !event.cancelable) return;
        const unit = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? row.clientWidth : 1;
        const left = row.scrollLeft;
        row.scrollLeft += event.deltaY * unit;
        if (row.scrollLeft !== left) event.preventDefault();
    }, { passive: false });

    root.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('tr[data-open]')) {
            event.preventDefault();
            location.href = event.target.dataset.open;
        }
    });

    root.addEventListener('click', event => {
        if (event.target.closest('a, input[type="checkbox"]')) return;

        const morebtn = event.target.closest('#ll-morebtn');
        if (morebtn) {
            const more = body.querySelector('#ll-more');
            more.hidden = !more.hidden;
            morebtn.setAttribute('aria-expanded', String(!more.hidden));
            return;
        }
        if (event.target.closest('#ll-clearf')) {
            body.querySelectorAll('[data-f]').forEach(field => params.delete(field.dataset.f));
            params.delete('page');
            loadList();
            return;
        }
        if (event.target.closest('#ll-bclear')) {
            selected.clear();
            applySelection();
            return;
        }
        const remove = event.target.closest('[data-remove-chip]');
        const chip = event.target.closest('[data-chip-query]');
        if (remove || chip) {
            if (remove) {
                params.delete(remove.dataset.removeChip);
            } else {
                quickKeys.forEach(key => params.delete(key));
                for (const [key, value] of new URLSearchParams(chip.dataset.chipQuery)) params.set(key, value);
            }
            params.delete('page');
            loadList();
            return;
        }
        const page = event.target.closest('[data-page]');
        if (page) {
            setParam('page', Number(page.dataset.page) > 1 ? page.dataset.page : '');
            loadList();
            return;
        }
        const row = event.target.closest('tr[data-open]');
        if (row) location.href = row.dataset.open;
    });

    window.addEventListener('popstate', () => {
        params = new URLSearchParams(location.search);
        loadList({ navigate: false, restoreHistory: true });
    });

    revealActiveChip();
    window.addEventListener('pageshow', revealActiveChip);
    document.fonts?.ready.then(revealActiveChip);
})();
