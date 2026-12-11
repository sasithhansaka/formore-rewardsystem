// Vista previa en vivo del diseñador de tarjetas: los inputs con data-preview="clave" actualizan la tarjeta.
import { stampIconSvg } from './stamp-icons';

const root = document.querySelector('[data-designer]');

if (root) {
    const preview = document.querySelector('[data-pass-preview]');
    // Clave del diseño → variable CSS de la vista previa.
    const cssVars = {
        background_color: '--pass-bg', foreground_color: '--pass-fg', label_color: '--pass-label',
        stamp_area_color: '--stamp-area', stamp_bg_color: '--stamp-bg', stamp_border_color: '--stamp-border',
    };

    // Datos visibles: el servidor manda el valor de ejemplo de cada fuente (data-variants) en cada espacio.
    const slots = [...preview.querySelectorAll('[data-field-slot]')].map((el) => ({
        el, variants: JSON.parse(el.dataset.variants),
        source: root.querySelector(`[name="${el.dataset.fieldSlot}[source]"]`),
        label: root.querySelector(`[name="${el.dataset.fieldSlot}[label]"]`),
    }));

    // Igual que PassContent: en sellos un dato igual al principal oculta el principal; en el resto, el dato
    // (nombre/progreso) no se repite y solo cambia la etiqueta del principal.
    const stamps = preview.dataset.stamps === '1';
    const primaryLabel = preview.querySelector('[data-primary-label]');
    const primaryRow = preview.querySelector('[data-primary-row]');

    const apply = () => {
        let relabel = null;
        let dupShown = false;
        slots.forEach(({ el, variants, source, label }) => {
            const variant = source ? variants[source.value] : null;
            const text = label?.value.trim() || variant?.label;
            if (variant?.dup) {
                dupShown = true;
                if (!stamps) relabel = text;
            }
            el.hidden = !variant || (variant.dup && !stamps);
            if (!variant) return;
            el.querySelector('[data-field-label]').textContent = text;
            el.querySelector('[data-field-value]').textContent = variant.value;
        });
        if (primaryLabel) primaryLabel.textContent = relabel ?? primaryLabel.dataset.default;
        if (primaryRow) primaryRow.hidden = stamps && dupShown;
        const v = {};
        root.querySelectorAll('[data-preview]').forEach((input) => {
            if (input.type !== 'radio' || input.checked) v[input.dataset.preview] = input.value;
        });
        Object.entries(cssVars).forEach(([key, prop]) => v[key] && preview.style.setProperty(prop, v[key]));
        if (v.barcode_format) preview.dataset.barcode = v.barcode_format;
        // Sellos: el SVG sale de las mismas primitivas que usa el servidor (stamp-icons.js ↔ StampIcons.php).
        if (v.stamp_icon_active) {
            preview.querySelectorAll('[data-stamp]').forEach((el) => {
                const on = el.dataset.stamp === 'on';
                el.innerHTML = stampIconSvg(on ? v.stamp_icon_active : v.stamp_icon_inactive, on ? v.stamp_active_color : v.stamp_inactive_color, 16);
            });
        }
        Object.entries(v).forEach(([key, value]) => {
            preview.querySelectorAll(`[data-preview-text="${key}"]`).forEach((el) => {
                el.textContent = value || el.dataset.fallback || '';
                el.closest('[data-optional]')?.toggleAttribute('hidden', !value);
            });
        });
        root.querySelectorAll('input[type=color]').forEach((input) => {
            const hex = input.parentElement.querySelector('[data-hex]');
            if (hex) hex.textContent = input.value.toUpperCase();
        });
    };

    root.addEventListener('input', apply);
    root.addEventListener('change', apply);

    // Vista previa de imágenes antes de subir (no se envían hasta guardar).
    root.querySelectorAll('input[type=file][data-preview-image]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            const target = preview.querySelector(`[data-image="${input.dataset.previewImage}"]`);
            if (!file || !target) return;
            target.src = URL.createObjectURL(file);
            target.classList.remove('hidden');
        });
    });

    // Enlaces: filas repetibles (máx. 5) a partir de la plantilla.
    const links = root.querySelector('[data-links]');
    if (links) {
        const template = links.querySelector('[data-link-template]');
        const add = links.querySelector('[data-link-add]');
        const rows = () => links.querySelectorAll('[data-links-list] > [data-link-row]');
        let next = Date.now();
        const sync = () => { add.hidden = rows().length >= 5; };
        add.addEventListener('click', () => {
            template.insertAdjacentHTML('beforebegin', template.innerHTML.replaceAll('__i__', String(next++)));
            sync();
            rows()[rows().length - 1]?.querySelector('input')?.focus();
        });
        links.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-link-remove]');
            if (!remove) return;
            remove.closest('[data-link-row]').remove();
            sync();
            add.focus();
        });
        sync();
    }

    // Plataforma de la vista previa (Apple / Google)
    document.querySelectorAll('[data-preview-platform]').forEach((button) => {
        button.addEventListener('click', () => {
            preview.dataset.platform = button.dataset.previewPlatform;
            document.querySelectorAll('[data-preview-platform]').forEach((b) => b.classList.toggle('tab-active', b === button));
        });
    });

    apply();
}
