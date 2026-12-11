{{-- Autologin: entra al panel como este usuario (pide la contraseña reciente; queda en la auditoría). --}}
@if ($user && ! $user->is_superadmin && $user->is_active && $user->tenant_id)
    <form method="POST" action="{{ route('admin.users.impersonate', $user) }}" data-confirm="{{ __('Log in as :email? You will see and do the same as that person; it is recorded in the audit log.', ['email' => $user->email]) }}">
        @csrf
        <button class="btn-secondary px-2.5 py-1 text-xs" aria-label="{{ __('Log in as :email', ['email' => $user->email]) }}">{{ __('Impersonate') }}</button>
    </form>
@endif
