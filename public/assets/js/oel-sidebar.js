(() => {
    const root = document.querySelector('.oel-sb');
    if (!root) return;
    const html = document.documentElement;
    const aside = root.querySelector('.sb');
    const nav = root.querySelector('nav');
    const groups = [...nav.querySelectorAll('.grp')];
    const toggle = document.querySelector('.oel-staff .sb-toggle');
    const collapse = root.querySelector('.sb-col');
    const search = root.querySelector('.sb-search');
    const input = search.querySelector('input');
    const empty = nav.querySelector('.empty');
    const tip = root.querySelector('.tip');
    nav.addEventListener('click', event => {
        if (event.target.closest('[aria-disabled]')) event.preventDefault();
    });
    const mobile = matchMedia('(max-width:991.98px)');
    const mini = () => !mobile.matches && html.classList.contains('sb-mini');
    let popup, timer, drawer = false, previous;

    function sync(group) {
        const open = mini() ? group === popup : group.matches('.open,.sopen');
        group.querySelector('.it').setAttribute('aria-expanded', open);
        group.querySelector('.sub-w').inert = !open;
    }

    function hide() {
        clearTimeout(timer);
        tip.classList.remove('show');
        if (!popup) return;
        const old = popup;
        popup = null;
        old.classList.remove('popup');
        sync(old);
    }

    function fly(item) {
        clearTimeout(timer);
        if (!mini() || popup === item) return;
        hide();
        const box = item.getBoundingClientRect();
        let panel = item.querySelector('.sub');
        if (panel) {
            popup = item;
            item.classList.add('popup');
            sync(item);
        } else {
            panel = tip;
            tip.textContent = item.querySelector('.lb').textContent;
            tip.classList.add('show');
        }
        const top = popup ? box.top - 6 : box.top + (box.height - panel.offsetHeight) / 2;
        panel.style.setProperty('--fly-top', Math.max(8, Math.min(top, innerHeight - panel.offsetHeight - 8)) + 'px');
    }

    for (const item of nav.querySelectorAll('.lst > li')) {
        item.addEventListener('mouseenter', () => fly(item));
        item.addEventListener('mouseleave', () => {
            if (!item.contains(document.activeElement)) timer = setTimeout(hide, 180);
        });
        item.addEventListener('focusin', () => fly(item));
        item.addEventListener('focusout', event => {
            if (!item.contains(event.relatedTarget)) hide();
        });
    }

    for (const group of groups) {
        group.querySelector('button').onclick = () => {
            if (mini()) {
                fly(group);
                group.querySelector('.si:not([aria-disabled])')?.focus();
                return;
            }
            const expand = !group.matches('.open,.sopen');
            for (const other of groups) {
                other.classList.remove('sopen');
                other.classList.toggle('open', expand && group === other);
                sync(other);
            }
        };
    }

    function filter() {
        const query = input.value.trim().toLowerCase();
        function match(label) {
            const text = label.textContent;
            const index = text.toLowerCase().indexOf(query);
            label.textContent = text;
            if (index < 0 || !query) return index >= 0;
            const mark = document.createElement('mark');
            mark.textContent = text.slice(index, index + query.length);
            label.replaceChildren(text.slice(0, index), mark, text.slice(index + query.length));
            return true;
        }
        for (const item of nav.querySelectorAll('.lst > li')) {
            const parent = match(item.querySelector('.lb'));
            let found = parent;
            for (const link of item.querySelectorAll('.si')) {
                const show = match(link) || parent;
                link.parentElement.hidden = !show;
                found ||= show;
            }
            item.hidden = !found;
            if (item.matches('.grp')) {
                item.classList.toggle('sopen', !!query && found);
                sync(item);
            }
        }
        for (const section of nav.querySelectorAll('.sec')) {
            section.hidden = !section.querySelector('.lst > li:not([hidden])');
        }
        empty.hidden = !!nav.querySelector('.sec:not([hidden])');
        empty.querySelector('span').textContent = input.value;
        nav.scrollTop = 0;
    }

    function layout() {
        hide();
        const rail = mini();
        collapse.setAttribute('aria-expanded', !rail);
        collapse.setAttribute('aria-label', rail ? 'Expand menu' : 'Collapse menu');
        toggle.setAttribute('aria-expanded', mobile.matches ? drawer : !rail);
        aside.inert = mobile.matches && !drawer;
        search.tabIndex = rail ? 0 : -1;
        if (rail) search.setAttribute('aria-label', 'Search menu');
        else search.removeAttribute('aria-label');
        groups.forEach(sync);
    }

    const themeButton = root.querySelector('#thBtn');
    function savePreferences() {
        const mini = html.classList.contains('sb-mini');
        const theme = html.classList.contains('sb-light') ? 'light' : 'navy';
        try { localStorage.setItem(root.dataset.storageKey, JSON.stringify({mini, theme})); } catch {}
    }

    function syncThemeButton() {
        const light = html.classList.contains('sb-light');
        themeButton.title = light ? 'Switch to navy sidebar' : 'Switch to light sidebar';
        themeButton.setAttribute('aria-label', themeButton.title);
        themeButton.querySelector('use').setAttribute('href', light ? '#i-moon' : '#i-sun');
    }
    function setLight(light) {
        html.classList.toggle('sb-light', light);
        syncThemeButton();
        savePreferences();
        document.dispatchEvent(new Event('sidebar-theme'));
    }
    themeButton.addEventListener('click', () => setLight(!html.classList.contains('sb-light')));
    document.addEventListener('set-sidebar-theme', event => setLight(event.detail === 'light'));
    syncThemeButton();

    function setMini(value) {
        html.classList.toggle('sb-mini', value);
        savePreferences();
        if (value && input.value) {
            input.value = '';
            filter();
        }
        layout();
    }

    function setDrawer(open) {
        if (open) previous = document.activeElement;
        drawer = open;
        document.body.classList.toggle('sb-drawer', open);
        for (const node of root.parentElement.children) {
            if (node.matches('.header,.page-wrapper')) node.inert = open;
        }
        layout();
        if (open) root.querySelector('.sb-x').focus();
        else (previous === document.body ? toggle : previous)?.focus();
    }

    function find() {
        if (mobile.matches && !drawer) setDrawer(true);
        if (mini()) setMini(false);
        input.focus();
        input.select();
    }

    toggle.onclick = () => mobile.matches ? setDrawer(true) : setMini(!mini());
    collapse.onclick = () => setMini(!mini());
    root.querySelector('.sb-x').onclick = root.querySelector('.scrim').onclick = () => setDrawer(false);
    mobile.onchange = () => drawer ? setDrawer(false) : layout();
    search.onclick = () => { if (mini()) find(); };
    input.oninput = filter;
    input.onkeydown = event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        [...nav.querySelectorAll('a:not([aria-disabled])')].find(link =>
            !link.closest('[hidden],[inert]') && link.getClientRects().length)?.click();
    };
    document.addEventListener('keydown', event => {
        if (event.defaultPrevented) return;
        const key = event.key;
        if ((key === '/' && !event.target.closest('input,textarea,select,[contenteditable]')) ||
            (event.target === search && key === 'Enter')) {
            event.preventDefault();
            find();
        } else if (drawer && key === 'Tab') {
            const first = aside.querySelector('.logo');
            const last = aside.querySelector('[aria-label="Log out"]');
            if (event.shiftKey && event.target === first || !event.shiftKey && event.target === last) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            }
        } else if (key === 'Escape') {
            if (drawer) setDrawer(false);
            else if (popup) {
                popup.querySelector('button').focus();
                hide();
            } else if (input === event.target) {
                input.value = '';
                filter();
                input.blur();
            }
        }
    });
    layout();
})();
