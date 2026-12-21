(() => {
    'use strict';
    const root = document.querySelector('.oel-prg');
    const find = selector => root.querySelector(selector);
    const form = find('#ff');
    const results = find('#results');
    const reject = find('#rej');
    const commission = find('#commission');
    const headers = {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    };
    let timer, controller, saving = false;
    const params = () => new URLSearchParams(location.search);

    function toast(message, undo) {
        clearTimeout(timer);
        find('#tMsg').textContent = message;
        const button = find('#tUndo');
        button.hidden = !undo;
        button.onclick = undo || null;
        find('#programToast').classList.add('show');
        timer = setTimeout(() => find('#programToast').classList.remove('show'), undo ? 5000 : 3500);
    }

    async function request(url, options) {
        const response = await fetch(url, {headers, ...options});
        if (response.redirected) throw Error('Session expired. Reload to sign in.');
        if (!response.ok) {
            if (response.status === 422) throw Error((await response.json()).message);
            throw Error('Request failed (' + response.status + '). Please try again.');
        }
        return response.json();
    }

    function sync(query, stats) {
        const tab = query.get('tab') || 'all';
        const approval = query.get('approve_status') || '';
        for (const input of form.elements) input.value = query.get(input.name) || '';
        form.elements.approve_status.disabled = tab !== 'all';
        find('#fNote').textContent = tab === 'all' ? '' : 'Approval filter is not used on this tab.';
        const count = Array.from(form.elements).filter(el => el.value && !el.disabled).length;
        find('#fCount').textContent = ' (' + count + ')';
        root.querySelectorAll('.tab').forEach(el => el.setAttribute('aria-selected', el.dataset.tab === tab));
        root.querySelectorAll('.stat').forEach(el => el.setAttribute('aria-pressed',
            el.dataset.tab === tab && (tab !== 'all' || el.dataset.ap === approval)));
        if (stats) {
            for (const [key, ids] of Object.entries({total:['sTot','tAll'], approved:['sApp'], pending:['sPen','tPen'], update:['sUpd','tUpd']})) {
                for (const id of ids) find('#' + id).textContent = stats[key].toLocaleString('en-US');
            }
        }
    }

    async function load(query, mode = 'pushState') {
        controller?.abort();
        controller = new AbortController();
        const {signal} = controller;
        if (!['pending','update'].includes(query.get('tab'))) query.delete('tab');
        if (query.has('tab')) query.delete('approve_status');
        if (!(Number(query.get('page')) > 1)) query.delete('page');
        const url = new URL(root.dataset.url);
        url.search = query;
        results.setAttribute('aria-busy', 'true');
        results.inert = true;
        try {
            const data = await request(url, {signal});
            if (signal.aborted) return;
            if (+query.get('page') > data.lastPage) {
                query.set('page', data.lastPage);
                return load(query, mode);
            }
            history[mode](null, '', url);
            sync(query, data.stats);
            results.innerHTML = data.html;
            if (query.get('tab') !== 'update') {
                results.querySelectorAll('tr[data-id]').forEach(row => {
                    const actions = find('#actions').content.cloneNode(true);
                    actions.querySelectorAll('a').forEach(link => link.href = link.href.replace('/ROW', '/' + row.dataset.id));
                    row.querySelector('.c-a').append(actions);
                });
            }
        } catch (error) {
            if (signal.aborted) return;
            results.textContent = error.message;
            toast(error.message);
        } finally {
            if (!signal.aborted) {
                results.inert = false;
                results.removeAttribute('aria-busy');
            }
        }
    }

    function apply() {
        const query = params();
        query.delete('page');
        for (const input of form.elements) {
            const value = input.value.trim();
            if (!input.disabled && value) query.set(input.name, value);
            else query.delete(input.name);
        }
        if (query.get('to_date') && query.get('from_date') > query.get('to_date')) {
            toast('From date must be on or before To date.');
            return;
        }
        load(query);
    }

    form.onsubmit = event => { event.preventDefault(); apply(); };
    form.onchange = event => { if (event.target.matches('select')) apply(); };
    find('#fTog').onclick = event => event.currentTarget.setAttribute('aria-expanded', find('#fc').classList.toggle('open'));
    results.onchange = event => {
        if (event.target.id !== 'pgSize') return;
        const query = params();
        query.set('per_page', event.target.value);
        query.delete('page');
        load(query);
    };

    async function change(id, status, reason, undoing = false) {
        if (saving) return;
        saving = true;
        find('#programToast').classList.remove('show');
        const body = new URLSearchParams({id, status});
        if (reason) {
            body.set('action', 'reject');
            body.set('rejection_reason', reason);
        }
        try {
            const {previous} = await request(root.dataset.toggleUrl, {method:'POST', body});
            await load(params(), 'replaceState');
            const message = reason ? 'Program rejected' : status ? 'Program approved' : 'Approval withdrawn';
            toast(undoing ? 'Change undone' : message, undoing ? null :
                () => change(id, previous.status, previous.rejection_reason, true));
        } catch (error) {
            toast(error.message);
        } finally {
            saving = false;
        }
    }

    reject.querySelector('form').onsubmit = event => {
        event.preventDefault();
        const reason = [find('#rejR').value, find('#rejN').value.trim()].filter(Boolean).join(' — ');
        reject.close();
        change(reject.dataset.id, 0, reason);
    };

    async function openCommission(id) {
        const fields = commission.querySelector('form');
        fields.reset();
        fields.elements.program_commission_id.value = id;
        commission.querySelector('p').textContent = '';
        try {
            const {data} = await request(root.dataset.read, {method:'POST', body:new URLSearchParams({program_id:id})});
            if (fields.elements.program_commission_id.value !== id) return;
            for (const [name, value] of Object.entries(data)) fields.elements[name].value = value ?? '';
            commission.showModal();
        } catch (error) {
            toast(error.message);
        }
    }

    commission.querySelector('form').onsubmit = async event => {
        event.preventDefault();
        const body = new FormData(event.target);
        body.set('program_id', body.get('program_commission_id'));
        event.submitter.disabled = true;
        try {
            await request(root.dataset.save, {method:'POST', body});
            commission.close();
            toast('Commission saved');
        } catch (error) {
            commission.querySelector('p').textContent = error.message;
        } finally {
            event.submitter.disabled = false;
        }
    };

    root.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const query = params();
        const {tab, page, act, ap} = button.dataset;
        if (button.matches('[data-close]')) button.closest('dialog').close();
        if (button.matches('#fReset,[data-reset]')) {
            for (const field of form.elements) query.delete(field.name);
            query.delete('page');
            load(query);
        } else if (tab) {
            query.set('tab', tab);
            query.delete('page');
            if (ap) query.set('approve_status', ap);
            else query.delete('approve_status');
            load(query);
        } else if (page) {
            query.set('page', page);
            load(query).then(() => results.scrollIntoView({block:'start'}));
        } else if (act) {
            const row = button.closest('tr');
            const id = row.dataset.id;
            if (act === 'commission') return openCommission(id);
            if (act === 'reject') {
                reject.querySelector('form').reset();
                reject.dataset.id = id;
                find('#rejSub').textContent = row.querySelector('.pn').textContent + ' · ' + row.querySelector('.un').textContent;
                reject.showModal();
            } else {
                change(id, button.getAttribute('aria-checked') === 'true' ? 0 : 1);
            }
        }
    });

    const restore = () => load(params(), 'replaceState');
    window.addEventListener('popstate', restore);
    window.addEventListener('pageshow', event => { if (event.persisted) restore(); });
    sync(params());
    restore();
})();
