(() => {
    const bell = document.querySelector('#crm-notification-bell');
    if (!bell) return;

    const dialog = document.querySelector('#crm-notification-dialog');
    const mobile = matchMedia('(max-width: 767.98px)');
    const badge = bell.querySelector('.crm-notification-badge');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const panels = new Map();

    async function request(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            cache: 'no-store',
        });
        if (!response.ok) throw new Error('Notification request failed');
        return response.json();
    }

    function setCount(count) {
        badge.hidden = count === 0;
        badge.textContent = count > 99 ? '99+' : count;
        bell.setAttribute('aria-label', count ? `Notifications, ${count} unread` : 'Notifications');
        for (const panel of panels.values()) panel.setCount(count);
    }

    function element(tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function connectPanel(panel) {
        const full = panel.dataset.full === '1';
        const list = panel.querySelector('.crm-notification-list');
        const items = panel.querySelector('[data-items]');
        const status = panel.querySelector('[role="status"]');
        const retry = panel.querySelector('[data-retry]');
        const more = panel.querySelector('[data-more]');
        const markAll = panel.querySelector('[data-mark-all]');
        const filters = [...panel.querySelectorAll('[data-filter]')];
        let filter = 'all';
        let count = 0;
        let page = 1;
        let group = '';
        let pending;
        let mutating = false;

        function render(item) {
            if (group !== item.group) {
                group = item.group;
                items.append(element('h3', 'crm-notification-group', group));
            }

            const row = element('article', 'crm-notification-item');
            const icon = element('i', `crm-notification-icon fa-solid fa-${item.icon}`);
            icon.setAttribute('aria-hidden', 'true');
            const body = element('div', 'crm-notification-copy');
            body.append(element('h4', '', item.title), element('p', '', item.context || ''));
            const meta = element('div', 'crm-notification-meta');
            const time = element('time', '', item.time_label);
            time.dateTime = item.timestamp;
            meta.append(time);
            if (item.unread) {
                const dot = element('span', 'crm-notification-dot');
                dot.setAttribute('role', 'img');
                dot.setAttribute('aria-label', 'Unread');
                meta.append(dot);
            }
            const action = element('button', 'crm-notification-action', item.action + ' \u2192');
            action.type = 'button';
            action.addEventListener('click', async () => {
                action.disabled = true;
                try {
                    const { destination } = await request(item.url, { method: 'POST' });
                    location.assign(destination);
                } catch {
                    await load();
                    status.textContent = 'This notification could not be opened. The list has been refreshed.';
                    list.focus();
                }
            });
            row.append(icon, body, meta, action);
            items.append(row);
        }

        async function load(next = 1) {
            pending?.abort();
            const controller = new AbortController();
            pending = controller;
            retry.hidden = true;
            if (more) more.disabled = true;
            if (next === 1) {
                group = '';
                items.replaceChildren();
                list.scrollTop = 0;
            }
            status.textContent = 'Loading notifications…';
            const url = new URL(panel.dataset.feed);
            url.searchParams.set('unread', filter === 'unread' ? '1' : '0');
            url.searchParams.set('full', full ? '1' : '0');
            url.searchParams.set('page', next);

            try {
                const data = await request(url, { signal: controller.signal });
                if (controller.signal.aborted) return;
                setCount(data.unread);
                data.items.forEach(render);
                page = next;
                status.textContent = items.childElementCount ? '' :
                    (filter === 'unread' ? 'You have no unread notifications.' : 'You have no notifications.');
                if (more) {
                    if (!data.more && document.activeElement === more) list.focus();
                    more.hidden = !data.more;
                }
            } catch {
                if (controller.signal.aborted) return;
                status.textContent = 'Could not load notifications.';
                retry.hidden = false;
                retry.onclick = () => { list.focus(); load(next); };
                if (more) more.hidden = true;
            } finally {
                if (!controller.signal.aborted) {
                    pending = undefined;
                    if (more) more.disabled = false;
                }
            }
        }

        filters.forEach(button => button.addEventListener('click', () => {
            if (filter === button.dataset.filter) return;
            filter = button.dataset.filter;
            filters.forEach(control => control.setAttribute('aria-pressed', control === button));
            load();
        }));
        markAll.addEventListener('click', async () => {
            mutating = true;
            markAll.disabled = true;
            try {
                const result = await request(panel.dataset.readAll, { method: 'POST' });
                setCount(result.unread);
                await load();
                if (full && dialog.open) panels.get(dialog.querySelector('[data-notification-panel]')).load();
                const pagePanel = document.querySelector('.crm-notification-page [data-notification-panel]');
                if (!full && pagePanel) panels.get(pagePanel).load();
            } catch {
                status.textContent = 'Could not mark notifications as read. Try again.';
            } finally {
                mutating = false;
                markAll.disabled = !count;
                if (markAll.disabled && (full || dialog.open)) filters.find(button => button.dataset.filter === filter).focus();
            }
        });
        more?.addEventListener('click', () => load(page + 1));

        return {
            load,
            setCount(value) {
                count = value;
                filters[1].textContent = count ? `Unread (${count})` : 'Unread';
                markAll.disabled = mutating || !count;
            },
        };
    }

    document.querySelectorAll('[data-notification-panel]').forEach(panel => panels.set(panel, connectPanel(panel)));
    const popover = panels.get(dialog.querySelector('[data-notification-panel]'));
    const fullPanel = document.querySelector('.crm-notification-page [data-notification-panel]');
    document.body.append(dialog);
    let lockedScroll;

    function position() {
        if (!dialog.open || mobile.matches) return;
        const rect = bell.getBoundingClientRect();
        const left = Math.max(12, Math.min(rect.right - dialog.offsetWidth + 24, innerWidth - dialog.offsetWidth - 12));
        dialog.style.setProperty('--crm-left', left + 'px');
        dialog.style.setProperty('--crm-top', (rect.bottom + 8) + 'px');
        dialog.style.setProperty('--crm-arrow', (rect.left + rect.width / 2 - left) + 'px');
    }

    let badgeRequest;
    async function refreshBadge() {
        if (document.hidden || dialog.open || fullPanel) return;
        badgeRequest?.abort();
        const controller = new AbortController();
        badgeRequest = controller;
        const url = new URL(bell.dataset.feed);
        url.searchParams.set('count_only', '1');
        try {
            const data = await request(url, { signal: controller.signal });
            if (!controller.signal.aborted) setCount(data.unread);
        } catch {
            // Keep the last known count. The panel provides an explicit retry.
        }
    }

    function close() {
        if (!dialog.open) return;
        dialog.close();
    }

    bell.addEventListener('click', () => {
        if (dialog.open) {
            close();
            return;
        }
        badgeRequest?.abort();
        if (mobile.matches) {
            lockedScroll = { y: scrollY, top: document.body.style.top };
            document.body.style.top = '-' + lockedScroll.y + 'px';
            document.body.classList.add('crm-notifications-open');
            dialog.showModal();
        } else {
            dialog.show();
            position();
        }
        bell.setAttribute('aria-expanded', 'true');
        dialog.querySelector('h2').focus();
        popover.load();
    });

    dialog.addEventListener('close', () => {
        bell.setAttribute('aria-expanded', 'false');
        if (lockedScroll) {
            document.body.classList.remove('crm-notifications-open');
            document.body.style.top = lockedScroll.top;
            scrollTo(0, lockedScroll.y);
            lockedScroll = undefined;
        }
        bell.focus({ preventScroll: true });
    });
    dialog.querySelector('[data-close]').addEventListener('click', close);
    dialog.addEventListener('click', event => {
        if (event.target === dialog) close();
    });
    document.addEventListener('click', event => {
        if (dialog.open && !mobile.matches && !dialog.contains(event.target) && !bell.contains(event.target)) close();
    });
    document.addEventListener('keydown', event => {
        if (dialog.open && event.key === 'Escape') {
            event.preventDefault();
            close();
        }
    });
    mobile.addEventListener('change', close);
    addEventListener('resize', position);
    addEventListener('pageshow', event => {
        if (event.persisted && fullPanel) panels.get(fullPanel).load();
        if (event.persisted && dialog.open) popover.load();
        refreshBadge();
    });
    document.addEventListener('visibilitychange', refreshBadge);
    setInterval(refreshBadge, 60000);
    if (fullPanel) panels.get(fullPanel).load();
    else refreshBadge();
})();
