{{-- Perfil en la barra superior: foto, nombre, Mi cuenta y Cerrar sesión. --}}
@php($user = auth()->user())
<details class="relative" data-dropdown>
    <summary class="flex h-10 cursor-pointer list-none items-center gap-2 rounded-full py-1 pl-1 pr-1 hover:bg-slate-100 sm:pr-2.5 [&::-webkit-details-marker]:hidden"
             aria-label="{{ __('My account') }}: {{ $user->name }}">
        <x-user-avatar :user="$user" size="size-8" class="bg-brand-600 text-sm text-white" />
        <span class="hidden max-w-40 truncate text-sm font-medium text-slate-700 md:block">{{ $user->name }}</span>
        <svg class="hidden size-3.5 text-slate-400 sm:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06 0L10 10.94l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.26a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
    </summary>
    <div class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
        <div class="flex items-center gap-3 px-3 pb-3 pt-2">
            <x-user-avatar :user="$user" size="size-11" class="bg-brand-600 text-base text-white" />
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                <p class="truncate text-xs text-slate-400">{{ $user->roleLabel() }}</p>
            </div>
        </div>
        <div class="border-t border-slate-100 pt-1.5">
            <a href="{{ route('profile.security') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                <x-ui.icon name="user" class="size-4 text-slate-500" />{{ __('My account') }}
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                    <x-ui.icon name="logout" class="size-4" />{{ __('Log out') }}
                </button>
            </form>
        </div>
    </div>
</details>
