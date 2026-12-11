<x-layouts.staff :title="__('Scanner')" :branch="$branch">
    <div class="card overflow-hidden" data-scanner>
        <div class="relative aspect-[4/3] bg-slate-900">
            <video class="h-full w-full object-cover" playsinline muted></video>
            <div class="pointer-events-none absolute inset-10 rounded-3xl border-2 border-white/70"></div>
            <div class="absolute inset-0 grid place-items-center [.scanning_&]:hidden">
                <button type="button" data-scanner-start class="btn-primary btn-lg pointer-events-auto"><x-ui.icon name="camera" /> {{ __('Scan QR') }}</button>
            </div>
        </div>
        <p data-scanner-status class="px-4 py-3 text-center text-sm text-slate-500" aria-live="polite">{{ __('Tap “Scan QR” and allow camera access.') }}</p>
    </div>

    <form method="GET" action="{{ route('staff.lookup') }}" data-scanner-form class="card mt-4 flex gap-2 p-3">
        <label for="code" class="sr-only">{{ __('Code or phone') }}</label>
        <input id="code" name="code" class="field-input text-base" placeholder="{{ __('Card code or full phone number') }}" autocomplete="off" autocapitalize="characters" required>
        <button class="btn-primary"><x-ui.icon name="search" class="size-4" /> {{ __('Search') }}</button>
    </form>

    @isset($searched)
        <div class="card mt-4 overflow-hidden">
            <p class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-900">{{ __('Results') }}</p>
            @forelse ($results as $card)
                <a href="{{ route('staff.card', $card->serial) }}" class="flex items-center justify-between border-b border-slate-100 px-4 py-3 text-sm last:border-0 hover:bg-slate-50">
                    <span><span class="font-medium text-slate-900">{{ $card->customer->maskedName() }}</span> · {{ $card->program->name }}</span>
                    <span class="font-mono text-xs text-slate-500">{{ $card->customer->maskedPhone() }}</span>
                </a>
            @empty
                <p class="px-4 py-6 text-center text-sm text-slate-500">{{ __('No customers with that phone number.') }}</p>
            @endforelse
        </div>
    @endisset

    <details class="card mt-4 p-4" @isset($redemption) open @endisset>
        <summary class="cursor-pointer text-sm font-semibold text-slate-900">{{ __('Validate redemption code') }}</summary>
        <form method="GET" action="{{ route('staff.redemption') }}" class="mt-3 flex gap-2">
            <label for="redemption_code" class="sr-only">{{ __('Redemption code') }}</label>
            <input id="redemption_code" name="code" value="{{ isset($redemption) ? $redemption->code : '' }}" class="field-input font-mono uppercase" placeholder="{{ __('8-character code') }}" maxlength="12" autocomplete="off" autocapitalize="characters" required>
            <button class="btn-secondary">{{ __('Validate') }}</button>
        </form>
        @isset($redemption)
            <div class="mt-4 grid gap-3 rounded-xl border border-slate-200 p-4 text-sm sm:grid-cols-2">
                <div><p class="text-xs text-slate-500">{{ __('Redeemed reward') }}</p><p class="font-semibold text-slate-900">{{ $redemption->reward->name }}</p></div>
                <div><p class="text-xs text-slate-500">{{ __('Customer') }}</p><p class="font-medium text-slate-900">{{ $redemption->card->customer->name }} <span class="font-mono text-xs text-slate-500">{{ $redemption->card->customer->maskedPhone() }}</span></p></div>
                <div><p class="text-xs text-slate-500">{{ __('Redeemed on') }}</p><p class="text-slate-800">{{ $redemption->created_at->timezone(tenant()->timezone)->format('d/m/Y H:i') }} · {{ $redemption->card->program->name }}</p></div>
                <div><p class="text-xs text-slate-500">{{ __('Status') }}</p><x-ui.badge :color="$redemption->status === 'reversed' ? 'red' : ($redemption->delivered_at ? 'slate' : 'green')">{{ __($redemption->statusLabel()) }}</x-ui.badge></div>
                @if ($redemption->delivered_at)
                    <p class="text-slate-600 sm:col-span-2">{{ __('Delivered on :date by :name. Do not hand it over again.', ['date' => $redemption->delivered_at->timezone(tenant()->timezone)->format('d/m/Y H:i'), 'name' => $redemption->deliveredBy?->name ?? '—']) }}</p>
                @elseif ($redemption->status === 'redeemed')
                    <form method="POST" action="{{ route('staff.redemption.deliver', $redemption->code) }}" class="sm:col-span-2" data-confirm="{{ __('Mark “:reward” as delivered? This can only be done once.', ['reward' => $redemption->reward->name]) }}">
                        @csrf
                        <button class="btn-primary w-full">{{ __('Mark as delivered') }}</button>
                    </form>
                @endif
            </div>
        @endisset
    </details>

    @if ($programs->isNotEmpty())
        <details class="card mt-4 p-4" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-slate-900">{{ __('Register a new customer at checkout') }}</summary>
            <form method="POST" action="{{ route('staff.enroll') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <x-ui.select name="loyalty_program_id" :label="__('Program')" :options="$programs" required class="sm:col-span-2" />
                <x-ui.input name="name" :label="__('Name')" required />
                <x-ui.input name="phone" type="tel" :label="__('Phone')" required inputmode="tel" />
                <x-ui.input name="email" type="email" :label="__('Email (optional)')" class="sm:col-span-2" />
                <x-ui.checkbox name="consent" :label="__('The customer accepted the program terms and the processing of their data')" class="sm:col-span-2" />
                <x-ui.checkbox name="marketing_whatsapp" :label="__('The customer accepts promotions by WhatsApp')" class="sm:col-span-2" />
                <button class="btn-primary sm:col-span-2">{{ __('Register and issue card') }}</button>
            </form>
        </details>
    @endif
</x-layouts.staff>
