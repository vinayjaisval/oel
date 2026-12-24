(() => {
    const hd = document.querySelector('.oel-hd');
    if (!hd) return;
    const $ = selector => hd.querySelector(selector);
    const all = selector => [...hd.querySelectorAll(selector)];
    const expanded = (el, value) => el.setAttribute('aria-expanded', value);
    const gs = $('#gs'), input = $('#gsq'), results = $('#gsPop'), mobile = $('#gsOpen');
    const list = $('#nlist'), mark = $('#markAll');
    let restoring, trigger, panel, timer, searchRequest, selected, feedRequest;
    let tab = 'all';
    const cache = new Map();

    const sound = $('#leadSound');
    if (sound) {
        const reminder = $('.lead-reminder');
        const hide = () => { reminder.hidden = true; };
        function notify() {
            if (document.hidden || panel) return;
            reminder.hidden = false;
            if (navigator.userActivation?.hasBeenActive) sound.play().catch(() => {});
            setTimeout(hide, 4000);
        }
        reminder.querySelector('button').onclick = hide;
        setTimeout(notify, 1000);
        setInterval(notify, 10000);
    }

    function node(tag, cls, text) {
        const el = document.createElement(tag);
        el.className = cls;
        if (text) el.textContent = text;
        return el;
    }

    function icon(id) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const use = document.createElementNS(svg.namespaceURI, 'use');
        svg.setAttribute('class', 'ic');
        svg.setAttribute('aria-hidden', 'true');
        use.setAttribute('href', '#i-' + id);
        svg.append(use);
        return svg;
    }

    async function json(url, method = 'GET', signal) {
        const headers = {Accept: 'application/json'};
        if (method === 'POST') headers['X-CSRF-TOKEN'] = document.querySelector('meta[name=csrf-token]').content;
        const response = await fetch(url, {method, headers, signal});
        if (!response.ok) throw Error(response.status);
        return response.json();
    }

    function close(restore = true) {
        if (!trigger) return;
        const button = trigger;
        expanded(trigger, false);
        if (panel === gs) {
            clearTimeout(timer);
            searchRequest?.abort();
            gs.classList.remove('open', 'mob');
            expanded(input, false);
            input.removeAttribute('aria-activedescendant');
        } else panel.classList.remove('show');
        trigger = panel = null;
        if (restore && button !== document.activeElement) {
            restoring = true;
            button.focus();
            restoring = false;
        }
    }

    function toggle(button) {
        if (trigger === button) return close();
        close(false);
        trigger = button;
        panel = $('#pop-' + button.dataset.pop);
        expanded(button, true);
        panel.classList.add('show');
        if (button.dataset.pop === 'notif') feed();
        if (button.dataset.pop === 'user') syncTheme();
    }

    for (const button of all('[data-pop]')) {
        button.setAttribute('aria-controls', 'pop-' + button.dataset.pop);
        button.onclick = () => toggle(button);
    }
    document.addEventListener('click', e => {
        if (panel && !panel.contains(e.target) && !trigger.contains(e.target)) close();
    });
    matchMedia('(max-width:900px)').addEventListener('change', () => close(false));
    document.addEventListener('focusin', e => {
        if (panel && !panel.contains(e.target) && !trigger.contains(e.target)) close(false);
    });
    document.addEventListener('keydown', e => {
        if (panel && e.target.matches('.oel-hd .tab') && ['ArrowLeft', 'ArrowRight'].includes(e.key)) {
            e.preventDefault();
            const tabs = all('.tab');
            const next = tabs[(tabs.indexOf(e.target) + (e.key === 'ArrowLeft' ? -1 : 1) + tabs.length) % tabs.length];
            next.focus();
            next.click();
        }
        if (e.key === 'Escape' && panel) {
            e.preventDefault();
            close();
        }
        if (gs && e.ctrlKey && e.key.toLowerCase() === 'k' && !hd.inert) {
            e.preventDefault();
            openSearch();
        }
        if (e.key === '?' && !hd.inert && !e.target.closest('input,textarea,select,[contenteditable]')) {
            e.preventDefault();
            if (panel !== $('#pop-user')) toggle($('.who'));
            if ($('#hdKeys').hidden) $('#kbBtn').click();
            $('#kbBtn').focus();
        }
    });
    $('#kbBtn').onclick = () => {
        const keys = $('#hdKeys');
        keys.hidden = !keys.hidden;
        expanded($('#kbBtn'), !keys.hidden);
    };

    function syncTheme() {
        const light = document.documentElement.classList.contains('sb-light');
        for (const b of all('[data-theme]')) b.setAttribute('aria-pressed', (b.dataset.theme === 'light') === light);
    }
    document.addEventListener('sidebar-theme', syncTheme);
    for (const b of all('[data-theme]')) {
        b.onclick = () => {
            if (b.getAttribute('aria-pressed') !== 'true') document.dispatchEvent(new CustomEvent('set-sidebar-theme', {detail:b.dataset.theme}));
        };
    }

    function openSearch() {
        if (restoring || panel === gs) return;
        close(false);
        trigger = mobile.offsetWidth ? mobile : input;
        panel = gs;
        expanded(trigger, true);
        expanded(input, true);
        gs.classList.add('open', 'mob');
        input.focus();
        search();
    }

    function search() {
        clearTimeout(timer);
        searchRequest?.abort();
        selected = -1;
        input.removeAttribute('aria-activedescendant');
        const term = input.value.trim();
        const message = text => results.replaceChildren(node('div', 'gs-empty', text));
        if (term.length < 2) return message('Type at least 2 characters to search');
        message('Searching...');
        searchRequest = new AbortController();
        const {signal} = searchRequest;
        timer = setTimeout(async () => {
            try {
                const data = await json(gs.dataset.url + '?q=' + encodeURIComponent(term), 'GET', signal);
                if (!signal.aborted) renderResults(data, term);
            } catch {
                if (!signal.aborted) message('Search unavailable. Please try again.');
            }
        }, 250);
    }

    function renderResults(data, term) {
        results.replaceChildren();
        let index = 0;
        const urls = gs.dataset;
        const icons = {Students:'student', Leads:'leads', Universities:'uni', Programs:'layers'};
        function row(url, label, detail, symbol) {
            const a = node('a', 'gs-i');
            a.href = url;
            a.id = 'hd-result-' + index++;
            a.setAttribute('role', 'option');
            a.append(icon(symbol), node('span', '', label));
            if (detail) a.append(node('small', '', detail));
            results.append(a);
        }
        function link(group, query) {
            const key = group === 'Programs' ? 'program_name' : query.includes('@') ? 'email'
                : /^[+\d ]+$/.test(query) ? 'phone_number' : 'name';
            return urls[group.toLowerCase()] + '?' + new URLSearchParams({[key]:query});
        }
        for (const [group, items] of Object.entries(data)) {
            if (!items.length) continue;
            results.append(node('div', 'gs-h', group));
            for (const item of items) {
                const path = {Leads:urls.lead, Universities:urls.university, Programs:urls.course}[group];
                const href = group === 'Students' ? link(group, item.email || item.name)
                    : group === 'Programs' && urls.programs ? link(group, item.name) : path.replace('ID', item.id);
                row(href, item.name || item.email, item.phone || item.email, icons[group]);
            }
        }
        if (!index) results.append(node('div', 'gs-empty', 'No quick matches'));
        for (const group of ['Students','Leads','Programs']) {
            if (data[group] && urls[group.toLowerCase()]) row(link(group, term), "Search '" + term + "' in " + group, '', 'search');
        }
    }

    if (gs) {
        mobile.onclick = input.onfocus = input.onclick = openSearch;
        $('#gsX').onclick = () => close();
        input.oninput = () => panel === gs ? search() : openSearch();
        input.onkeydown = e => {
            const links = all('.gs-i');
            if (!links.length || panel !== gs) return;
            if (e.key === 'Enter') return links[Math.max(0, selected)].click();
            if (!['ArrowDown','ArrowUp'].includes(e.key)) return;
            e.preventDefault();
            selected = e.key === 'ArrowDown' ? (selected + 1) % links.length : (selected <= 0 ? links.length : selected) - 1;
            links.forEach((link, i) => {
                link.classList.toggle('sel', i === selected);
                link.setAttribute('aria-selected', i === selected);
            });
            input.setAttribute('aria-activedescendant', links[selected].id);
            links[selected].scrollIntoView({block:'nearest'});
        };
    }

    function badge(count) {
        $('#bellN').hidden = !count;
        $('#bellN').textContent = count > 99 ? '99+' : count;
        $('.bell').setAttribute('aria-label', 'Notifications, ' + count + ' unread');
    }

    function error() {
        list.replaceChildren(node('div', 'p-empty', 'Could not update notifications. Please try again.'));
    }

    async function feed() {
        feedRequest?.abort();
        feedRequest = new AbortController();
        const {signal} = feedRequest;
        list.replaceChildren(...[1,2,3].map(() => node('div', 'sk-n')));
        try {
            const data = cache.get(tab) || await json(hd.dataset.feed + '?tab=' + tab, 'GET', signal);
            if (signal.aborted) return;
            cache.set(tab, data);
            badge(data.unread);
            list.replaceChildren();
            if (!data.items.length) list.append(node('div', 'p-empty', 'No notifications yet.'));
            for (const item of data.items) {
                const kind = item.kind.replace(/^student-/, '');
                const type = ['failed','bounced'].includes(kind) ? 'fail' : kind === 'payment' ? 'pay'
                    : kind === 'document' ? 'doc' : 'lead';
                const button = node('button', 'nt t-' + type + (item.unread ? ' unread' : ''));
                const box = node('span','ico'), body = node('div',''), title = node('p','',item.title + ' ');
                box.append(icon(({pay:'wallet', fail:'wallet', doc:'file'})[type] || 'bell'));
                title.append(node('b','',String(item.context ?? '')));
                body.append(title,node('small','',item.time_label));
                button.append(box,body);
                button.onclick = async () => {
                    try { location.assign((await json(item.url, 'POST')).destination); }
                    catch { error(); }
                };
                list.append(button);
            }
        } catch {
            if (!signal.aborted) error();
        }
    }
    for (const button of all('.tab')) button.onclick = () => {
        tab = button.dataset.t;
        all('.tab').forEach(b => b.setAttribute('aria-selected', b === button));
        feed();
    };
    mark.onclick = async () => {
        mark.disabled = true;
        feedRequest?.abort();
        try {
            const data = await json(hd.dataset.read, 'POST');
            badge(data.unread);
            cache.clear();
            await feed();
        } catch { error(); }
        finally { mark.disabled = false; }
    };
})();
