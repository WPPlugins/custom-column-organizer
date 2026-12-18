(() => {
    'use strict';
    const labels = window.luitCCOLightbox;
    if (!labels || typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal)
        return;
    const dialog = document.createElement('dialog');
    dialog.className = 'luit-cco-lightbox';
    dialog.setAttribute('aria-label', labels.title);
    function button(name, symbol, label) {
        const element = document.createElement('button');
        element.type = 'button';
        element.className = 'luit-cco-lightbox-' + name;
        element.textContent = symbol;
        element.setAttribute('aria-label', label);
        return element;
    }
    const close = button('close', '×', labels.close);
    const prev = button('prev', '◀', labels.previous);
    const next = button('next', '▶', labels.next);
    const image = document.createElement('img');
    const error = document.createElement('p');
    error.setAttribute('role', 'status');
    error.hidden = true;
    error.textContent = labels.error;
    dialog.append(close, prev, image, error, next);
    document.body.append(dialog);
    let trigger = null, links = [], index = 0;
    function show() {
        const link = links[index];
        image.alt = link.querySelector('img')?.alt || link.getAttribute('aria-label') || labels.title;
        error.hidden = true;
        image.hidden = false;
        image.src = link.href;
        prev.hidden = next.hidden = links.length < 2;
    }
    function move(step) {
        if (links.length < 2)
            return;
        index = (index + step + links.length) % links.length;
        show();
    }
    prev.addEventListener('click', () => move(-1));
    next.addEventListener('click', () => move(1));
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog)
        dialog.close(); });
    dialog.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            move(event.key === 'ArrowLeft' ? -1 : 1);
        }
    });
    image.addEventListener('error', () => { if (dialog.open) {
        image.hidden = true;
        error.hidden = false;
    } });
    dialog.addEventListener('close', () => {
        image.removeAttribute('src');
        if (trigger && trigger.isConnected)
            trigger.focus();
        trigger = null;
        links = [];
    });
    document.addEventListener('click', event => {
        const link = event.target.closest('a.luit-cco-image-link');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || dialog.open)
            return;
        event.preventDefault();
        trigger = link;
        const cell = link.closest('td');
        links = cell ? Array.from(cell.querySelectorAll('a.luit-cco-image-link')) : [link];
        index = links.indexOf(link);
        dialog.showModal();
        show();
        close.focus();
    });
})();
