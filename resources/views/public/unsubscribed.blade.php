<x-layouts.public :tenant="$tenant" :title="__('Unsubscribe confirmed')">
    <div class="rounded-3xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200">
        <span class="mx-auto grid size-12 place-items-center rounded-full bg-emerald-50 text-emerald-600"><x-ui.icon name="check" /></span>
        <h1 class="mt-4 text-xl font-bold text-slate-900">{{ __('Done, you will no longer receive promotions') }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $channel === 'email' ? __('You unsubscribed from :business promotions by email. Your card and your balance are still active.', ['business' => $tenant->name]) : __('You unsubscribed from :business promotions by WhatsApp. Your card and your balance are still active.', ['business' => $tenant->name]) }}</p>
    </div>
</x-layouts.public>
