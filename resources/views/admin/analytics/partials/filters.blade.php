{{-- Filtro de periodo (Resumen y Mapa de calor). $route: ruta actual; $keep: otros parámetros a conservar. --}}
@php
    $keep ??= [];
    $today = now(\App\WebAnalytics\Visit::TZ)->toDateString();
@endphp
@unless ($enabled)
    <div class="mb-6 flex items-start gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
        <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" />
        <p>{{ __('Tracking is off: the site does not load the tracker and nothing new is saved. What was already saved is still shown.') }}
            <a href="{{ route('admin.analytics.settings') }}" class="font-semibold underline underline-offset-2">{{ __('Turn it on in Settings') }}</a></p>
    </div>
@endunless
<form method="GET" action="{{ route($route) }}" class="card mb-6 flex flex-wrap items-end gap-4 p-4">
    @foreach ($keep as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
    <input type="hidden" name="periodo" value="rango">
    <div>
        <p class="field-label">{{ __('Period') }}</p>
        <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
            @foreach (\App\WebAnalytics\Report::PERIODS as $value => $label)
                @continue($value === 'rango')
                @php $active = $r->period === (string) $value; @endphp
                <a href="{{ route($route, ['periodo' => $value] + $keep) }}" @if ($active) aria-current="true" @endif
                   @class(['rounded-lg px-3 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600',
                       'bg-white text-slate-900 shadow-sm' => $active, 'text-slate-600 hover:text-slate-900' => ! $active])>{{ __($label) }}</a>
            @endforeach
        </div>
    </div>
    <div class="grid w-full grid-cols-2 gap-3 sm:w-80">
        <x-ui.input name="desde" type="date" :label="__('From')" :value="$r->from->toDateString()" :max="$today" required />
        <x-ui.input name="hasta" type="date" :label="__('To')" :value="$r->to->toDateString()" :max="$today" required />
    </div>
    <button class="btn-secondary">{{ __('Apply range') }}</button>
    <p class="pb-2 text-sm text-slate-500 xl:ml-auto"><x-ui.icon name="clock" class="inline size-4 align-text-bottom" /> {{ $r->rangeText() }} · {{ __('Honduras time') }}</p>
</form>
