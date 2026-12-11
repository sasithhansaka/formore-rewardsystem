// Arranque por pantalla: onPage(selector, init) corre init sobre cada elemento al cargar la página y otra vez sobre el
// contenido nuevo cuando el panel cambia de pantalla sin recargar (ajax-nav.js) o abre un formulario en el panel lateral.
const hooks = [];

export function onPage(selector, init) {
    hooks.push([selector, init]);
    document.querySelectorAll(selector).forEach(init);
}

export function runPage(scope) {
    hooks.forEach(([selector, init]) => scope.querySelectorAll(selector).forEach(init));
}
