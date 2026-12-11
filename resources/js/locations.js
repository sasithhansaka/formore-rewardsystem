// Superadmin › Países y monedas: crear y editar en un panel lateral (<dialog>) por AJAX; las tablas se reemplazan con
// el HTML que devuelve el servidor, sin recargar. Sin JavaScript, los formularios y la página de edición siguen sirviendo.
import { t } from './i18n';

const root = document.querySelector('[data-locations]');
const panel = document.getElementById('location-panel');

if (root && panel) {
    const forms = { country: panel.querySelector('[data-location-form="country"]'), currency: panel.querySelector('[data-location-form="currency"]') };
    const title = document.getElementById('location-panel-title');
    const status = document.getElementById('location-status');

    const clearErrors = (form) => form.querySelectorAll('[data-error]').forEach((p) => {
        p.hidden = true;
        p.classList.add('hidden');
        p.textContent = '';
    });
    const showError = (form, field, message) => {
        const p = form.querySelector(`[data-error="${field}"]`) || form.querySelector('[data-error="_form"]');
        p.textContent = message;
        p.hidden = false;
        p.classList.remove('hidden');
    };

    const announce = (message, ok = true) => {
        const box = document.createElement('div');
        box.className = `rounded-xl px-4 py-3 text-sm ring-1 ${ok ? 'bg-emerald-50 text-emerald-800 ring-emerald-200' : 'bg-red-50 text-red-800 ring-red-200'}`;
        box.textContent = message;
        status.replaceChildren(box);
        if (ok) setTimeout(() => box.remove(), 5000);
    };

    // Respuesta del servidor: tablas nuevas y monedas para el selector del país.
    const apply = (data) => {
        document.getElementById('location-tables').innerHTML = data.html;
        const select = forms.country.querySelector('[data-currency-options]');
        const current = select.value;
        select.replaceChildren(...Object.entries(data.currencies).map(([code, label]) => new Option(label, code)));
        select.value = current;
    };

    const send = async (form) => {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        });
        let data = {};
        try {
            data = await response.json();
        } catch {
            // Página de error HTML (sesión vencida, 500…).
        }
        return { ok: response.ok, status: response.status, data };
    };

    const open = (type, item = null) => {
        Object.entries(forms).forEach(([key, form]) => { form.hidden = key !== type; });
        const form = forms[type];
        form.reset();
        clearErrors(form);
        const editing = item !== null;
        form.action = editing ? item.url : form.dataset.store;
        form.querySelector('input[name="_method"]').value = editing ? 'PUT' : 'POST';
        title.textContent = editing ? form.dataset.titleEdit.replace(':code', item.code) : form.dataset.titleNew;

        const code = form.querySelector(type === 'country' ? '[name="code"]' : '[name="currency_code"]');
        code.value = editing ? item.code : '';
        code.disabled = editing; // el código no cambia: identifica el país o la moneda en las empresas
        if (type === 'country') {
            ['name', 'currency', 'timezone', 'dial', 'digits'].forEach((field) => {
                if (editing) form.querySelector(`[name="${field}"]`).value = item[field] ?? '';
            });
        } else if (editing) {
            form.querySelector('[name="currency_name"]').value = item.name ?? '';
        }
        const help = form.querySelector('[data-code-help]');
        if (help) help.textContent = editing ? help.dataset.codeHelp.replace(':code', item.code) : '';

        panel.showModal();
        (editing ? form.querySelector('[name="name"], [name="currency_name"]') : code).focus();
    };

    document.addEventListener('click', (event) => {
        const add = event.target.closest('[data-location-new]');
        const edit = event.target.closest('[data-location-edit]');
        if (add) open(add.dataset.locationNew);
        if (edit) {
            event.preventDefault();
            const item = JSON.parse(edit.dataset.locationEdit);
            open(item.type, item);
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        const isPanel = form.matches('[data-location-form]');
        if (!isPanel && !form.matches('[data-location-delete]')) return;
        event.preventDefault();
        if (!isPanel && !window.confirm(form.dataset.confirmText)) return;

        const buttons = form.querySelectorAll('button:not([type=button])');
        buttons.forEach((b) => { b.disabled = true; });
        if (isPanel) clearErrors(form);
        try {
            const { ok, status: code, data } = await send(form);
            if (data.html) apply(data);
            if (ok) {
                if (isPanel) panel.close();
                announce(data.message);
            } else if (isPanel && data.errors) {
                Object.entries(data.errors).forEach(([field, messages]) => showError(form, field, messages[0]));
            } else {
                const message = data.message || (code === 419 ? t('Your session expired: reload the page.') : t('Unexpected server response (HTTP :status).', { status: code }));
                isPanel ? showError(form, '_form', message) : announce(message, false);
            }
        } catch {
            const message = t('No connection to the server. Check your session and try again.');
            isPanel ? showError(form, '_form', message) : announce(message, false);
        } finally {
            buttons.forEach((b) => { b.disabled = false; });
        }
    });
}
