(() => {
    const select = document.getElementById('cco-menu-after');
    const save = document.getElementById('cco-menu-submit');
    if (!select || !save)
        return;
    const initial = select.value;
    const sync = () => { save.disabled = select.value === initial; };
    select.addEventListener('change', sync);
    window.addEventListener('pageshow', sync);
    sync();
})();
