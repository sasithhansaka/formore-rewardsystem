@props(['icon' => 'card', 'title', 'description' => null])
<div class="px-6 py-14 text-center">
    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon :name="$icon" class="size-6" /></span>
    <h3 class="mt-4 text-sm font-semibold text-slate-900">{{ $title }}</h3>
    @if ($description)<p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">{{ $description }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-6 flex justify-center gap-2">{{ $slot }}</div>@endif
</div>
