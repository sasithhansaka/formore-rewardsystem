{{--
    Tutoriales: por tema, cada uno con su video (si ya existe) y sus pasos escritos en la documentación.
    Datos en App\Support\Guides::tutorials(); 'video' acepta un enlace de YouTube/Vimeo (embed) o un .mp4.
--}}
@php
    $guides = \App\Support\Guides::all();
    $groups = \App\Support\Guides::tutorials();
    $total = array_sum(array_map(fn ($g) => count($g['items']), $groups));
@endphp
<x-layouts.marketing :title="__('Tutorials')" :description="__(':platform tutorials by topic: creating your card, each program type, the register app, customers, messages and your account.', ['platform' => platform_name()])">
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-28 sm:px-6">
        <h1 class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl">{{ __('Tutorials') }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-600">{{ __(':count tutorials by topic. Each one comes with written steps to follow with the dashboard open.', ['count' => $total]) }}</p>
        <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm font-semibold text-slate-900">
            <a href="{{ route('guides') }}" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ __('Step-by-step documentation →') }}</a>
            <a href="{{ route('docs.api') }}" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ __('API documentation →') }}</a>
        </p>

        @foreach ($groups as $n => $group)
            <section aria-labelledby="tema-{{ $n }}" class="mt-14">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }} — {{ count($group['items']) }} {{ count($group['items']) === 1 ? __('tutorial') : __('tutorials') }}</p>
                <h2 id="tema-{{ $n }}" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ $group['title'] }}</h2>
                <p class="mt-1 text-slate-600">{{ $group['intro'] }}</p>

                <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($group['items'] as $t)
                        @php
                            $linked = array_values(array_filter($t['guides'], fn ($s) => isset($guides[$s])));
                            $steps = array_sum(array_map(fn ($s) => count($guides[$s]['steps']), $linked));
                            $video = $t['video'] ?? null;
                        @endphp
                        <li class="flex flex-col overflow-hidden rounded-3xl bg-white shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                            <div class="aspect-video bg-slate-900">
                                @if ($video && str_ends_with(parse_url($video, PHP_URL_PATH) ?? '', '.mp4'))
                                    <video src="{{ $video }}" controls preload="none" class="size-full object-cover" aria-label="{{ __('Video: :title', ['title' => $t['title']]) }}"></video>
                                @elseif ($video)
                                    <iframe src="{{ $video }}" title="{{ __('Video: :title', ['title' => $t['title']]) }}" loading="lazy" class="size-full" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                                @else
                                    <div class="grid size-full place-items-center bg-gradient-to-br from-slate-800 to-slate-950 text-center">
                                        <span>
                                            <span class="mx-auto grid size-12 place-items-center rounded-full bg-white/10 text-white" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" class="ml-0.5 size-5" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5Z"/></svg>
                                            </span>
                                            <span class="mt-3 block text-xs font-medium text-white/70">{{ __('Video coming soon') }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <h3 class="font-semibold leading-snug tracking-tight text-slate-900">{{ $t['title'] }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ $t['summary'] }}</p>
                                @if ($linked)
                                    <p class="mt-auto pt-4 text-xs font-medium text-slate-500">{{ __(':count written steps', ['count' => $steps]) }}</p>
                                    <ul class="mt-1 space-y-1 text-sm">
                                        @foreach ($linked as $s)
                                            <li><a href="{{ route('guides.show', $s) }}" class="font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ $guides[$s]['title'] }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.marketing>
