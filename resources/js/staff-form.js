// Equipo › usuario: al cambiar el rol, las casillas de permisos toman las del rol (después se ajustan a mano).
// El propietario siempre tiene todos; las casillas que el usuario actual no puede conceder quedan bloqueadas.
import { onPage } from './page';

onPage('form[data-role-presets]', (form) => {
    const presets = JSON.parse(form.dataset.rolePresets);
    const role = form.querySelector('select[name="role"]');
    const boxes = [...form.querySelectorAll('input[type=checkbox][name="abilities[]"]')];
    const ownerNote = form.querySelector('[data-owner-note]');

    const sync = (reset) => {
        const isOwner = role.value === 'owner';
        boxes.forEach((box) => {
            if (reset && !box.dataset.locked) box.checked = isOwner || (presets[role.value] || []).includes(box.value);
            box.disabled = isOwner || Boolean(box.dataset.locked);
        });
        if (ownerNote) ownerNote.hidden = !isOwner;
    };

    role?.addEventListener('change', () => sync(true));
    if (role) sync(false);
});
