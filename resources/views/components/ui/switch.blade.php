@props(['name', 'label', 'description' => null, 'checked' => false])
{{-- Interruptor (checkbox con estilo de switch). Envía 0 si está apagado. Accesible con teclado y lector de pantalla. --}}
<label {{ $attributes->class('flex cursor-pointer items-start justify-between gap-4') }}>
    <span class="min-w-0">
        <span class="block text-sm font-medium text-slate-900">{{ $label }}</span>
        @if ($description)<span class="mt-0.5 block text-xs text-slate-500">{{ $description }}</span>@endif
        @error($name)<span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
    </span>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="peer sr-only" role="switch">
    <span aria-hidden="true" class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-200 transition peer-checked:bg-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 peer-focus-visible:ring-offset-2 after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
</label>
