(() => {
    function setup() { const table = document.querySelector('table.wp-list-table'), config = window.luitCCOFilters; if (!table?.tHead || !config)
        return; const headers = Array.from(table.tHead.rows[0].cells); const row = document.createElement('tr'); row.className = 'cco-filter-row'; for (const th of headers) {
        const cell = document.createElement('td');
        cell.style.padding = '5px 8px';
        cell.style.verticalAlign = 'middle';
        cell.style.background = '#f6f7f7';
        const f = config[th.id] || Object.entries(config).find(([k]) => th.classList.contains('column-' + k))?.[1];
        const visibility = () => cell.style.display = getComputedStyle(th).display === 'none' ? 'none' : '';
        visibility();
        new MutationObserver(visibility).observe(th, { attributes: true, attributeFilter: ['class', 'style'] });
        if (f) {
            const select = document.createElement('select');
            select.style.width = 'auto';
            select.style.maxWidth = '100%';
            select.style.height = '30px';
            select.style.minHeight = '30px';
            select.style.boxSizing = 'border-box';
            select.style.lineHeight = '28px';
            select.style.margin = '0';
            select.style.fontSize = '14px';
            select.style.padding = '0 24px 0 8px';
            select.style.minWidth = '0';
            select.title = f.allLabel || f.label;
            select.setAttribute('aria-label', f.ariaLabel || f.label);
            select.add(new Option(f.allLabel || f.label, ''));
            for (const o of f.options)
                select.add(new Option(o.label, o.value));
            select.value = f.value;
            select.title = select.selectedOptions[0]?.text || f.label;
            select.onchange = () => { const url = new URL(location.href); if (select.value === '')
                url.searchParams.delete(f.param);
            else
                url.searchParams.set(f.param, select.value); url.searchParams.delete('paged'); location.href = url.toString(); };
            cell.append(select);
            if (f.param === 'm') {
                const native = document.querySelector('.tablenav.top select[name="m"]');
                if (native) {
                    native.hidden = true;
                    native.style.display = 'none';
                    const actions = native.closest('.actions');
                    if (actions) {
                        const other = Array.from(actions.querySelectorAll('select,input:not([type="hidden"]):not([type="submit"]),button:not([type="submit"])')).some(x => x !== native && x.name !== 'profile' && x.id !== 'cco-profile' && x.getAttribute('form') !== 'cco-list-profile-form' && getComputedStyle(x).display !== 'none');
                        if (!other) {
                            const button = actions.querySelector('#post-query-submit');
                            if (button)
                                button.style.display = 'none';
                        }
                    }
                }
            }
        }
        row.append(cell);
    } table.tHead.insertBefore(row, table.tHead.firstChild); }
    if (document.readyState === 'loading')
        document.addEventListener('DOMContentLoaded', setup);
    else
        setup();
})();
