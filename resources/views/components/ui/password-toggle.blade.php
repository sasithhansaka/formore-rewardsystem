{{--
    Botón para mostrar u ocultar una contraseña. Va dentro de un contenedor "relative" junto al <input data-reveal-input>.
    El comportamiento está en resources/js/app.js ([data-reveal-toggle]); al enviar el formulario el campo vuelve a ocultarse.
--}}
@props(['for'])
<button type="button" data-reveal-toggle aria-controls="{{ $for }}" aria-pressed="false" aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}"
        class="absolute inset-y-0 right-0 grid w-11 place-items-center rounded-r-lg text-slate-400 hover:text-slate-700 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600">
    <x-ui.icon name="eye" class="size-5" data-reveal-icon="show" />
    <x-ui.icon name="eye-slash" class="size-5" data-reveal-icon="hide" hidden />
</button>
