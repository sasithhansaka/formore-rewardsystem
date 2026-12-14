// JavaScript mínimo y progresivo: todas las pantallas funcionan como formularios Blade normales.
import { t } from './i18n';
import { onPage } from './page';
import './ajax-nav';
import './designer';
import './form-fields';
import './scanner';
import './landing/hero';
import './landing/story';
import './landing/sections';
import './landing/steps';
import './creator';
import './billing';
import './agency-demo';
import './api-docs';
import './web-analytics';
import './terminal';
import './locations';
import './staff-form';
import './settings-form';
import './translator';
import './update-progress';
import './prize-game';

// Confirmación para acciones sensibles: <form data-confirm="¿Seguro?">. En el panel se usa la ventana #confirm-dialog;
// al aceptar, el formulario se vuelve a enviar marcado como confirmado. Fuera del panel, el cuadro del navegador.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method === 'dialog') return;
    if (form.dataset.confirmed === '1') {
        delete form.dataset.confirmed;
    } else if (form.dataset.confirm) {
        const dialog = document.getElementById('confirm-dialog');
        if (!dialog) {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
            if (event.defaultPrevented) return;
        } else {
            event.preventDefault();
            const submitter = event.submitter;
            dialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
            dialog.returnValue = '';
            dialog.addEventListener('close', () => {
                if (dialog.returnValue !== 'ok') return;
                form.dataset.confirmed = '1';
                form.requestSubmit(submitter?.form === form ? submitter : null);
            }, { once: true });
            dialog.showModal();
            return;
        }
    }
    // Contraseñas visibles vuelven a ocultarse al enviar (los gestores de contraseñas reconocen el campo).
    form.querySelectorAll('input[data-reveal-input]').forEach((input) => { input.type = 'password'; });
    // Evita doble envío (doble clic en "Canjear", "Acreditar"...). Las descargas y filtros GET no se bloquean.
    if ('noLock' in form.dataset || form.method.toLowerCase() === 'get') return;
    if (form.dataset.submitted === '1') {
        event.preventDefault();
        return;
    }
    form.dataset.submitted = '1';
    form.querySelectorAll('button[type=submit], button:not([type])').forEach((b) => {
        b.disabled = true;
        b.classList.add('opacity-60');
    });
});

// Volver a habilitar formularios si el navegador restaura la página desde caché (botón atrás).
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitted]').forEach((f) => {
        delete f.dataset.submitted;
        f.querySelectorAll('button').forEach((b) => { b.disabled = false; b.classList.remove('opacity-60'); });
    });
});

// Mostrar u ocultar contraseña: <x-ui.password-toggle for="id"> junto a <input data-reveal-input>.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-reveal-toggle]');
    const input = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    const label = show ? t('Hide password') : t('Show password');
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', label);
    button.title = label;
    button.querySelector('[data-reveal-icon="show"]').toggleAttribute('hidden', show);
    button.querySelector('[data-reveal-icon="hide"]').toggleAttribute('hidden', !show);
    input.focus({ preventScroll: true });
});

// Copiar al portapapeles: <button data-copy="texto">
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        const original = button.innerHTML;
        button.textContent = t('Copied ✓');
        setTimeout(() => { button.innerHTML = original; }, 1500);
    } catch {
        window.prompt(t('Copy the text:'), button.dataset.copy);
    }
});

// Demo pública: <button data-demo-login="correo" data-password="…"> rellena el formulario de acceso.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-demo-login]');
    if (!button) return;
    const form = button.closest('[data-demo-accounts]').parentElement.querySelector('form');
    form.querySelector('[name=email]').value = button.dataset.demoLogin;
    form.querySelector('[name=password]').value = button.dataset.password;
    form.querySelector('[name=password]').focus();
});

// Ventanas modales nativas: <button data-dialog-open="id"> abre <dialog id="id">; se cierran con Esc,
// con <button data-dialog-close> o tocando fuera del contenido.
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) document.getElementById(opener.dataset.dialogOpen)?.showModal();
    if (event.target.closest('[data-dialog-close]')) event.target.closest('dialog')?.close();
    if (event.target instanceof HTMLDialogElement && event.target.open && !event.target.hasAttribute('closedby')) event.target.close();
});

// Buscador de la documentación: filtra las guías por palabra (sin tildes) y oculta las categorías sin resultados.
document.querySelector('[data-docs-search]')?.addEventListener('input', (event) => {
    const terms = event.target.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').split(/\s+/).filter(Boolean);
    let shown = 0;
    document.querySelectorAll('[data-docs-section]').forEach((section) => {
        let visible = 0;
        section.querySelectorAll('[data-docs-item]').forEach((item) => {
            item.hidden = !terms.every((t) => item.dataset.text.includes(t));
            if (!item.hidden) visible++;
        });
        section.hidden = visible === 0;
        shown += visible;
    });
    document.querySelector('[data-docs-empty]').hidden = shown > 0;
});

// País del negocio: <select data-country-defaults='{"HN":{"currency":"HNL","timezone":"..."}}'> sugiere moneda y zona.
document.addEventListener('change', (event) => {
    const select = event.target.closest('[data-country-defaults]');
    const defaults = select && JSON.parse(select.dataset.countryDefaults)[select.value];
    if (!defaults) return;
    for (const [name, value] of Object.entries(defaults)) {
        const field = select.form?.elements[name];
        if (field && [...field.options].some((o) => o.value === value)) field.value = value;
    }
});

// Cerrar avisos: <div data-dismissible> ... <button data-dismiss>
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-dismiss]')) {
        event.target.closest('[data-dismissible]')?.remove();
    }
});
onPage('[data-autodismiss]', (el) => setTimeout(() => el.remove(), 6000));

// Menú lateral en móvil
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-sidebar-toggle]');
    if (toggle) document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
});

// Menús de la barra superior (<details data-dropdown>): un clic fuera o Escape los cierra; abrir uno cierra los demás.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-dropdown][open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.removeAttribute('open');
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') document.querySelectorAll('details[data-dropdown][open]').forEach((menu) => menu.removeAttribute('open'));
});
