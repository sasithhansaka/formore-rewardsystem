// Textos de la interfaz en JS: se escriben en inglés y el bloque JSON #i18n (lang/js/{locale}.json, en partials/head)
// los traduce. Parámetros como en Laravel: t('Hello, :name', { name }). La función de reemplazo evita que un valor con
// "$&" o "$'" (p. ej. salida de la terminal) se interprete como patrón.
let texts;
const dictionary = () => (texts ??= JSON.parse(document.getElementById('i18n')?.textContent || '{}'));

export const t = (text, params = {}) =>
    Object.entries(params).reduce((s, [k, v]) => s.replaceAll(`:${k}`, () => String(v)), dictionary()[text] ?? text);
