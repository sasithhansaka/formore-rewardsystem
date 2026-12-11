@props(['title' => null])
<x-layouts.panel :title="$title" :nav="App\Support\Navigation::admin()" :subtitle="__('Superadmin console')">
    <x-slot:header>{{ $title }}</x-slot:header>
    <x-slot:headerRight>
        <x-header-tools :links="App\Support\Navigation::quickLinks(auth()->user(), true)" />
        @if (config('app.demo'))<span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900 ring-1 ring-amber-300">{{ __('Demo · read-only') }}</span>@endif
        <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white">Superadmin</span>
    </x-slot:headerRight>
    {{ $slot }}
</x-layouts.panel>
