// Terminal del superadmin (/admin/terminal): envía el comando escrito y agrega la salida a la pantalla negra.
// textContent (nunca innerHTML): la salida de un comando puede traer < >.
import { t } from './i18n';

const box = document.querySelector('[data-terminal]');

if (box) {
    const input = box.querySelector('[data-terminal-input]');
    const preset = box.querySelector('[data-terminal-preset]');
    const hint = box.querySelector('[data-terminal-hint]');
    const run = box.querySelector('[data-terminal-run]');
    const screen = box.querySelector('[data-terminal-screen]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const print = (text) => {
        screen.textContent += `${text}\n`;
        screen.scrollTop = screen.scrollHeight;
    };

    const why = (status) => ({
        401: t('Your session ended: log in again.'),
        419: t('Your session expired: reload the page.'),
        423: t('Confirm your password again: reload the page.'),
        429: t('Too many commands in a row: wait a minute.'),
    })[status] ?? t('Unexpected server response (HTTP :status).', { status });

    // El desplegable solo rellena el campo: lo que se ejecuta es el campo.
    preset.addEventListener('change', () => {
        if (!preset.value) return;
        input.value = preset.value;
        hint.textContent = preset.selectedOptions[0]?.dataset.description ?? '';
        input.focus();
    });

    const execute = async () => {
        const command = input.value.trim();
        if (!command || run.disabled) return input.focus();
        run.disabled = true;
        print(`\n$ ${command}\n${t('Running...')}`);
        try {
            const response = await fetch(box.dataset.url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ command }),
                redirect: 'error',
            });
            const data = await response.json().catch(() => null);
            if (!data) throw new Error(why(response.status));
            if (data.line && data.line !== command) print(t('(ran: :line)', { line: data.line }));
            print(data.output ?? why(response.status));
            if (data.exit !== undefined) {
                print(data.ok
                    ? t('[finished OK · :seconds s]', { seconds: data.seconds })
                    : t('[finished with error, code :exit · :seconds s]', { exit: data.exit, seconds: data.seconds }));
            }
        } catch (error) {
            print(`ERROR: ${error.message}`);
        } finally {
            run.disabled = false;
            input.focus();
        }
    };

    run.addEventListener('click', execute);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            execute();
        }
    });
    box.querySelector('[data-terminal-clear]').addEventListener('click', () => {
        screen.textContent = `${t('Terminal cleared...')}\n`;
    });
}
