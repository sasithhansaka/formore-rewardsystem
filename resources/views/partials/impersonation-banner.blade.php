{{-- Autologin del superadmin (Admin\UserController::impersonate): franja fija para no olvidar en qué cuenta se está. --}}
@if (session('impersonator'))
    <div class="flex flex-wrap items-center gap-3 bg-rose-600 px-4 py-2 text-sm font-medium text-white sm:px-8" role="status">
        <x-ui.icon name="shield" /> {{ __('You signed in as :name (:email) from the superadmin console. Everything you do is recorded in the audit log under your user.', ['name' => auth()->user()->name, 'email' => auth()->user()->email]) }}
        <form method="POST" action="{{ route('impersonate.leave') }}" class="ml-auto">@csrf<button class="rounded-md bg-white/15 px-2.5 py-1 underline-offset-2 hover:bg-white/25 hover:underline">{{ __('Back to superadmin') }}</button></form>
    </div>
@endif
