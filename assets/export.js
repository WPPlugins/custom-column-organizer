(() => { function setup() { const cfg = window.luitCCOExport; const heading = document.querySelector('.wrap .wp-heading-inline'); if (!cfg || !heading)
    return; const button = document.createElement('a'); button.className = 'page-title-action'; button.style.marginInlineStart = '0'; button.textContent = cfg.label; const url = new URL(location.href); for (const key of ['paged', 'action', 'action2', '_wpnonce', '_wp_http_referer', 'post', 'post[]', 'delete_all', 'trashed', 'untrashed', 'deleted', 'locked', 'updated'])
    url.searchParams.delete(key); url.searchParams.set('luit_cco_export', '1'); url.searchParams.set('_wpnonce', cfg.nonce); button.href = url.toString(); const actions = heading.parentElement.querySelectorAll('.page-title-action'); (actions.length ? actions[actions.length - 1] : heading).insertAdjacentElement('afterend', button); const buttons = heading.parentElement.querySelectorAll('.page-title-action'); for (const action of buttons) {
    action.style.marginInlineStart = '0';
    action.style.marginInlineEnd = '0';
} for (let i = 1; i < buttons.length; i++) {
    const prev = buttons[i - 1];
    const current = buttons[i];
    const gap = current.getBoundingClientRect().left - prev.getBoundingClientRect().right;
    if (gap >= 0)
        current.style.marginInlineStart = `${8 - gap}px`;
} } if (document.readyState === 'loading')
    document.addEventListener('DOMContentLoaded', setup);
else
    setup(); })();
