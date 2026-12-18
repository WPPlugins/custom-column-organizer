document.addEventListener('DOMContentLoaded', function () {
    const config = window.luitCCOListControls;
    if (config && config.url) {
        const heading = document.querySelector('.wrap .wp-heading-inline, .wrap h1');
        if (heading) {
            const link = document.createElement('a');
            link.className = 'page-title-action';
            link.href = config.url;
            link.textContent = config.label;
            heading.insertAdjacentElement('afterend', link);
        }
    }
    (function () { var p = document.getElementById('luit-cco-list-profile'); var target = document.querySelector('.tablenav.top .actions:not(.bulkactions)') || document.querySelector('.tablenav.top .actions'); if (!p)
        return; var form = p.querySelector('form'), select = form.querySelector('select'), label = form.querySelector('label'); if (target) {
        form.id = 'cco-list-profile-form';
        select.setAttribute('form', form.id);
        target.appendChild(label);
        target.appendChild(select);
        label.style.marginLeft = '8px';
        label.style.marginRight = '5px';
        select.style.cssFloat = 'none';
    }
    else {
        var w = document.querySelector('.wrap');
        var f = document.querySelector('#posts-filter, #media-filter');
        if (w) {
            if (f && w.contains(f))
                f.parentNode.insertBefore(p, f);
            else
                w.appendChild(p);
            p.hidden = false;
        }
    } select.addEventListener('change', function () { form.submit(); }); })();
});
