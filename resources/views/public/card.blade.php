<x-layouts.public :tenant="$tenant" :title="$program->name" :color="$program->designValue('background_color')">
    @unless ($card->isUsable())
        <div class="mb-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ __('This card is :status.', ['status' => mb_strtolower(__($card->expires_at?->isPast() ? \App\Models\LoyaltyCard::STATUSES['expired'] : $card->statusLabel()))]) }}</div>
    @endunless

    {{-- data-card-live: prize-game.js los vuelve a pedir tras jugar, para ver al instante los sellos o puntos ganados. --}}
    <div data-card-live="pass"><x-ui.pass-preview :program="$program" :card="$card" /></div>

    @if ($card->isUsable())
        <div class="mt-5 grid gap-3">
            @if ($appleReady)
                <a href="{{ route('public.card.apple', $card->public_token) }}" class="flex items-center justify-center gap-2 rounded-xl bg-black px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    <x-ui.icon name="wallet" /> {{ __('Add to Apple Wallet') }}
                </a>
            @endif
            @if ($googleReady)
                <a href="{{ route('public.card.google', $card->public_token) }}" class="flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-slate-900 shadow-sm ring-1 ring-slate-300 hover:bg-slate-50">
                    <x-ui.icon name="wallet" /> {{ __('Save to Google Wallet') }}
                </a>
            @endif
            @if (! $appleReady && ! $googleReady)
                <p class="rounded-xl bg-white px-4 py-3 text-center text-sm text-slate-600 ring-1 ring-slate-200">{{ __('Show this QR code at checkout. Bookmark this page or add it to your home screen.') }}</p>
            @endif
        </div>
    @endif

    @if ($game)
        {{-- Juego de premios (Marketing › Juegos de premios): el servidor decide el premio; prize-game.js lo anima. Sin JS,
             el botón envía el formulario y el resultado llega como aviso. --}}
        <section class="mt-6 rounded-3xl bg-white p-5 text-center shadow-sm ring-1 ring-slate-200" data-prize-game="{{ $game['style'] }}"
                 data-text-error="{{ __('We could not play right now. Reload the page and try again.') }}">
            @if ($game['pending'])
                <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--tenant)">{{ $game['name'] }}</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $game['style'] === 'wheel' ? __('Spin the wheel!') : __('Scratch and win!') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Your visit earned you a chance to win a prize.') }}</p>
                @if ($game['style'] === 'wheel')
                    @php $count = count($game['slices']); $seg = 360 / $count; @endphp
                    <div class="relative mx-auto mt-5 size-64">
                        <span class="absolute -top-1 left-1/2 z-10 -translate-x-1/2 border-x-[12px] border-t-[20px] border-x-transparent" style="border-top-color: var(--tenant)" aria-hidden="true"></span>
                        <div data-wheel class="relative size-full rounded-full shadow-md" style="border: 6px solid var(--tenant); background: conic-gradient({{ collect($game['slices'])->keys()->map(fn ($i) => ($i % 2 ? '#fff' : 'color-mix(in srgb, var(--tenant) 22%, #fff)').' '.($i * $seg).'deg '.(($i + 1) * $seg).'deg')->join(', ') }})">
                            @foreach ($game['slices'] as $i => $slice)
                                <span data-slice class="absolute left-1/2 top-1/2 w-[6.2rem] truncate text-left text-[11px] font-semibold text-slate-800" style="transform: rotate({{ ($i + 0.5) * $seg - 90 }}deg) translateX(1.6rem); transform-origin: 0 50%; margin-top: -0.5em">{{ $slice }}</span>
                            @endforeach
                            <span class="absolute left-1/2 top-1/2 size-8 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white shadow ring-4" style="--tw-ring-color: var(--tenant)" aria-hidden="true"></span>
                        </div>
                    </div>
                    <p class="sr-only">{{ __('Prizes on the wheel: :prizes', ['prizes' => implode(', ', $game['slices'])]) }}</p>
                @else
                    <div class="relative mx-auto mt-5 h-36 w-full max-w-xs overflow-hidden rounded-2xl ring-1 ring-slate-200" style="background: color-mix(in srgb, var(--tenant) 12%, #fff)">
                        <div data-scratch-prize class="absolute inset-0 grid place-items-center p-4 text-lg font-bold text-slate-900"></div>
                        <canvas data-scratch class="absolute inset-0 size-full touch-none" data-label="{{ __('Scratch here') }}" aria-hidden="true"></canvas>
                    </div>
                @endif
                <form method="POST" action="{{ route('public.card.play', $card->public_token) }}" data-play-form>
                    @csrf
                    <button class="btn mt-5 w-full text-white" style="background: var(--tenant)">{{ $game['style'] === 'wheel' ? __('Spin') : __('Scratch') }}</button>
                </form>
                <div data-play-result class="mt-4 rounded-2xl bg-slate-50 p-4" role="status" aria-live="polite" hidden>
                    <p data-result-title class="font-semibold text-slate-900"></p>
                    <p data-result-code class="mt-2 font-mono text-2xl font-bold tracking-widest text-slate-900" hidden></p>
                    <p data-result-text class="mt-1 text-sm text-slate-600"></p>
                </div>
            @endif
            @if ($game['won'])
                <div class="{{ $game['pending'] ? 'mt-6 border-t border-slate-100 pt-5' : '' }} text-left">
                    <h2 class="font-semibold text-slate-900">{{ __('Your prizes') }}</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($game['won'] as $prize)
                            <li class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm">
                                <span><span class="font-medium text-slate-900">{{ $prize['label'] }}</span>
                                    <span class="block text-xs text-slate-500">{{ __('Show the code at checkout before :date.', ['date' => $prize['until']->timezone($tenant->timezone)->format('d/m/Y')]) }}</span></span>
                                <span class="shrink-0 whitespace-nowrap font-mono font-bold tracking-wider text-slate-900">{{ $prize['code'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    @if ($rewards->isNotEmpty())
        <section class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200" data-card-live="rewards">
            <h2 class="font-semibold text-slate-900">{{ __('Rewards') }}</h2>
            <ul class="mt-3 space-y-3">
                @foreach ($rewards as $reward)
                    @php $pct = min(100, round($card->balance / max(1, $reward->cost) * 100)); @endphp
                    <li>
                        <div class="flex justify-between text-sm"><span class="font-medium text-slate-800">{{ $reward->name }}</span><span class="text-slate-500">{{ $engine->formatUnits($reward->cost) }}</span></div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" style="width: {{ $pct }}%; background: var(--tenant)"></div></div>
                        <p class="mt-1 text-xs {{ $pct >= 100 ? 'font-semibold text-emerald-700' : 'text-slate-500' }}">{{ $pct >= 100 ? __('Available! Ask for it at checkout.') : __(':units to go', ['units' => $engine->formatUnits($reward->cost - $card->balance)]) }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($reviewUrl)
        {{-- Reseñas de Google (Configuración › Reseñas de Google): el enlace cuenta el toque y abre Google. --}}
        <section class="mt-6 rounded-3xl bg-white p-5 text-center shadow-sm ring-1 ring-slate-200" data-review>
            <p class="text-2xl tracking-widest text-amber-400" aria-hidden="true">★★★★★</p>
            <h2 class="mt-1 font-semibold text-slate-900">{{ __('How was your visit?') }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ __('Your review on Google helps :business a lot. It only takes a minute.', ['business' => $tenant->name]) }}</p>
            <a href="{{ $reviewUrl }}" target="_blank" rel="noopener" class="btn mt-4 w-full bg-slate-900 text-white hover:bg-slate-700">{{ __('Review us on Google') }}</a>
        </section>
    @endif

    @if ($referralUrl)
        <section class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="font-semibold text-slate-900">{{ __('Invite a friend') }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ __('When your friend makes their first purchase, you both get a reward.') }}</p>
            <div class="mt-3 flex gap-2">
                <a href="https://wa.me/?text={{ urlencode(__('Join me at :program from :business: :url', ['program' => $program->name, 'business' => $tenant->name, 'url' => $referralUrl])) }}" target="_blank" rel="noopener" class="btn flex-1 bg-emerald-600 text-white hover:bg-emerald-700">WhatsApp</a>
                <button type="button" class="btn-secondary flex-1" data-copy="{{ $referralUrl }}">{{ __('Copy link') }}</button>
            </div>
        </section>
    @endif

    <section class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200" data-card-live="transactions">
        <h2 class="font-semibold text-slate-900">{{ __('Latest transactions') }}</h2>
        @forelse ($transactions as $tx)
            <div class="flex items-center justify-between border-b border-slate-100 py-2.5 text-sm last:border-0">
                <div><p class="text-slate-800">{{ $tx->description ?? __($tx->typeLabel()) }}</p><p class="text-xs text-slate-400">{{ $tx->created_at->timezone($tenant->timezone)->format('d/m/Y H:i') }}</p></div>
                @if ($engine->unit() !== 'none')<span class="font-medium {{ $tx->amount >= 0 ? 'text-emerald-700' : 'text-slate-600' }}">{{ $tx->amount > 0 ? '+' : '' }}{{ $engine->formatUnits((int) $tx->amount, $tenant->currency) }}</span>@endif
            </div>
        @empty
            <p class="mt-2 text-sm text-slate-500">{{ __('No transactions yet.') }}</p>
        @endforelse
    </section>

    <details class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <summary class="cursor-pointer font-semibold text-slate-900">{{ __('Communications and privacy') }}</summary>
        <form method="POST" action="{{ route('public.card.preferences', $card->public_token) }}" class="mt-4 space-y-3">
            @csrf
            <x-ui.checkbox name="marketing_whatsapp" :label="__('Receive promotions by WhatsApp')" :checked="$card->customer->marketing_whatsapp" />
            <x-ui.checkbox name="marketing_email" :label="__('Receive promotions by email')" :checked="$card->customer->marketing_email" />
            <button class="btn-secondary w-full">{{ __('Save preferences') }}</button>
        </form>
        <p class="mt-4 text-xs text-slate-500">{{ __('To get a copy of your data or ask for it to be deleted, contact :business. Do not share the link to this page: it works as your access key.', ['business' => $tenant->name.($tenant->email ? ' ('.$tenant->email.')' : '')]) }}</p>
    </details>
</x-layouts.public>
