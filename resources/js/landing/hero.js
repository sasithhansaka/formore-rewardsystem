// Sitio público: escena 3D del hero guiada por el scroll y barra flotante (menú móvil y "volver arriba").
// La escena solo se anima con la misma media query que resources/css/landing.css y con data-ready; el CSS hace las
// transformaciones a partir de --o (sale el titular), --k (la cámara se acerca), --a (el teléfono sube al centro),
// --c (pantalla), --w (el pase entra al Wallet), --b (leyenda) y --fs (escala final del teléfono).

export const clamp01 = (v) => Math.min(1, Math.max(0, v));

/** Avance 0–1 del scroll dentro de una sección más alta que la ventana (con contenido "sticky"). */
export const pinProgress = (el) => {
    const r = el.getBoundingClientRect();
    return clamp01(-r.top / Math.max(1, r.height - window.innerHeight));
};

/** Ejecuta fn como máximo una vez por frame mientras haya scroll o cambio de tamaño. Devuelve el disparador. */
export function onScrollFrame(fn) {
    let queued = false;
    const request = () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            fn();
        });
    };
    window.addEventListener('scroll', request, { passive: true });
    window.addEventListener('resize', request);
    request();
    return request;
}

const hero = document.querySelector('[data-hero]');
if (hero) {
    const animated = window.matchMedia('(prefers-reduced-motion: no-preference)');
    const seg = (p, from, to) => clamp01((p - from) / (to - from));
    const ease = (t) => (t < 0.5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2);
    const set = (name, value) => hero.style.setProperty(name, value.toFixed(4));
    // El CSS solo fija la escena (320vh, sticky) con data-ready: si este módulo no corre, queda la composición estática.
    hero.dataset.ready = '';
    const request = onScrollFrame(() => {
        if (!animated.matches) return;
        const p = pinProgress(hero);
        const o = seg(p, 0, 0.12);
        const b = seg(p, 0.84, 0.96);
        set('--o', o);
        set('--k', ease(seg(p, 0.04, 0.5)));
        set('--a', ease(seg(p, 0.3, 0.72)));
        set('--c', seg(p, 0.55, 0.7));
        set('--w', ease(seg(p, 0.64, 0.82)));
        set('--b', b);
        // Escala final: el teléfono llena la altura sin tocar la barra; en pantallas angostas deja sitio a la leyenda.
        const small = window.innerWidth < 1024;
        set('--fs', Math.min((window.innerHeight * (small ? 0.58 : 0.76)) / 580, (window.innerWidth * (small ? 0.78 : 0.8)) / 280));
        hero.classList.toggle('is-copy-out', o >= 1);
        hero.classList.toggle('is-caption-in', b > 0);
    });
    animated.addEventListener('change', request);
}

// Menú móvil (<details>): se cierra al elegir un enlace, al tocar fuera o con Esc.
const menu = document.querySelector('[data-mk-menu]');
if (menu) {
    document.addEventListener('click', (event) => {
        if (menu.open && (!menu.contains(event.target) || event.target.closest('a'))) menu.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
}

// Botón "volver arriba": aparece después de bajar un poco.
const toTop = document.querySelector('[data-back-to-top]');
if (toTop) onScrollFrame(() => toTop.classList.toggle('is-visible', window.scrollY > 600));
