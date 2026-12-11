// Configuración de la plataforma › Asistente IA: muestra solo el bloque (clave y modelo) del proveedor activo.
// Sin JavaScript se ven los dos bloques y el formulario funciona igual.
import { onPage } from './page';

onPage('form[data-ai-settings]', (form) => {
    const radios = [...form.querySelectorAll('input[name="ai_provider"]')];
    const panels = [...form.querySelectorAll('[data-provider-panel]')];
    const sync = () => {
        const active = radios.find((r) => r.checked)?.value;
        panels.forEach((panel) => { panel.hidden = panel.dataset.providerPanel !== active; });
    };
    radios.forEach((r) => r.addEventListener('change', sync));
    sync();
});
