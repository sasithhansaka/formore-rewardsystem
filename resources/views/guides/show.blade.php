{{-- Guía paso a paso. Datos en App\Support\Guides. --}}
@php
    $guides = \App\Support\Guides::all();
    $guide = $guides[$slug];
    $categories = \App\Support\Guides::grouped();
    $cat = $categories[$guide['category']];
    $siblings = array_keys($cat['guides']);
    $i = array_search($slug, $siblings, true);
    $prev = $siblings[$i - 1] ?? null;
    $next = $siblings[$i + 1] ?? null;
    $related = array_values(array_filter($guide['related'] ?? [], fn ($r) => isset($guides[$r]) && $r !== $slug));
    $plans = \App\Support\Marketing::plans();
    $badge = isset($guide['feature']) && $plans->isNotEmpty() ? \App\Support\Marketing::featurePlans($plans, $guide['feature']) : null;
@endphp
<x-layouts.marketing :title="$guide['title']" :description="__(':intro Step-by-step guide for :platform.', ['intro' => $guide['intro'], 'platform' => platform_name()])">
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-28 sm:px-6">
        <div class="grid gap-10 lg:grid-cols-[15rem_1fr]">
            <aside class="order-2 lg:order-1 lg:sticky lg:top-28 lg:self-start">
                <nav aria-label="{{ __(':category guides', ['category' => $cat['title']]) }}">
                    <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $cat['title'] }}</p>
                    <ul class="mt-2 space-y-0.5 text-sm">
                        @foreach ($cat['guides'] as $key => $g)
                            <li><a href="{{ route('guides.show', $key) }}" @if ($key === $slug) aria-current="page" @endif
                                   class="block rounded-lg px-3 py-2 text-slate-700 hover:bg-white hover:text-slate-900 aria-[current=page]:bg-slate-900 aria-[current=page]:text-white">{{ $g['title'] }}</a></li>
                        @endforeach
                    </ul>
                    <a href="{{ route('guides') }}" class="mt-4 block px-3 text-sm font-semibold text-slate-900 hover:underline">{{ __('See all categories →') }}</a>
                </nav>
            </aside>

            <article class="order-1 min-w-0 lg:order-2">
                <nav aria-label="{{ __('Breadcrumb') }}" class="text-sm text-slate-600">
                    <a href="{{ route('guides') }}" class="hover:text-slate-900">{{ __('Documentation') }}</a>
                    <span aria-hidden="true" class="mx-1.5 text-slate-400">›</span>
                    <a href="{{ route('guides') }}#{{ $guide['category'] }}" class="hover:text-slate-900">{{ $cat['title'] }}</a>
                </nav>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900 sm:text-5xl">{{ $guide['title'] }}</h1>
                <p class="mt-3 text-lg text-slate-600"><strong class="font-semibold text-slate-900">{{ __('What it’s for:') }}</strong> {{ $guide['intro'] }}</p>
                @if ($badge)
                    <p class="mt-4 inline-block rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200">{{ __('Available on: :plans', ['plans' => $badge]) }}</p>
                @endif

                <ol class="mt-8 space-y-3">
                    @foreach ($guide['steps'] as $n => $step)
                        <li class="flex gap-4 rounded-2xl bg-white p-5 shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-900 text-sm font-semibold text-white" aria-hidden="true">{{ $n + 1 }}</span>
                            <p class="self-center leading-relaxed text-slate-700">{{ $step }}</p>
                        </li>
                    @endforeach
                </ol>

                @if ($guide['note'] ?? null)
                    <p role="note" class="mt-6 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">{{ $guide['note'] }}</p>
                @endif
                @isset($guide['more'])
                    <a href="{{ $guide['more'][1] }}" class="mt-6 inline-block font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ $guide['more'][0] }} →</a>
                @endisset

                @if ($related)
                    <section aria-labelledby="relacionadas" class="mt-12">
                        <h2 id="relacionadas" class="text-sm font-semibold text-slate-900">{{ __('Related guides') }}</h2>
                        <ul class="mt-3 flex flex-wrap gap-2 text-sm">
                            @foreach ($related as $r)
                                <li><a href="{{ route('guides.show', $r) }}" class="inline-block rounded-full bg-white px-3 py-1.5 font-medium text-slate-700 ring-1 ring-slate-200 hover:text-slate-900">{{ $guides[$r]['title'] }}</a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <nav aria-label="{{ __('Previous and next guide') }}" class="mt-12 grid gap-3 border-t border-slate-200 pt-6 sm:grid-cols-2">
                    @if ($prev)
                        <a href="{{ route('guides.show', $prev) }}" class="rounded-2xl bg-white p-4 ring-1 ring-slate-200 hover:ring-slate-400">
                            <span class="block text-xs text-slate-500">{{ __('← Previous') }}</span>
                            <span class="font-medium text-slate-900">{{ $guides[$prev]['title'] }}</span>
                        </a>
                    @else
                        <span></span>
                    @endif
                    @if ($next)
                        <a href="{{ route('guides.show', $next) }}" class="rounded-2xl bg-white p-4 text-right ring-1 ring-slate-200 hover:ring-slate-400">
                            <span class="block text-xs text-slate-500">{{ __('Next →') }}</span>
                            <span class="font-medium text-slate-900">{{ $guides[$next]['title'] }}</span>
                        </a>
                    @endif
                </nav>
            </article>
        </div>
    </div>
</x-layouts.marketing>
