{{-- Recibo imprimible de un pago del plan (BillingController::receipt). Página suelta, sin el panel: se imprime o se guarda como PDF. --}}
@php
    $tz = $tenant->timezone;
    $issuer = platform_setting('legal_name') ?: platform_name();
    $issuerEmail = platform_setting('legal_email') ?: platform_setting('support_email');
    $customer = $tenant->legal_name ?: $tenant->name;
    $number = str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Receipt :number', ['number' => $number]) }} · {{ platform_name() }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; font-family: Arial, Helvetica, sans-serif; color: #0f172a; font-size: 14px; line-height: 1.5; }
        .sheet { max-width: 760px; margin: 24px auto; background: #fff; border-radius: 12px; padding: 40px; box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
        .actions { max-width: 760px; margin: 24px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px; }
        .actions a, .actions button { font: inherit; font-weight: 600; border-radius: 8px; padding: 8px 14px; cursor: pointer; text-decoration: none; border: 1px solid #cbd5e1; background: #fff; color: #334155; }
        .actions button { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        header { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #0f172a; padding-bottom: 16px; }
        h1 { margin: 0; font-size: 22px; }
        h2 { margin: 0 0 6px; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: #64748b; }
        .muted { color: #64748b; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 24px 0; }
        .parties p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 0; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        th { width: 38%; font-weight: normal; color: #64748b; }
        .total td, .total th { border-bottom: 0; padding-top: 16px; font-size: 18px; font-weight: bold; color: #0f172a; }
        .mono { font-family: Consolas, Menlo, monospace; font-size: 13px; word-break: break-all; }
        footer { margin-top: 28px; font-size: 12px; color: #64748b; }
        @media (max-width: 600px) { .sheet { padding: 24px 16px; border-radius: 0; margin: 12px 0; } .parties, header { display: block; } .parties > div + div, header > div + div { margin-top: 16px; } }
        @media print {
            @page { margin: 16mm; }
            body { background: #fff; }
            .actions { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; border-radius: 0; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('app.billing') }}">{{ __('Back to Plan & billing') }}</a>
        <button type="button" onclick="window.print()">{{ __('Print or save as PDF') }}</button>
    </div>

    <main class="sheet">
        <header>
            <div>
                <h1>{{ __('Payment receipt') }}</h1>
                <p class="muted" style="margin:4px 0 0">{{ __('No. :number', ['number' => $number]) }} · {{ $payment->paid_at?->timezone($tz)->format('d/m/Y H:i') }}</p>
            </div>
            <div style="text-align:right">
                <strong>{{ platform_name() }}</strong>
            </div>
        </header>

        <section class="parties">
            <div>
                <h2>{{ __('Issued by') }}</h2>
                <p><strong>{{ $issuer }}</strong></p>
                @if (platform_setting('legal_rtn'))<p>RTN: {{ platform_setting('legal_rtn') }}</p>@endif
                @if (platform_setting('legal_address'))<p>{{ platform_setting('legal_address') }}</p>@endif
                @if ($issuerEmail)<p>{{ $issuerEmail }}</p>@endif
            </div>
            <div>
                <h2>{{ __('Customer') }}</h2>
                <p><strong>{{ $customer }}</strong></p>
                @if ($tenant->legal_name && $tenant->legal_name !== $tenant->name)<p>{{ $tenant->name }}</p>@endif
                @if ($tenant->address)<p>{{ $tenant->address }}</p>@endif
                @if ($tenant->email)<p>{{ $tenant->email }}</p>@endif
                @if ($tenant->phone)<p>{{ $tenant->phone }}</p>@endif
            </div>
        </section>

        <table>
            <tr><th>{{ __('Item') }}</th><td>{{ __('Subscription to :platform: :concept', ['platform' => platform_name(), 'concept' => $payment->concept()]) }}</td></tr>
            @if ($payment->plan)<tr><th>{{ __('Plan') }}</th><td>{{ $payment->plan->name }}</td></tr>@endif
            <tr><th>{{ __('Cycle') }}</th><td>{{ $payment->billing_cycle === \App\Http\Controllers\App\PayPalController::SEATS ? __('Additional sub-accounts until the end of the period') : __(\App\Support\Marketing::CYCLES[$payment->billing_cycle] ?? '—') }}</td></tr>
            <tr><th>{{ __('Period') }}</th><td>{{ $payment->period_start?->format('d/m/Y') ?? '—' }} — {{ $payment->period_end?->format('d/m/Y') ?? '—' }}</td></tr>
            <tr><th>{{ __('Payment method') }}</th><td>{{ $payment->method === 'paypal' ? __('PayPal (PayPal account or card processed by PayPal)') : ucfirst($payment->method) }}</td></tr>
            @if ($payment->reference)<tr><th>{{ $payment->method === 'paypal' ? __('PayPal order') : __('Reference') }}</th><td class="mono">{{ $payment->reference }}</td></tr>@endif
            @if ($payment->provider_capture_id)<tr><th>{{ __('PayPal transaction') }}</th><td class="mono">{{ $payment->provider_capture_id }}</td></tr>@endif
            <tr class="total"><th>{{ __('Total paid') }}</th><td>{{ money($payment->amount, $payment->currency) }} {{ $payment->currency }}</td></tr>
        </table>

        <footer>
            <p>{{ __('Proof of a payment received; it does not replace a tax invoice. Refund terms: :url', ['url' => route('legal', 'reembolsos')]) }}</p>
        </footer>
    </main>
</body>
</html>
