{{-- Campos de configuración del tipo de programa (definidos en App\Loyalty\Types\*::fields()). --}}
@php $currency = tenant()->currency; @endphp
<div class="grid gap-5 sm:grid-cols-2">
    @foreach ($engine->fields() as $key => $f)
        @php $value = isset($program) ? $engine->formValue($program, $key) : ($f['type'] === 'money' ? $f['default'] / 100 : $f['default']); @endphp
        @switch($f['type'])
            @case('select')
                <x-ui.select name="config[{{ $key }}]" :label="__($f['label'])" :options="collect($f['options'])->map(fn ($o) => __($o))" :value="$value" :help="isset($f['help']) ? __($f['help']) : null" />
                @break
            @case('bool')
                <x-ui.checkbox name="config[{{ $key }}]" :label="__($f['label'])" :checked="(bool) $value" class="sm:col-span-2" />
                @break
            @case('text')
                <x-ui.input name="config[{{ $key }}]" :label="__($f['label'])" :value="$value" :help="isset($f['help']) ? __($f['help']) : null" maxlength="150" />
                @break
            @default
                <x-ui.input name="config[{{ $key }}]" type="number" :label="__($f['label']).($f['type'] === 'money' ? ' ('.$currency.')' : ($f['type'] === 'percent' ? ' (%)' : ''))"
                            :value="$value" :help="isset($f['help']) ? __($f['help']) : null" :step="$f['type'] === 'int' ? 1 : '0.01'" min="0" />
        @endswitch
    @endforeach
</div>
