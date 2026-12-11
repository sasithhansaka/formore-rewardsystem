// Analítica web (superadmin): envío automático de los filtros y visor del mapa de calor.
// Sin JS las pantallas funcionan igual (botones "Aplicar"/"Ver"); el mapa necesita JS para dibujarse.
import { t } from './i18n';

document.addEventListener('change', (event) => {
    if (event.target.matches?.('[data-wa-autosubmit]')) event.target.form?.requestSubmit();
});

// Colores de poco (azul) a mucho (rojo), por nivel 0..255.
const palette = (() => {
    const c = document.createElement('canvas');
    c.width = 256;
    c.height = 1;
    const x = c.getContext('2d');
    const g = x.createLinearGradient(0, 0, 256, 0);
    [[0, '#0040ff'], [0.35, '#00d5ff'], [0.55, '#00e050'], [0.75, '#ffe600'], [1, '#ff1e00']].forEach(([at, color]) => g.addColorStop(at, color));
    x.fillStyle = g;
    x.fillRect(0, 0, 256, 1);
    return x.getImageData(0, 0, 256, 1).data;
})();
// El lienzo va a media resolución (el calor es difuso) y se colorea por franjas: una página de 15 000 px no
// necesita cientos de MB de memoria.
const RES = 0.5;
const RADIUS = 34 * RES;
const BAND = 512;

// Sombras que se suman y luego se pintan con la paleta, normalizadas al punto más caliente.
function heat(ctx, points, W, H) {
    ctx.clearRect(0, 0, W, H);
    if (!points.length) return;
    let minY = H;
    let maxY = 0;
    points.forEach(([px, py]) => {
        const g = ctx.createRadialGradient(px, py, 0, px, py, RADIUS);
        g.addColorStop(0, 'rgba(0,0,0,.45)');
        g.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = g;
        ctx.fillRect(px - RADIUS, py - RADIUS, RADIUS * 2, RADIUS * 2);
        minY = Math.min(minY, py - RADIUS);
        maxY = Math.max(maxY, py + RADIUS);
    });
    const y0 = Math.max(0, Math.floor(minY));
    const y1 = Math.min(H, Math.ceil(maxY));
    const bands = [];
    for (let y = y0; y < y1; y += BAND) bands.push([y, Math.min(BAND, y1 - y)]);
    let max = 1;
    bands.forEach(([y, h]) => {
        const d = ctx.getImageData(0, y, W, h).data;
        for (let i = 3; i < d.length; i += 4) if (d[i] > max) max = d[i];
    });
    bands.forEach(([y, h]) => {
        const img = ctx.getImageData(0, y, W, h);
        const d = img.data;
        for (let i = 0; i < d.length; i += 4) {
            if (!d[i + 3]) continue;
            const level = d[i + 3] / max;
            const j = Math.round(level * 255) * 4;
            d[i] = palette[j];
            d[i + 1] = palette[j + 1];
            d[i + 2] = palette[j + 2];
            d[i + 3] = Math.round(50 + level * 180);
        }
        ctx.putImageData(img, 0, y);
    });
}

// Dibuja el lienzo dentro de la página (mismo origen): se desplaza con ella al hacer scroll en el iframe.
function overlay(iframe, points) {
    let doc;
    let win;
    try {
        doc = iframe.contentDocument;
        win = iframe.contentWindow;
    } catch {
        return false;
    }
    if (!doc?.body) return false;

    // Página quieta: sin desplazamiento suave y sin navegar ni enviar formularios al tocarla.
    const style = doc.createElement('style');
    style.textContent = 'html{scroll-behavior:auto!important}';
    doc.head.appendChild(style);
    win.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); }, true);
    win.addEventListener('submit', (e) => e.preventDefault(), true);

    const canvas = doc.createElement('canvas');
    canvas.style.cssText = 'position:absolute;left:0;top:0;pointer-events:none;z-index:2147483646';
    doc.body.appendChild(canvas);

    const place = (p, W) => {
        if (p.s && p.ox !== null) {
            try {
                const el = doc.querySelector(p.s);
                const r = el?.getBoundingClientRect();
                if (r?.width && r.height) return [r.left + win.scrollX + p.ox / 1000 * r.width, r.top + win.scrollY + p.oy / 1000 * r.height];
            } catch { /* selector que ya no existe */ }
        }
        return [p.x / 1000 * W, p.y]; // respaldo: punto en la página
    };

    const paint = () => {
        const root = doc.documentElement;
        const W = root.scrollWidth;
        const H = Math.min(root.scrollHeight, 20000);
        // Se mide arriba del todo: lo fijo (la barra superior) queda en su lugar.
        const y = win.scrollY;
        win.scrollTo({ top: 0, behavior: 'instant' });
        const pts = points.map((p) => place(p, W).map((v) => v * RES));
        win.scrollTo({ top: y, behavior: 'instant' });
        canvas.width = Math.ceil(W * RES);
        canvas.height = Math.ceil(H * RES);
        canvas.style.width = `${W}px`;
        canvas.style.height = `${H}px`;
        heat(canvas.getContext('2d', { willReadFrequently: true }), pts, canvas.width, canvas.height);
    };
    paint();
    // Imágenes diferidas o fuentes que cambian el alto: volver a pintar.
    let wait;
    new win.ResizeObserver(() => { clearTimeout(wait); wait = setTimeout(paint, 250); }).observe(doc.body);
    return true;
}

function highlight(iframe, selector) {
    let el;
    try { el = iframe.contentDocument.querySelector(selector); } catch { return; }
    if (!el) return;
    el.scrollIntoView({ block: 'center' });
    el.style.outline = '3px solid #4f46e5';
    el.style.outlineOffset = '2px';
    setTimeout(() => { el.style.outline = ''; el.style.outlineOffset = ''; }, 2500);
}

function initHeatmap(frame) {
    const iframe = frame.querySelector('iframe');
    const points = JSON.parse(document.querySelector('[data-wa-points]')?.textContent || '[]');
    const width = Number(frame.dataset.width);
    const height = Number(frame.dataset.height);

    // La página se muestra a su ancho real y se reduce para caber (también al cambiar el ancho de la ventana).
    const scale = () => {
        const w = frame.clientWidth;
        if (!w) return;
        const s = Math.min(1, w / width);
        iframe.style.transformOrigin = '0 0';
        iframe.style.transform = `scale(${s})`;
        iframe.style.left = `${Math.max(0, (w - width * s) / 2)}px`;
        frame.style.height = `${Math.round(height * s)}px`;
    };
    scale();
    new ResizeObserver(scale).observe(frame);

    let ready = false;
    const start = () => {
        if (ready || !overlay(iframe, points)) return;
        ready = true;
        frame.querySelector('[data-wa-loading]')?.remove();
    };
    // Se dibuja con el documento listo, sin esperar todas las imágenes (load puede tardar).
    let tries = 0;
    const timer = setInterval(() => {
        let doc = null;
        try { doc = iframe.contentWindow.location.href !== 'about:blank' && iframe.contentDocument; } catch { /* aún no */ }
        if ((doc && doc.readyState !== 'loading') || ++tries > 150) {
            clearInterval(timer);
            start();
            const loading = frame.querySelector('[data-wa-loading]');
            if (!ready && loading) loading.textContent = t('The page could not be loaded to draw the map.');
        }
    }, 200);
    iframe.addEventListener('load', start);

    document.querySelectorAll('[data-wa-selector]').forEach((b) => b.addEventListener('click', () => highlight(iframe, b.dataset.waSelector)));
}

const heatmap = document.querySelector('[data-wa-heatmap]');
if (heatmap) initHeatmap(heatmap);
