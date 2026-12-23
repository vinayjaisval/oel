(() => {
    'use strict';
    if (window.OelUI) return;
    let pending, timer, deletion;
    const list = () => document.querySelector('.oel-ui [data-list]');

    function toast(message, undo) {
        const root = document.querySelector('.oel-ui');
        if (!root) return;
        const box = document.createElement('div');
        box.className = 'toast show';
        box.setAttribute('role', 'status');
        box.textContent = message;
        if (undo) {
            const button = document.createElement('button');
            button.textContent = 'Undo';
            button.addEventListener('click', () => { box.remove(); undo(); }, {once:true});
            box.append(button);
        }
        root.querySelector('[data-ui-toast]')?.remove();
        box.dataset.uiToast = '';
        root.append(box);
        setTimeout(() => box.remove(), undo ? 5000 : 3000);
    }
    window.OelUI = {toast, reload};

    async function reload(url, mode) {
        const current = list();
        if (!current) return;
        clearTimeout(timer);
        pending?.abort();
        const controller = pending = new AbortController();
        current.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {signal:controller.signal, headers:{'X-Requested-With':'XMLHttpRequest'}});
            if (!response.ok) throw Error();
            const next = new DOMParser().parseFromString(await response.text(), 'text/html')
                .querySelector('.oel-ui [data-list], [data-accounts][data-list]');
            if (controller.signal.aborted) return;
            if (!next) return location.assign(url);
            const input = current.querySelector('[data-search]');
            const focused = input && input === document.activeElement;
            const caret = input?.selectionStart;
            current.replaceWith(next);
            next.dispatchEvent(new CustomEvent("oel:loaded", {bubbles:true}));
            if (mode) history[mode + 'State'](null, '', url);
            if (focused) {
                const field = next.querySelector('[data-search]');
                field?.focus({preventScroll:true});
                field?.setSelectionRange(caret, caret);
            }
        } catch (error) {
            if (!controller.signal.aborted) location.assign(url);
        } finally {
            current.removeAttribute('aria-busy');
        }
    }

    function filter(mode, overrides = {}) {
        const form = list()?.querySelector('[data-filters]');
        if (!form) return;
        const url = new URL(location.href);
        url.searchParams.delete('page');
        const params = {...Object.fromEntries(new FormData(form)), ...overrides};
        for (const [key,value] of Object.entries(params)) {
            if (value === '') url.searchParams.delete(key);
            else url.searchParams.set(key, value);
        }
        reload(url, mode);
    }
    window.addEventListener('popstate', () => reload(location.href));

    async function toggle(form, undo = false) {
        const button = form.querySelector('button');
        if (!button || button.disabled) return;
        button.disabled = true;
        const data = new FormData(form);
        if (undo) data.set(button.dataset.field, button.dataset.previous);
        try {
            const response = await fetch(form.action, {method:'POST', body:data, headers:{Accept:'application/json'}});
            if (!response.ok || response.redirected) throw Error();
            await reload(location.href);
            toast(undo ? 'Status restored' : 'Status updated', undo ? null : () => toggle(form, true));
        } catch {
            toast('Could not update status. Refresh and try again.');
        } finally {
            button.disabled = false;
        }
    }

    function validate(input) {
        const field = input.closest('.fld');
        const error = field?.querySelector('.er');
        if (!error) return;
        error.textContent = input.validationMessage;
        field.classList.toggle('bad', !input.validity.valid);
        input.setAttribute('aria-invalid', String(!input.validity.valid));
    }

    document.addEventListener('input', ({target}) => {
        if (!target.closest('.oel-ui')) return;
        if (target.matches('[data-search]')) {
            pending?.abort();
            clearTimeout(timer);
            timer = setTimeout(() => filter('replace'), 250);
        }
        if (target.matches('.fld input,.fld textarea,.fld select')) {
            const count = target.closest('.fld').querySelector('[data-count]');
            if (count) count.textContent = target.value.length + '/' + target.maxLength;
            validate(target);
        }
    });
    document.addEventListener('change', ({target}) => {
        if (!target.closest('.oel-ui')) return;
        if (target.matches('[data-size]')) filter('push', {per_page:target.value});
        else if (target.matches('[data-filters] select,[data-filters] input:not([data-search])')) filter('push');
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!form.closest('.oel-ui')) return;
        if (form.matches('[data-filters]')) {
            event.preventDefault();
            filter('replace');
        } else if (form.matches('[data-toggle-status]')) {
            event.preventDefault();
            toggle(form);
        } else if (form.matches('[data-delete]')) {
            event.preventDefault();
            const dialog = form.closest('.oel-ui').querySelector('dialog[data-confirm]');
            if (!dialog) return;
            deletion = form;
            dialog.querySelector('h3').textContent = 'Delete “' + form.dataset.delete + '”?';
            dialog.showModal();
        } else if (form.matches('[data-save]')) {
            form.querySelectorAll('input,textarea,select').forEach(validate);
            if (!form.checkValidity()) {
                event.preventDefault();
                form.querySelector(':invalid')?.focus();
                return;
            }
            const button = form.querySelector('[type=submit]');
            if (!button || button.disabled) return event.preventDefault();
            button.disabled = true;
            button.textContent = 'Saving…';
        }
    });
    document.addEventListener('click', event => {
        const link = event.target.closest('.oel-ui [data-list] a[data-period]');
        if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            return reload(link.href, 'push');
        }
        const el = event.target.closest('button,[data-more]');
        if (!el?.closest('.oel-ui')) return;
        if (el.matches('[data-page]')) reload(el.dataset.page, 'push');
        if (el.matches('[data-chip]')) filter('push', {[el.name]:el.value});
        if (el.matches('[data-confirm-delete]')) {
            el.closest('dialog')?.close();
            deletion?.submit();
            deletion = null;
        }
        if (el.matches('[data-more]')) {
            document.getElementById(el.getAttribute('aria-controls'))?.querySelectorAll('.h,[hidden]')
                .forEach(item => { item.hidden = false; item.classList.remove('h'); });
            el.remove();
        }
    });
    const flash = document.querySelector('.oel-ui[data-flash]');
    if (flash?.dataset.flash) toast(flash.dataset.flash);
})();
