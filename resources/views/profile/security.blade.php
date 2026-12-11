<x-dynamic-component :component="$user->is_superadmin ? 'layouts.admin' : 'layouts.app'" :title="__('My account')">
    <x-ui.page-header :title="__('My account')" :description="$user->email" />
    <div class="card card-body mb-6 flex max-w-5xl flex-wrap items-center gap-5">
        <x-user-avatar :user="$user" size="size-20" class="bg-brand-600 text-3xl text-white" />
        <div class="min-w-0 flex-1">
            <h2 class="font-semibold text-slate-900">{{ __('Profile photo') }}</h2>
            <p class="text-sm text-slate-500">{{ $user->name }} · {{ $user->roleLabel() }}</p>
            <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
                @csrf
                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" required aria-label="{{ __('Profile photo') }}"
                       class="max-w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                <button class="btn-primary">{{ $user->avatar_path ? __('Change photo') : __('Upload photo') }}</button>
            </form>
            @error('photo')<p class="field-error">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-400">{{ __('PNG, JPG or WebP, up to 1 MB. It appears at the top of the panel.') }}</p>
        </div>
        @if ($user->avatar_path)
            <form method="POST" action="{{ route('profile.photo.remove') }}" data-confirm="{{ __('Remove the photo?') }}">
                @csrf @method('DELETE')
                <button class="btn-ghost text-red-600">{{ __('Remove photo') }}</button>
            </form>
        @endif
    </div>
    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('user-password.update') }}" class="card card-body space-y-4">
            @csrf @method('PUT')
            <h2 class="font-semibold text-slate-900">{{ __('Change password') }}</h2>
            @if (session('status') === 'password-updated')<p class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ __('Password updated.') }}</p>@endif
            <x-ui.input name="current_password" type="password" :label="__('Current password')" autocomplete="current-password" />
            @error('current_password', 'updatePassword')<p class="field-error">{{ $message }}</p>@enderror
            <x-ui.input name="password" type="password" :label="__('New password')" autocomplete="new-password" />
            @error('password', 'updatePassword')<p class="field-error">{{ $message }}</p>@enderror
            <x-ui.input name="password_confirmation" type="password" :label="__('Confirm')" autocomplete="new-password" />
            <button class="btn-primary">{{ __('Update') }}</button>
        </form>

        <div class="card card-body space-y-4">
            <h2 class="font-semibold text-slate-900">{{ __('Two-step verification') }}</h2>
            <p class="text-sm text-slate-500">{{ __('Recommended for owners, admins and superadmins. Use an app such as Google Authenticator or 1Password.') }}</p>
            @if (! $user->two_factor_secret)
                <form method="POST" action="{{ route('two-factor.enable') }}">@csrf<button class="btn-primary">{{ __('Enable 2FA') }}</button></form>
            @else
                @if (! $user->two_factor_confirmed_at)
                    <p class="text-sm text-slate-700">{{ __('Scan the code with your app and confirm with the 6-digit code:') }}</p>
                    <div class="w-48 rounded-lg bg-white p-2 ring-1 ring-slate-200 [&_svg]:h-auto [&_svg]:w-full">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex gap-2">
                        @csrf
                        <input name="code" class="field-input" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" required>
                        <button class="btn-primary">{{ __('Confirm') }}</button>
                    </form>
                    @error('code', 'confirmTwoFactorAuthentication')<p class="field-error">{{ $message }}</p>@enderror
                @else
                    <x-ui.badge color="green">{{ __('2FA enabled') }}</x-ui.badge>
                    <details class="text-sm"><summary class="cursor-pointer text-slate-700">{{ __('View recovery codes') }}</summary>
                        <ul class="mt-2 grid grid-cols-2 gap-1 font-mono text-xs">@foreach ($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach</ul>
                    </details>
                @endif
                <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="{{ __('Turn off two-step verification?') }}">@csrf @method('DELETE')<button class="btn-ghost text-red-600">{{ __('Disable 2FA') }}</button></form>
            @endif
        </div>
    </div>
</x-dynamic-component>
