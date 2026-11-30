(() => {
    const root = document.querySelector('.oel-leads[data-list-endpoint]');
    if (!root) return;

    const body = root.querySelector('#ll-body');
    const errorEl = root.querySelector('#ll-error');
    const toastEl = root.querySelector('#toast');
    const selected = new Set();
    let request;
    let qTimer;
    let toastTimer;

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    function toast(message) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.add('on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('on'), 1800);
    }

    function currentParams() {
        return new URLSearchParams(location.search);
    }

    async function loadList({ page } = {}) {
        request?.abort();
        const active = new AbortController();
        request = active;

        const params = currentParams();

        const q = root.querySelector('#ll-q');
        if (q && q.value) params.set('name', q.value); else params.delete('name');

        root.querySelectorAll('[data-f]').forEach(field => {
            if (field.value) params.set(field.dataset.f, field.value);
            else params.delete(field.dataset.f);
        });

        if (page) params.set('page', page); else params.delete('page');

        const endpoint = new URL(root.dataset.listEndpoint);
        endpoint.search = params.toString();

        try {
            const response = await fetch(endpoint, { signal: active.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('load failed');
            body.innerHTML = await response.text();
            errorEl.hidden = true;
            history.replaceState(null, '', '?' + params.toString());
            applySelection();
        } catch (error) {
            if (error.name !== 'AbortError') errorEl.hidden = false;
        }
    }

    function applySelection() {
        const rows = root.querySelectorAll('[data-sel]');
        rows.forEach(box => { box.checked = selected.has(box.dataset.sel); });
        const bar = root.querySelector('#ll-bulkbar');
        const count = root.querySelector('#ll-bulk-count');
        if (bar) bar.hidden = selected.size === 0;
        if (count) count.textContent = selected.size + ' selected';
        const selAll = root.querySelector('#ll-selall');
        if (selAll) selAll.checked = rows.length > 0 && [...rows].every(box => box.checked);
    }

    async function assignSelected(agentId) {
        if (!agentId || selected.size === 0) return;
        try {
            const response = await fetch(root.dataset.assignEndpoint, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ leadIds: [...selected], agentId }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || data.status === false) throw new Error(data.message || 'Assign failed');
            toast(data.message || 'Leads assigned');
            selected.clear();
            loadList();
        } catch (error) {
            toast(error.message || 'Assign failed');
        }
    }

    root.addEventListener('input', event => {
        if (event.target.id === 'll-q') {
            clearTimeout(qTimer);
            qTimer = setTimeout(() => loadList(), 300);
        }
    });

    root.addEventListener('change', event => {
        const target = event.target;
        if (target.matches('[data-f]')) { loadList(); return; }
        if (target.matches('[data-sel]')) {
            target.checked ? selected.add(target.dataset.sel) : selected.delete(target.dataset.sel);
            applySelection();
            return;
        }
        if (target.id === 'll-selall') {
            root.querySelectorAll('[data-sel]').forEach(box => {
                box.checked = target.checked;
                target.checked ? selected.add(box.dataset.sel) : selected.delete(box.dataset.sel);
            });
            applySelection();
            return;
        }
        if (target.id === 'll-bassign' && target.value) {
            assignSelected(target.value);
            target.value = '';
        }
    });

    root.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        const row = event.target.closest('[data-open]');
        if (row && row.tagName === 'TR') {
            event.preventDefault();
            location.href = row.dataset.open;
        }
    });

    root.addEventListener('click', event => {
        if (event.target.matches('input[type="checkbox"]')) return;
        if (event.target.closest('a')) return; // phone link, export, +Add lead — let them navigate normally

        const morebtn = event.target.closest('#ll-morebtn');
        if (morebtn) {
            const more = root.querySelector('#ll-more');
            const open = more.hidden;
            more.hidden = !open;
            morebtn.setAttribute('aria-expanded', String(open));
            return;
        }
        if (event.target.closest('#ll-clearf')) {
            root.querySelectorAll('[data-f]').forEach(field => { field.value = ''; });
            loadList();
            return;
        }
        if (event.target.closest('#ll-bclear')) {
            selected.clear();
            applySelection();
            return;
        }
        const chip = event.target.closest('[data-chip-query]');
        if (chip) {
            const params = new URLSearchParams();
            const q = root.querySelector('#ll-q');
            if (q && q.value) params.set('name', q.value);
            const chipParams = new URLSearchParams(chip.dataset.chipQuery);
            for (const [key, value] of chipParams) params.set(key, value);
            history.replaceState(null, '', '?' + params.toString());
            loadList();
            return;
        }
        const page = event.target.closest('[data-page]');
        if (page) { loadList({ page: page.dataset.page }); return; }

        const row = event.target.closest('[data-open]');
        if (row && row.tagName === 'TR') {
            location.href = row.dataset.open;
        }
    });
})();
