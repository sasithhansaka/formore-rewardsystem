@props(['title', 'description' => null, 'back' => null])
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" data-page-header>
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" data-page-back class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"><x-ui.icon name="arrow-left" class="size-4" /> {{ __('Go back') }}</a>
        @endif
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        @if ($description)<p class="mt-1 max-w-3xl text-sm text-slate-500">{{ $description }}</p>@endif
    </div>
    @if (isset($actions) && $actions->isNotEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
