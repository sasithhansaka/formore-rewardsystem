// Creador de tarjetas del sitio público (#crear): asistente por pasos con vista previa en vivo (Apple, Android,
// aviso y reverso), borrador en localStorage y alta de la cuenta (POST /crear/verificar y POST /crear).
// Los textos del usuario siempre se insertan con textContent; solo se usa innerHTML con SVG generado aquí.
import { STAMP_ICONS, stampIconSvg } from './stamp-icons';
import { t } from './i18n';

const STORAGE_KEY = 'creator_draft_v1';
const MAX_STORED_IMAGE = 300000; // caracteres del dataURL que guardamos en el borrador (≈ 220 KB)
const IMAGE_RULES = {
    logo: { maxKb: 1024, minW: 160, minH: 50, maxW: 2000, maxH: 2000, name: t('The logo') },
    icon: { maxKb: 1024, minW: 87, minH: 87, maxW: 2000, maxH: 2000, square: true, name: t('The icon') },
    strip: { maxKb: 2048, minW: 750, minH: 246, maxW: 3000, maxH: 1500, ratio: [2.2, 3.8], name: t('The strip') },
};
const WEEKDAYS = [[1, t('Mo'), t('Monday')], [2, t('Tu'), t('Tuesday')], [3, t('We'), t('Wednesday')], [4, t('Th'), t('Thursday')], [5, t('Fr'), t('Friday')], [6, t('Sa'), t('Saturday')], [7, t('Su'), t('Sunday')]];
const ICON_NAMES = {
    star: t('Star'), check: t('Checkmark'), coffee: t('Coffee'), heart: t('Heart'), scissors: t('Scissors'), paw: t('Paw print'), leaf: t('Leaf'),
    pizza: t('Pizza'), burger: t('Burger'), dumbbell: t('Dumbbell'), gift: t('Gift'), smile: t('Smile'), crown: t('Crown'), flower: t('Flower'),
    car: t('Car'), tooth: t('Tooth'), bag: t('Bag'), drop: t('Drop'), diamond: t('Diamond'), bolt: t('Lightning bolt'),
};
const LINK_SUGGESTIONS = ['Instagram', 'WhatsApp', t('Website'), 'Facebook', 'TikTok'];
// Paso al que pertenece cada clave de error (primer segmento de la ruta).
const KEY_STEP = {
    type: 'tipo', barcode_format: 'codigo', business_name: 'negocio', card_name: 'negocio', logo: 'imagenes', icon: 'imagenes',
    strip: 'imagenes', stamp_icon_active: 'sellos', stamp_icon_inactive: 'sellos', colors: 'colores', member: 'miembro',
    field_1: 'campos', field_2: 'campos', earn_mode: 'programa', reward_name: 'programa', reward_kind: 'programa', config: 'programa',
    expire_on: 'duracion', happy_hours: 'horas', country: 'mascara', currency: 'mascara', location: 'ubicacion',
    form_fields: 'formulario', welcome_bonus: 'regalos', birthday_bonus: 'regalos', daily_limit: 'limites',
    description: 'textos', how_to_earn: 'textos', reward_text: 'textos', messages: 'mensajes', milestones: 'canje',
    links: 'enlaces', referral_enabled: 'referidos', terms_enabled: 'terminos', terms: 'terminos', terms_url: 'terminos',
    plan_id: 'plan', cycle: 'plan', account: 'datos', password: 'datos', password_confirmation: 'datos',
};
// Pestaña de la vista previa que conviene mostrar en ciertos pasos.
const STEP_TAB = { mensajes: 'notice', textos: 'back', canje: 'back', enlaces: 'back', terminos: 'back' };
// Campos del programa que dependen de otra elección.
const FIELD_WHEN = {
    stamps_per_purchase: (d) => d.earn_mode !== 'amount',
    amount_per_stamp: (d) => d.earn_mode === 'amount',
    discount_percent: (d) => d.config.discount_type === 'percent',
    discount_amount: (d) => d.config.discount_type === 'fixed',
};
const HEX = /^#[0-9A-Fa-f]{6}$/;
const TIME = /^([01]\d|2[0-3]):[0-5]\d$/;
const EXPIRED = t('Your session expired. Reload the page: your card is still saved in this browser.');
const TOO_MANY = t('Too many attempts in a row. Wait a minute and try again.');
// Fechas en el idioma de la página (<html lang>).
const LOCALE = document.documentElement.lang || 'es';

/* ─── Utilidades ─── */
const clone = (v) => JSON.parse(JSON.stringify(v));
const get = (obj, path) => path.split('.').reduce((o, k) => (o == null ? undefined : o[k]), obj);
function set(obj, path, value) {
    const keys = path.split('.');
    let o = obj;
    keys.slice(0, -1).forEach((k, i) => {
        if (o[k] == null || typeof o[k] !== 'object') o[k] = /^\d+$/.test(keys[i + 1]) ? [] : {};
        o = o[k];
    });
    o[keys[keys.length - 1]] = value;
}
const len = (v) => String(v ?? '').trim().length;
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const initials = (name) => (name || '').trim().split(/\s+/).slice(0, 2).map((w) => w[0] || '').join('').toUpperCase() || '•';
/** Solo dataURL PNG/JPG en base64 (sin comillas ni paréntesis): seguro dentro de url("…"). */
const safeImage = (url) => (typeof url === 'string' && /^data:image\/(png|jpeg);base64,[A-Za-z0-9+/=]+$/.test(url) ? url : null);
const isHttps = (v) => {
    try {
        return new URL(v).protocol === 'https:';
    } catch {
        return false;
    }
};

/** Crea un elemento. Los hijos de texto van como nodos de texto; `html` solo para SVG generado aquí. */
function h(tag, attrs = {}, ...children) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
        if (v == null || v === false) continue;
        if (k === 'class') el.className = v;
        else if (k === 'style') Object.assign(el.style, v);
        else if (k === 'html') el.innerHTML = v;
        else el.setAttribute(k, v === true ? '' : v);
    }
    for (const c of children.flat(3)) if (c != null && c !== false) el.append(c instanceof Node ? c : String(c));
    return el;
}

function readAsDataURL(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

function loadImage(url) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = url;
    });
}

function dataUrlToBlob(url) {
    if (!safeImage(url)) return null;
    const [meta, b64] = url.split(',');
    const bin = atob(b64);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return new Blob([bytes], { type: meta.slice(5, meta.indexOf(';')) });
}

/** Código PDF417 ilustrativo: barras pseudoaleatorias deterministas con patrones de inicio y fin. */
let pdfSvg = null;
function pdf417() {
    if (pdfSvg) return pdfSvg;
    let seed = 11;
    const rnd = () => (seed = (seed * 9301 + 49297) % 233280) / 233280;
    let bars = '<rect x="0" y="0" width="6" height="48"/><rect x="8" y="0" width="2" height="48"/><rect x="128" y="0" width="2" height="48"/><rect x="132" y="0" width="6" height="48"/>';
    for (let row = 0; row < 6; row++) {
        for (let x = 14; x < 124;) {
            const w = 1 + Math.floor(rnd() * 3);
            if (rnd() > 0.45) bars += `<rect x="${x}" y="${row * 8}" width="${w}" height="8"/>`;
            x += w;
        }
    }
    pdfSvg = `<svg class="cr-pdf" viewBox="0 0 138 48" preserveAspectRatio="none" fill="#111827" aria-hidden="true">${bars}</svg>`;
    return pdfSvg;
}

/* ─── Creador ─── */
function init(root) {
    const catalog = JSON.parse(root.querySelector('[data-creator-catalog]').textContent);
    const form = root.querySelector('[data-creator-form]');
    const token = form.querySelector('input[name="_token"]')?.value || document.querySelector('meta[name="csrf-token"]')?.content || '';
    const summary = form.querySelector('[data-errors]');
    const backBtn = form.querySelector('[data-back]');
    const nextBtn = form.querySelector('[data-next]');
    const nav = form.querySelector('[data-nav]');
    const qrTemplate = root.querySelector('template[data-qr]');
    const icons = catalog.icons.filter((k) => STAMP_ICONS[k]);
    const memFiles = {}; // archivos elegidos en esta visita
    const memUrls = {}; // su dataURL (las imágenes grandes no caben en el borrador)
    const earning = (d) => catalog.earning.includes(d.type);
    const rewarding = (d) => catalog.rewards.includes(d.type);

    const TYPE = t('Type');
    const DESIGN = t('Design');
    const SETTINGS = t('Card settings');
    const INFO = t('Information');
    const ACCOUNT = t('Your account');
    const STEPS = [
        { id: 'tipo', group: TYPE },
        { id: 'codigo', group: TYPE },
        { id: 'negocio', group: DESIGN },
        { id: 'imagenes', group: DESIGN },
        { id: 'sellos', group: DESIGN, when: (d) => d.type === 'stamps' },
        { id: 'colores', group: DESIGN },
        { id: 'miembro', group: DESIGN, when: (d) => d.type === 'membership' },
        { id: 'campos', group: DESIGN },
        { id: 'programa', group: SETTINGS },
        { id: 'duracion', group: SETTINGS, when: earning },
        { id: 'horas', group: SETTINGS, when: earning },
        { id: 'mascara', group: SETTINGS },
        { id: 'ubicacion', group: SETTINGS },
        { id: 'formulario', group: SETTINGS },
        { id: 'regalos', group: SETTINGS, when: rewarding },
        { id: 'limites', group: SETTINGS },
        { id: 'textos', group: INFO },
        { id: 'mensajes', group: INFO, when: earning },
        { id: 'canje', group: INFO, when: (d) => d.type === 'stamps' },
        { id: 'enlaces', group: INFO },
        { id: 'referidos', group: INFO, when: earning },
        { id: 'terminos', group: INFO },
        { id: 'plan', group: ACCOUNT },
        { id: 'datos', group: ACCOUNT },
        { id: 'listo', group: ACCOUNT },
    ];

    let draft;
    let touched;
    let step;
    let errors = {};
    let renderedType = null;
    let previewQueued = false;
    let finished = false;

    /* ─── Borrador ─── */
    function applySamples(d, type, keep) {
        for (const [path, value] of Object.entries(catalog.types[type].sample)) {
            if (!keep.has(path)) set(d, path, clone(value));
        }
        if (!keep.has('expire_on')) d.expire_on = Number(d.config?.expiration_days) > 0;
    }

    function fresh() {
        const d = clone(catalog.defaults);
        applySamples(d, d.type, new Set());
        return d;
    }

    function load() {
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
            if (saved?.v === 1 && saved.draft && catalog.types[saved.draft.type]) {
                draft = Object.assign(fresh(), saved.draft);
                touched = new Set(saved.touched || []);
                step = STEPS.some((s) => s.id === saved.step) && saved.step !== 'listo' ? saved.step : 'tipo';
                if (!catalog.planIds.includes(Number(draft.plan_id))) draft.plan_id = catalog.defaults.plan_id;
                return step !== 'tipo' || touched.size > 0;
            }
        } catch {
            // Almacenamiento bloqueado o borrador dañado: empezamos de cero.
        }
        draft = fresh();
        touched = new Set();
        step = 'tipo';
        return false;
    }

    let saveTimer;
    function save() {
        if (finished) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(() => {
            const write = (d) => localStorage.setItem(STORAGE_KEY, JSON.stringify({ v: 1, step, draft: d, touched: [...touched], at: Date.now() }));
            try {
                write(draft);
            } catch {
                try {
                    write({ ...draft, images: { logo: null, icon: null, strip: null } }); // cuota llena: sin imágenes
                } catch {
                    // Sin almacenamiento disponible (modo privado): el creador sigue funcionando sin borrador.
                }
            }
        }, 250);
    }

    function forget() {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch {
            // nada que limpiar
        }
    }

    /* ─── Pasos y navegación ─── */
    const visible = () => STEPS.filter((s) => !s.when || s.when(draft));

    function go(id, focus = true) {
        const list = visible();
        if (!list.some((s) => s.id === id)) id = list[0].id;
        step = id;
        const index = list.findIndex((s) => s.id === id);
        const pct = Math.round((index / (list.length - 1)) * 100);
        form.querySelectorAll('[data-step]').forEach((fs) => { fs.hidden = fs.dataset.step !== id; });
        root.querySelector('[data-progress-group]').textContent = list[index].group;
        root.querySelector('[data-progress-pct]').textContent = `${pct} %`;
        root.querySelector('[data-progress-bar]').style.width = `${pct}%`;
        root.querySelector('[data-progress]').setAttribute('aria-valuenow', String(pct));
        backBtn.disabled = index === 0;
        nav.hidden = id === 'listo';
        root.querySelector('[data-saved-note]').hidden = id === 'listo';
        nextBtn.textContent = id === 'datos' ? t('Create my account') : t('Next');
        if (STEP_TAB[id]) selectTab(STEP_TAB[id]);
        else if (['notice', 'back'].includes(currentTab())) selectTab('apple');
        renderLists();
        fill();
        paint();
        save();
        if (focus) {
            form.querySelector(`[data-step="${id}"] legend`)?.focus({ preventScroll: true });
            const top = form.getBoundingClientRect().top;
            if (top < 0 || top > window.innerHeight * 0.6) form.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'start' });
        }
    }

    function move(delta) {
        const list = visible();
        const i = list.findIndex((s) => s.id === step);
        const target = list[Math.min(list.length - 1, Math.max(0, i + delta))];
        if (target) go(target.id);
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (form.getAttribute('aria-busy') === 'true') return;
        const found = validate(step);
        errors = Object.fromEntries(Object.entries(errors).filter(([k]) => !belongsHere(k)));
        if (Object.keys(found).length) {
            Object.assign(errors, found);
            paint();
            focusFirstError();
            return;
        }
        paint();
        if (step === 'datos') createAccount();
        else move(1);
    });
    backBtn.addEventListener('click', () => move(-1));

    /* ─── Enlace de campos con el borrador ─── */
    function onInput(event) {
        const el = event.target;
        if (el.matches('[data-password], [data-password-confirm]')) {
            clearError('password');
            clearError('password_confirmation');
            return;
        }
        if (el.dataset.day) return event.type === 'change' ? toggleDay(el) : undefined;
        if (el.dataset.file) return event.type === 'change' && el.files[0] ? pickImage(el.dataset.file, el.files[0], el) : undefined;
        const path = el.dataset.k;
        if (!path) return;
        const choice = el.type === 'checkbox' || el.type === 'radio' || el.tagName === 'SELECT';
        if (event.type === 'input' && choice) return; // estos se procesan en «change»
        if (el.type === 'radio' && !el.checked) return;
        let value = el.type === 'checkbox' ? el.checked : el.value;
        if ('num' in el.dataset) value = value === '' ? '' : Number(value);
        if (el.type === 'color' || 'hex' in el.dataset) value = String(value).toUpperCase();
        if (get(draft, path) === value) return;
        const previous = get(draft, path);
        touched.add(path);
        set(draft, path, value);
        clearError(path);
        afterChange(path, previous);
        update();
    }
    form.addEventListener('input', onInput);
    form.addEventListener('change', onInput);

    /** Efectos de algunos cambios sobre otros datos (solo en lo que el usuario no ha tocado). */
    function afterChange(path, previous) {
        if (path === 'type') {
            applySamples(draft, draft.type, touched);
            renderConfigFields();
        } else if (path === 'country') {
            if (!touched.has('currency')) draft.currency = catalog.countries[draft.country]?.currency || draft.currency;
            if (!touched.has('account.phone_country')) draft.account.phone_country = draft.country;
        } else if (path === 'expire_on') {
            if (draft.expire_on && !(Number(draft.config.expiration_days) > 0)) draft.config.expiration_days = 180;
        } else if (/^form_fields\.\d+\.type$/.test(path)) {
            fixFormField(Number(path.split('.')[1]), previous);
        }
    }

    function fill() {
        form.querySelectorAll('[data-k]').forEach((el) => {
            const v = get(draft, el.dataset.k);
            if (el.type === 'radio') el.checked = String(v) === el.value;
            else if (el.type === 'checkbox') el.checked = !!v;
            else if (el === document.activeElement) return; // no mover el cursor mientras escribe
            else if (el.type === 'color') { if (HEX.test(v || '')) el.value = v.toLowerCase(); }
            else el.value = v ?? '';
        });
        root.querySelectorAll('[data-only], [data-show-if]').forEach((el) => {
            const only = !el.dataset.only || el.dataset.only.split(',').includes(draft.type);
            const cond = el.dataset.showIf;
            const show = !cond || (cond.startsWith('!') ? !get(draft, cond.slice(1)) : !!get(draft, cond));
            el.hidden = !(only && show);
        });
        root.querySelectorAll('[data-text]').forEach((el) => { el.textContent = get(draft, el.dataset.text) ?? ''; });
        root.querySelectorAll('[data-unit]').forEach((el) => { el.textContent = catalog.types[draft.type].unit; });
        root.querySelectorAll('[data-cycle-price]').forEach((el) => { el.hidden = el.dataset.cyclePrice !== draft.cycle; });
        const target = Number(draft.config?.stamps_target) || 0;
        form.querySelectorAll('.cr-num input').forEach((el) => el.parentElement.classList.toggle('is-on', !el.disabled && Number(el.value) <= target));
        form.querySelectorAll('[data-config-fields] [data-field-key]').forEach((el) => {
            const when = FIELD_WHEN[el.dataset.fieldKey];
            el.hidden = !!when && !when(draft);
        });
        // En membresía, el dato 1 muestra el nombre del miembro.
        const locked = draft.type === 'membership' && !!draft.member?.show;
        form.querySelectorAll('[data-k^="field_1."]').forEach((el) => { el.disabled = locked; });
        for (const kind of Object.keys(IMAGE_RULES)) {
            const box = form.querySelector(`[data-image="${kind}"]`);
            const url = image(kind);
            box.querySelector('[data-thumb]').style.backgroundImage = url ? `url("${url}")` : '';
            box.querySelector('[data-remove-image]').hidden = !url;
            box.querySelector('[data-image-note]').hidden = !(memUrls[kind] && !draft.images[kind]);
        }
        const { lat, lng } = draft.location || {};
        form.querySelector('[data-geo-clear]').hidden = lat == null;
        if (lat != null) form.querySelector('[data-geo-status]').textContent = t('Location saved: :lat, :lng', { lat: Number(lat).toFixed(5), lng: Number(lng).toFixed(5) });
    }

    function update() {
        fill();
        schedulePreview();
        save();
    }

    /* ─── Partes que dibuja el JS: campos del programa, íconos y listas ─── */
    let uid = 0;
    const labeled = (text, input, extra = {}) => {
        input.id = `cr-dyn-${++uid}`;
        return h('div', { class: 'cr-field', ...extra }, h('label', { for: input.id, class: 'field-label' }, text), input);
    };

    function renderConfigFields() {
        if (renderedType === draft.type) return;
        renderedType = draft.type;
        const box = form.querySelector('[data-config-fields]');
        box.replaceChildren(...Object.entries(catalog.types[draft.type].fields).map(([key, f]) => {
            const path = `config.${key}`;
            if (f.type === 'bool') {
                return h('label', { class: 'cr-switch cr-field sm:col-span-2', 'data-field-key': key }, h('span', {}, f.label), h('input', { type: 'checkbox', role: 'switch', 'data-k': path }));
            }
            let input;
            if (f.type === 'select') {
                input = h('select', { class: 'field-input', 'data-k': path }, Object.entries(f.options).map(([v, l]) => h('option', { value: v }, l)));
            } else if (f.type === 'text') {
                input = h('input', { type: 'text', class: 'field-input', 'data-k': path, maxlength: f.max || 150 });
            } else {
                const max = f.max ?? (f.type === 'percent' ? 100 : f.type === 'money' ? 10000000 : 1000000);
                input = h('input', { type: 'number', class: 'field-input', 'data-k': path, 'data-num': '', min: f.min ?? 0, max, step: f.type === 'int' ? 1 : 'any', inputmode: f.type === 'int' ? 'numeric' : 'decimal' });
            }
            const label = f.type === 'money' ? t(':label (in your currency)', { label: f.label }) : f.type === 'percent' ? `${f.label} (%)` : f.label;
            const field = labeled(label, input, { 'data-field-key': key });
            if (f.help) field.append(h('p', { class: 'field-help' }, f.help));
            return field;
        }));
    }

    function renderIconGalleries() {
        form.querySelectorAll('[data-icon-gallery]').forEach((gallery) => {
            const path = gallery.dataset.iconGallery;
            gallery.replaceChildren(...icons.map((key) => h('label', { class: 'cr-icon', title: ICON_NAMES[key] || key },
                h('input', { type: 'radio', name: `cr_${path}`, value: key, 'data-k': path, class: 'sr-only', 'aria-label': ICON_NAMES[key] || key }),
                h('span', { html: stampIconSvg(key, '#0F172A', 22) }))));
        });
    }

    const removeButton = (list, index, label) => h('button', { type: 'button', class: 'cr-remove', 'data-remove': list, 'data-index': index, 'aria-label': label }, '✕');

    const LIST_ROWS = {
        happy_hours: (slot, i) => {
            const base = `happy_hours.${i}`;
            return h('div', { class: 'cr-row' },
                h('div', { class: 'flex items-center justify-between gap-2' }, h('p', { class: 'text-sm font-medium text-slate-900' }, t('Time slot :n', { n: i + 1 })), removeButton('happy_hours', i, t('Remove time slot :n', { n: i + 1 }))),
                h('fieldset', { class: 'cr-field', 'data-error-for': `${base}.days` },
                    h('legend', { class: 'sr-only' }, t('Days for time slot :n', { n: i + 1 })),
                    h('div', { class: 'flex flex-wrap gap-1.5' }, WEEKDAYS.map(([n, short, long]) => h('label', { class: 'cr-day', title: long },
                        h('input', { type: 'checkbox', class: 'sr-only', 'data-day': n, 'data-index': i, checked: (slot.days || []).includes(n) }),
                        h('span', { 'aria-hidden': 'true' }, short), h('span', { class: 'sr-only' }, long))))),
                h('div', { class: 'grid grid-cols-2 gap-2 sm:grid-cols-3' },
                    labeled(t('From'), h('input', { type: 'time', class: 'field-input', 'data-k': `${base}.from` })),
                    labeled(t('Until'), h('input', { type: 'time', class: 'field-input', 'data-k': `${base}.to` })),
                    labeled(t('Multiply by'), h('select', { class: 'field-input', 'data-k': `${base}.multiplier`, 'data-num': '' },
                        [1.5, 2, 3, 4, 5, 10].map((m) => h('option', { value: String(m) }, `×${m}`))))));
        },
        form_fields: (f, i) => {
            const base = `form_fields.${i}`;
            return h('div', { class: 'cr-row' },
                h('div', { class: 'grid items-end gap-2 sm:grid-cols-[11rem_minmax(0,1fr)_auto]' },
                    labeled(t('Type'), h('select', { class: 'field-input', 'data-k': `${base}.type` }, Object.entries(catalog.formTypes).map(([v, l]) => h('option', { value: v }, l)))),
                    labeled(t('Label'), h('input', { type: 'text', class: 'field-input', 'data-k': `${base}.label`, maxlength: 40 })),
                    removeButton('form_fields', i, t('Remove the field :name', { name: f.label || i + 1 }))),
                h('div', { class: 'flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-700' },
                    h('label', { class: 'flex items-center gap-2' }, h('input', { type: 'checkbox', class: 'size-4 rounded border-slate-300', 'data-k': `${base}.required` }), t('Required')),
                    catalog.identityFormTypes.includes(f.type) ? h('span', { class: 'rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600' }, t('Identifies the customer')) : null));
        },
        links: (link, i) => {
            const base = `links.${i}`;
            return h('div', { class: 'cr-row' },
                h('div', { class: 'grid items-end gap-2 sm:grid-cols-[10rem_minmax(0,1fr)_auto]' },
                    labeled(t('Text'), h('input', { type: 'text', class: 'field-input', 'data-k': `${base}.label`, maxlength: 30 })),
                    labeled(t('Web address'), h('input', { type: 'url', inputmode: 'url', class: 'field-input', 'data-k': `${base}.url`, maxlength: 255, placeholder: 'https://' })),
                    removeButton('links', i, t('Remove the link :name', { name: link.label || i + 1 }))));
        },
    };

    function renderLists() {
        for (const [name, row] of Object.entries(LIST_ROWS)) {
            const box = form.querySelector(`[data-list="${name}"]`);
            if (!box.closest('[data-step]').hidden) box.replaceChildren(...(draft[name] || []).map(row));
        }
    }

    const LIST_LIMITS = { happy_hours: 5, form_fields: 12, links: 5 };
    function addRow(name) {
        const list = (draft[name] ||= []);
        if (list.length >= LIST_LIMITS[name]) return;
        if (name === 'happy_hours') list.push({ days: [2, 3], from: '15:00', to: '17:00', multiplier: 2 });
        if (name === 'links') list.push({ label: LINK_SUGGESTIONS[list.length] || t('Link'), url: '' });
        if (name === 'form_fields') list.push({ key: customKey(), type: 'text', label: t('New field'), required: false, unique: false });
        touched.add(name);
        clearError(name);
        renderLists();
        update();
        form.querySelector(`[data-list="${name}"]`).lastElementChild?.querySelector('input, select')?.focus();
    }

    function removeRow(name, index) {
        draft[name].splice(index, 1);
        touched.add(name);
        errors = Object.fromEntries(Object.entries(errors).filter(([k]) => !k.startsWith(`${name}.`)));
        renderLists();
        update();
        paint();
    }

    function customKey() {
        let n = 1;
        while (draft.form_fields.some((f) => f.key === `campo_${n}`)) n++;
        return `campo_${n}`;
    }

    /** Al cambiar el tipo de un campo: clave estándar = tipo, teléfono/correo siempre identifican, etiqueta sugerida. */
    function fixFormField(i, previousType) {
        const f = draft.form_fields[i];
        const standard = catalog.standardFormTypes;
        if (standard.includes(f.type)) f.key = f.type;
        else if (standard.includes(f.key) || !f.key) f.key = customKey();
        f.unique = catalog.identityFormTypes.includes(f.type);
        if (!len(f.label) || f.label === catalog.formTypes[previousType]) f.label = catalog.formTypes[f.type];
        renderLists();
    }

    function toggleDay(el) {
        const i = Number(el.dataset.index);
        const n = Number(el.dataset.day);
        const slot = draft.happy_hours[i];
        slot.days = el.checked ? [...new Set([...(slot.days || []), n])].sort() : (slot.days || []).filter((d) => d !== n);
        touched.add('happy_hours');
        clearError(`happy_hours.${i}.days`);
        update();
    }

    /* ─── Imágenes ─── */
    const image = (kind) => safeImage(memUrls[kind] || draft.images?.[kind]);

    async function pickImage(kind, file, input) {
        const rule = IMAGE_RULES[kind];
        clearError(kind);
        const fail = (message) => {
            input.value = '';
            errors[kind] = message;
            paint();
        };
        if (!['image/png', 'image/jpeg'].includes(file.type)) return fail(t('Use a PNG or JPG image.'));
        if (file.size > rule.maxKb * 1024) return fail(t(':name is larger than :size.', { name: rule.name, size: rule.maxKb >= 1024 ? `${rule.maxKb / 1024} MB` : `${rule.maxKb} KB` }));
        let url;
        let img;
        try {
            url = await readAsDataURL(file);
            img = await loadImage(url);
        } catch {
            return fail(t('We couldn’t read that image. Try another one.'));
        }
        const w = img.naturalWidth;
        const hgt = img.naturalHeight;
        if (w < rule.minW || hgt < rule.minH) return fail(t(':name must be at least :width×:height px.', { name: rule.name, width: rule.minW, height: rule.minH }));
        if (w > rule.maxW || hgt > rule.maxH) return fail(t(':name must be at most :width×:height px.', { name: rule.name, width: rule.maxW, height: rule.maxH }));
        if (rule.square && w !== hgt) return fail(t('The icon must be square.'));
        if (rule.ratio && (w / hgt < rule.ratio[0] || w / hgt > rule.ratio[1])) return fail(t('The strip must be horizontal, with a ratio close to 3:1 (e.g. 1125×369 px).'));
        memFiles[kind] = file;
        memUrls[kind] = url;
        draft.images[kind] = url.length <= MAX_STORED_IMAGE ? url : null;
        touched.add(`images.${kind}`);
        update();
    }

    function removeImage(kind) {
        delete memFiles[kind];
        delete memUrls[kind];
        draft.images[kind] = null;
        form.querySelector(`[data-file="${kind}"]`).value = '';
        clearError(kind);
        update();
    }

    /* ─── Ubicación ─── */
    function geolocate() {
        const status = form.querySelector('[data-geo-status]');
        if (!navigator.geolocation) {
            status.textContent = t('Your browser can’t get your location. Type the address instead.');
            return;
        }
        status.textContent = t('Finding your location…');
        navigator.geolocation.getCurrentPosition((pos) => {
            draft.location.lat = Math.round(pos.coords.latitude * 1e6) / 1e6;
            draft.location.lng = Math.round(pos.coords.longitude * 1e6) / 1e6;
            touched.add('location.lat');
            clearError('location.address');
            update();
        }, () => {
            status.textContent = t('We couldn’t get your location (permission denied or unavailable). Type the address instead.');
        }, { enableHighAccuracy: true, timeout: 10000 });
    }

    /* ─── Clics ─── */
    root.addEventListener('click', (event) => {
        const el = event.target.closest('[data-add], [data-remove], [data-reset], [data-tab], [data-geolocate], [data-geo-clear], [data-remove-image]');
        if (!el) return;
        if (el.dataset.add) addRow(el.dataset.add);
        else if (el.dataset.remove) removeRow(el.dataset.remove, Number(el.dataset.index));
        else if ('reset' in el.dataset) reset();
        else if (el.dataset.tab) selectTab(el.dataset.tab);
        else if ('geolocate' in el.dataset) geolocate();
        else if ('geoClear' in el.dataset) {
            draft.location.lat = null;
            draft.location.lng = null;
            form.querySelector('[data-geo-status]').textContent = '';
            update();
        } else if (el.dataset.removeImage) removeImage(el.dataset.removeImage);
    });

    function reset() {
        forget();
        draft = fresh();
        touched = new Set();
        errors = {};
        for (const k of Object.keys(memFiles)) delete memFiles[k];
        for (const k of Object.keys(memUrls)) delete memUrls[k];
        form.querySelectorAll('[data-file]').forEach((el) => { el.value = ''; });
        renderedType = null;
        renderConfigFields();
        root.querySelector('[data-resume]').hidden = true;
        go('tipo');
        schedulePreview();
    }

    /* ─── Errores (en línea y resumen con aria-live) ─── */
    function stepOf(key) {
        if (key === 'config.stamps_target') return 'sellos';
        if (key === 'config.expiration_days') return 'duracion';
        return KEY_STEP[key.split('.')[0]] || 'tipo';
    }

    const current = () => form.querySelector(`[data-step="${step}"]`);
    const findInput = (key) => current().querySelector(`[data-k="${CSS.escape(key)}"]`);
    const belongsHere = (key) => stepOf(key) === step || !!findInput(key);

    function clearError(path) {
        const before = Object.keys(errors).length;
        errors = Object.fromEntries(Object.entries(errors).filter(([k]) => k !== path && !k.startsWith(`${path}.`)));
        if (Object.keys(errors).length !== before) paint();
    }

    function paint() {
        form.querySelectorAll('.cr-error').forEach((el) => el.remove());
        form.querySelectorAll('[data-flagged]').forEach((el) => {
            el.removeAttribute('aria-invalid');
            el.removeAttribute('aria-describedby');
            el.removeAttribute('data-flagged');
        });
        const here = Object.entries(errors).filter(([k]) => belongsHere(k));
        const loose = [];
        for (const [key, message] of here) {
            const anchor = current().querySelector(`[data-error-for="${CSS.escape(key)}"]`) || findInput(key)?.closest('.cr-field') || findInput(key)?.parentElement;
            if (!anchor) {
                loose.push(message);
                continue;
            }
            const input = findInput(key) || (anchor.matches('.cr-field') ? anchor.querySelector('input:not([type="hidden"]), textarea') : null);
            const id = `cr-err-${key.replace(/[^a-z0-9]/gi, '-')}`;
            anchor.append(h('p', { class: 'field-error cr-error', id }, message));
            if (input && input.type !== 'radio') {
                input.setAttribute('aria-invalid', 'true');
                input.setAttribute('aria-describedby', id);
                input.setAttribute('data-flagged', '');
            }
        }
        const count = here.length;
        summary.textContent = count ? `${count === 1 ? t('Please check the highlighted field.') : t('Please check the :count highlighted fields.', { count })}${loose.length ? ` ${loose.join(' ')}` : ''}` : '';
        summary.hidden = !count;
    }

    function focusFirstError() {
        const first = current().querySelector('[aria-invalid="true"]') || current().querySelector('.cr-error')?.closest('.cr-field, [data-error-for]')?.querySelector('input:not([disabled]), select, textarea');
        (first || summary).focus?.();
    }

    function flash(message) {
        summary.textContent = message;
        summary.hidden = false;
    }

    /* ─── Validación por paso (el servidor vuelve a validar todo) ─── */
    function configErrors(d) {
        const e = {};
        for (const [key, f] of Object.entries(catalog.types[d.type].fields)) {
            if (FIELD_WHEN[key] && !FIELD_WHEN[key](d)) continue;
            const v = d.config[key];
            const path = `config.${key}`;
            if (f.type === 'bool') continue;
            if (f.type === 'select') {
                if (!(v in f.options)) e[path] = t('Choose an option.');
                continue;
            }
            if (f.type === 'text') {
                if (f.required && !len(v)) e[path] = t('This detail is required.');
                else if (len(v) > (f.max || 150)) e[path] = t('Maximum :max characters.', { max: f.max || 150 });
                continue;
            }
            const n = Number(v);
            const min = f.min ?? 0;
            const max = f.max ?? (f.type === 'percent' ? 100 : f.type === 'money' ? 10000000 : 1000000);
            if (v === '' || v == null || Number.isNaN(n)) e[path] = t('Enter a number.');
            else if (f.type === 'int' && !Number.isInteger(n)) e[path] = t('Use a whole number.');
            else if (n < min || n > max) e[path] = t('Use a value between :min and :max.', { min, max });
        }
        if (d.type === 'stamps' && d.earn_mode === 'amount' && !(Number(d.config.amount_per_stamp) > 0)) e['config.amount_per_stamp'] = t('Set how much must be spent to earn a stamp.');
        if (rewarding(d) && !len(d.reward_name)) e.reward_name = t('Enter the reward name.');
        else if (len(d.reward_name) > 60) e.reward_name = t('Maximum :max characters.', { max: 60 });
        return e;
    }

    function formFieldErrors(list) {
        const e = {};
        list.forEach((f, i) => {
            if (!len(f.label)) e[`form_fields.${i}.label`] = t('Enter the label.');
            else if (len(f.label) > 40) e[`form_fields.${i}.label`] = t('Maximum :max characters.', { max: 40 });
        });
        const counts = {};
        list.forEach((f) => { counts[f.type] = (counts[f.type] || 0) + 1; });
        const repeated = catalog.standardFormTypes.find((t) => counts[t] > 1);
        if (!list.length) e.form_fields = t('Add at least one field.');
        else if (repeated) e.form_fields = t('There can only be one “:field” field.', { field: catalog.formTypes[repeated] });
        else if (!counts.first_name) e.form_fields = t('The form must ask for the name.');
        else if (!list.some((f) => catalog.identityFormTypes.includes(f.type) && f.required)) e.form_fields = t('Make phone or email required to identify each customer.');
        return e;
    }

    const between = (v, min, max) => v !== '' && v != null && Number.isInteger(Number(v)) && Number(v) >= min && Number(v) <= max;

    const VALIDATORS = {
        tipo: (d) => (catalog.types[d.type] ? {} : { type: t('Choose a card type.') }),
        codigo: (d) => (['qr', 'pdf417'].includes(d.barcode_format) ? {} : { barcode_format: t('Choose a code type.') }),
        negocio: (d) => ({
            ...(len(d.business_name) < 2 || len(d.business_name) > 80 ? { business_name: t('Enter your business name (2 to 80 characters).') } : {}),
            ...(len(d.card_name) > 60 ? { card_name: t('Maximum :max characters.', { max: 60 }) } : {}),
        }),
        sellos: (d) => ({
            ...(between(d.config.stamps_target, 2, 30) ? {} : { 'config.stamps_target': t('Choose between 2 and 30 stamps.') }),
            ...(STAMP_ICONS[d.stamp_icon_active] ? {} : { stamp_icon_active: t('Choose an icon.') }),
            ...(STAMP_ICONS[d.stamp_icon_inactive] ? {} : { stamp_icon_inactive: t('Choose an icon.') }),
        }),
        colores: (d) => Object.fromEntries(Object.entries(d.colors).filter(([, v]) => !HEX.test(v || '')).map(([k]) => [`colors.${k}`, t('Use the #RRGGBB format.')])),
        miembro: (d) => (len(d.member?.label) > 20 ? { 'member.label': t('Maximum :max characters.', { max: 20 }) } : {}),
        campos: (d) => Object.fromEntries(['field_1', 'field_2'].filter((k) => len(d[k]?.label) > 20).map((k) => [`${k}.label`, t('Maximum :max characters.', { max: 20 })])),
        programa: configErrors,
        duracion: (d) => (d.expire_on && !between(d.config.expiration_days, 1, 3650) ? { 'config.expiration_days': t('Use between 1 and 3650 days.') } : {}),
        horas: (d) => {
            const e = {};
            (d.happy_hours || []).forEach((s, i) => {
                if (!(s.days || []).length) e[`happy_hours.${i}.days`] = t('Choose at least one day.');
                if (!TIME.test(s.from || '')) e[`happy_hours.${i}.from`] = t('Invalid time.');
                if (!TIME.test(s.to || '')) e[`happy_hours.${i}.to`] = t('Invalid time.');
                else if (s.from === s.to) e[`happy_hours.${i}.to`] = t('It must be different from the start time.');
                if (!(Number(s.multiplier) >= 1 && Number(s.multiplier) <= 10)) e[`happy_hours.${i}.multiplier`] = t('Between 1 and 10.');
            });
            return e;
        },
        ubicacion: (d) => {
            const l = d.location || {};
            if (len(l.address) > 200) return { 'location.address': t('Maximum :max characters.', { max: 200 }) };
            return l.enabled && !len(l.address) && l.lat == null ? { 'location.address': t('Enter the address or use your location.') } : {};
        },
        formulario: (d) => formFieldErrors(d.form_fields || []),
        regalos: (d) => ({
            ...(between(d.welcome_bonus, 0, 1000) ? {} : { welcome_bonus: t('Use a number between :min and :max.', { min: 0, max: 1000 }) }),
            ...(between(d.birthday_bonus, 0, 1000) ? {} : { birthday_bonus: t('Use a number between :min and :max.', { min: 0, max: 1000 }) }),
        }),
        limites: (d) => (between(d.daily_limit, 0, 100) ? {} : { daily_limit: t('Use a number between :min and :max.', { min: 0, max: 100 }) }),
        textos: (d) => Object.fromEntries([['description', 500], ['how_to_earn', 300], ['reward_text', 300]].filter(([k, max]) => len(d[k]) > max).map(([k, max]) => [k, t('Maximum :max characters.', { max })])),
        mensajes: (d) => Object.fromEntries(['earned', 'reward'].filter((k) => len(d.messages?.[k]) > 200).map((k) => [`messages.${k}`, t('Maximum :max characters.', { max: 200 })])),
        canje: (d) => {
            const raw = String(d.milestones || '').trim();
            if (!raw) return {};
            const target = Number(d.config.stamps_target);
            const nums = raw.split(',').map((n) => n.trim());
            const ok = nums.length <= 5 && nums.every((n) => /^\d{1,2}$/.test(n) && Number(n) >= 1 && Number(n) <= target);
            return ok ? {} : { milestones: t('Enter up to 5 numbers between 1 and :max, separated by commas.', { max: target }) };
        },
        enlaces: (d) => {
            const e = {};
            (d.links || []).forEach((l, i) => {
                if (!len(l.label) || len(l.label) > 30) e[`links.${i}.label`] = t('Enter text of up to 30 characters.');
                if (!isHttps(l.url) || len(l.url) > 255) e[`links.${i}.url`] = t('Use a full address that starts with https://');
            });
            return e;
        },
        terminos: (d) => ({
            ...(d.terms_enabled && !len(d.terms) ? { terms: t('Enter the terms or turn off “Show terms”.') } : {}),
            ...(len(d.terms) > 3000 ? { terms: t('Maximum :max characters.', { max: 3000 }) } : {}),
            ...(d.terms_enabled && len(d.terms_url) && !isHttps(d.terms_url) ? { terms_url: t('Use an address that starts with https://') } : {}),
        }),
        plan: (d) => ({
            ...(catalog.planIds.includes(Number(d.plan_id)) ? {} : { plan_id: t('Choose a plan.') }),
            ...(['month', 'quarter', 'year'].includes(d.cycle) ? {} : { cycle: t('Choose how often to pay.') }),
        }),
        datos: (d) => {
            const e = {};
            const a = d.account || {};
            const pw = form.querySelector('[data-password]').value;
            const pw2 = form.querySelector('[data-password-confirm]').value;
            const country = catalog.countries[a.phone_country];
            const digits = String(a.phone || '').replace(/\D/g, '');
            if (len(a.name) < 2) e['account.name'] = t('Enter your name.');
            if (len(d.business_name) < 2) e.business_name = t('Enter your business name.');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(a.email || '').trim())) e['account.email'] = t('Enter a valid email.');
            if (!country || !(digits.length === country.digits || (digits.startsWith(country.dial) && digits.length === country.dial.length + country.digits))) {
                e['account.phone'] = t('The phone number doesn’t match the selected country’s format.');
            }
            if (pw.length < 10 || !/[A-Za-z]/.test(pw) || !/\d/.test(pw)) e.password = t('Use at least 10 characters, with letters and numbers.');
            else if (pw !== pw2) e.password_confirmation = t('The passwords don’t match.');
            if (!a.accept_terms) e['account.accept_terms'] = t('You must accept the terms and the privacy policy.');
            return e;
        },
    };
    const validate = (id) => (VALIDATORS[id] ? VALIDATORS[id](draft) : {});

    /* ─── Alta de la cuenta ─── */
    function payload() {
        const p = clone(draft);
        delete p.images;
        if (!p.expire_on) p.config.expiration_days = 0;
        delete p.expire_on;
        return p;
    }

    const sameOrigin = (url) => {
        try {
            return new URL(url, window.location.href).origin === window.location.origin ? url : null;
        } catch {
            return null;
        }
    };

    function busy(on) {
        form.setAttribute('aria-busy', on ? 'true' : 'false');
        nextBtn.disabled = on;
        backBtn.disabled = on || visible()[0].id === step;
        nextBtn.textContent = on ? t('Creating your account…') : step === 'datos' ? t('Create my account') : t('Next');
    }

    /** Errores del servidor: van al primer paso que tenga alguno. */
    function serverErrors(map) {
        errors = Object.fromEntries(Object.entries(map || {}).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]));
        const order = visible().map((s) => s.id);
        const first = Object.keys(errors).map(stepOf).sort((a, b) => order.indexOf(a) - order.indexOf(b))[0];
        if (first && first !== step && !Object.keys(errors).some((k) => belongsHere(k))) go(first);
        else paint();
        focusFirstError();
    }

    async function createAccount() {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' };
        busy(true);
        try {
            const check = await fetch(root.dataset.checkUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { ...headers, 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: draft.account.email, phone: draft.account.phone, country: draft.account.phone_country }),
            });
            if (check.status === 419) return flash(EXPIRED);
            if (check.status === 429) return flash(TOO_MANY);
            const checked = await check.json();
            if (check.status === 422) return serverErrors(Object.fromEntries(Object.entries(checked.errors || {}).map(([k, v]) => [k === 'country' ? 'account.phone' : `account.${k}`, v])));
            if (!check.ok) throw new Error('check');
            if (!checked.email_available || !checked.phone_valid) return serverErrors(checked.errors);

            const body = new FormData();
            body.append('draft', JSON.stringify(payload()));
            body.append('password', form.querySelector('[data-password]').value);
            body.append('password_confirmation', form.querySelector('[data-password-confirm]').value);
            for (const kind of Object.keys(IMAGE_RULES)) {
                const blob = memFiles[kind] || dataUrlToBlob(draft.images[kind]);
                if (blob) body.append(kind, blob, `${kind}.${blob.type === 'image/png' ? 'png' : 'jpg'}`);
            }
            const res = await fetch(root.dataset.storeUrl, { method: 'POST', credentials: 'same-origin', headers, body });
            if (res.status === 419) return flash(EXPIRED);
            if (res.status === 429) return flash(TOO_MANY);
            if (res.status === 422) return serverErrors((await res.json()).errors);
            if (!res.ok) throw new Error('store');
            const done = await res.json();

            finished = true;
            clearTimeout(saveTimer);
            forget();
            form.querySelectorAll('[data-password], [data-password-confirm]').forEach((el) => { el.value = ''; });
            form.querySelectorAll('[data-done]').forEach((a) => {
                const url = sameOrigin(done[a.dataset.done]);
                if (url) a.href = url;
            });
            root.querySelector('[data-resume]').hidden = true;
            go('listo');
        } catch {
            flash(t('We couldn’t create your account. Check your connection and try again; your card is still saved.'));
        } finally {
            if (!finished) busy(false);
        }
    }

    /* ─── Vista previa ─── */
    const views = Object.fromEntries([...root.querySelectorAll('[data-view]')].map((el) => [el.dataset.view, el]));
    const tabs = [...root.querySelectorAll('[data-tab]')];
    const currentTab = () => tabs.find((t) => t.getAttribute('aria-selected') === 'true')?.dataset.tab || 'apple';

    function selectTab(name, focus = false) {
        tabs.forEach((t) => {
            const on = t.dataset.tab === name;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            if (on && focus) t.focus();
        });
        root.querySelectorAll('[data-pane]').forEach((p) => { p.hidden = p.dataset.pane !== name; });
    }

    root.querySelector('[data-tablist]').addEventListener('keydown', (event) => {
        const keys = { ArrowRight: 1, ArrowLeft: -1, Home: -99, End: 99 };
        if (!(event.key in keys)) return;
        event.preventDefault();
        const i = tabs.findIndex((t) => t.dataset.tab === currentTab());
        const n = Math.min(tabs.length - 1, Math.max(0, keys[event.key] === 99 ? tabs.length - 1 : keys[event.key] === -99 ? 0 : (i + keys[event.key] + tabs.length) % tabs.length));
        selectTab(tabs[n].dataset.tab, true);
    });

    function schedulePreview() {
        if (previewQueued) return;
        previewQueued = true;
        requestAnimationFrame(() => {
            previewQueued = false;
            renderPreview();
        });
    }

    // Igual que money() en PHP: Number::currency(..., locale: 'es_HN') → «L 85.00».
    function money(n) {
        try {
            return new Intl.NumberFormat('es-HN', { style: 'currency', currency: draft.currency }).format(n);
        } catch {
            return `${draft.currency} ${n}`;
        }
    }

    /**
     * Valores de ejemplo con el mismo formato que el pase real: primary/secondary como walletFields() de cada tipo
     * (una tarjeta nueva del negocio de ejemplo) y cada fuente de Dato como PassContent::sourceValue().
     */
    function sample(d) {
        const cfg = d.config || {};
        const target = Math.max(2, Math.min(30, Number(cfg.stamps_target) || 10));
        const active = Math.min(3, target - 1);
        const pct = `${Number(cfg.base_percent) || 0} %`;
        const uses = Number(cfg.default_uses) || 4;
        const left = Math.max(0, (Number(cfg.package_size) || 10) - 2);
        const units = (n, one, many) => (n === 1 ? one : many).replace(':n', n);
        const expires = new Intl.DateTimeFormat(LOCALE, { day: '2-digit', month: '2-digit', year: 'numeric' }).format(Date.now() + (Number(cfg.valid_days) || 30) * 864e5);
        const tier = t('Bronze');
        const name = 'Ana M.';
        // Puntos: 180 con el catálogo inicial (100, 250, 500): un premio disponible y faltan 70 para el siguiente.
        const byType = {
            stamps: { primary: [t('Stamps'), `${active} / ${target}`], secondary: [[t('Rewards'), '0'], [t('Until your reward'), String(target - active)]], balance: units(active, t(':n stamp'), t(':n stamps')), rewards: '0' },
            points: { primary: [t('Points'), '180'], secondary: [[t('Next reward'), t('Product of your choice')], [t('To go'), '70 pts']], balance: '180 pts', rewards: '1' },
            cashback: { primary: [t('Balance'), money(85)], secondary: [[t('Cash back rate'), `${Number(cfg.percent) || 0} %`]], balance: money(85), rewards: '0' },
            discount: { primary: [t('Discount'), pct], secondary: [[t('Tier'), tier]], balance: '0', rewards: '0' },
            coupon: { primary: [t('Offer'), cfg.offer_title || t('Special offer')], secondary: [[t('Expires'), expires], [t('Status'), t('Available')]], balance: t('1 use'), rewards: '0' },
            gift_card: { primary: [t('Balance'), money(500)], secondary: [[t('Name'), name]], balance: money(500), rewards: '0' },
            membership: { primary: [t('Member'), name], secondary: [[t('Tier'), tier], [cfg.uses_label || t('Uses'), String(uses)]], balance: units(uses, t(':n use'), t(':n uses')), rewards: '0' },
            visits: { primary: [t('Visits left'), String(left)], secondary: [[t('Service'), cfg.service_label || t('Sessions')]], balance: units(left, t(':n visit'), t(':n visits')), rewards: '0' },
        }[d.type];
        // «Progreso»: en sellos «actual / meta»; en los demás, el valor principal (PassContent::sourceValue).
        const progress = d.type === 'stamps' ? `${active} / ${target}` : byType.primary[1];
        return { ...byType, progress, target, active, tier, name, phone: '+504 ••••-5678', email: 'an•••@correo.com', birthday: '12/03' };
    }

    /** Dato 1/Dato 2 como PassContent::fields(): «Según el tipo» toma el campo secundario del tipo en esa posición. */
    function fieldView(field, s, slot) {
        if (!field || field.source === 'none') return null;
        const [auto, value] = field.source === 'default' ? (s.secondary[slot] || []) : [catalog.sources[field.source], s[field.source] ?? '—'];
        if (value == null) return null;
        return { source: field.source, label: len(field.label) ? field.label.trim().slice(0, 20) : auto, value };
    }

    function faceFields(d, s) {
        const first = d.type === 'membership' && d.member?.show ? { source: 'name', label: d.member.label || t('Member') } : d.field_1;
        return [fieldView(first, s, 0), fieldView(d.field_2, s, 1)].filter(Boolean);
    }

    /** Como PassContent::fields(): nombre o progreso iguales al principal no se repiten, solo le cambian la etiqueta (salvo en sellos). */
    const primaryDup = (d, s) => (d.type === 'stamps' ? null : faceFields(d, s).find((f) => ["name", "progress"].includes(f.source) && String(f.value) === String(s.primary[1])) || null);

    function fieldsRow(d, s, skip = null) {
        const items = faceFields(d, s).filter((f) => !skip || f.source !== skip.source || f.value !== skip.value);
        return h('div', { class: 'cr-fields' }, items.map((f) => h('div', {},
            h('div', { class: 'cr-flabel', style: { color: d.colors.label_color } }, f.label),
            h('div', { class: 'cr-fvalue' }, f.value))));
    }

    function stampsGrid(d, s) {
        const c = d.colors;
        const rows = s.target <= 5 ? 1 : s.target <= 12 ? 2 : 3;
        const grid = h('div', { class: 'cr-stamps', style: { gridTemplateColumns: `repeat(${Math.ceil(s.target / rows)}, minmax(0, 1fr))` } });
        for (let i = 0; i < s.target; i++) {
            const on = i < s.active;
            grid.append(h('span', {
                class: 'cr-stamp',
                style: { backgroundColor: c.stamp_bg_color, borderColor: c.stamp_border_color },
                html: stampIconSvg(on ? d.stamp_icon_active : d.stamp_icon_inactive, on ? c.stamp_active_color : c.stamp_inactive_color, 24),
            }));
        }
        return grid;
    }

    function code(d) {
        const graphic = d.barcode_format === 'pdf417' ? h('span', { html: pdf417() }) : qrTemplate.content.firstElementChild.cloneNode(true);
        return h('div', { class: 'cr-code-wrap' }, h('div', { class: 'cr-code' }, graphic, h('div', { class: 'mt-1' }, '•••• 4821')));
    }

    const background = (url) => (url ? { backgroundImage: `url("${url}")` } : { backgroundImage: '' });

    function applePass(d, s) {
        const c = d.colors;
        const logo = image('logo');
        const strip = image('strip');
        const dup = primaryDup(d, s);
        return h('div', { class: 'cr-pass', style: { backgroundColor: c.background_color, color: c.foreground_color } },
            h('div', { class: 'cr-pass__head' },
                logo ? h('img', { src: logo, alt: '', class: 'cr-pass__logo' }) : h('span', { class: 'cr-initials' }, initials(d.business_name)),
                h('span', { class: 'cr-pass__name' }, d.business_name || t('Your business'))),
            h('div', { class: 'cr-pass__strip', style: { backgroundColor: d.type === 'stamps' ? c.stamp_area_color : 'rgba(0,0,0,0.14)', ...background(strip) } },
                d.type === 'stamps' ? stampsGrid(d, s) : h('div', {},
                    h('div', { class: 'cr-primary-label', style: { color: c.label_color } }, dup ? dup.label : s.primary[0]),
                    h('div', { class: 'cr-primary' }, s.primary[1]))),
            fieldsRow(d, s, dup),
            code(d));
    }

    function androidCard(d, s) {
        const c = d.colors;
        const icon = image('icon') || image('logo');
        const strip = image('strip');
        let band = null;
        if (d.type === 'stamps') band = h('div', { class: 'cr-gcard__strip', style: { backgroundColor: c.stamp_area_color, ...background(strip) } }, stampsGrid(d, s));
        else if (strip) band = h('div', { class: 'cr-gcard__hero', style: background(strip) });
        return h('div', { class: 'cr-gcard', style: { backgroundColor: c.background_color, color: c.foreground_color } },
            h('div', { class: 'cr-gcard__top' },
                h('span', { class: 'cr-gcard__logo', style: background(icon) }, icon ? '' : initials(d.business_name)),
                h('span', { class: 'truncate' }, d.business_name || t('Your business'))),
            h('div', { class: 'cr-gcard__title' }, len(d.card_name) ? d.card_name : catalog.types[d.type].name),
            fieldsRow(d, s),
            code(d),
            band,
            h('div', { class: 'cr-gcard__details' }, t('Details')));
    }

    function noticeText(d, s) {
        if (!earning(d)) return catalog.types[d.type].notice || t('Your customers will see their card notifications here.');
        if (!len(d.messages?.earned)) return t('No notification will be sent when they earn (you left it blank).');
        const faltan = d.type === 'stamps' ? String(s.target - s.active) : d.type === 'points' ? '70' : '';
        return d.messages.earned.replace(/{(faltan|missing)}/g, faltan).replace(/{(nombre|name)}/g, 'Ana').replace(/{(negocio|business)}/g, d.business_name || '');
    }

    function notice(d, s) {
        const icon = image('icon') || image('logo');
        return h('div', { class: 'cr-notif' },
            h('span', { class: 'cr-notif__icon', style: icon ? { ...background(icon), backgroundColor: '#fff' } : { backgroundColor: d.colors.background_color, color: d.colors.foreground_color } }, icon ? '' : initials(d.business_name)),
            h('div', { class: 'min-w-0 flex-1' },
                h('div', { class: 'flex items-baseline justify-between gap-2' }, h('strong', { class: 'truncate text-[0.72rem]' }, d.business_name || t('Your business')), h('span', { class: 'cr-notif__time' }, t('now'))),
                h('p', {}, noticeText(d, s))));
    }

    // Mismas filas y orden que el reverso real (PassContent::for; «Información» es el back_text de CardCreator::program),
    // sin las filas fijas de enlace y número de tarjeta.
    function backSheet(d) {
        const info = [len(d.how_to_earn) ? t('How to earn: :text', { text: d.how_to_earn }) : null, len(d.reward_text) ? t('Reward: :text', { text: d.reward_text }) : null].filter(Boolean).join('\n\n');
        const rows = [[t('Description'), d.description], [t('Information'), info], d.terms_enabled ? [t('Conditions'), d.terms] : null].filter((r) => r && len(r[1]));
        // Los enlaces se muestran como texto en la vista previa (no se navega a direcciones escritas por el usuario).
        const links = [
            d.terms_enabled && isHttps(d.terms_url) ? [t('Terms and conditions'), d.terms_url] : null,
            ...(d.links || []).filter((l) => len(l.label) && isHttps(l.url)).map((l) => [l.label.trim().slice(0, 30), l.url]),
        ].filter(Boolean);
        const dl = h('dl', {}, rows.map(([t, v]) => [h('dt', {}, t), h('dd', {}, v)]), links.map(([t, v]) => [h('dt', {}, t), h('dd', { class: 'cr-backlink' }, v)]));
        return h('div', { class: 'cr-backsheet' }, dl.children.length ? dl : h('p', { class: 'pt-3 text-slate-500' }, t('Add text in the “Information” steps.')));
    }

    function renderPreview() {
        const s = sample(draft);
        views.apple.replaceChildren(applePass(draft, s));
        views.android.replaceChildren(androidCard(draft, s));
        views.notice.replaceChildren(notice(draft, s));
        views.back.replaceChildren(backSheet(draft));
    }

    /* ─── Arranque ─── */
    const resumed = load();
    root.querySelector('[data-lock-date]').textContent = new Intl.DateTimeFormat(LOCALE, { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date());
    root.querySelector('[data-resume]').hidden = !resumed;
    renderIconGalleries();
    renderConfigFields();
    go(step, false);
    renderPreview();
}

document.querySelectorAll('[data-creator]').forEach(init);
