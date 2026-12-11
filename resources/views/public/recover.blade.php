<x-layouts.public :tenant="$tenant" :title="__('Recover my card')">
    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h1 class="text-xl font-bold text-slate-900">{{ __('Recover your card') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('Enter the phone number or email you signed up with. We will send the link to that same contact.') }}</p>
        <form method="POST" action="{{ route('public.recover', $tenant) }}" class="mt-5 space-y-4">
            @csrf
            <x-ui.input name="contact" :label="__('Phone or email')" required autocomplete="tel" />
            <button class="btn btn-lg w-full text-white" style="background: var(--tenant)">{{ __('Send me the link') }}</button>
        </form>
        <p class="mt-4 text-xs text-slate-500">{{ __('Changed your number and did not register an email? Ask the staff at :business for help.', ['business' => $tenant->name]) }}</p>
    </div>
</x-layouts.public>
