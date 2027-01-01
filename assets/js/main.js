const currentYearEl = document.getElementById('current-year');
if (currentYearEl) {
    currentYearEl.textContent = new Date().getFullYear().toString();
}

const nav = document.querySelector('.navbar');
if (nav) {
    let scrolled = null;
    const updateNav = () => {
        const isScrolled = window.scrollY > 50;
        if (isScrolled === scrolled) return;
        scrolled = isScrolled;
 nav.style.background = isScrolled ? 'rgba(11, 9, 8, 0.98)' : '';
        nav.style.boxShadow = isScrolled ? '0 5px 20px rgba(223, 155, 103, 0.08)' : '';
    };
    window.addEventListener('scroll', updateNav, { passive: true });
    updateNav();
}

const burger = document.querySelector('.burger');
const navLinks = document.querySelector('.nav-links');

if (burger && navLinks) {
    if (!navLinks.id) navLinks.id = 'main-menu';
    burger.setAttribute('aria-controls', navLinks.id);
    burger.setAttribute('aria-expanded', 'false');
    const icon = burger.querySelector('i');

    const setMenu = open => {
        navLinks.classList.toggle('nav-active', open);
        document.body.classList.toggle('nav-open', open);
        burger.setAttribute('aria-expanded', String(open));
 burger.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        if (icon) {
     icon.classList.toggle('fa-bars', !open);
            icon.classList.toggle('fa-xmark', open);
 }
    };

    burger.addEventListener('click', () => setMenu(!navLinks.classList.contains('nav-active')));

    navLinks.querySelectorAll('a').forEach(link => {
 link.addEventListener('click', () => setMenu(false));
    });

    document.addEventListener('keydown', event => {
 if (event.key === 'Escape' && navLinks.classList.contains('nav-active')) {
     setMenu(false);
            burger.focus();
        }
    });

    window.matchMedia('(min-width: 1025px)').addEventListener('change', event => {
 if (event.matches) setMenu(false);
    });
}
