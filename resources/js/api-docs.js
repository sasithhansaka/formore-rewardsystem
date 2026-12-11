// Documentación de la API (/docs/api): buscador, pestañas de ejemplos, enlace activo del índice y panel lateral en móvil.
// Copiar al portapapeles lo resuelve el manejador global [data-copy] de app.js.
import { t } from './i18n';

const root = document.querySelector('[data-api-docs]');

if (root) {
    // Los ejemplos no repiten su texto en data-copy (pesaba cientos de KB): se toma del <pre> del panel justo antes de
    // que el clic llegue al manejador global, que escucha en document.
    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-docs-copy]');
        const pre = button?.closest('[role="tabpanel"]')?.querySelector('pre');
        if (pre) button.dataset.copy = pre.textContent;
    });

    const sidebar = root.querySelector('[data-docs-sidebar]');
    const nav = root.querySelector('[data-docs-nav]');
    const toggle = root.querySelector('[data-docs-drawer-toggle]');
    const backdrop = root.querySelector('[data-docs-backdrop]');
    const search = root.querySelector('[data-docs-search]');
    const empty = root.querySelector('[data-docs-empty]');

    const main = root.querySelector('#contenido');

    // Panel lateral (<768px), modal: el contenido de atrás queda inerte (sin foco) y sin desplazamiento.
    const setDrawer = (open) => {
        if (!sidebar || !toggle) return;
        sidebar.toggleAttribute('data-open', open);
        if (backdrop) backdrop.hidden = !open;
        if (main) main.inert = open;
        document.documentElement.style.overflow = open ? 'hidden' : '';
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? t('Close the API index') : t('Open the API index'));
        if (open) search?.focus();
    };
    toggle?.addEventListener('click', () => setDrawer(!sidebar.hasAttribute('data-open')));
    backdrop?.addEventListener('click', () => setDrawer(false));
    sidebar?.addEventListener('click', (event) => {
        if (event.target.closest('a[href^="#"]')) setDrawer(false);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar?.hasAttribute('data-open')) {
            setDrawer(false);
            toggle.focus();
        }
    });
    window.matchMedia('(min-width: 768px)').addEventListener('change', (event) => event.matches && setDrawer(false));

    // Buscador: filtra por resumen, método, ruta y etiqueta (sin distinguir tildes ni mayúsculas).
    const normalize = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const items = [...root.querySelectorAll('[data-docs-item]')].map((item) => [item, normalize(item.dataset.search || '')]);
    search?.addEventListener('input', () => {
        const query = normalize(search.value.trim());
        items.forEach(([item, text]) => { item.hidden = query !== '' && !text.includes(query); });
        let total = 0;
        root.querySelectorAll('[data-docs-group]').forEach((group) => {
            const visible = group.querySelectorAll('[data-docs-item]:not([hidden])').length;
            group.hidden = visible === 0;
            if (query && visible) group.open = true;
            total += visible;
        });
        if (empty) empty.hidden = total > 0;
    });

    // Un ejemplo idéntico a otro ya publicado llega con su panel vacío (data-sample-from) y se copia del original al mostrarse.
    const fill = (panel) => {
        const from = panel?.dataset.sampleFrom;
        if (from && !panel.firstElementChild) {
            panel.innerHTML = root.querySelector(`[data-sample="${from}"]`)?.innerHTML ?? '';
        }
    };
    root.querySelectorAll('[role="tabpanel"]:not([hidden])').forEach(fill);

    // Pestañas (patrón ARIA: clic, flechas, Inicio y Fin).
    const select = (tab) => {
        tab.parentElement.querySelectorAll('[role="tab"]').forEach((other) => {
            const active = other === tab;
            other.setAttribute('aria-selected', String(active));
            other.tabIndex = active ? 0 : -1;
            const panel = document.getElementById(other.getAttribute('aria-controls'));
            if (panel) panel.hidden = !active;
            if (active) fill(panel);
        });
    };
    root.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-docs-tabs] [role="tab"]');
        if (tab) select(tab);
    });
    root.addEventListener('keydown', (event) => {
        const tab = event.target.closest('[data-docs-tabs] [role="tab"]');
        const keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
        if (!tab || !keys.includes(event.key)) return;
        const tabs = [...tab.parentElement.querySelectorAll('[role="tab"]')];
        const index = tabs.indexOf(tab);
        const next = {
            ArrowLeft: (index - 1 + tabs.length) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key];
        event.preventDefault();
        select(tabs[next]);
        tabs[next].focus();
    });

    // Enlace activo del índice según la sección visible.
    const links = new Map();
    root.querySelectorAll('[data-docs-link]').forEach((link) => links.set(decodeURIComponent(link.hash.slice(1)), link));
    let current = null;
    const activate = (link) => {
        if (!link || link === current) return;
        current?.removeAttribute('aria-current');
        link.setAttribute('aria-current', 'true');
        current = link;
        // Mantiene el enlace visible dentro del índice sin mover la página.
        if (nav && link.offsetParent) {
            const top = link.offsetTop;
            if (top < nav.scrollTop || top > nav.scrollTop + nav.clientHeight - link.offsetHeight) {
                nav.scrollTop = top - nav.clientHeight / 3;
            }
        }
    };
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) activate(links.get(entry.target.id));
            });
        }, { rootMargin: '-20% 0px -70% 0px' });
        root.querySelectorAll('[data-docs-section]').forEach((section) => observer.observe(section));
    }
}
