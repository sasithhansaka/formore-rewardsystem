// Demostración animada del panel de agencia (/agencias, resources/views/agency/partials/demo.blade.php).
// Se reproduce sola en bucle mientras está visible, con un cursor simulado. Se detiene al pasar el mouse por encima,
// al entrar con el teclado o con el botón de pausa. Con prefers-reduced-motion muestra cada escena quieta en su
// estado final y se navega con anterior/siguiente o los puntos.
import { t as tr } from './i18n';

const STAGE_WIDTH = 960;
const TICK = 50;
const ABORT = Symbol('abort');

function setup(root) {
    const viewport = root.querySelector('[data-demo-viewport]');
    const stage = root.querySelector('[data-demo-stage]');
    const cursor = root.querySelector('[data-demo-cursor]');
    const caption = root.querySelector('[data-demo-caption]');
    const toggle = root.querySelector('[data-demo-toggle]');
    const dots = [...root.querySelectorAll('[data-demo-dot]')];
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let current = 0;
    let token = 0;
    let scale = 1;
    let paused = reduced;
    let hovering = false;
    let visible = false;
    let started = false;

    // El escenario mide 960 px de ancho y se escala al espacio disponible.
    const resize = () => {
        scale = viewport.clientWidth / STAGE_WIDTH || 1;
        stage.style.setProperty('--demo-scale', scale);
    };
    new ResizeObserver(resize).observe(viewport);
    resize();
    root.classList.add('is-ready');

    const held = () => paused || hovering || !visible || document.hidden;

    // Espera que se congela mientras la demo está detenida; se cancela si cambia la escena.
    async function wait(ms, t) {
        while (ms > 0) {
            await new Promise((resolve) => setTimeout(resolve, TICK));
            if (t !== token) throw ABORT;
            if (!held()) ms -= TICK;
        }
    }

    const target = (name) => stage.querySelector(`[data-demo="${name}"]`);

    function recount() {
        stage.querySelectorAll('[data-demo-count]').forEach((out) => {
            const n = out.closest('[data-demo-panel]').querySelectorAll('.is-checked').length;
            out.textContent = n
                ? tr(n === 1 ? 'Assign to :count sub-account' : 'Assign to :count sub-accounts', { count: n })
                : tr('Choose the sub-accounts');
        });
    }

    // Efectos declarados en el HTML: "open:<panel>" y "check:<objetivo>", separados por espacios.
    function apply(effects = '') {
        effects.split(' ').filter(Boolean).forEach((effect) => {
            const [kind, name] = effect.split(':');
            if (kind === 'open') stage.querySelector(`[data-demo-panel="${name}"]`)?.classList.add('is-open');
            if (kind === 'check') target(name)?.classList.add('is-checked');
        });
        recount();
    }

    function moveTo(el) {
        const s = stage.getBoundingClientRect();
        const r = el.getBoundingClientRect();
        const x = (r.left - s.left + r.width * 0.5) / scale;
        const y = (r.top - s.top + r.height * 0.55) / scale;
        cursor.style.transform = `translate(${x}px, ${y}px)`;
    }

    async function play(i, t) {
        cursor.hidden = false;
        await wait(600, t);
        for (const step of dots[i].dataset.steps.split(' ').filter(Boolean)) {
            const [action, name] = step.split(':');
            const el = target(name);
            if (!el) continue;
            moveTo(el);
            await wait(1000, t);
            if (action === 'click') {
                cursor.classList.add('is-clicking');
                el.classList.add('is-pressed');
                await wait(250, t);
                cursor.classList.remove('is-clicking');
                el.classList.remove('is-pressed');
                apply(el.dataset.demoEffect);
            }
            await wait(action === 'hover' ? 900 : 700, t);
        }
        await wait(1800, t);
        show((i + 1) % dots.length);
    }

    function show(i) {
        current = i;
        const t = ++token;
        const { screen, caption: text, start, final } = dots[i].dataset;
        stage.querySelectorAll('[data-demo-screen]').forEach((el) => el.classList.toggle('is-active', el.dataset.demoScreen === screen));
        stage.querySelectorAll('.agency-demo__nav').forEach((el) => el.classList.toggle('is-active', el.dataset.demoNav === screen));
        stage.querySelectorAll('.is-open, .is-checked, .is-pressed').forEach((el) => el.classList.remove('is-open', 'is-checked', 'is-pressed'));
        cursor.classList.remove('is-clicking');
        dots.forEach((dot, k) => dot.setAttribute('aria-current', k === i ? 'step' : 'false'));
        caption.textContent = text;
        apply(start);
        if (paused) {
            apply(final);
            cursor.hidden = true;
            return;
        }
        play(i, t).catch((error) => {
            if (error !== ABORT) throw error;
        });
    }

    function setPaused(value) {
        paused = value;
        toggle.setAttribute('aria-label', paused ? tr('Play the demo') : tr('Pause the demo'));
        toggle.querySelector('[data-icon="pause"]').classList.toggle('hidden', paused);
        toggle.querySelector('[data-icon="play"]').classList.toggle('hidden', !paused);
        // Mientras se reproduce sola no se anuncia cada subtítulo; al navegar a mano, sí.
        caption.setAttribute('aria-live', paused ? 'polite' : 'off');
        show(current); // Pausa: la escena queda en su estado final. Reanudar: empieza de nuevo.
    }

    const go = (step) => show((current + step + dots.length) % dots.length);
    dots.forEach((dot, k) => dot.addEventListener('click', () => show(k)));
    root.querySelector('[data-demo-prev]').addEventListener('click', () => go(-1));
    root.querySelector('[data-demo-next]').addEventListener('click', () => go(1));
    toggle.addEventListener('click', () => setPaused(!paused));
    root.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') go(-1);
        if (event.key === 'ArrowRight') go(1);
    });

    // Pasar el mouse por la pantalla la congela; entrar con el teclado la detiene hasta que se pulse reproducir.
    viewport.addEventListener('pointerenter', () => { hovering = true; });
    viewport.addEventListener('pointerleave', () => { hovering = false; });
    root.addEventListener('focusin', (event) => {
        if (!paused && event.target.matches(':focus-visible')) setPaused(true);
    });

    if (reduced) {
        toggle.hidden = true;
        caption.setAttribute('aria-live', 'polite');
    }

    // Solo corre cuando está a la vista.
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible && !started) {
            started = true;
            show(0);
        }
    }, { threshold: 0.3 }).observe(root);
}

document.querySelectorAll('[data-agency-demo]').forEach(setup);
