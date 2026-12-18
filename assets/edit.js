(() => {
    'use strict';
    const c = window.luitCCOEdit;
    if (!c)
        return;
    const t = s => c.i18n?.[s] ?? s;
    let active = null;
    const make = (tag, cls, text) => { const e = document.createElement(tag); e.className = cls; if (text)
        e.textContent = text; return e; };
    for (const row of document.querySelectorAll('tr[id^="post-"]')) {
        const link = row.querySelector('.row-actions .edit a');
        if (!link)
            continue;
        for (const [col, config] of Object.entries(c.native)) {
            const cell = row.querySelector('.column-' + CSS.escape(col));
            if (!cell)
                continue;
            const anchor = col === 'title' ? cell.querySelector('.row-title') : null;
            const status = row.querySelector('.inline-edit-row, .hidden .post_status, .post_status');
            const inline = config.mode === 'inline' && c.canInline && (col !== 'date' || ['publish', 'private'].includes(status?.textContent.trim()));
            const a = make(inline ? 'button' : 'a', 'cco-edit-icon');
            if (inline) {
                a.type = 'button';
                a.classList.add('cco-inline-edit');
                a.dataset.post = row.id.slice(5);
                a.dataset.field = config.field;
                a.title = t('Inline edit');
            }
            else {
                a.href = link.href;
                a.title = t('Open full editor');
            }
            const v = make('span', 'cco-cell-value');
            if (anchor) {
                anchor.before(v);
                v.append(anchor);
                v.after(a);
            }
            else {
                for (const n of [...cell.childNodes])
                    v.append(n);
                cell.append(v, a);
            }
            a.setAttribute('aria-label', a.title);
            a.append(make('span', 'dashicons ' + (inline ? 'dashicons-edit' : 'dashicons-edit-page')));
        }
    }
    for (const a of document.querySelectorAll('td .cco-edit-icon, th.column-title .cco-edit-icon')) {
        const cell = a.closest('td, th.column-title');
        const v = cell.querySelector('.cco-cell-value');
        if (v) {
            const wrap = make('div', 'cco-edit-line');
            v.before(wrap);
            wrap.append(v, a);
        }
        else {
            const wrap = make('div', 'cco-edit-line'), val = make('span', 'cco-cell-value');
            for (const n of [...cell.childNodes])
                if (n !== a)
                    val.append(n);
            wrap.append(val, a);
            cell.append(wrap);
        }
    }
    async function request(btn, extra = {}) { const body = new URLSearchParams({ action: 'luit_cco_inline', nonce: c.nonce, post: btn.dataset.post, field: btn.dataset.field, ...extra }); const res = await fetch(ajaxurl, { method: 'POST', body, credentials: 'same-origin' }); const json = await res.json(); if (!json.success)
        throw Error(typeof json.data === 'string' ? json.data : t('Editing failed.')); return json.data; }
    document.addEventListener('click', async (e) => { const btn = e.target.closest('.cco-inline-edit'); if (!btn || active)
        return; const cell = btn.closest('td, th.column-title'), value = cell.querySelector('.cco-cell-value'), line = btn.closest('.cco-edit-line'); if (!value)
        return; cell.querySelector('.cco-open-error')?.remove(); active = btn; btn.disabled = true; let panel; const close = () => { panel?.remove(); line.hidden = false; btn.disabled = false; active = null; btn.focus(); }; try {
        const data = await request(btn);
        panel = make('div', 'cco-inline-panel');
        const input = make(data.type === 'multi' ? 'fieldset' : data.type === 'select' ? 'select' : 'input', data.type === 'multi' ? 'cco-term-choices' : '');
        if (data.type === 'multi') {
            input.setAttribute('aria-label', t('Select terms'));
            for (const choice of data.choices) {
                const label = make('label', ''), cb = make('input', '');
                cb.type = 'checkbox';
                cb.value = choice.value;
                cb.checked = data.value.split(',').includes(choice.value);
                label.append(cb, document.createTextNode(choice.label));
                input.append(label);
            }
        }
        else if (input.tagName === 'SELECT') {
            for (const choice of data.choices) {
                const o = new Option(choice.label, choice.value);
                o.selected = data.value === choice.value;
                input.add(o);
            }
        }
        else {
            input.type = data.type || 'text';
            if (data.numeric)
                input.inputMode = 'decimal';
            input.value = data.value;
        }
        input.setAttribute('aria-label', t('New value'));
        const save = make('button', 'button button-small', '✓'), cancel = make('button', 'button button-small', '×'), error = make('div', 'cco-inline-error');
        error.setAttribute('role', 'alert');
        save.type = cancel.type = 'button';
        save.setAttribute('aria-label', t('Save'));
        cancel.setAttribute('aria-label', t('Cancel'));
        panel.append(input, save, cancel, error);
        line.hidden = true;
        cell.append(panel);
        const focus = () => (input.querySelector('input') || input).focus();
        focus();
        if (input.type === 'text' || input.type === 'url')
            input.select();
        let busy = false;
        cancel.onclick = () => { if (!busy)
            close(); };
        save.onclick = async () => { if (busy)
            return; if (input.checkValidity && !input.checkValidity()) {
            error.textContent = t('Enter a valid value.');
            return;
        } busy = true; save.disabled = cancel.disabled = input.disabled = true; error.textContent = ''; try {
            const result = await request(btn, { value: data.type === 'multi' ? [...input.querySelectorAll('input:checked')].map(o => o.value).join(',') : input.value, original: data.original });
            if (btn.dataset.field.startsWith('wp:')) {
                window.location.reload();
                return;
            }
            value.innerHTML = result.html;
            close();
        }
        catch (err) {
            error.textContent = err.message;
            busy = false;
            save.disabled = cancel.disabled = input.disabled = false;
            focus();
        } };
        panel.onkeydown = ev => { if (ev.key === 'Escape' || (ev.key === 'Enter' && ev.target === input)) {
            ev.preventDefault();
            ev.stopPropagation();
            if (ev.key === 'Enter')
                save.click();
            else
                cancel.click();
        } };
    }
    catch (err) {
        close();
        const msg = make('div', 'cco-inline-error cco-open-error', err.message);
        msg.setAttribute('role', 'alert');
        cell.append(msg);
    } });
})();
