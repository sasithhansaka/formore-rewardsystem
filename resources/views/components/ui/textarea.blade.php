@props(['name', 'label' => null, 'value' => null, 'help' => null, 'rows' => 3])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', 'f_'.str_replace('.', '_', $key));
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="field-label">{{ $label }} @if ($attributes->has('required'))<span class="text-red-500" aria-hidden="true">*</span>@endif</label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except('class')->merge(['class' => 'field-input']) }} @error($key) aria-invalid="true" @enderror>{{ old($key, $value) }}</textarea>
    @error($key)<p class="field-error">{{ $message }}</p>@else @if ($help)<p class="field-help">{{ $help }}</p>@endif @enderror
</div>
