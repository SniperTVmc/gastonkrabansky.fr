const currentPage = document.body.dataset.page;

if (currentPage) {
    document.querySelectorAll('.nav-links [data-nav], .admin-nav-links a[data-nav]').forEach(link => {
        if (link.dataset.nav === currentPage) {
            link.classList.add('active');
        }
    });
}

document.querySelectorAll('.nav-links .dropdown').forEach(dropdown => {
    const toggle = dropdown.querySelector('.dropdown-toggle');
    if (!toggle) return;
    const setOpen = open => {
        dropdown.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
    };
    toggle.addEventListener('click', () => setOpen(!dropdown.classList.contains('is-open')));
    document.addEventListener('click', event => {
        if (!dropdown.contains(event.target)) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !dropdown.classList.contains('is-open')) return;
        setOpen(false);
        toggle.focus();
    });
    dropdown.querySelectorAll('.dropdown-menu a').forEach(link => {
        link.addEventListener('click', () => setOpen(false));
    });
});
