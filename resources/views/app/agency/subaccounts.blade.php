<x-layouts.app :title="__('Sub-accounts')">
    @php
        $used = $children->count();
        $full = $used >= $seats;
        $pct = $seats > 0 ? min(100, (int) round($used / $seats * 100)) : 100;
        $statusColor = ['active' => 'green', 'trial' => 'blue', 'suspended' => 'red', 'canceled' => 'red'];
        $initials = fn (string $name) => mb_strtoupper(collect(preg_split('/\s+/u', trim($name)))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join(''));
    @endphp
    <x-ui.page-header :title="__('Sub-accounts')" :description="__('Each sub-account is a business with its own dashboard, customers and cards. You can step in to manage it without asking for its password; each entry is recorded in both audit logs.')" :back="route('app.agency.dashboard')" />

    <div class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:gap-8">
        <h2 class="font-semibold text-slate-900">{{ __('Your plan usage') }}</h2>
        <dl class="flex gap-8 text-sm">
            <div><dt class="text-slate-500">{{ __('Included seats') }}</dt><dd class="text-lg font-semibold text-slate-900">{{ number_format($seats) }}</dd></div>
            <div><dt class="text-slate-500">{{ __('In use') }}</dt><dd class="text-lg font-semibold text-slate-900">{{ number_format($used) }}</dd></div>
        </dl>
        <div class="flex-1">
            <div class="h-2.5 rounded-full bg-slate-100" role="progressbar" aria-label="{{ __('Sub-account seats in use') }}" aria-valuemin="0" aria-valuemax="{{ $seats }}" aria-valuenow="{{ $used }}">
                <div @class(['h-2.5 rounded-full', 'bg-red-500' => $full, 'bg-emerald-500' => ! $full]) style="width: {{ $pct }}%"></div>
            </div>
            @if ($extraPrice)
                <p class="mt-2 text-xs text-slate-500">{{ __('Additional sub-account: :price per month.', ['price' => money($extraPrice, $agency->subscription->plan->currency)]) }}
                    @if (\App\Billing\PayPal::enabled())
                        @can('billing.manage'){!! __('Buy it in <a href=":url" class="font-medium text-brand-700 underline underline-offset-2">Plan & billing</a> when you need it.', ['url' => e(route('app.billing'))]) !!}@else {{ __('The owner buys it in Plan & billing.') }}@endcan
                    @else
                        {{ __('Ask support for it when you need it.') }}
                    @endif
                </p>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            @if ($children->isEmpty())
                <x-ui.empty icon="building" :title="__('You have no sub-accounts yet')" :description="__('Create the first one with the form. Each business gets an active plan and its main branch.')" />
            @else
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Business') }}</th><th>{{ __('Created') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Status') }}</th><th class="text-right"><span class="sr-only">{{ __('Actions') }}</span></th></tr></thead>
                    <tbody>@foreach ($children as $child)
                        @php $sub = $child->subscription; @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-slate-900 text-xs font-semibold text-white" aria-hidden="true">{{ $initials($child->name) }}</span>
                                    <span class="min-w-0"><span class="block truncate font-medium text-slate-900">{{ $child->name }}</span>@if ($child->email)<span class="block truncate text-xs text-slate-500">{{ $child->email }}</span>@endif</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-slate-500">{{ $child->created_at->timezone($agency->timezone)->format('d/m/Y H:i') }}</td>
                            <td>{{ $sub?->plan?->name ?? '—' }}</td>
                            <td>@if ($sub)<x-ui.badge :color="$sub->blockedByAgency() ? 'red' : ($statusColor[$sub->status] ?? 'slate')">{{ __($sub->statusLabel()) }}</x-ui.badge>@endif</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('app.agency.subaccounts.enter', $child) }}">
                                    @csrf
                                    <button class="btn-secondary whitespace-nowrap" aria-label="{{ __('Enter and manage :name', ['name' => $child->name]) }}">{{ __('Enter') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </div>

        <form method="POST" action="{{ route('app.agency.subaccounts.store') }}" class="card card-body space-y-4 self-start">
            @csrf
            <div>
                <h2 class="font-semibold text-slate-900">{{ __('New sub-account') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('It is created active, with its main branch and in your same currency and time zone.') }}</p>
            </div>
            <x-ui.input name="name" :label="__('Store name')" required maxlength="120" />
            <x-ui.input name="owner_name" :label="__('Owner name')" maxlength="120" />
            <x-ui.input name="owner_email" type="email" :label="__('Owner email')" maxlength="190" :help="__('Optional. We send them a link to set their password.')" />
            @if ($full)
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ __('You’re already using all your plan’s seats.') }}</p>
            @endif
            <button class="btn-primary w-full" @disabled($full)><x-ui.icon name="plus" class="size-4" /> {{ __('Create sub-account') }}</button>
        </form>
    </div>
</x-layouts.app>
