{{-- Filtro de periodo del tablero y la clasificación. $route: ruta actual; $keep: otros parámetros a conservar. --}}
@php
    $keep ??= [];
    $tz = tenant()->timezone;
    $today = now($tz)->toDateString();
    $current = [$metrics->from->toDateString(), $metrics->to->toDateString()];
    $presets = ['Today' => 0, '7 days' => 6, '30 days' => 29, '12 months' => 364];
@endphp
<form method="GET" action="{{ route($route) }}" class="card mb-6 flex flex-col gap-4 p-4 lg:flex-row lg:items-end">
    @foreach ($keep as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
    <div>
        <p class="field-label">{{ __('Period') }}</p>
        <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
            @foreach ($presets as $label => $days)
                @php $from = now($tz)->subDays($days)->toDateString(); $active = $current === [$from, $today]; @endphp
                <a href="{{ route($route, ['from' => $from, 'to' => $today] + $keep) }}" @if ($active) aria-current="true" @endif
                   @class(['rounded-lg px-3 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600',
                       'bg-white text-slate-900 shadow-sm' => $active, 'text-slate-600 hover:text-slate-900' => ! $active])>{{ __($label) }}</a>
            @endforeach
        </div>
    </div>
    <div class="grid flex-1 grid-cols-2 gap-3 sm:max-w-md">
        <x-ui.input name="from" type="date" :label="__('From')" :value="$current[0]" />
        <x-ui.input name="to" type="date" :label="__('To')" :value="$current[1]" />
    </div>
    <button class="btn-secondary">{{ __('Apply') }}</button>
</form>
