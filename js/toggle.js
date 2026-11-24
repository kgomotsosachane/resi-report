const nav = document.querySelector('.navbar');
const toggle = document.querySelector('.menu-toggle');

function setMenu(open) {
    nav.classList.toggle('menu-open', open);
    toggle.setAttribute('aria-expanded', open);
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
}

toggle.addEventListener('click', () => {
    setMenu(!nav.classList.contains('menu-open'));
});

document.querySelectorAll('.nav-links a').forEach((link) => {
    link.addEventListener('click', () => setMenu(false));
});

// Close it with the Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') setMenu(false);
});