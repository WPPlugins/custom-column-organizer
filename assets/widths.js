(() => {
    const MIN = 64, MAX = 2400, CHECK = 36;
    const px = r => Math.max(0, Math.min(MAX, Number(r.width_px) || 0));
    const pct = r => Math.max(0, Math.min(90, Number(r.width) || 0));
    const observers = new WeakMap();
    function calculate(rows, available) {
        const widths = rows.map(r => r.hidden ? 0 : r.check ? CHECK : px(r) ? Math.max(MIN, px(r)) : pct(r) ? Math.max(MIN, Math.round(available * pct(r) / 100)) : 100);
        const auto = rows.map((r, i) => !r.hidden && !r.check && !px(r) && !pct(r) ? i : -1).filter(i => i >= 0);
        const data = rows.map((r, i) => !r.hidden && !r.check ? i : -1).filter(i => i >= 0);
        const total = widths.reduce((a, b) => a + b, 0), spare = Math.max(0, available - total);
        const targets = auto.length ? auto : data;
        if (targets.length && spare) {
            const weight = targets.reduce((n, i) => n + (auto.length ? 1 : widths[i]), 0);
            let remaining = spare;
            targets.forEach((i, j) => { const extra = j === targets.length - 1 ? remaining : Math.floor(spare * (auto.length ? 1 : widths[i]) / weight); widths[i] += extra; remaining -= extra; });
        }
        return widths;
    }
    function apply(table, rows) {
        const cols = table.querySelectorAll('colgroup > col');
        const headers = Array.from(Array.from(table.tHead.rows).find(r => !r.classList.contains("cco-filter-row")).cells);
        const available = Math.max(0, Math.floor(table.parentElement.clientWidth - 2));
        const visible = rows.map((r, i) => ({ ...r, hidden: headers[i] && getComputedStyle(headers[i]).display === 'none' }));
        const widths = calculate(visible, available);
        const total = widths.reduce((a, b) => a + b, 0);
        table.style.tableLayout = 'fixed';
        table.style.minWidth = total + 'px';
        table.style.width = total + 'px';
        rows.forEach((r, i) => { if (cols[i]) {
            cols[i].style.display = visible[i].hidden ? 'none' : '';
            cols[i].style.width = widths[i] + 'px';
        } });
    }
    window.luitCCOApplyWidths = (table, rows) => {
        apply(table, rows);
        let state = observers.get(table);
        if (state) {
            state.rows = rows;
            return;
        }
        state = { rows };
        observers.set(table, state);
        if (window.ResizeObserver) {
            const parent = table.parentElement;
            // One observer per container, including when preview replaces its table.
            if (parent.ccoWidthObserver)
                parent.ccoWidthObserver.disconnect();
            let last = parent.clientWidth;
            parent.ccoWidthObserver = new ResizeObserver(() => { if (!table.isConnected)
                return; const now = parent.clientWidth; if (now !== last) {
                last = now;
                apply(table, state.rows);
            } });
            parent.ccoWidthObserver.observe(parent);
        }
    };
    function setup() {
        const config = window.luitCCOListWidths;
        if (!config)
            return;
        const table = document.querySelector('table.wp-list-table');
        if (!table || !table.tHead)
            return;
        const headers = Array.from(Array.from(table.tHead.rows).find(r => !r.classList.contains("cco-filter-row")).cells);
        const rows = headers.map(th => {
            if (th.classList.contains('check-column'))
                return { check: true };
            const key = Object.keys(config).find(k => th.classList.contains('column-' + k) || th.id === k);
            return key ? config[key] : {};
        });
        const cg = document.createElement('colgroup');
        headers.forEach(th => { const col = document.createElement('col'); if (getComputedStyle(th).display === 'none')
            col.style.display = 'none'; cg.append(col); });
        table.querySelectorAll(':scope > colgroup').forEach(x => x.remove());
        table.insertBefore(cg, table.tHead);
        table.classList.add('cco-width-table');
        const wrapper = document.createElement('div');
        wrapper.className = 'cco-list-scroll';
        table.before(wrapper);
        wrapper.append(table);
        window.luitCCOApplyWidths(table, rows);
        const visibility = new MutationObserver(() => apply(table, rows));
        headers.forEach(th => visibility.observe(th, { attributes: true, attributeFilter: ['class', 'style'] }));
    }
    if (document.readyState === 'loading')
        document.addEventListener('DOMContentLoaded', setup);
    else
        setup();
})();
