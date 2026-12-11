// Panel sin recargas (mejora progresiva, al estilo de Turbo). Los enlaces y formularios del panel se piden con fetch y
// solo se cambia el contenido (menú, encabezado y pantalla): no se vuelven a cargar estilos ni scripts. Los enlaces con
// data-offcanvas abren el formulario de crear o editar en un panel lateral; los errores se muestran ahí mismo y, al
// guardar, el panel se cierra y la lista se actualiza. Si algo no encaja (otra página, otro idioma, una pantalla con su
// propio JavaScript, una descarga o un error), el navegador navega de la forma normal. Sin JavaScript todo sigue igual.
import { t } from './i18n';
import { runPage } from './page';

/** Pantallas que arrancan su propio JavaScript al cargar (cámara, diseñador, PayPal, terminal…): se cargan completas. */
const FULL_PAGE = [
    '[data-designer]', '[data-scanner]', '[data-paypal-checkout]', '[data-agency-demo]', '[data-api-docs]',
    '[data-terminal]', '[data-locations]', '[data-wa-heatmap]', 'script:not([type="application/json"]):not([type="application/ld+json"])',
].join(',');

const ajaxRoot = () => document.querySelector('[data-ajax-root]');
const drawer = () => document.getElementById('offcanvas');
const withoutHash = (url) => url.split('#')[0];
const assets = (doc) => [...doc.querySelectorAll('head script[src], head link[rel="stylesheet"]')]
    .map((el) => el.getAttribute('src') || el.getAttribute('href')).join('|');

const controllers = {};
const CARRIED_FLASH = 'ajax-nav:flash';
const drawerVisited = new Set(); // pantallas que ya se mostraron en el panel lateral abierto
let drawerUrl = null;
let busy = 0;

/**
 * Antes de cargar completa una pantalla que ya se pidió con fetch (p. ej. el diseñador tras crear un programa), se guarda
 * su aviso («Programa creado…»): esa primera petición ya lo consumió en el servidor y la carga nueva no lo traería.
 */
function leaveTo(url, doc) {
    const notice = doc?.querySelector('[data-flash]')?.innerHTML.trim();
    try {
        if (notice) sessionStorage.setItem(CARRIED_FLASH, notice);
    } catch {
        // sin almacenamiento (modo privado estricto): solo se pierde el aviso
    }
    location.assign(url);
}

/** La respuesta se puede pintar aquí mismo: mismo panel, idioma y estilos, y sin JavaScript propio de la pantalla. */
function fits(doc) {
    const next = doc?.querySelector('[data-ajax-root]');
    return Boolean(next) && !next.querySelector(FULL_PAGE)
        && doc.documentElement.lang === document.documentElement.lang && assets(doc) === assets(document);
}

/** Barra fina arriba mientras llega la respuesta. */
function progress(on) {
    busy += on ? 1 : -1;
    const bar = document.getElementById('ajax-progress');
    if (!bar || (on && busy !== 1) || (!on && busy !== 0)) return;
    if (on) {
        bar.style.transition = 'none';
        bar.style.transform = 'scaleX(0)';
        bar.style.opacity = '1';
        bar.getBoundingClientRect(); // aplica el estado inicial antes de animar
        bar.style.transition = 'transform 8s cubic-bezier(.1,.8,.2,1)';
        bar.style.transform = 'scaleX(.9)';
        document.documentElement.setAttribute('aria-busy', 'true');
    } else {
        bar.style.transition = 'transform .2s ease-out, opacity .3s ease .2s';
        bar.style.transform = 'scaleX(1)';
        bar.style.opacity = '0';
        document.documentElement.removeAttribute('aria-busy');
    }
}

/** Pide una página; si llega HTML (no una descarga) la devuelve ya leída. Cancela la petición anterior del mismo canal. */
async function request(url, options, channel) {
    controllers[channel]?.abort();
    const controller = (controllers[channel] = new AbortController());
    progress(true);
    try {
        const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html' }, signal: controller.signal, ...options });
        const isHtml = (res.headers.get('content-type') || '').includes('text/html') && !/attachment/i.test(res.headers.get('content-disposition') || '');
        return { res, doc: isHtml ? new DOMParser().parseFromString(await res.text(), 'text/html') : null };
    } finally {
        progress(false);
    }
}

/** Un formulario (POST) que respondió con un archivo: se descarga sin repetir la acción. */
async function download(res) {
    const name = /filename\*?=(?:UTF-8'')?"?([^";]+)/i.exec(res.headers.get('content-disposition') || '')?.[1];
    const link = Object.assign(document.createElement('a'), { href: URL.createObjectURL(await res.blob()), download: decodeURIComponent(name || 'download') });
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 2000);
}

/** Aviso de error arriba de la pantalla (o del panel lateral) cuando el servidor no respondió como se esperaba. */
function notify(message, inDrawer) {
    const box = inDrawer ? drawer()?.querySelector('[data-offcanvas-body]') : ajaxRoot()?.querySelector('[data-flash]');
    if (!box) return window.alert(message);
    const item = document.createElement('div');
    item.dataset.dismissible = '';
    item.setAttribute('role', 'alert');
    item.className = 'mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200';
    item.textContent = message;
    box.prepend(item);
    (inDrawer ? box : window).scrollTo({ top: 0, behavior: 'smooth' });
}

/** Deja el formulario listo para reenviarse (app.js lo bloquea al enviar para evitar el doble clic). */
function unlock(form) {
    delete form.dataset.submitted;
    form.querySelectorAll('button').forEach((b) => { b.disabled = false; b.classList.remove('opacity-60'); });
}

/** Cambia el panel por el de la respuesta, guarda la dirección en el historial y lleva la vista adonde corresponde. */
function swap(doc, url, push, scroll = 0) {
    const current = ajaxRoot();
    const next = document.adoptNode(doc.querySelector('[data-ajax-root]'));
    const menuScroll = current.querySelector('#sidebar nav')?.scrollTop ?? 0;
    if (push) {
        history.replaceState({ ajax: true, scroll: window.scrollY }, '', location.href);
        history.pushState({ ajax: true }, '', url);
    } else {
        history.replaceState({ ajax: true }, '', url);
    }
    current.replaceWith(next);
    document.title = doc.title;
    next.querySelector('#sidebar nav')?.scrollTo(0, menuScroll);
    runPage(next);

    const invalid = next.querySelector('[aria-invalid="true"]');
    const hash = new URL(url).hash;
    const anchor = hash && document.getElementById(decodeURIComponent(hash.slice(1)));
    if (invalid) {
        invalid.scrollIntoView({ block: 'center' });
        invalid.focus({ preventScroll: true });
    } else if (anchor) {
        anchor.scrollIntoView();
    } else {
        window.scrollTo(0, scroll);
        const heading = next.querySelector('#main h1');
        if (heading) {
            heading.tabIndex = -1; // los lectores de pantalla anuncian la pantalla nueva
            heading.focus({ preventScroll: true });
        }
    }
}

async function visit(url, push = true, scroll = 0) {
    try {
        const { res, doc } = await request(url, {}, 'page');
        if (!res.ok || !fits(doc)) return leaveTo(res.url || url, doc);
        const hash = new URL(url).hash;
        swap(doc, res.url + (hash && !res.url.includes('#') ? hash : ''), push && withoutHash(res.url) !== withoutHash(location.href), scroll);
    } catch (error) {
        if (error.name !== 'AbortError') location.assign(url);
    }
}

async function submit(form, submitter, method, action) {
    const inDrawer = Boolean(form.closest('#offcanvas'));
    const data = new FormData(form);
    if (submitter?.name) data.append(submitter.name, submitter.value);
    if (method === 'get') {
        action.search = new URLSearchParams([...data].filter(([, value]) => typeof value === 'string')).toString();
        return inDrawer ? openDrawer(action.href) : visit(action.href);
    }
    try {
        // El Referer es la pantalla del formulario: así «volver» tras un error de validación regresa a ella.
        const options = { method: 'POST', body: data, referrer: inDrawer ? drawerUrl : location.href };
        const { res, doc } = await request(action.href, options, inDrawer ? 'drawer' : 'page');
        if (res.status === 419) return location.reload(); // sesión vencida: la página pide entrar otra vez
        if (res.ok && !doc) {
            unlock(form);
            return download(res);
        }
        if (!fits(doc)) {
            if (res.ok) return leaveTo(res.url, doc); // p. ej. al salir de la cuenta o al pasar al diseñador
            unlock(form);
            return notify(t('Unexpected server response (HTTP :status).', { status: res.status }), inDrawer);
        }
        if (inDrawer) return afterDrawerSubmit(doc, res);
        swap(doc, res.url, withoutHash(res.url) !== withoutHash(location.href));
    } catch (error) {
        if (error.name === 'AbortError') return;
        unlock(form);
        notify(t('No connection to the server. Check your session and try again.'), inDrawer);
    }
}

// ——— Panel lateral (offcanvas) ———

async function openDrawer(url) {
    const dialog = drawer();
    if (!dialog) return visit(url);
    drawerUrl = url;
    const body = dialog.querySelector('[data-offcanvas-body]');
    body.replaceChildren(dialog.querySelector('[data-offcanvas-loading]').content.cloneNode(true));
    if (!dialog.open) dialog.showModal();
    dialog.querySelector('[data-offcanvas-title]').focus(); // y no el botón de cerrar (que se vería con su anillo)
    try {
        const { res, doc } = await request(url, {}, 'drawer');
        if (!res.ok || !fits(doc)) {
            dialog.close();
            return leaveTo(res.url || url, doc);
        }
        fillDrawer(doc, res.url);
    } catch (error) {
        if (error.name === 'AbortError') return;
        dialog.close();
        location.assign(url);
    }
}

/** Pone en el panel lateral la pantalla del formulario (sin su encabezado, que pasa a ser el título del panel). */
function fillDrawer(doc, url) {
    const dialog = drawer();
    const main = document.adoptNode(doc.querySelector('#main'));
    const header = main.querySelector('[data-page-header]');
    dialog.querySelector('[data-offcanvas-title]').textContent = header?.querySelector('h1')?.textContent.trim() || doc.title;
    // El título pasa a la barra del panel y «Volver» sobra; la descripción y los botones del encabezado se quedan.
    header?.querySelectorAll('h1, [data-page-back]').forEach((el) => el.remove());
    if (header && !header.textContent.trim() && !header.querySelector('a, button, form')) header.remove();
    const body = dialog.querySelector('[data-offcanvas-body]');
    body.replaceChildren(...main.childNodes);
    body.scrollTop = 0;
    drawerUrl = url;
    drawerVisited.add(withoutHash(url));
    runPage(body);
    // Foco: el primer error; o, si es un formulario de crear/editar, su primer campo visible; si es una ficha con
    // varias acciones (cliente), se queda en el título.
    const invalid = body.querySelector('[aria-invalid="true"]');
    const forms = body.querySelectorAll('form');
    const first = forms.length === 1 && [...forms[0].querySelectorAll('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea')]
        .find((el) => el.offsetParent !== null);
    if (invalid) {
        invalid.focus({ preventScroll: true });
        invalid.scrollIntoView({ block: 'center' });
    } else {
        (first || dialog.querySelector('[data-offcanvas-title]')).focus({ preventScroll: true });
    }
}

async function afterDrawerSubmit(doc, res) {
    const backToForm = withoutHash(res.url) === withoutHash(drawerUrl);
    const invalid = doc.querySelector('#main [aria-invalid="true"], #main .field-error');
    // Error de validación: se queda abierto con los errores marcados.
    if (invalid) return fillDrawer(doc, res.url);
    // Volvió a una pantalla que ya estaba en el panel (una nota en la ficha del cliente, o guardar la edición de una
    // campaña abierta desde su ficha): el panel sigue abierto con el aviso y la pantalla de abajo se actualiza.
    if (backToForm || drawerVisited.has(withoutHash(res.url))) {
        fillDrawer(doc, res.url);
        return visit(location.href, false, window.scrollY);
    }
    drawer().close();
    swap(doc, res.url, withoutHash(res.url) !== withoutHash(location.href));
}

// ——— Eventos (en window: corren después de los de app.js, que confirman y bloquean el doble envío) ———

if (ajaxRoot()) {
    try {
        const notice = sessionStorage.getItem(CARRIED_FLASH);
        sessionStorage.removeItem(CARRIED_FLASH);
        const box = document.querySelector('[data-flash]');
        if (notice && box && !box.children.length) box.innerHTML = notice; // HTML de nuestro propio servidor (ver leaveTo)
    } catch {
        // sin almacenamiento: no hay aviso que recuperar
    }
    history.scrollRestoration = 'manual';
    history.replaceState({ ajax: true }, '', location.href);

    window.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.getAttribute('href').startsWith('#') || (link.target && link.target !== '_self')
            || link.hasAttribute('download') || link.closest('[data-no-ajax]')) return;
        // Al salir de una pantalla con JavaScript propio (cámara encendida, diseño sin guardar…) se navega como siempre.
        if (!link.closest('#offcanvas') && ajaxRoot().querySelector(FULL_PAGE)) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || (url.hash && withoutHash(url.href) === withoutHash(location.href))) return;
        event.preventDefault();
        if ('offcanvas' in link.dataset && drawer()) {
            // data-offcanvas="wide": fichas y formularios de varias columnas (cliente, programa).
            if (!link.closest('#offcanvas')) drawer().dataset.size = link.dataset.offcanvas;
            drawer().querySelector('[data-offcanvas-title]').replaceChildren(link.dataset.offcanvasTitle || link.textContent.trim());
            return openDrawer(url.href);
        }
        if (link.closest('#offcanvas')) {
            drawer().close();
            if (withoutHash(url.href) === withoutHash(location.href)) return; // «Cancelar» o «Volver» a la lista que ya está abierta
        }
        visit(url.href);
    });

    window.addEventListener('submit', (event) => {
        const form = event.target;
        const submitter = event.submitter;
        const method = (submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();
        if (event.defaultPrevented || method === 'dialog' || form.closest('[data-no-ajax]') || (form.target && form.target !== '_self')) return;
        const action = new URL(submitter?.getAttribute('formaction') || form.getAttribute('action') || location.href, location.href);
        if (action.origin !== location.origin) return;
        // En pantallas con JavaScript propio (diseñador, cámara…) los formularios se envían como siempre.
        if (!form.closest('#offcanvas') && ajaxRoot().querySelector(FULL_PAGE)) return;
        event.preventDefault();
        submit(form, submitter, method, action);
    });

    window.addEventListener('popstate', (event) => {
        if (!event.state?.ajax) return;
        if (drawer()?.open) drawer().close();
        visit(location.href, false, event.state.scroll ?? 0);
    });

    drawer()?.addEventListener('close', () => {
        controllers.drawer?.abort();
        drawer().querySelector('[data-offcanvas-body]').replaceChildren();
        drawerUrl = null;
        drawerVisited.clear();
    });
}
