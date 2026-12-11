// Superadmin › Idiomas › Traducir: trae los textos por AJAX (búsqueda, estado y páginas) y los muestra en una tabla.
// Cada traducción se guarda mientras se escribe o con su botón; el globo la traduce automáticamente y «Traducir todo»
// recorre los que faltan en lotes, con avance y tiempo estimado. La vista previa (opcional) se recarga al guardar.
import { t } from './i18n';
import { onPage } from './page';

const debounce = (fn, wait) => {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), wait);
    };
};

const PREVIEW_KEY = 'fidelia.translator.preview';

onPage('[data-translator]', (root) => {
    const $ = (selector) => root.querySelector(selector);
    const list = $('[data-tr-list]');
    const template = $('[data-tr-template]');
    const search = $('[data-tr-search]');
    const pageText = $('[data-tr-page]');
    const prev = $('[data-tr-prev]');
    const next = $('[data-tr-next]');
    const count = $('[data-tr-count]');
    const bar = $('[data-tr-bar]');
    const progress = $('[data-tr-progress]');
    const engine = $('[data-tr-engine]');
    const layout = $('[data-tr-layout]');
    const previewPanel = $('[data-tr-preview-panel]');
    const previewToggle = $('[data-tr-preview-toggle]');
    const preview = $('[data-tr-preview]');
    const previewPage = $('[data-tr-preview-page]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const state = { status: 'missing', q: '', page: 1, pages: 1 };
    let request = 0;
    let highlight = '';

    const post = async (url, body, method = 'POST') => {
        const response = await fetch(url, {
            method,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        return { ok: response.ok, status: response.status, data };
    };

    const stats = (data) => {
        if (data.translated === undefined) return;
        count.textContent = t(':done of :total texts translated', { done: data.translated.toLocaleString(), total: data.total.toLocaleString() });
        bar.style.width = `${data.percent}%`;
        progress.setAttribute('aria-valuenow', data.percent);
    };

    const setState = (row, text, tone = '') => {
        const box = row.querySelector('[data-tr-state]');
        box.textContent = text;
        box.className = `mt-1 text-xs font-medium ${{ ok: 'text-emerald-700', busy: 'text-slate-500', error: 'text-red-600' }[tone] || ''}`;
    };

    const showError = (row, message) => {
        const error = row.querySelector('[data-tr-error]');
        const input = row.querySelector('[data-tr-input]');
        error.textContent = message || '';
        error.hidden = !message;
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    };

    const grow = (input) => {
        input.style.height = 'auto';
        input.style.height = `${input.scrollHeight + 2}px`;
    };

    // ─── Vista previa: se muestra a pedido, se recarga tras guardar y resalta el texto nuevo si está en la página ───
    const reloadPreview = debounce(() => {
        if (previewPanel.hidden) return;
        try {
            preview.contentWindow.location.reload();
        } catch {
            preview.src = previewPage.value;
        }
    }, 700);

    const showPreview = (on) => {
        previewPanel.hidden = !on;
        layout.classList.toggle('xl:grid-cols-[minmax(0,1fr)_420px]', on);
        previewToggle.setAttribute('aria-pressed', String(on));
        previewToggle.classList.toggle('ring-2', on);
        if (on && !preview.getAttribute('src')) preview.src = preview.dataset.src;
        try { localStorage.setItem(PREVIEW_KEY, on ? '1' : '0'); } catch { /* sin almacenamiento: no se recuerda */ }
    };
    previewToggle.addEventListener('click', () => showPreview(previewPanel.hidden));
    previewPage.addEventListener('change', () => { preview.src = previewPage.value; });
    try { if (localStorage.getItem(PREVIEW_KEY) === '1') showPreview(true); } catch { /* idem */ }

    preview.addEventListener('load', () => {
        const text = highlight;
        highlight = '';
        let doc;
        try { doc = preview.contentDocument; } catch { return; }
        // Los marcadores (:name) se reemplazan en la página: se busca el trozo fijo más largo.
        const needle = text.split(/:[A-Za-z_]+|\||<[^>]+>/).map((s) => s.trim()).sort((a, b) => b.length - a.length)[0];
        if (!doc?.body || !needle || needle.length < 2) return;
        const walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            if (walker.currentNode.nodeValue.includes(needle)) {
                const element = walker.currentNode.parentElement;
                element.scrollIntoView({ block: 'center' });
                Object.assign(element.style, { outline: '3px solid #f59e0b', outlineOffset: '2px', borderRadius: '4px' });
                setTimeout(() => { element.style.outline = ''; }, 2500);
                return;
            }
        }
    });

    const saved = (row, input, value, data, message) => {
        input.value = value;
        input.dataset.saved = value;
        grow(input);
        showError(row, '');
        setState(row, message || data.message || t('Saved'), 'ok');
        stats(data);
        highlight = value.trim();
        reloadPreview();
    };

    // ─── Guardar una fila (al escribir, al salir del cuadro o con su botón) ───
    const save = async (row, input) => {
        if (input.value === input.dataset.saved) return;
        const value = input.value;
        setState(row, t('Saving…'), 'busy');
        try {
            const { ok, data } = await post(root.dataset.update, { key: row.dataset.key, value }, 'PUT');
            if (!ok) {
                showError(row, data.message || t('Could not save. Check your connection and try again.'));
                setState(row, t('Not saved'), 'error');
                return;
            }
            saved(row, input, value, data);
        } catch {
            showError(row, t('Could not save. Check your connection and try again.'));
            setState(row, t('Not saved'), 'error');
        }
    };

    // ─── Globo: traducción automática de una fila ───
    const auto = async (row, input, button) => {
        button.disabled = true;
        setState(row, t('Translating…'), 'busy');
        try {
            const { ok, data } = await post(root.dataset.auto, { key: row.dataset.key, engine: engine.value });
            if (!ok) {
                showError(row, data.message || t('Could not translate. Try again.'));
                setState(row, t('Not translated'), 'error');
                return;
            }
            saved(row, input, data.value, data);
        } catch {
            showError(row, t('Could not translate. Try again.'));
            setState(row, t('Not translated'), 'error');
        } finally {
            button.disabled = false;
        }
    };

    const render = (rows, offset) => {
        if (!rows.length) {
            const empty = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 5;
            cell.className = 'py-10 text-center text-sm text-slate-500';
            cell.textContent = state.status === 'missing' && !state.q ? t('Everything is translated.') : t('No texts match this search.');
            empty.append(cell);
            list.replaceChildren(empty);
            return;
        }
        list.replaceChildren(...rows.map((item, i) => {
            const row = template.content.firstElementChild.cloneNode(true);
            const input = row.querySelector('[data-tr-input]');
            const autoButton = row.querySelector('[data-tr-auto]');
            row.dataset.key = item.key;
            row.querySelector('[data-tr-num]').textContent = String(offset + i + 1);
            row.querySelector('[data-tr-source]').textContent = item.key;
            row.querySelector('[data-tr-es]').textContent = item.es;
            input.value = item.value;
            input.dataset.saved = item.value;
            input.setAttribute('aria-label', t('Translation for: :text', { text: item.key }));
            const later = debounce(() => save(row, input), 900);
            input.addEventListener('input', () => { grow(input); later(); });
            input.addEventListener('blur', () => save(row, input));
            row.querySelector('[data-tr-save]').addEventListener('click', () => save(row, input));
            autoButton.addEventListener('click', () => auto(row, input, autoButton));
            return row;
        }));
        list.querySelectorAll('[data-tr-input]').forEach(grow);
    };

    const load = async () => {
        const id = ++request;
        list.setAttribute('aria-busy', 'true');
        const params = new URLSearchParams({ status: state.status, q: state.q, page: state.page });
        try {
            const response = await fetch(`${root.dataset.strings}?${params}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await response.json();
            if (id !== request) return; // llegó otra búsqueda más nueva
            state.page = data.page;
            state.pages = data.pages;
            render(data.rows, (data.page - 1) * 30);
            stats(data);
            pageText.textContent = t('Page :current of :last · :count texts', { current: data.page, last: data.pages, count: data.matches.toLocaleString() });
            prev.disabled = data.page <= 1;
            next.disabled = data.page >= data.pages;
        } catch {
            pageText.textContent = t('Could not load the texts. Reload the page.');
        } finally {
            if (id === request) list.setAttribute('aria-busy', 'false');
        }
    };

    // ─── Traducir todo: lotes de 40 hasta terminar, con avance, tiempo estimado y opción de detener ───
    const dialog = $('[data-tr-all-dialog]');
    const allText = $('[data-tr-all-text]');
    const allBar = $('[data-tr-all-bar]');
    const allProgress = $('[data-tr-all-progress]');
    const allEta = $('[data-tr-all-eta]');
    const allError = $('[data-tr-all-error]');
    const stopButton = $('[data-tr-all-stop]');
    const closeButton = $('[data-tr-all-close]');
    let running = false;

    const finish = (message, error = '') => {
        running = false;
        allText.textContent = message;
        allEta.textContent = '';
        allError.textContent = error;
        allError.hidden = !error;
        stopButton.hidden = true;
        closeButton.hidden = false;
        load();
        reloadPreview();
    };

    const translateAll = async () => {
        running = true;
        const skip = [];
        const started = Date.now();
        let done = 0;
        allText.textContent = t('Translating…');
        allBar.style.width = '0%';
        allEta.textContent = '';
        allError.hidden = true;
        stopButton.hidden = false;
        closeButton.hidden = true;
        dialog.showModal();

        while (running) {
            let result;
            try {
                result = await post(root.dataset.autoAll, { engine: engine.value, skip });
            } catch {
                finish(t('Stopped: :count texts translated.', { count: done }), t('No connection to the server. Check your session and try again.'));
                return;
            }
            const { ok, data } = result;
            if (!ok) {
                finish(t('Stopped: :count texts translated.', { count: done }), data.message || t('Could not translate. Try again.'));
                return;
            }
            skip.push(...data.failed);
            done += data.translated_now;
            stats(data);
            const percent = Math.round((done + skip.length) * 100 / Math.max(1, done + skip.length + data.remaining));
            allBar.style.width = `${percent}%`;
            allProgress.setAttribute('aria-valuenow', percent);
            allText.textContent = t(':done translated · :left left', { done: done.toLocaleString(), left: data.remaining.toLocaleString() });
            const perText = (Date.now() - started) / Math.max(1, done + skip.length);
            const minutes = Math.ceil((perText * data.remaining) / 60000);
            allEta.textContent = data.remaining ? t('About :minutes min left', { minutes }) : '';
            if (data.done) {
                finish(skip.length
                    ? t('Done: :count texts translated. :failed could not be translated automatically; translate them by hand.', { count: done, failed: skip.length })
                    : t('Done: :count texts translated.', { count: done }));
                return;
            }
        }
        finish(t('Stopped: :count texts translated.', { count: done }));
    };

    $('[data-tr-all]').addEventListener('click', () => { if (!running) translateAll(); });
    stopButton.addEventListener('click', () => {
        running = false;
        allText.textContent = t('Stopping after this batch…');
    });
    closeButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', (event) => { if (running) event.preventDefault(); });

    // ─── Filtros, búsqueda y páginas ───
    const pressed = 'bg-white text-slate-900 shadow-sm';
    const buttons = root.querySelectorAll('[data-tr-status]');
    const paint = () => buttons.forEach((b) => {
        const on = b.dataset.trStatus === state.status;
        b.setAttribute('aria-pressed', String(on));
        b.className = `rounded-md px-3 py-1.5 font-medium ${on ? pressed : 'text-slate-600 hover:text-slate-900'}`;
    });
    buttons.forEach((b) => b.addEventListener('click', () => {
        state.status = b.dataset.trStatus;
        state.page = 1;
        paint();
        load();
    }));
    search.addEventListener('input', debounce(() => {
        state.q = search.value.trim();
        state.page = 1;
        load();
    }, 300));
    prev.addEventListener('click', () => { state.page -= 1; load(); list.closest('section').scrollIntoView({ block: 'start' }); });
    next.addEventListener('click', () => { state.page += 1; load(); list.closest('section').scrollIntoView({ block: 'start' }); });

    paint();
    load();
});
