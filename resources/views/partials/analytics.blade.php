{{--
    Analítica propia del sitio público (sin cookies, sin almacenamiento local, sin terceros). Va antes de </body>.
    Solo se imprime con la medición encendida y en las páginas del sitio (App\WebAnalytics\Visit::ROUTES).
    Manda beacons text/plain a analytics/*; no mide con «No rastrear» o Global Privacy Control, ni dentro de un iframe
    (el visor del mapa de calor). Nunca lee lo que se escribe en un campo.
    window.siteEvento('cta', 'texto') registra un clic propio; WhatsApp, teléfono, correo y enlaces externos se detectan solos.
--}}
@if (\App\WebAnalytics\Visit::tracksCurrentPage())
<script>
(function () {
    'use strict';
    var API = @json(url('analytics')), n = navigator;
    var medir = n.doNotTrack !== '1' && window.doNotTrack !== '1' && n.globalPrivacyControl !== true
        && !!n.sendBeacon && !!window.crypto && !!window.CSS && window.top === window.self;
    function beacon(ruta, datos) {
        if (medir) { try { n.sendBeacon(API + '/' + ruta, new Blob([JSON.stringify(datos)], { type: 'text/plain' })); } catch (e) { /* nunca romper el sitio */ } }
    }
    window.siteEvento = function (name, label) { beacon('event', { name: name, label: label || '', path: location.pathname }); };
    if (!medir) { return; }

    var uid = Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(8)), function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    var q = new URLSearchParams(location.search);
    beacon('track', {
        uid: uid, path: location.pathname, title: document.title, referrer: document.referrer, lang: n.language,
        utm_source: q.get('utm_source'), utm_medium: q.get('utm_medium'), utm_campaign: q.get('utm_campaign')
    });

    var inicio = performance.now(), leido = 0, enviada = false, clics = [];
    function medirScroll() {
        var alto = document.documentElement.scrollHeight - innerHeight;
        leido = Math.max(leido, alto > 0 ? Math.min(100, Math.round(scrollY / alto * 100)) : 100);
    }
    // El primer envío cierra la visita (el servidor ignora los siguientes); después solo sale si hay clics nuevos.
    function cerrar() {
        if (enviada && !clics.length) { return; }
        enviada = true;
        medirScroll();
        beacon('track/end', { uid: uid, seconds: Math.round((performance.now() - inicio) / 1000), scroll: leido, clicks: clics.splice(0) });
    }
    medirScroll();
    addEventListener('scroll', medirScroll, { passive: true });
    addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { cerrar(); } });
    addEventListener('pagehide', cerrar);

    // Mapa de calor: elemento + punto dentro de él (milésimas) y punto en la página como respaldo.
    function selector(el) {
        var partes = [];
        while (el && el.nodeType === 1 && el !== document.body && el !== document.documentElement) {
            if (el.id) { partes.unshift(el.tagName.toLowerCase() + '#' + CSS.escape(el.id)); break; }
            var i = 1, h = el;
            while ((h = h.previousElementSibling)) { if (h.tagName === el.tagName) { i++; } }
            partes.unshift(el.tagName.toLowerCase() + ':nth-of-type(' + i + ')');
            el = el.parentElement;
        }
        if (!partes.length || partes[0].indexOf('#') === -1) { partes.unshift('body'); }
        var s = partes.join('>');
        return s.length <= 255 ? s : null;
    }
    function punto(e) {
        var el = e.target.closest('a,button,input,select,textarea,label,summary,[role=button]') || e.target;
        while (el instanceof SVGElement && el.parentElement) { el = el.parentElement; }
        var r = el.getBoundingClientRect();
        // Nunca lo que escribió el visitante: solo el texto de botones y enlaces (o la etiqueta de un campo), y nada dentro
        // del creador de tarjetas (#crear), que muestra en pantalla el nombre del negocio y la ubicación escritos.
        var campo = /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName);
        var privado = el.closest('#crear,[data-wa-no-text]');
        var control = el.matches('a,button,summary,label,[role=button]');
        var etiqueta = el.labels && el.labels.length ? el.labels[0].innerText : '';
        var texto = privado ? '' : ((control ? el.innerText : '') || etiqueta || el.getAttribute('aria-label') || (campo ? el.getAttribute('placeholder') : '') || el.getAttribute('title') || '');
        return {
            s: selector(el), t: texto.replace(/\s+/g, ' ').trim().slice(0, 80),
            ox: r.width ? Math.round((e.clientX - r.left) / r.width * 1000) : null,
            oy: r.height ? Math.round((e.clientY - r.top) / r.height * 1000) : null,
            x: Math.round(e.pageX / document.documentElement.scrollWidth * 1000), y: Math.round(e.pageY)
        };
    }

    var ultimo = -1000;
    document.addEventListener('click', function (e) {
        // detail 0 = clic con teclado o desde JS (sin posición real); < 50 ms = el que una <label> reenvía a su campo.
        if (e.detail > 0 && clics.length < 50 && e.target instanceof Element && e.timeStamp - ultimo > 50) {
            ultimo = e.timeStamp;
            try { clics.push(punto(e)); } catch (err) { /* nunca romper el sitio */ }
        }
        var a = e.target instanceof Element && e.target.closest('a[href]');
        if (!a) { return; }
        var href = a.getAttribute('href');
        var tipo = /wa\.me|whatsapp\.com/.test(href) ? 'whatsapp'
            : href.indexOf('tel:') === 0 ? 'phone'
            : href.indexOf('mailto:') === 0 ? 'email'
            : a.host && a.host !== location.host ? 'outbound' : null;
        if (tipo) { window.siteEvento(tipo, /^(tel|mailto):/.test(href) ? href.replace(/^(tel|mailto):/, '').split('?')[0] : a.host + a.pathname); }
    }, true);
})();
</script>
@endif
