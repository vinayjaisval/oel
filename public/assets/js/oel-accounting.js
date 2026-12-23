(() => {
    const root = document.querySelector('.oel-ui.finance');
    if (!root) return;
    root.querySelector('[data-chart-year]')?.addEventListener('change', e => e.target.form.requestSubmit());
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
})();
