@props(['title' => null, 'branch' => null])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>@include('partials.head', ['title' => $title])</head>
<body class="min-h-full bg-slate-100">
<header class="sticky top-0 z-30 bg-slate-950 text-white">
    <div class="mx-auto flex max-w-3xl items-center gap-3 px-4 py-3">
        <a href="{{ route('staff.scan') }}" class="flex items-center gap-2 font-semibold"><x-ui.icon name="qr" /> {{ __('Checkout') }}</a>
        <span class="truncate text-sm text-slate-400">{{ tenant()->name }}</span>
        <div class="ml-auto flex items-center gap-2">
            <x-locale-switcher compact class="text-xs text-slate-400" />
            @php $branches = auth()->user()->allowedBranches(); @endphp
            <form method="POST" action="{{ route('staff.branch') }}">
                @csrf
                <label class="sr-only" for="branch_id">{{ __('Branch') }}</label>
                <select id="branch_id" name="branch_id" onchange="this.form.submit()" class="rounded-lg border-0 bg-white/10 py-1.5 pl-3 pr-8 text-sm text-white focus:ring-2 focus:ring-white/40">
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}" @selected($branch?->id === $b->id) class="text-slate-900">{{ $b->name }}</option>
                    @endforeach
                </select>
            </form>
            @if (auth()->user()->role !== 'cashier' || count(array_diff(auth()->user()->abilityList(), ['cards.operate'])) > 0)
                <a href="{{ route('app.dashboard') }}" class="rounded-lg px-2 py-1.5 text-sm text-slate-300 hover:bg-white/10" title="{{ __('Dashboard') }}"><x-ui.icon name="home" /></a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-lg px-2 py-1.5 text-slate-300 hover:bg-white/10" title="{{ __('Log out') }}"><x-ui.icon name="logout" /></button></form>
        </div>
    </div>
</header>
@include('partials.impersonation-banner')
<main class="mx-auto max-w-3xl px-4 py-5">
    <x-ui.flash />
    {{ $slot }}
</main>
</body>
</html>
