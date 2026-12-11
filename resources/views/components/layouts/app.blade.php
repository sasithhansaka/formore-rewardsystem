@props(['title' => null])
@php
    $tenant = tenant();
    $subscription = $tenant?->subscription;
@endphp
<x-layouts.panel :title="$title" :nav="App\Support\Navigation::merchant(auth()->user())" :subtitle="$tenant?->name">
    <x-slot:header>{{ $title }}</x-slot:header>
    <x-slot:headerRight>
        <x-header-tools :links="App\Support\Navigation::quickLinks(auth()->user(), false)" />
        @if ($subscription)
            <a href="{{ auth()->user()->can('billing.manage') ? route('app.billing') : '#' }}" class="hidden items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 sm:inline-flex">
                {{ $subscription->plan->name }}
                <x-ui.badge :color="$subscription->isOperational() ? 'green' : 'red'">{{ __($subscription->statusLabel()) }}</x-ui.badge>
            </a>
        @endif
    </x-slot:headerRight>
    <x-slot:banner>
        @if ($actingTenant ?? null)
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 bg-sky-700 px-4 py-2 text-sm font-medium text-white sm:px-8" role="status">
                <x-ui.icon name="building" class="size-5 shrink-0" />
                <span>{{ __('You are managing “:business” from your agency.', ['business' => $actingTenant->name]) }}</span>
                <form method="POST" action="{{ route('app.agency.leave') }}" class="sm:ml-auto">
                    @csrf
                    <button class="rounded-md underline underline-offset-2 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">{{ __('Back to my agency') }}</button>
                </form>
            </div>
        @endif
        @if ($status = platform_setting('status_message'))
            <div class="bg-slate-900 px-4 py-2 text-sm text-white sm:px-8">{{ $status }}</div>
        @endif
        @if ($subscription && ! $subscription->isOperational())
            <div class="bg-red-600 px-4 py-2 text-sm font-medium text-white sm:px-8">
                {{ __('The subscription is not active: the account is read-only and no new customers can get your card.') }}
                @can('billing.manage') <a href="{{ route('app.billing') }}" class="underline">{{ __('View plan') }}</a> @endcan
            </div>
        @elseif ($subscription?->status === 'trial' && $subscription->trial_ends_at)
            <div class="bg-brand-600 px-4 py-2 text-sm text-white sm:px-8">
                @php($trialDays = max(0, (int) ceil(now()->diffInDays($subscription->trial_ends_at))))
                @php($trialEnd = $subscription->trial_ends_at->timezone($tenant->timezone)->format('d/m/Y'))
                {{ $trialDays === 1 ? __('Free trial: 1 day left (ends :date).', ['date' => $trialEnd]) : __('Free trial: :days days left (ends :date).', ['days' => $trialDays, 'date' => $trialEnd]) }}
            </div>
        @endif
    </x-slot:banner>
    {{ $slot }}
</x-layouts.panel>
