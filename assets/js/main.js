// view-hub/assets/js/main.js

document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('mobileNavToggle');
    const drawer = document.getElementById('mobileDrawer');

    if (toggleBtn && drawer) {
        toggleBtn.addEventListener('click', () => {
            const isOpen = drawer.classList.toggle('open');
            toggleBtn.setAttribute('aria-expanded', String(isOpen));
        });
    }
});
