// Juego de premios en la página de la tarjeta (public/card.blade.php). El servidor decide el resultado al jugar
// (POST /card/{token}/play); aquí solo se anima: la ruleta gira hasta la casilla que tocó o se raspa el cartón.
import { onPage } from './page';

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Tras jugar: vuelve a pedir la página y cambia el pase, las recompensas y los movimientos ([data-card-live]), así los
// sellos o puntos ganados se ven sin recargar. Si falla, no pasa nada: al recargar ya están.
const refreshCard = async () => {
    try {
        const html = await (await fetch(window.location.href, { headers: { Accept: 'text/html' } })).text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        document.querySelectorAll('[data-card-live]').forEach((el) => {
            const fresh = doc.querySelector(`[data-card-live="${el.dataset.cardLive}"]`);
            if (fresh) el.replaceWith(fresh);
        });
    } catch {
        // sin conexión: se queda como está
    }
};

onPage('[data-prize-game]', (section) => {
    const form = section.querySelector('[data-play-form]');
    if (!form) return;
    const button = form.querySelector('button');
    const wheel = section.querySelector('[data-wheel]');
    const canvas = section.querySelector('[data-scratch]');
    const box = section.querySelector('[data-play-result]');
    let result = null;

    const show = (data) => {
        box.querySelector('[data-result-title]').textContent = data.title;
        box.querySelector('[data-result-text]').textContent = data.text;
        const code = box.querySelector('[data-result-code]');
        code.textContent = data.code || '';
        code.hidden = !data.code;
        box.hidden = false;
        form.hidden = true;
        refreshCard();
    };

    const play = async () => {
        if (result) return result;
        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error(String(response.status));
            result = await response.json();
            return result;
        } catch {
            button.disabled = false;
            box.querySelector('[data-result-title]').textContent = section.dataset.textError;
            box.hidden = false;
            return null;
        }
    };

    if (wheel) {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const data = await play();
            if (!data) return;
            const count = wheel.querySelectorAll('[data-slice]').length;
            const seg = 360 / count;
            const jitter = (Math.random() - 0.5) * seg * 0.6;
            // La casilla i ocupa [i·seg, (i+1)·seg] desde arriba; girar 360·6 − su centro la deja bajo el puntero.
            wheel.style.transition = `transform ${reducedMotion() ? 0.01 : 4.5}s cubic-bezier(.17,.67,.24,1)`;
            wheel.style.transform = `rotate(${360 * 6 - (data.slice + 0.5) * seg + jitter}deg)`;
            wheel.addEventListener('transitionend', () => show(data), { once: true });
        });
        return;
    }

    // Rasca y gana: capa plateada en un canvas; al raspar ~45 % (o al tocar el botón) se descubre todo.
    const prize = section.querySelector('[data-scratch-prize]');
    const ctx = canvas.getContext('2d');
    const rect = canvas.getBoundingClientRect();
    canvas.width = rect.width;
    canvas.height = rect.height;
    const gradient = ctx.createLinearGradient(0, 0, canvas.width, canvas.height);
    gradient.addColorStop(0, '#cbd5e1');
    gradient.addColorStop(0.5, '#f1f5f9');
    gradient.addColorStop(1, '#94a3b8');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#334155';
    ctx.font = '600 16px system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(canvas.dataset.label, canvas.width / 2, canvas.height / 2 + 6);
    ctx.globalCompositeOperation = 'destination-out';

    let done = false;
    let strokes = 0;
    const reveal = () => {
        if (done || !result) return;
        done = true;
        canvas.style.transition = `opacity ${reducedMotion() ? 0.01 : 0.6}s`;
        canvas.style.opacity = '0';
        show(result);
    };
    const scratched = () => {
        const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
        let clear = 0;
        for (let i = 3; i < pixels.length; i += 16) if (pixels[i] === 0) clear++;
        return clear / (pixels.length / 16);
    };
    const load = async () => {
        const data = await play();
        if (data) prize.textContent = data.won ? data.title : data.title + ' 🙂';
        if (data && strokes && scratched() > 0.45) reveal();
        return data;
    };

    canvas.addEventListener('pointerdown', (event) => {
        if (done) return;
        canvas.setPointerCapture(event.pointerId);
        load();
        const draw = (e) => {
            const r = canvas.getBoundingClientRect();
            ctx.beginPath();
            ctx.arc(e.clientX - r.left, e.clientY - r.top, 18, 0, Math.PI * 2);
            ctx.fill();
            if (++strokes % 12 === 0 && scratched() > 0.45) reveal();
        };
        draw(event);
        canvas.addEventListener('pointermove', draw);
        canvas.addEventListener('pointerup', () => canvas.removeEventListener('pointermove', draw), { once: true });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (await load()) reveal();
    });
});

// Panel › Juegos de premios › formulario (app/games/form.blade.php): «Agregar premio» copia la fila de la plantilla y la
// papelera quita una fila. Un premio ya guardado no se borra de la página: se oculta con el nombre vacío y el servidor lo
// elimina al guardar. Tope: data-max filas visibles (PrizeGames::MAX_PRIZES).
onPage('[data-prize-rows]', (root) => {
    const template = root.querySelector('template');
    const add = root.querySelector('[data-prize-add]');
    const visible = () => root.querySelectorAll('tbody > tr:not([hidden])');
    let next = Date.now();

    const sync = () => {
        add.hidden = false;
        add.disabled = visible().length >= Number(root.dataset.max);
        root.querySelectorAll('[data-prize-remove]').forEach((button) => { button.hidden = false; });
    };

    add.addEventListener('click', () => {
        if (add.disabled) return;
        template.insertAdjacentHTML('beforebegin', template.innerHTML.replaceAll('__i__', String(next++)).replaceAll('__n__', String(visible().length + 1)));
        sync();
        [...visible()].pop()?.querySelector('input:not([type=hidden])')?.focus();
    });
    root.addEventListener('click', (event) => {
        const row = event.target.closest('[data-prize-remove]')?.closest('tr');
        if (!row) return;
        if (row.querySelector('input[name$="[id]"]')) {
            row.querySelector('input[name$="[label]"]').value = '';
            row.hidden = true;
        } else {
            row.remove();
        }
        sync();
        add.focus();
    });
    sync();
});
