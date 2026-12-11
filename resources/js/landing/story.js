// Historia "pinned" de la portada: cambia de frase (data-step) según el avance del scroll.
// Sin JS o con "reducir movimiento" no se activa (data-ready) y se ven las cinco frases en lista.
import { onScrollFrame, pinProgress } from './hero';

const story = document.querySelector('[data-story]');
if (story && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
    const steps = [...story.querySelectorAll('[data-story-step]')];
    let current = -1;
    story.dataset.ready = '';
    onScrollFrame(() => {
        const step = Math.min(steps.length - 1, Math.floor(pinProgress(story) * steps.length));
        if (step === current) return;
        current = step;
        story.dataset.step = String(step);
        steps.forEach((el, i) => el.classList.toggle('is-active', i === step));
    });
}
