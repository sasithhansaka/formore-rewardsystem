<x-layouts.guest :title="__('Sign in')">
    <x-slot:intro>{{ __('Good to see you again. Log in with your email and password.') }}</x-slot:intro>
    @if (session('status'))<p class="mb-5 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700" role="status">{{ session('status') }}</p>@endif
    @if (config('app.demo'))
        <div class="mb-6 rounded-xl bg-indigo-50 p-4 ring-1 ring-indigo-200" data-demo-accounts>
            <p class="text-sm font-semibold text-indigo-900">{{ __('Demo: choose a test account') }}</p>
            <p class="mt-0.5 text-xs text-indigo-800">{!! __('Password for all of them: <code>:password</code>. The superadmin panel is read-only.', ['password' => e(\Database\Seeders\DemoSeeder::PASSWORD)]) !!}</p>
            <div class="mt-3 grid gap-2">
                @foreach (\Database\Seeders\DemoSeeder::ACCOUNTS as $email => $label)
                    <button type="button" class="flex items-center justify-between rounded-lg bg-white px-3 py-2 text-left text-sm ring-1 ring-indigo-200 hover:ring-indigo-400"
                            data-demo-login="{{ $email }}" data-password="{{ \Database\Seeders\DemoSeeder::PASSWORD }}">
                        <span class="font-medium text-slate-900">{{ __($label) }}</span><span class="text-xs text-slate-500">{{ $email }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" :label="__('Email address')" required autofocus autocomplete="username" />
        <x-ui.input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.checkbox name="remember" :label="__('Remember me')" />
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">{{ __('Forgot your password?') }}</a>
        </div>
        <button class="btn-primary btn-lg w-full">{{ __('Log in now') }}</button>
    </form>
    <p class="mt-8 border-t border-slate-200 pt-6 text-center text-sm text-slate-600">
        {{ __("Don't have an account yet?") }} <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700">{{ __('Create your program for free') }}</a>
    </p>
</x-layouts.guest>
