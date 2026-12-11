// «Cómo funciona»: cada [data-demo] recorre sus pantallas (data-scenes = ms de cada una) mientras está a la vista.
// Sin JS o con movimiento reducido queda la pantalla del data-scene del HTML. Los [data-type] se escriben letra por
// letra al entrar a su pantalla (data-at), con data-delay ms de espera; el texto completo ya viene del servidor.

const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function typeIn(demo, scene) {
    demo.querySelectorAll('[data-type]').forEach((el) => {
        el.dataset.full ??= el.textContent;
        clearTimeout(el.typingWait);
        clearInterval(el.typing);
        const at = Number(el.dataset.at);
        if (scene !== at) {
            el.textContent = scene > at ? el.dataset.full : '';
            return;
        }
        el.textContent = '';
        el.typingWait = setTimeout(() => {
            let i = 0;
            el.typing = setInterval(() => {
                el.textContent = el.dataset.full.slice(0, ++i);
                if (i >= el.dataset.full.length) clearInterval(el.typing);
            }, 75);
        }, Number(el.dataset.delay || 0));
    });
}

if (!reduce) {
    document.querySelectorAll('[data-demo][data-scenes]').forEach((demo) => {
        const times = demo.dataset.scenes.split(',').map(Number);
        let scene = 0;
        let timer = null;

        const next = () => {
            scene = (scene % times.length) + 1;
            demo.dataset.scene = String(scene);
            typeIn(demo, scene);
            timer = setTimeout(next, times[scene - 1]);
        };

        // Empieza desde la primera pantalla cada vez que la tarjeta entra en pantalla; fuera de vista no corre.
        new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting && !timer) {
                scene = 0;
                next();
            } else if (!entry.isIntersecting && timer) {
                clearTimeout(timer);
                timer = null;
            }
        }, { threshold: 0.35 }).observe(demo);
    });
}
