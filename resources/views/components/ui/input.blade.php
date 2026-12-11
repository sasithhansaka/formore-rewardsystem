@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null, 'reveal' => true])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', 'f_'.str_replace('.', '_', $key));
    $current = $type === 'password' ? null : old($key, $value);
    // Contraseñas: botón para mostrar u ocultar lo escrito (:reveal="false" lo quita).
    $toggle = $type === 'password' && $reveal;
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="field-label">{{ $label }} @if ($attributes->has('required'))<span class="text-red-500" aria-hidden="true">*</span>@endif</label>@endif
    @if ($toggle)<div class="relative">@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}"
           {{ $attributes->except('class')->merge(['class' => 'field-input']) }}
           @if ($toggle) data-reveal-input style="padding-right: 2.75rem" @endif
           @error($key) aria-invalid="true" aria-describedby="{{ $id }}_error" @enderror>
    @if ($toggle)<x-ui.password-toggle :for="$id" /></div>@endif
    @error($key)<p id="{{ $id }}_error" class="field-error">{{ $message }}</p>@else @if ($help)<p class="field-help">{{ $help }}</p>@endif @enderror
</div>
