// Secciones inferiores del sitio público: "¿Cuándo usarla?", ciclo de precios y aviso de cookies.
// Todo el contenido llega renderizado desde el servidor; aquí solo se alterna lo visible.
import { t } from '../i18n';

const COOKIE_KEY = 'aviso-cookies-visto';
const CYCLE_STATUS = { month: 'Showing monthly prices.', quarter: 'Showing quarterly prices.', year: 'Showing yearly prices.' };

document.addEventListener('click', (event) => {
    // Desplegable: <button data-disclosure aria-expanded aria-controls="id">
    const disclosure = event.target.closest('[data-disclosure]');
    if (disclosure) {
        const open = disclosure.getAttribute('aria-expanded') !== 'true';
        disclosure.setAttribute('aria-expanded', String(open));
        const panel = document.getElementById(disclosure.getAttribute('aria-controls'));
        if (panel) panel.hidden = !open;
        return;
    }

    // Selector de ciclo: los precios de cada ciclo vienen en data-month / data-quarter / data-year.
    const option = event.target.closest('[data-pricing] [data-cycle-option]');
    if (option) {
        const root = option.closest('[data-pricing]');
        const cycle = option.dataset.cycleOption;
        root.querySelectorAll('[data-cycle-option]').forEach((b) => b.setAttribute('aria-pressed', String(b === option)));
        root.querySelectorAll('[data-by-cycle]').forEach((el) => { el.textContent = el.dataset[cycle] ?? ''; });
        const status = root.querySelector('[data-cycle-status]');
        if (status) status.textContent = CYCLE_STATUS[cycle] ? t(CYCLE_STATUS[cycle]) : '';
        return;
    }

    if (event.target.closest('[data-cookie-ok]')) {
        try { localStorage.setItem(COOKIE_KEY, '1'); } catch { /* almacenamiento bloqueado: solo se oculta */ }
        event.target.closest('[data-cookie-banner]').hidden = true;
    }
});

// Aviso de cookies: se muestra solo si no se aceptó antes.
const banner = document.querySelector('[data-cookie-banner]');
if (banner) {
    let seen = false;
    try { seen = localStorage.getItem(COOKIE_KEY) === '1'; } catch { /* sin almacenamiento: se muestra */ }
    banner.hidden = seen;
}
