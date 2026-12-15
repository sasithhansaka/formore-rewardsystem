// Superadmin › Actualizaciones: ventana con barra de progreso al instalar un update_X.Y.Z.zip. La subida muestra su avance
// real (XMLHttpRequest; fetch no lo da) y la instalación, que corre en el servidor en una sola petición, una barra en
// movimiento. El controlador responde JSON a esta petición; sin JavaScript, el formulario funciona como siempre.
import { onPage } from './page';

onPage('[data-update-form]', (form) => {
    const dialog = document.querySelector('[data-update-progress]');
    if (!dialog) return;
    const $ = (name) => dialog.querySelector(`[data-update-${name}]`);
    const text = (key, values = {}) => Object.entries(values)
        .reduce((s, [k, v]) => s.replace(`:${k}`, v), dialog.dataset[`text${key[0].toUpperCase()}${key.slice(1)}`] || '');
    let busy = false;

    const progress = (percent) => {
        $('fill').classList.remove('update-indeterminate');
        $('fill').style.width = `${percent}%`;
        $('bar').setAttribute('aria-valuenow', String(percent));
    };
    const finish = (ok, message, redirect) => {
        busy = false;
        progress(100);
        $('fill').classList.replace('bg-brand-600', ok ? 'bg-emerald-500' : 'bg-red-500');
        $('icon').className = `grid size-10 shrink-0 place-items-center rounded-full ${ok ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'}`;
        $('title').textContent = text(ok ? 'done' : 'failed');
        $('step').textContent = message;
        $('note').hidden = true;
        $('close').textContent = ok ? $('close').dataset.continue : text('close');
        $('actions').classList.replace('hidden', 'flex');
        $('close').onclick = () => (ok ? (redirect ? location.assign(redirect) : location.reload()) : dialog.close());
        if (!ok) { // se puede corregir y volver a intentar
            delete form.dataset.submitted;
            form.querySelectorAll('button').forEach((b) => { b.disabled = false; b.classList.remove('opacity-60'); });
        }
        $('close').focus();
    };

    $('close').dataset.continue ??= $('close').textContent;
    dialog.addEventListener('cancel', (event) => { if (busy) event.preventDefault(); }); // Esc no la cierra a medias

    // Va antes que el envío por AJAX del panel (que respeta defaultPrevented) y después de la confirmación de app.js:
    // solo se toma el envío ya confirmado.
    form.addEventListener('submit', (event) => {
        if (form.dataset.confirmed !== '1') return;
        event.preventDefault();
        busy = true;
        $('fill').className = 'h-full w-0 rounded-full bg-brand-600 transition-[width] duration-300';
        $('icon').className = 'grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-600';
        $('note').hidden = false;
        $('actions').classList.replace('flex', 'hidden');
        $('step').textContent = text('upload', { percent: 0 });
        progress(0);
        dialog.showModal();

        const xhr = new XMLHttpRequest();
        xhr.open('POST', form.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.onprogress = (e) => {
            if (!e.lengthComputable) return;
            const percent = Math.round((e.loaded / e.total) * 100);
            progress(percent);
            $('step').textContent = text('upload', { percent });
        };
        xhr.upload.onload = () => {
            $('step').textContent = text('install');
            $('fill').style.width = '';
            $('fill').classList.add('update-indeterminate');
            $('bar').removeAttribute('aria-valuenow');
        };
        xhr.onload = () => {
            let data = {};
            try { data = JSON.parse(xhr.responseText); } catch { /* p. ej. una página de error del servidor */ }
            if (xhr.status === 200 && data.ok) return finish(true, data.message, data.redirect);
            if (xhr.status === 419) return finish(false, text('expired'));
            const error = data.errors ? Object.values(data.errors).flat()[0] : data.message;
            finish(false, xhr.status === 422 || xhr.status === 409 ? error : text('http', { status: xhr.status }));
        };
        xhr.onerror = () => finish(false, text('offline'));
        xhr.send(new FormData(form));
    });
});
