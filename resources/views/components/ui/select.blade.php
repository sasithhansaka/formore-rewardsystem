@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null])
@php
    $key = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $id = $attributes->get('id', 'f_'.str_replace('.', '_', $key));
    $current = old($key, $value);
    $multiple = $attributes->has('multiple');
    $isSelected = fn ($v) => $multiple ? in_array((string) $v, array_map('strval', (array) $current), true) : (string) $v === (string) $current;
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="field-label">{{ $label }} @if ($attributes->has('required'))<span class="text-red-500" aria-hidden="true">*</span>@endif</label>@endif
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'field-input']) }} @error($key) aria-invalid="true" @enderror>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected($isSelected($optValue))>{{ $optLabel }}</option>
        @endforeach
    </select>
    @error($key)<p class="field-error">{{ $message }}</p>@else @if ($help)<p class="field-help">{{ $help }}</p>@endif @enderror
</div>
