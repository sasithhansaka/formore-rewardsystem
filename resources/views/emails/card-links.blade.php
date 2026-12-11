<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px"><tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border-radius:12px;overflow:hidden">
        <tr><td style="background:{{ $tenant->brand_color }};color:#fff;padding:20px 24px;font-size:18px;font-weight:bold">{{ $tenant->name }}</td></tr>
        <tr><td style="padding:24px;font-size:15px;line-height:1.6">
            <p>{{ __('Hi :name, here are the links to your cards. From there you can see your balance and add them to Apple Wallet or Google Wallet.', ['name' => explode(' ', $customer->name)[0]]) }}</p>
            @foreach ($cards as $card)
                <p style="margin:16px 0"><a href="{{ $card->publicUrl() }}" style="display:inline-block;background:{{ $tenant->brand_color }};color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px">{{ $card->program->name }}</a></p>
            @endforeach
            <p style="font-size:12px;color:#71717a">{{ __('If you did not request this email, you can ignore it. Do not share these links.') }}</p>
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>
