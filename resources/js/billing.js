// Plan y facturación: ciclo y plan → «Pagar $X» en la tarjeta elegida → el servidor devuelve el resumen y un token
// cifrado de un solo pago → modal con los botones de PayPal (cuenta PayPal o tarjeta dentro de PayPal).
// El monto nunca sale del navegador: solo viaja el token. El modal se cierra únicamente con «Cerrar».
import { t } from './i18n';

const box = document.querySelector('[data-paypal-checkout]');

if (box) init();

function init() {
    const CYCLE_LABEL = { month: t('per month'), quarter: t('every 3 months'), year: t('per year') };
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const dialog = box.querySelector('[data-pay-dialog]');
    const $ = (sel) => dialog?.querySelector(sel);
    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    const cycle = () => box.querySelector('[name="cycle"]:checked')?.value ?? 'month';
    const refresh = () => {
        const c = cycle();
        box.querySelectorAll('[name="plan_id"]').forEach((input) => {
            const card = input.closest('.group');
            card.querySelector('[data-plan-price]').textContent = input.dataset[c];
            card.querySelector('[data-cycle-label]').textContent = ` ${CYCLE_LABEL[c]}`;
            const amount = card.querySelector('[data-pay-amount]');
            if (amount) amount.textContent = input.dataset[c];
        });
    };
    box.addEventListener('change', refresh);
    refresh();

    // POST con CSRF; nunca sigue redirecciones (una sesión vencida no puede parecer un pago correcto).
    const post = async (url, body = {}) => {
        let response;
        try {
            response = await fetch(url, {
                method: 'POST', redirect: 'error', credentials: 'same-origin', signal: AbortSignal.timeout(45000),
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(body),
            });
        } catch {
            return { ok: false, status: 0, data: { message: t('No connection to the server. Check your session and try again.') } };
        }
        const data = await response.json().catch(() => ({}));
        return { ok: response.ok, status: response.status, data };
    };
    const errorText = (data) => data.message || Object.values(data.errors ?? {})[0]?.[0] || t('The payment could not be completed. Please try again.');

    if (!dialog || !box.dataset.clientId) return;

    // ── Modal: solo se cierra con «Cerrar» (ni Esc ni clic afuera) ──
    let allowClose = false;
    let busy = false;
    let paid = false;
    dialog.addEventListener('cancel', (event) => event.preventDefault());
    dialog.addEventListener('close', () => {
        if (!allowClose) dialog.showModal(); // algunos navegadores cierran con un segundo Esc: se reabre
        allowClose = false;
    });
    $('[data-pay-close]').addEventListener('click', () => {
        if (busy) return;
        allowClose = true;
        dialog.close();
        if (paid) window.location.reload();
    });

    const say = (text, kind = 'info') => {
        const status = $('[data-pay-status]');
        status.textContent = text;
        status.className = `mt-3 text-sm ${kind === 'error' ? 'text-red-700' : 'text-slate-600'}`;
    };
    const setBusy = (value) => {
        busy = value;
        $('[data-pay-close]').disabled = value;
    };
    const done = (message) => {
        paid = true;
        $('[data-pay-buttons]').replaceChildren();
        $('[data-change]').hidden = true;
        const box2 = $('[data-pay-done]');
        box2.textContent = message;
        box2.hidden = false;
        say('');
    };

    // ── SDK de PayPal, una sola vez ──
    let sdk;
    const loadSdk = () => (sdk ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = `https://www.paypal.com/sdk/js?client-id=${encodeURIComponent(box.dataset.clientId)}&currency=${encodeURIComponent(box.dataset.currency || 'USD')}&intent=capture&components=buttons`;
        script.onload = resolve;
        script.onerror = () => { sdk = null; reject(new Error(t('PayPal could not be loaded. Check your connection.'))); };
        document.head.append(script);
    }));

    // Captura con reintentos cortos mientras PayPal termina de procesar.
    const capture = async (orderID, actions) => {
        if (!dialog.open) dialog.showModal(); // si cerró el modal con la ventana de PayPal abierta, el resultado se ve igual
        setBusy(true);
        say(t('Confirming the payment…'));
        // Tras aprobar en PayPal, ante cualquier respuesta inesperada no se invita a pagar otra vez.
        const dontPayAgain = t('We could not confirm the payment yet. Do not pay again: if PayPal charged it, your plan will activate on its own in a few minutes. Reference: :id.', { id: orderID });
        try {
            for (let attempt = 0; attempt < 5; attempt++) {
                const { status, data } = await post(box.dataset.captureUrl.replace('PAYPAL_ID', encodeURIComponent(orderID)));
                if (data.status === 'paid') return done(data.message || t('Payment confirmed.'));
                if (status === 202 && data.status === 'pending') return done(data.message);
                if (status === 422 && data.code === 'instrument_declined') {
                    say(data.message, 'error');
                    return actions.restart(); // otra tarjeta u otra cuenta, misma orden
                }
                if (status === 409 && data.code === 'in_progress') {
                    await sleep(2000);
                    continue;
                }
                // 402: respuesta definitiva del servidor (rechazado o en revisión); lo demás (500, 419, 429, sin conexión): no pagar de nuevo.
                return say(status === 402 && data.message ? data.message : dontPayAgain, 'error');
            }
            say(dontPayAgain, 'error');
        } finally {
            setBusy(false);
        }
    };

    const open = async (button) => {
        // «Comprar subcuentas» (agencia) usa el mismo resumen y PayPal, con su propio endpoint.
        const seats = 'paySeats' in button.dataset ? box.querySelector('[name="seats"]') : null;
        const plan = box.querySelector('[name="plan_id"]:checked');
        if (!seats && !plan) return;
        const problem = box.querySelector('[data-checkout-error]');
        problem.hidden = true;
        button.disabled = true;
        const { ok, data } = seats
            ? await post(box.dataset.seatsUrl, { seats: Number(seats.value) })
            : await post(box.dataset.checkoutUrl, { plan_id: Number(plan.value), cycle: cycle() });
        button.disabled = false;
        if (!ok || !data.token) {
            problem.textContent = errorText(data);
            problem.hidden = false;
            return;
        }

        paid = false;
        Object.entries(data.summary).forEach(([key, value]) => {
            const el = $(`[data-sum="${key}"]`);
            if (el) el.textContent = value ?? '';
        });
        const needsAccept = Boolean(data.summary.change_warning);
        const accept = $('[data-accept-change]');
        accept.checked = false;
        $('[data-change]').hidden = !needsAccept;
        $('[data-pay-done]').hidden = true;
        $('[data-pay-buttons]').replaceChildren();
        say(t('Loading PayPal…'));
        dialog.showModal();

        try {
            await loadSdk();
        } catch (error) {
            return say(error.message, 'error');
        }
        say('');
        const checkoutToken = data.token;
        let toggle = () => {};
        accept.onchange = () => toggle();

        window.paypal.Buttons({
            style: { layout: 'vertical', shape: 'pill', label: 'pay' },
            onInit: (_, actions) => {
                toggle = () => (accept.checked || !needsAccept ? actions.enable() : actions.disable());
                toggle();
            },
            onClick: () => {
                if (needsAccept && !accept.checked) say(t('Check “I understand and want to change plans” to continue.'), 'error');
            },
            createOrder: async () => {
                say('');
                const result = await post(box.dataset.createUrl, { token: checkoutToken, accept_change: accept.checked });
                if (!result.ok || !result.data.id) throw new Error(errorText(result.data));
                return result.data.id;
            },
            onApprove: (approval, actions) => capture(approval.orderID, actions),
            onCancel: () => say(t('You canceled the payment. Nothing was charged.')),
            onError: (error) => say(error?.message || t('PayPal could not complete the payment. Please try again.'), 'error'),
        }).render($('[data-pay-buttons]')).catch(() => say(t('The PayPal buttons could not be displayed. Close and try again.'), 'error'));
    };

    box.querySelectorAll('[data-pay]').forEach((button) => button.addEventListener('click', () => open(button)));
}
