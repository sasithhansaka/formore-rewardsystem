{{--
    Acciones de una fila de Países y monedas: editar siempre (en el panel lateral; el enlace es la página de respaldo),
    quitar los agregados, restablecer los incluidos editados y quitar de la lista los incluidos (se pueden restablecer).
--}}
@php($payload = ['type' => $type, 'code' => $code, 'url' => route('admin.locations.update', [$type, $code])] + $item)
<div class="flex items-center justify-end gap-3 whitespace-nowrap text-xs font-medium">
    @if ($builtIn)<span class="text-slate-400">{{ $custom ? __('Edited') : __('Built-in') }}</span>@endif
    <a href="{{ route('admin.locations.edit', [$type, $code]) }}" class="text-brand-700 hover:underline" data-location-edit='@json($payload)'>{{ __('Edit') }}</a>
    @if ($custom)
        <form method="POST" action="{{ route('admin.locations.destroy', [$type, $code]) }}" data-location-delete data-no-lock
              data-confirm-text="{{ $builtIn ? __('Restore the original values of :code?', ['code' => $code]) : __('Remove :code?', ['code' => $code]) }}">
            @csrf @method('DELETE')
            <button class="{{ $builtIn ? 'text-slate-600' : 'text-red-600' }} hover:underline">{{ $builtIn ? __('Restore original') : __('Remove') }}</button>
        </form>
    @endif
    @if ($builtIn)
        <form method="POST" action="{{ route('admin.locations.hide', [$type, $code]) }}" data-location-delete data-no-lock
              data-confirm-text="{{ __('Remove :code from the list? Businesses will no longer be able to choose it; you can restore it later.', ['code' => $code]) }}">
            @csrf
            <button class="text-red-600 hover:underline">{{ __('Remove') }}</button>
        </form>
    @endif
</div>
