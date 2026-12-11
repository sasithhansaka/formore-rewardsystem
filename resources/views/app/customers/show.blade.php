<x-layouts.app :title="$customer->name">
    @php $tz = tenant()->timezone; @endphp
    <x-ui.page-header :title="$customer->name" :description="__('Customer since :date · Source: :source', ['date' => $customer->created_at->timezone($tz)->format('d/m/Y'), 'source' => __($customer->sourceLabel())]).($customer->branch ? ' · '.$customer->branch->name : '')" :back="route('app.customers.index')">
        <x-slot:actions>
            @if ($customer->rfm_segment)<x-ui.badge color="brand" class="px-3 py-1">{{ __(config('loyalty.rfm_segments.'.$customer->rfm_segment) ?? $customer->rfm_segment) }}</x-ui.badge>@endif
            @if (! $customer->anonymized_at && ($customer->phone || $customer->email))
                @can('coupons.manage')
                    <a data-offcanvas href="{{ route('app.coupons.create', ['customer' => $customer->id]) }}" class="btn-secondary"><x-ui.icon name="ticket" class="size-4" /> {{ __('Create personal coupon') }}</a>
                @endcan
            @endif
            @can('customers.privacy')
                <a data-no-ajax href="{{ route('app.customers.data', $customer) }}" class="btn-secondary"><x-ui.icon name="download" class="size-4" /> {{ __('Export data') }}</a>
                <form method="POST" action="{{ route('app.customers.anonymize', $customer) }}" data-confirm="{{ __('Name, phone, email, birthday and notes will be deleted, and their cards will be revoked. This can’t be undone. Continue?') }}">
                    @csrf<button class="btn-danger">{{ __('Delete personal data') }}</button>
                </form>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-ui.stat :label="__('Total spent')" :value="money($stats['total'])" />
        <x-ui.stat :label="__('Purchases')" :value="number_format($stats['purchases'])" />
        <x-ui.stat :label="__('Average ticket')" :value="money($stats['avg_ticket'])" />
        <x-ui.stat :label="__('Last visit')" :value="$stats['last_at']?->timezone($tz)->format('d/m/Y') ?? '—'" :hint="$stats['last_at']?->diffForHumans()" />
        <x-ui.stat :label="__('Frequency')" :value="$stats['frequency'] !== null ? __(':count / month', ['count' => $stats['frequency']]) : '—'" :hint="__('Purchases per month since the first one')" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Cards and programs') }}</h2>
                @forelse ($customer->cards as $card)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 last:border-0">
                        <div>
                            <p class="font-medium text-slate-900">{{ $card->program->name }} <span class="text-xs font-normal text-slate-500">· {{ __($card->program->typeLabel()) }}</span></p>
                            <p class="font-mono text-xs text-slate-500">{{ $card->serial }} · {{ __($card->statusLabel()) }}{{ $card->tier ? ' · '.__('Tier :name', ['name' => $card->tier->name]) : '' }}{{ $card->expires_at ? ' · '.__('expires :date', ['date' => $card->expires_at->timezone($tz)->format('d/m/Y')]) : '' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($card->engine()->unit() !== 'none')<span class="text-lg font-semibold text-slate-900">{{ $card->engine()->formatUnits((int) $card->balance) }}</span>@endif
                            @can('cards.operate')<a href="{{ route('staff.card', $card->serial) }}" class="btn-secondary text-xs">{{ __('Operate') }}</a>@endcan
                            @if (! app()->isProduction())<a href="{{ route('app.cards.apple-preview', $card) }}" class="btn-ghost text-xs" title="{{ __('Unsigned pass for debugging') }}">pass.json</a>@endif
                        </div>
                    </div>
                    @can('cards.reverse')
                        <details class="border-b border-slate-100 bg-slate-50/60 px-5 py-3 text-sm last:border-0">
                            <summary class="cursor-pointer text-slate-600">{{ __('Manual balance adjustment') }}</summary>
                            <form method="POST" action="{{ route('app.cards.adjust', $card) }}" class="mt-3 grid gap-2 sm:grid-cols-[120px_1fr_auto] sm:items-end" data-confirm="{{ __('The adjustment is recorded and audited. Continue?') }}">
                                @csrf
                                <x-ui.input name="units" type="number" :label="__('Quantity (±)')" required />
                                <x-ui.input name="reason" :label="__('Reason')" required minlength="5" />
                                <button class="btn-secondary">{{ __('Adjust') }}</button>
                            </form>
                        </details>
                    @endcan
                    @can('customers.manage')
                        @if ($card->engine()->usesTiers())
                            {{-- Mismos servicios que la API (nivel y reposición de usos); cada cambio queda en la auditoría. --}}
                            <details class="border-b border-slate-100 bg-slate-50/60 px-5 py-3 text-sm last:border-0">
                                <summary class="cursor-pointer text-slate-600">{{ $card->program->type === 'membership' ? __('Tier and uses') : __('Change tier') }}</summary>
                                <div class="mt-3 space-y-4">
                                    @if ($card->program->tiers->isNotEmpty())
                                        <form method="POST" action="{{ route('app.cards.tier', $card) }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            <x-ui.select name="tier_id" :label="__('Tier')" :options="$card->program->tiers->pluck('name', 'id')" :value="$card->program_tier_id" :placeholder="__('No tier')" class="min-w-0 flex-1" :id="'card_'.$card->id.'_tier'" />
                                            <button class="btn-secondary">{{ __('Change tier') }}</button>
                                        </form>
                                        @if ($card->program->type !== 'membership' || $card->program->cfg('auto_tier_by_spend'))
                                            <p class="text-xs text-slate-500">{{ __('The program moves customers up a tier based on spend: the next purchase may place them again.') }}</p>
                                        @endif
                                    @else
                                        <p class="text-xs text-slate-500">{{ __('This program has no tiers yet. Create them on the program page.') }}</p>
                                    @endif
                                    @if ($card->program->type === 'membership')
                                        <form method="POST" action="{{ route('app.cards.restore-uses', $card) }}" class="flex flex-wrap items-center justify-between gap-2" data-confirm="{{ __('The period’s uses will be topped up and recorded. Continue?') }}">
                                            @csrf
                                            <p class="text-xs text-slate-500">{{ __('Tops up uses to the :count included in their tier, without changing the validity.', ['count' => $card->engine()->includedUses($card)]) }}</p>
                                            <button class="btn-secondary">{{ __('Restore uses') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </details>
                        @endif
                    @endcan
                @empty
                    <x-ui.empty icon="card" :title="__('No cards')" />
                @endforelse
            </section>

            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Activity') }}</h2>
                <ol class="divide-y divide-slate-100">
                    @forelse ($timeline as $item)
                        <li class="flex gap-3 px-5 py-3 text-sm">
                            <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-500"><x-ui.icon :name="$item['icon']" class="size-4" /></span>
                            <div class="min-w-0 flex-1"><p class="text-slate-800">{{ $item['title'] }}</p><p class="truncate text-xs text-slate-500">{{ $item['detail'] }}</p></div>
                            <time class="shrink-0 text-xs text-slate-400">{{ $item['at']->timezone($tz)->format('d/m/Y H:i') }}</time>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-slate-500">{{ __('No activity.') }}</li>
                    @endforelse
                </ol>
            </section>
        </div>

        <div class="space-y-6">
            @can('customers.manage')
                <form method="POST" action="{{ route('app.customers.update', $customer) }}" class="card card-body space-y-4">
                    @csrf @method('PUT')
                    <h2 class="font-semibold text-slate-900">{{ __('Profile') }}</h2>
                    <x-ui.input name="name" :label="__('Name')" :value="$customer->name" required />
                    <x-ui.input name="phone" :label="__('Phone')" :value="$customer->phone" />
                    <x-ui.input name="email" type="email" :label="__('Email')" :value="$customer->email" />
                    <x-ui.input name="birthday" type="date" :label="__('Birthday')" :value="$customer->birthday?->toDateString()" />
                    <x-ui.input name="tags" :label="__('Tags')" :value="implode(', ', $customer->tags ?? [])" :help="__('Comma-separated. E.g.: vip, wholesale')" />
                    <button class="btn-secondary w-full">{{ __('Save') }}</button>
                </form>
            @else
                <div class="card card-body space-y-2 text-sm">
                    <h2 class="font-semibold text-slate-900">{{ __('Profile') }}</h2>
                    <p>{{ $customer->maskedPhone() }}</p>
                </div>
            @endcan

            @if (! empty($customer->custom_fields))
                @php
                    // Etiquetas definidas en el formulario de inscripción de sus programas (config.form_fields).
                    $fieldLabels = $customer->cards->flatMap(fn ($c) => $c->program->config['form_fields'] ?? [])->pluck('label', 'key');
                @endphp
                <div class="card card-body text-sm">
                    <h2 class="font-semibold text-slate-900">{{ __('Form details') }}</h2>
                    <dl class="mt-3 space-y-2">
                        @foreach ($customer->custom_fields as $fieldKey => $fieldValue)
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">{{ $fieldLabels[$fieldKey] ?? \Illuminate\Support\Str::headline($fieldKey) }}</dt>
                                <dd class="break-all text-right text-slate-900">{{ is_scalar($fieldValue) ? $fieldValue : json_encode($fieldValue) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif

            <div class="card card-body text-sm">
                <h2 class="font-semibold text-slate-900">{{ __('Communications') }}</h2>
                <ul class="mt-3 space-y-2">
                    <li class="flex justify-between"><span>{{ __('WhatsApp promotions') }}</span><x-ui.badge :color="$customer->marketing_whatsapp ? 'green' : 'slate'">{{ $customer->marketing_whatsapp ? __('Opted in') : __('Opted out') }}</x-ui.badge></li>
                    <li class="flex justify-between"><span>{{ __('Email promotions') }}</span><x-ui.badge :color="$customer->marketing_email ? 'green' : 'slate'">{{ $customer->marketing_email ? __('Opted in') : __('Opted out') }}</x-ui.badge></li>
                </ul>
                <p class="mt-3 text-xs text-slate-500">{{ __('The customer manages these permissions from their card or with the unsubscribe link. The full history is in “Activity”.') }}</p>
            </div>

            @can('customers.notes')
                <div class="card card-body">
                    <h2 class="font-semibold text-slate-900">{{ __('Internal notes') }}</h2>
                    <ul class="mt-3 space-y-3">
                        @foreach ($customer->notes->sortByDesc('id') as $note)
                            <li class="rounded-lg bg-amber-50 p-3 text-sm text-amber-950"><p class="whitespace-pre-line">{{ $note->body }}</p><p class="mt-1 text-xs text-amber-700">{{ $note->user?->name }} · {{ $note->created_at->timezone($tz)->format('d/m/Y H:i') }}</p></li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('app.customers.notes.store', $customer) }}" class="mt-3 space-y-2">
                        @csrf
                        <x-ui.textarea name="body" rows="2" :placeholder="__('Visible to the team only')" />
                        <button class="btn-secondary w-full">{{ __('Add note') }}</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
</x-layouts.app>
