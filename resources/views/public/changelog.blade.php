{{-- Novedades de cada versión (resources/changelog.php, misma fuente que el CHANGELOG.md del paquete). --}}
@php
    $data = require resource_path('changelog.php');
    $badge = ['New' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'Improved' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'Fixed' => 'bg-amber-50 text-amber-800 ring-amber-200', 'Update notes' => 'bg-slate-100 text-slate-700 ring-slate-200'];
@endphp
<x-layouts.marketing :title="__('Changelog')" :description="__('What’s new in each version of :platform and how to update.', ['platform' => platform_name()])">
    <div class="mx-auto max-w-4xl px-4 pb-16 pt-28 sm:px-6">
        <h1 class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl">{{ __('Changelog') }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-600">{{ __('What’s new in each version of :platform and how to update.', ['platform' => platform_name()]) }}</p>
        <p class="mt-3 text-sm text-slate-500">{{ __('Latest version: :version', ['version' => $data['versions'][0]['version']]) }} · <a href="#update" class="font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ __('How to update →') }}</a></p>

        <ol class="mt-12 space-y-8">
            @foreach ($data['versions'] as $release)
                <li id="v{{ $release['version'] }}" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200/80 sm:p-8">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('Version :version', ['version' => $release['version']]) }}</h2>
                        <time datetime="{{ $release['date'] }}" class="text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($release['date'])->locale(app()->getLocale())->translatedFormat(__('F j, Y')) }}</time>
                    </div>
                    @foreach ($release['sections'] as $section => $items)
                        <h3 class="mt-6"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $badge[$section] ?? $badge['Update notes'] }}">{{ __($section) }}</span></h3>
                        <ul class="mt-3 list-disc space-y-2 pl-5 text-slate-700">
                            @foreach ($items as $item)<li>{{ __($item) }}</li>@endforeach
                        </ul>
                    @endforeach
                </li>
            @endforeach
        </ol>

        <section id="update" aria-labelledby="update-title" class="mt-12 rounded-2xl bg-slate-900 p-6 text-slate-200 sm:p-8">
            <h2 id="update-title" class="text-2xl font-semibold tracking-tight text-white">{{ __('How to update') }}</h2>
            <ol class="mt-4 list-decimal space-y-2 pl-5">
                @foreach ($data['update_steps'] as $step)<li>{{ __($step) }}</li>@endforeach
            </ol>
            <p class="mt-4 text-sm text-slate-400">{{ __('Your .env file and the storage folder are never replaced. If you modified Fidelia files, keep a copy of your changes before updating.') }}</p>
        </section>
    </div>
</x-layouts.marketing>
