// Formulario de inscripción en «Reglas» del programa: agregar y quitar campos (máx. 12) y ocultar la lista con el
// formulario estándar. Sin JavaScript el formulario igual se envía con las filas existentes.
import { onPage } from './page';

onPage('[data-form-fields]', (root) => {
    const editor = root.querySelector('[data-form-fields-editor]');
    const list = root.querySelector('[data-form-fields-list]');
    const template = list.querySelector('[data-form-field-template]');
    const add = root.querySelector('[data-form-field-add]');
    const rows = () => list.querySelectorAll(':scope > [data-form-field-row]');
    let next = Date.now();

    const sync = () => {
        editor.hidden = root.querySelector('[data-form-mode]:checked')?.value !== 'custom';
        add.hidden = rows().length >= 12;
        list.querySelectorAll('[data-form-field-remove]').forEach((button) => { button.hidden = false; });
    };

    add.addEventListener('click', () => {
        template.insertAdjacentHTML('beforebegin', template.innerHTML.replaceAll('__i__', String(next++)));
        sync();
        rows()[rows().length - 1]?.querySelector('input:not([type=hidden])')?.focus();
    });
    root.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-form-field-remove]');
        if (!remove) return;
        remove.closest('[data-form-field-row]').remove();
        sync();
        add.focus();
    });
    root.addEventListener('change', (event) => {
        if (event.target.matches('[data-form-mode]')) sync();
    });
    sync();
});
