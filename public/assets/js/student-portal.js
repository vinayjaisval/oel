(() => {
    const shell = document.querySelector('[data-student-shell]');
    const menu = shell.querySelector('[data-student-menu]');
    const backdrop = shell.querySelector('.student-backdrop');
    const title = shell.querySelector('[data-student-title]');
    const error = shell.querySelector('[data-student-error]');
    const links = [...shell.querySelectorAll('[data-student-tab]')];
    const titles = new Map([...shell.querySelectorAll('.ptabs a')].map(link => [
        link.dataset.studentTab, link.textContent.trim(),
    ]));
    const externalScripts = new Map();
    const activatedPages = new WeakSet();
    let page = shell.querySelector('[data-student-page]');
    let activeUrl = location.href;
    let navigation;
    let retry;

    function setMenu(open, restoreFocus = false) {
        shell.classList.toggle('nav', open);
        backdrop.hidden = !open;
        menu.setAttribute('aria-expanded', String(open));
        if (open) {
            shell.querySelector('.side a').focus();
        } else if (restoreFocus) {
            menu.focus();
        }
    }

    function markPage(name) {
        title.textContent = titles.get(name);
        document.title = title.textContent + ' | OEL Student';
        links.forEach(link => {
            const current = link.hasAttribute('data-profile-nav')
                ? name === 'student-profile' || name === 'student-edit'
                : link.dataset.studentTab === name;
            if (current) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function loadScript(source) {
        if (!externalScripts.has(source.src)) {
            const script = document.createElement('script');
            script.src = source.src;
            const loaded = new Promise((resolve, reject) => {
                script.onload = resolve;
                script.onerror = () => {
                    script.remove();
                    externalScripts.delete(source.src);
                    reject(new Error('Could not load a page dependency'));
                };
            });
            externalScripts.set(source.src, loaded);
            document.head.append(script);
        }
        return externalScripts.get(source.src);
    }

    async function prepareAssets(nextPage) {
        const assets = nextPage.querySelector('[data-student-assets]').content;
        for (const script of assets.querySelectorAll('script[src]')) {
            await loadScript(script);
        }
    }

    function activatePage(nextPage) {
        if (activatedPages.has(nextPage)) return;
        activatedPages.add(nextPage);
        const template = nextPage.querySelector('[data-student-assets]');
        for (const source of template.content.children) {
            if (source.matches('style, link[rel="stylesheet"]')) {
                nextPage.append(source.cloneNode(true));
            } else if (source.matches('script:not([src])')) {
                const script = document.createElement('script');
                script.textContent = source.textContent;
                nextPage.append(script);
            }
        }
    }

    async function openPage(url, push) {
        navigation?.abort();
        navigation = new AbortController();
        const { signal } = navigation;
        retry = () => openPage(url, push);
        error.hidden = true;
        page.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: { 'X-Student-Portal': 'partial' },
                cache: 'no-store',
                signal,
            });

            if (response.redirected && !signal.aborted) {
                location.assign(response.url);
                return;
            }
            if (!response.ok) {
                throw new Error('Page request failed');
            }

            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextPage = html.querySelector('[data-student-page]');
            if (!nextPage || !titles.has(nextPage.dataset.studentPage)) {
                throw new Error('Invalid student page');
            }
            await prepareAssets(nextPage);
            if (signal.aborted) return;

            page.replaceWith(nextPage);
            page = nextPage;
            if (push) history.pushState(null, '', url);
            activeUrl = location.href;
            markPage(nextPage.dataset.studentPage);
            setMenu(false);
            activatePage(nextPage);
            title.focus();
            window.scrollTo(0, 0);
        } catch (problem) {
            if (!signal.aborted) {
                error.hidden = false;
            }
        } finally {
            if (!signal.aborted) {
                page.removeAttribute('aria-busy');
            }
        }
    }

    menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
    backdrop.addEventListener('click', () => setMenu(false, true));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !backdrop.hidden) setMenu(false, true);
    });
    matchMedia('(max-width: 860px)').addEventListener('change', () => setMenu(false));
    shell.querySelector('[data-student-retry]').addEventListener('click', () => retry?.());
    shell.addEventListener('click', event => {
        const link = event.target.closest('a[data-student-tab]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey ||
            event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        if (link.href === activeUrl && location.href === activeUrl) {
            navigation?.abort();
            error.hidden = true;
            page.removeAttribute('aria-busy');
            setMenu(false, !backdrop.hidden);
        } else {
            openPage(link.href, true);
        }
    });
    window.addEventListener('popstate', () => {
        if (location.href === activeUrl) {
            navigation?.abort();
            error.hidden = true;
            page.removeAttribute('aria-busy');
        } else {
            openPage(location.href, false);
        }
    });
    const initialPage = page;
    prepareAssets(initialPage).then(() => {
        if (page === initialPage) activatePage(initialPage);
    }).catch(() => {
        if (page === initialPage && !navigation) {
            retry = () => openPage(location.href, false);
            error.hidden = false;
        }
    });
})();
