(() => {
    const root = document.querySelector('.oel-ui.finance');
    if (!root) return;
    // Update linked period controls before the document-level AJAX handler.
    root.addEventListener('change', ({target}) => {
        if (target.matches('[data-chart-year]')) {
            const url = new URL(target.form.action);
            url.searchParams.set('year', target.value);
            window.OelUI.reload(url, 'push');
            return;
        }
        const form = target.closest('[data-filters]');
        if (!form) return;
        const {year, month, day} = form.elements;
        if (!year || !month || !day) return;
        if (target === day && day.value) month.value = day.value.slice(0,7);
        if (target === month && !day.value.startsWith(month.value || '-')) day.value = '';
        if ((target === month || target === day) && month.value) {
            const y = month.value.slice(0,4);
            if (![...year.options].some(option => option.value === y)) {
                day.value = month.value = '';
                return;
            }
            year.value = y;
        }
        if (target === year && (!year.value || !month.value.startsWith(year.value))) {
            month.value = day.value = '';
        }
    });
    root.querySelector('[data-print]')?.addEventListener('click', () => window.print());
    root.querySelector('[data-reminder]')?.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const res = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}});
            const data = await res.json();
            window.OelUI.toast(res.ok ? data.message || 'Payment link sent.' : 'Unable to send payment link.');
        } catch {
            window.OelUI.toast('Unable to send payment link.');
        } finally {
            button.disabled = false;
        }
    });
    function bindChart() {
        const chart = root.querySelector('.chart');
        const table = root.querySelector('#monthly-table');
        if (chart && table) {
            root.querySelector('[data-chart-switch]')?.addEventListener('click', ({target}) => {
                table.hidden = !table.hidden;
                chart.hidden = !table.hidden;
                target.textContent = table.hidden ? 'Show as table' : 'Show chart';
                target.setAttribute('aria-expanded', String(!table.hidden));
            });
            for (const bar of chart.querySelectorAll('[data-month]')) {
                const tip = root.querySelector('#tip-' + bar.dataset.month);
                if (!tip) continue;
                const hide = () => tip.classList.remove('show');
                const show = () => {
                    chart.querySelectorAll('.show').forEach(el => el.classList.remove('show'));
                    tip.style.left = Math.max(0, Math.min(chart.clientWidth - tip.offsetWidth,
                        bar.getBoundingClientRect().left - chart.getBoundingClientRect().left + 20)) + 'px';
                    tip.classList.add('show');
                };
                bar.addEventListener('pointerenter', show);
                bar.addEventListener('focus', show);
                bar.addEventListener('blur', hide);
                bar.addEventListener('pointerleave', hide);
                bar.addEventListener('keydown', e => { if (e.key === 'Escape') hide(); });
            }
        }
    }
    root.addEventListener("oel:loaded", bindChart);
    bindChart();
})();
