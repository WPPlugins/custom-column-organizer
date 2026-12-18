(() => {
    const c = window.luitCCO;
    if (!c)
        return;
    const t = s => c.i18n?.[s] ?? s;
    const profileForm = document.getElementById('cco-profile-form'), profileSelect = document.getElementById('cco-profile'), nameInput = document.getElementById('cco-profile-name');
    if (!document.getElementById('cco-rows')) {
        const panel = document.getElementById('cco-profile-panel'), newButton = document.getElementById('cco-profile-new');
        function showPanel(show) { panel.hidden = !show; newButton.setAttribute('aria-expanded', String(show)); }
        const actions = Array.from(document.querySelectorAll('.cco-profile-action')), op = profileForm.elements.operation, source = profileForm.elements.profile, editing = profileForm.elements.editing, submit = document.getElementById('cco-profile-submit'), cancel = document.getElementById('cco-profile-cancel'), heading = document.getElementById('cco-profile-heading'), description = document.getElementById('cco-profile-description'), warning = document.getElementById('cco-name-warning');
        const names = actions.map(b => b.dataset.name.trim().toLocaleLowerCase());
        function validateName() { const n = nameInput.value.trim().toLocaleLowerCase(), duplicate = !!n && names.includes(n); submit.disabled = !n || duplicate; warning.hidden = !duplicate; }
        function reset() { op.value = 'new'; source.value = 'default'; editing.value = '1'; heading.textContent = t('New column layout'); description.textContent = t('Create a new column layout and then choose which columns to display.'); submit.textContent = t('Create column layout'); cancel.hidden = false; nameInput.value = ''; validateName(); }
        cancel.onclick = () => { reset(); showPanel(false); newButton.focus(); };
        newButton.onclick = () => { if (!panel.hidden && op.value === 'new') {
            cancel.onclick();
            return;
        } reset(); showPanel(true); nameInput.focus(); };
        nameInput.oninput = validateName;
        profileForm.addEventListener('submit', e => { validateName(); if (submit.disabled)
            e.preventDefault(); });
        actions.forEach(b => b.onclick = () => { const action = b.dataset.operation, name = b.dataset.name; if (action === 'purge' && !confirm(t('Column layout ') + name + t(' permanently delete?')))
            return; source.value = b.dataset.profile; op.value = action; editing.value = action === 'edit' ? '1' : '0'; if (['edit', 'trash', 'restore', 'purge', 'select', 'view'].includes(action)) {
            profileForm.submit();
            return;
        } showPanel(true); heading.textContent = action === 'copy' ? t('Duplicate column layout') : t('Rename column layout'); description.textContent = action === 'copy' ? t('Create a copy of ') + name + t(', including all columns and settings.') : t('Give ') + name + t(' a new name.'); submit.textContent = action === 'copy' ? t('Create copy') : t('Save name'); cancel.hidden = false; nameInput.value = action === 'copy' ? name + t(' copy') : name; validateName(); nameInput.focus(); nameInput.select(); });
        reset();
        showPanel(false);
        const typeSelect = document.getElementById('cco-type'), tech = document.getElementById('cco-technical');
        tech.checked = typeSelect.selectedOptions[0]?.dataset.technical === '1';
        const filter = () => { for (const o of typeSelect.options)
            o.hidden = o.dataset.technical === '1' && !tech.checked && o.value !== c.type; };
        tech.onchange = filter;
        filter();
        typeSelect.onchange = () => document.getElementById('cco-type-form').submit();
        return;
    }
    const body = document.getElementById('cco-rows'), sort = document.getElementById('cco-sort'), hidden = document.getElementById('cco-layout');
    let rows = c.rows, samples = c.preview, dirty = false, initial = '', request = 0;
    const preview = document.getElementById('cco-preview'), direction = document.getElementById('cco-direction');
    let selected = null, drag = null, pendingPreview = false;
    const MIN = 64, MAX = 2400, CHECK = 36;
    const visibleRows = () => rows.filter(r => r.visible !== false);
    function applyWidths(table) { window.luitCCOApplyWidths(table, [{ check: true }, ...visibleRows()]); }
    function mark(table) { table.querySelectorAll('[data-cco-id]').forEach(x => x.classList.toggle('cco-selected', x.dataset.ccoId === selected)); }
    function previewCheck() { const x = el('input'); x.type = 'checkbox'; x.tabIndex = -1; x.setAttribute('aria-hidden', 'true'); x.style.pointerEvents = 'none'; return x; }
    function renderPreview() {
        if (drag) {
            pendingPreview = true;
            return;
        }
        const table = el('table');
        table.className = 'widefat striped cco-preview-table cco-width-table';
        const cg = el('colgroup');
        const cc = el('col');
        cc.style.width = CHECK + 'px';
        cg.append(cc);
        visibleRows().forEach(() => cg.append(el('col')));
        table.append(cg);
        const head = table.createTHead().insertRow();
        const cb = el('th');
        cb.className = 'check-column';
        cb.append(previewCheck());
        head.append(cb);
        for (const r of visibleRows()) {
            const th = el('th');
            th.dataset.ccoId = r.id;
            const title = el('button', (r.label || c.fields[r.id]?.label || r.id) + (c.fields[r.id]?.sort ? ' ↕' : ''));
            title.type = 'button';
            title.className = 'cco-column-title';
            th.onclick = () => { selected = r.id; mark(table); };
            th.ondblclick = e => { if (e.target.closest('.cco-resize'))
                return; e.preventDefault(); r.width = 0; r.width_px = 0; selected = r.id; sync(); };
            th.append(title);
            for (const side of ['left', 'right']) {
                const handle = el('span');
                handle.className = 'cco-resize cco-resize-' + side;
                handle.tabIndex = 0;
                handle.setAttribute('role', 'separator');
                handle.setAttribute('aria-orientation', 'vertical');
                handle.setAttribute('aria-label', t('Column width ') + title.textContent + ' ' + side);
                handle.title = t('Drag to resize; double-click for automatic width');
                const reset = () => { r.width = 0; r.width_px = 0; selected = r.id; sync(); };
                handle.ondblclick = e => { e.preventDefault(); e.stopPropagation(); reset(); };
                handle.onkeydown = e => { if (e.key === 'Home') {
                    e.preventDefault();
                    reset();
                    return;
                } if (!['ArrowLeft', 'ArrowRight'].includes(e.key))
                    return; e.preventDefault(); r.width = 0; r.width_px = Math.max(MIN, Math.min(MAX, Math.round(th.getBoundingClientRect().width) + (e.key === 'ArrowRight' ? 10 : -10) * (side === 'left' ? -1 : 1))); selected = r.id; applyWidths(table); mark(table); sync(false); };
                handle.onpointerdown = e => { if (e.button !== 0 || drag)
                    return; e.preventDefault(); selected = r.id; mark(table); drag = { id: e.pointerId, x: e.clientX, width: th.getBoundingClientRect().width }; handle.setPointerCapture(e.pointerId); table.classList.add('cco-resizing'); };
                handle.onpointermove = e => { if (!drag || drag.id !== e.pointerId)
                    return; const delta = (e.clientX - drag.x) * (side === 'left' ? -1 : 1); if (Math.abs(delta) < 2 && !drag.moved)
                    return; drag.moved = true; r.width = 0; r.width_px = Math.max(MIN, Math.min(MAX, Math.round(drag.width + delta))); applyWidths(table); sync(false); };
                const finish = e => { if (!drag || drag.id !== e.pointerId)
                    return; drag = null; table.classList.remove('cco-resizing'); if (pendingPreview) {
                    pendingPreview = false;
                    renderPreview();
                } };
                handle.onpointerup = finish;
                handle.onpointercancel = finish;
                handle.onlostpointercapture = finish;
                th.append(handle);
            }
            head.append(th);
        }
        const tb = table.createTBody();
        for (const sample of samples) {
            const tr = tb.insertRow();
            const check = tr.insertCell();
            check.className = 'check-column';
            check.append(previewCheck());
            for (const r of visibleRows()) {
                const td = tr.insertCell();
                td.dataset.ccoId = r.id;
                td.innerHTML = sample[r.id] ?? '—';
                td.style.overflowWrap = 'anywhere';
                if (r.id === 'wp:title') {
                    td.style.color = '#2271b1';
                    td.style.fontWeight = '600';
                }
            }
        }
        preview.replaceChildren(table);
        applyWidths(table);
        mark(table);
        if (!samples.length)
            preview.append(el('p', t('No sample records available.')));
    }
    document.addEventListener('pointerdown', e => { if (!e.target.closest('#cco-preview')) {
        selected = null;
        const t = preview.querySelector('table');
        if (t)
            mark(t);
    } });
    document.getElementById('cco-auto-widths').onclick = () => { rows.forEach(r => { r.width = 0; r.width_px = 0; }); selected = null; sync(); };
    function refresh() { const seq = ++request; const data = new URLSearchParams({ action: 'luit_cco_preview', nonce: c.nonce, type: c.type, sort: sort.value, direction: direction.value, layout: JSON.stringify(rows) }); fetch(ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' }).then(r => r.json()).then(r => { if (seq === request && r.success) {
        samples = r.data;
        renderPreview();
    } }).catch(() => { }); }
    const el = (tag, text) => { const e = document.createElement(tag); if (text !== undefined)
        e.textContent = text; return e; };
    function sync(render = true) { direction.hidden = !sort.value; hidden.value = JSON.stringify(rows); dirty = initial !== "" && initial !== JSON.stringify([rows, sort.value, direction.value]); document.querySelectorAll('.cco-save').forEach(b => b.disabled = !dirty); document.getElementById('cco-count').textContent = '(' + visibleRows().length + ')'; if (render)
        renderPreview(); }
    function addDisplay(cell, r, f) { if (!f)
        return; const box = el('div'); box.className = 'cco-display'; const modes = { repeater: [['all', t('All subfields')], ['sub', t('Specific subfield')], ['count', t('Number of rows')]], google_map: [['link', t('Clickable address')], ['address', t('Address')], ['coords', t('Coordinates')], ['all', t('All data')]], oembed: [['media', t('Media link')], ['url', 'URL'], ['presence', t('Presence')]] }; function select(label, key, options, def, change) { const wrap = el('label', label + ' '), sel = el('select'); for (const [v, t] of options)
        sel.add(new Option(t, v)); sel.value = String(r[key] ?? def); if (sel.selectedIndex < 0)
        sel.selectedIndex = 0; sel.onchange = () => { r[key] = key === 'length' ? Number(sel.value) : sel.value; change?.(); sync(false); refresh(); }; wrap.append(sel); box.append(wrap); return wrap; } function check(label, key, def) { const wrap = el('label'), input = el('input'); input.type = 'checkbox'; input.checked = (r[key] ?? def) === 'yes'; input.onchange = () => { r[key] = input.checked ? 'yes' : 'no'; sync(false); refresh(); }; wrap.append(input, document.createTextNode(label)); box.append(wrap); return wrap; } const relation = ['relationship', 'post_object'].includes(f.kind) || (f.kind === 'pick' && ['post_type', 'post'].includes(f.pick_object)); const single = relation && f.cardinality === 'single'; if (relation && !single)
        modes[f.kind] = [['all', t('All names')], ['limited', t('Limited number')], ['count', t('Count only')]]; let sub, length, limit, links; function visibility() { if (sub)
        sub.hidden = r.mode !== 'sub'; if (length)
        length.hidden = r.mode === 'count'; if (limit)
        limit.hidden = r.mode !== 'limited'; if (links)
        links.hidden = !single && r.mode === 'count'; } if (modes[f.kind])
        select(t('Display'), 'mode', modes[f.kind].filter(([v]) => v !== 'sub' || f.subfields?.length), modes[f.kind][0][0], visibility); if (relation) {
        if (!single)
            limit = select('Maximum', 'limit', [[1, '1'], [3, '3'], [5, '5'], [10, '10']], 3);
        links = check(t('Clickable names'), 'links', 'no');
    } if (['thumbnail', 'image', 'file', 'avatar', 'gallery'].includes(f.kind))
        check(c.lightboxLabels.label, 'lightbox', 'yes'); if (f.kind === 'repeater' && f.subfields?.length)
        sub = select(t('Subfield'), 'sub', f.subfields.map(x => [x.key, x.label]), f.subfields[0].key); if (['text', 'string', 'textarea', 'wysiwyg', 'paragraph', 'excerpt', 'repeater', 'code', 'html'].includes(f.kind))
        length = select(t('Text length'), 'length', [[50, t('50 characters')], [100, t('100 characters')], [200, t('200 characters')], [0, t('Full')]], 100); visibility(); if (box.children.length)
        cell.append(box); }
    const panel = document.getElementById('cco-add-panel'), toggle = document.getElementById('cco-add-toggle'), search = document.getElementById('cco-field-search'), available = document.getElementById('cco-available');
    function showAdd(show) { panel.hidden = !show; toggle.setAttribute('aria-expanded', String(show)); toggle.textContent = show ? t('Close') : t('Add columns'); if (show)
        search.focus();
    else
        toggle.focus(); }
    toggle.onclick = () => showAdd(panel.hidden);
    function button(text, fn) { const b = el('button', text); b.type = 'button'; b.className = 'button-link'; b.onclick = fn; return b; }
    function sourceLabel(f) { return f.source === 'Taxonomy' ? t('Taxonomy') : f.source; }
    let availableSort = 'label', availableAscending = true;
    const compareAvailable = (a, b) => String(a).localeCompare(String(b), document.documentElement.lang || 'nl', { sensitivity: 'base' });
    function drawAvailable() {
        available.replaceChildren();
        const q = search.value.trim().toLocaleLowerCase();
        const candidates = rows.filter(r => { const f = c.fields[r.id]; return r.visible === false && f && (!f.technical || document.getElementById('cco-technical-fields').checked) && (f.source !== 'Meta' || f.technical || document.getElementById('cco-meta-fields').checked) && [f.label, f.source, sourceLabel(f), r.label, r.id].join(' ').toLocaleLowerCase().includes(q); }).sort((a, b) => {
            const x = c.fields[a.id], y = c.fields[b.id];
            const primary = availableSort === 'source' ? compareAvailable(sourceLabel(x), sourceLabel(y)) : compareAvailable(x.label, y.label);
            return (availableAscending ? 1 : -1) * primary || compareAvailable(x.label, y.label) || compareAvailable(sourceLabel(x), sourceLabel(y)) || compareAvailable(a.id, b.id);
        });
        document.getElementById('cco-available-count').textContent = '(' + candidates.length + ')';
        const table = el('table');
        table.className = 'widefat striped';
        const head = table.createTHead().insertRow();
        for (const [key, label] of [['label', t('Field')], ['source', t('Source')]]) {
            const th = el('th');
            th.scope = 'col';
            const active = availableSort === key;
            th.className = active ? 'sorted ' + (availableAscending ? 'asc' : 'desc') : 'sortable asc';
            th.setAttribute('aria-sort', active ? (availableAscending ? 'ascending' : 'descending') : 'none');
            const control = button(label, () => { availableAscending = availableSort === key ? !availableAscending : true; availableSort = key; drawAvailable(); available.querySelector('[data-sort="' + key + '"]').focus(); });
            control.dataset.sort = key;
            control.className = 'button-link cco-available-sort';
            const indicator = el('span', active ? (availableAscending ? '▲' : '▼') : '↕');
            indicator.className = 'cco-sort-indicator';
            indicator.setAttribute('aria-hidden', 'true');
            control.append(indicator);
            th.append(control);
            head.append(th);
        }
        const tb = table.createTBody();
        if (!candidates.length) {
            const cell = tb.insertRow().insertCell();
            cell.colSpan = 2;
            cell.textContent = t('No available fields found.');
        }
        for (const r of candidates) {
            const f = c.fields[r.id], tr = tb.insertRow(), cell = tr.insertCell();
            cell.append(el('strong', f.label));
            const actions = el('div');
            actions.className = 'row-actions cco-field-actions';
            const add = button(t('Add'), () => { if (rows.some(x => x.id === r.id && x.visible !== false))
                return; r.visible = true; rows.splice(rows.indexOf(r), 1); rows.push(r); draw(); refresh(); search.focus(); });
            add.setAttribute('aria-label', t('Add: ') + f.label + ' — ' + sourceLabel(f));
            actions.append(add);
            cell.append(actions);
            tr.insertCell().textContent = sourceLabel(f);
        }
        available.append(table);
    }
    function reorder(ids) { const map = new Map(rows.map(r => [r.id, r])); rows = [...ids.map(id => map.get(id)), ...rows.filter(r => r.visible === false)]; }
    function draw() { const prev = sort.value || c.sort; body.replaceChildren(); sort.replaceChildren(new Option('WordPress', '')); const active = visibleRows(); active.forEach((r, i) => { const f = c.fields[r.id], tr = el('tr'), cell = () => tr.appendChild(el('td')); tr.dataset.id = r.id; tr.classList.toggle('cco-stripe', i % 2 === 0); const h = el('button'); h.type = 'button'; h.className = 'cco-grip'; h.setAttribute('aria-label', t('Move ') + (r.label || f?.label || r.id) + t(' with the arrow keys')); h.title = t('Drag or use the arrow keys'); h.append(el('span', '⠿')); h.onkeydown = e => { const d = e.key === 'ArrowUp' ? -1 : e.key === 'ArrowDown' ? 1 : 0; if (!d)
        return; e.preventDefault(); if (i + d < 0 || i + d >= active.length)
        return; const ids = active.map(x => x.id); [ids[i], ids[i + d]] = [ids[i + d], ids[i]]; reorder(ids); draw(); body.children[i + d]?.querySelector('.cco-grip')?.focus(); }; cell().append(h); const fc = cell(), title = el('strong', r.label || f?.label || r.id); fc.append(title, el('br'), el('span', f ? sourceLabel(f) + (title.textContent === f.label ? '' : ' — ' + f.label) : t('Missing field: ') + r.id)); const detail = fc.lastChild; detail.className = 'description'; if (r.id !== 'wp:title') {
        const actions = el('div');
        actions.className = 'row-actions cco-field-actions';
        actions.append(button(t('Hide'), () => { r.visible = false; draw(); refresh(); toggle.focus(); }));
        fc.append(actions);
    } const titleCell = cell(), l = el('input'); l.value = r.label; l.placeholder = f?.label || ''; l.setAttribute('aria-label', t('Column title ') + (f?.label || r.id)); l.oninput = () => { r.label = l.value; title.textContent = r.label || f?.label || r.id; if (f)
        detail.textContent = sourceLabel(f) + (title.textContent === f.label ? '' : ' — ' + f.label); const option = Array.from(sort.options).find(o => o.value === r.id); if (option)
        option.textContent = title.textContent; sync(); }; titleCell.append(l); addDisplay(cell(), r, f); const filterCell = cell(); filterCell.className = 'cco-filter-setting'; if (f?.filterable) {
        const input = el('input');
        input.type = 'checkbox';
        input.checked = r.filter === 'yes';
        input.setAttribute('aria-label', t('Filter ') + (r.label || f.label));
        input.onchange = () => { r.filter = input.checked ? 'yes' : 'no'; sync(false); };
        filterCell.append(input);
    } const editCell = cell(); if (f?.editor_editable) {
        const sel = el('select');
        sel.add(new Option(t('None'), 'none'));
        if (f.inline_editable)
            sel.add(new Option('Inline', 'inline'));
        sel.add(new Option(t('Full Editor'), 'editor'));
        if (!f.inline_editable && r.edit === 'inline')
            r.edit = 'editor';
        sel.value = r.edit || 'none';
        if (!f.inline_editable)
            sel.title = f.inline_blocked ? t('Field settings require the full editor.') : t('This field type does not support inline editing.');
        if (sel.selectedIndex < 0)
            sel.selectedIndex = 0;
        sel.setAttribute('aria-label', t('Edit ') + (r.label || f.label));
        sel.onchange = () => { r.edit = sel.value; sync(false); };
        editCell.append(sel);
    } body.append(tr); if (f?.sort)
        sort.add(new Option(r.label || f.label, r.id)); }); sort.value = prev; if (sort.selectedIndex < 0)
        sort.selectedIndex = 0; c.sort = ''; drawAvailable(); sync(); }
    search.oninput = drawAvailable;
    document.getElementById('cco-technical-fields').onchange = drawAvailable;
    document.getElementById('cco-meta-fields').onchange = drawAvailable;
    draw();
    jQuery(body).sortable({ axis: 'y', items: '> tr', handle: '.cco-grip', cancel: 'input,select,textarea,button:not(.cco-grip)', tolerance: 'pointer', placeholder: 'cco-placeholder', forcePlaceholderSize: true, start: function (e, ui) { ui.placeholder.html('<td colspan="6"></td>'); ui.placeholder.height(ui.item.outerHeight()); ui.item.addClass('cco-dragging'); }, stop: function (e, ui) { ui.item.removeClass('cco-dragging'); reorder(Array.from(body.children).map(x => x.dataset.id)); draw(); } });
    let touchGrip = null;
    function touchMouse(e, name) { const t = e.changedTouches[0]; if (!t || !touchGrip)
        return; e.preventDefault(); touchGrip.dispatchEvent(new MouseEvent(name, { bubbles: true, cancelable: true, clientX: t.clientX, clientY: t.clientY, button: 0, buttons: name === 'mouseup' ? 0 : 1 })); }
    body.addEventListener('touchstart', e => { if (e.touches.length !== 1)
        return; touchGrip = e.target.closest('.cco-grip'); if (touchGrip)
        touchMouse(e, 'mousedown'); }, { passive: false });
    body.addEventListener('touchmove', e => { if (touchGrip)
        touchMouse(e, 'mousemove'); }, { passive: false });
    for (const name of ['touchend', 'touchcancel'])
        body.addEventListener(name, e => { if (touchGrip) {
            touchMouse(e, 'mouseup');
            touchGrip = null;
        } }, { passive: false });
    initial = JSON.stringify([rows, sort.value, direction.value]);
    dirty = false;
    sync(false);
    sort.onchange = direction.onchange = () => { sync(); refresh(); };
    const type = document.getElementById('cco-type'), tech = document.getElementById('cco-technical');
    tech.checked = type.selectedOptions[0]?.dataset.technical === '1';
    function filter() { for (const o of type.options)
        o.hidden = o.dataset.technical === '1' && !tech.checked && o.value !== c.type; }
    tech.onchange = filter;
    filter();
    type.onchange = () => { if (dirty && !confirm(t('You changed the column layout. Switch post types without saving?'))) {
        type.value = c.type;
        return;
    } dirty = false; document.getElementById('cco-type-form').submit(); };
    document.getElementById('cco-config').onsubmit = () => { dirty = false; };
    const pf = document.getElementById('cco-profile-form'), ps = document.getElementById('cco-profile');
    if (pf && ps) {
        const original = ps.value;
        ps.addEventListener('change', () => { if (dirty && !confirm(t('You changed the column layout. Switch without saving?'))) {
            ps.value = original;
            return;
        } dirty = false; pf.submit(); });
        pf.addEventListener('submit', e => { const op = e.submitter?.value; if (['new', 'copy', 'rename'].includes(op) && !document.getElementById('cco-profile-name').value.trim()) {
            e.preventDefault();
            document.getElementById('cco-profile-name').focus();
            return;
        } if (dirty && !confirm(t('You changed the column layout. Continue without saving?'))) {
            e.preventDefault();
            return;
        } dirty = false; });
    }
    window.addEventListener('beforeunload', e => { if (dirty) {
        e.preventDefault();
        e.returnValue = '';
    } });
})();
