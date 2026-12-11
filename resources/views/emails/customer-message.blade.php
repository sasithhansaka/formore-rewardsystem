<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $subjectLine }}</title></head>
<body style="margin:0;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden">
            <tr><td style="background:{{ $tenant->brand_color }};color:#ffffff;padding:20px 24px;font-size:18px;font-weight:bold">{{ $tenant->name }}</td></tr>
            <tr><td style="padding:24px;font-size:15px;line-height:1.6">{!! nl2br(e($body)) !!}</td></tr>
            @if ($unsubscribeUrl)
                <tr><td style="padding:16px 24px;border-top:1px solid #e4e4e7;font-size:12px;color:#71717a">
                    {{ __('You are receiving this email because you agreed to receive promotions from :business.', ['business' => $tenant->name]) }}
                    <a href="{{ $unsubscribeUrl }}" style="color:#71717a">{{ __('Unsubscribe me') }}</a>
                </td></tr>
            @endif
        </table>
    </td></tr>
</table>
</body>
</html>
