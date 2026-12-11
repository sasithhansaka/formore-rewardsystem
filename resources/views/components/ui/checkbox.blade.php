@props(['name', 'label', 'checked' => false, 'value' => '1', 'help' => null])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', 'f_'.str_replace('.', '_', $key).(str_ends_with($name, '[]') ? '_'.$value : ''));
    $isChecked = str_ends_with($name, '[]')
        ? in_array((string) $value, array_map('strval', (array) old(rtrim($key, '.'), $checked ? [$value] : [])), true)
        : (bool) old($key, $checked);
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'flex items-start gap-3']) }}>
    @unless (str_ends_with($name, '[]'))<input type="hidden" name="{{ $name }}" value="0">@endunless
    <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($isChecked)
           {{ $attributes->except(['class', 'id'])->merge(['class' => 'mt-0.5 size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-600']) }}>
    <label for="{{ $id }}" class="text-sm text-slate-700">
        {{ $label }}
        @if ($help)<span class="block text-xs text-slate-500">{{ $help }}</span>@endif
        @error($key)<span class="block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
    </label>
</div>
