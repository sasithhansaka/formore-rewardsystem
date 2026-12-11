@php
    $tz = $tenant->timezone;
    $trialEnd = $subscription->trial_ends_at?->timezone($tz)->format('d/m/Y');
    $periodEnd = $subscription->current_period_end?->timezone($tz)->format('d/m/Y');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px"><tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border-radius:12px;overflow:hidden">
        <tr><td style="background:#4F46E5;color:#fff;padding:20px 24px;font-size:18px;font-weight:bold">{{ platform_name() }}</td></tr>
        <tr><td style="padding:24px;font-size:15px;line-height:1.6">
            @switch($kind)
                @case('trial_3')
                @case('trial_1')
                    <p>{!! __('Hi, the free trial of <strong>:business</strong> ends on <strong>:date</strong>.', ['business' => e($tenant->name), 'date' => e($trialEnd)]) !!}</p>
                    <p>{{ __('To keep using :platform without interruptions, choose and pay for your plan in Plan & billing. If you do not pay, the account becomes read-only: you can view everything, but not record purchases or redemptions. Your customers and cards are kept.', ['platform' => platform_name()]) }}</p>
                    @break
                @case('paid_7')
                @case('paid_1')
                    <p>{!! __('Hi, the paid period of the :plan plan of <strong>:business</strong> ends on <strong>:date</strong>.', ['plan' => e($subscription->plan?->name), 'business' => e($tenant->name), 'date' => e($periodEnd)]) !!}</p>
                    <p>{{ __('Payment does not renew automatically: renew it in Plan & billing. If you do not renew it, you have 3 days of grace and then the account becomes read-only.') }}</p>
                    @break
                @default
                    @php($what = ['trial_ended' => 'Hi, the free trial of <strong>:business</strong> ended and the account is now read-only.', 'canceled' => 'Hi, the paid period of the plan you canceled for <strong>:business</strong> ended and the account is now read-only.'][$subscription->suspended_reason] ?? 'Hi, the paid period of the plan for <strong>:business</strong> expired and the account is now read-only.')
                    <p>{!! __($what, ['business' => e($tenant->name)]) !!}</p>
                    <p>{{ __('You can view everything, but not save changes or record purchases or redemptions. Your customers, cards and history are kept. To reactivate it, pay for your plan in Plan & billing.') }}</p>
            @endswitch
            <p style="margin:24px 0"><a href="{{ $billingUrl }}" style="display:inline-block;background:#4F46E5;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px">{{ __('Go to Plan & billing') }}</a></p>
            <p style="font-size:12px;color:#71717a">{{ __('You are receiving this email because you are the owner of :business on :platform.', ['business' => $tenant->name, 'platform' => platform_name()]) }}</p>
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>
