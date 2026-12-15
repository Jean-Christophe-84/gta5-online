[['tips', '.tips__toggle'], ['localeSwitcher', '.locale-switcher__toggle']].forEach(([id, toggleSelector]) => {
    const dropdown = document.getElementById(id);

    if (!dropdown) return;

    const toggle = dropdown.querySelector(toggleSelector);

    function setOpen(open) {
        dropdown.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        setOpen(!dropdown.classList.contains('is-open'));
    });

    document.addEventListener('click', (event) => {
        if (!dropdown.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
});
