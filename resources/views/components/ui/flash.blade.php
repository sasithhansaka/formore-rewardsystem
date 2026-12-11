@php
    $messages = array_filter([
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
    ]);
    $styles = [
        'success' => ['bg-emerald-50 text-emerald-800 ring-emerald-200', 'check'],
        'error' => ['bg-red-50 text-red-800 ring-red-200', 'alert'],
        'warning' => ['bg-amber-50 text-amber-900 ring-amber-200', 'alert'],
    ];
@endphp
<div class="space-y-3 empty:hidden mb-5" role="status" aria-live="polite" data-flash>
    @foreach ($messages as $type => $message)
        <div data-dismissible data-flash-type="{{ $type }}" @if ($type === 'success') data-autodismiss @endif class="flex items-start gap-3 rounded-xl px-4 py-3 text-sm ring-1 {{ $styles[$type][0] }}">
            <x-ui.icon :name="$styles[$type][1]" class="mt-0.5 size-5 shrink-0" />
            <p class="flex-1">{{ $message }}</p>
            <button type="button" data-dismiss class="opacity-60 hover:opacity-100" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-4" /></button>
        </div>
    @endforeach
    @if ($errors->any())
        <div class="flex items-start gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
            <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" />
            <div>
                <p class="font-medium">{{ __('Check the form data.') }}</p>
                @if ($errors->count() <= 3)
                    <ul class="mt-1 list-disc pl-4">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                @endif
            </div>
        </div>
    @endif
</div>
