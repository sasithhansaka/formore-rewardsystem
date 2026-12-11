{{-- Documentación: guías paso a paso agrupadas por categoría, con buscador. Datos en App\Support\Guides. --}}
@php
    $guides = \App\Support\Guides::all();
    $categories = \App\Support\Guides::grouped();
@endphp
<x-layouts.marketing :title="__('Documentation')" :description="__(':count step-by-step guides for using :platform: creating your card, working the register, customers, messages, account and agencies.', ['count' => count($guides), 'platform' => platform_name()])">
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-28 sm:px-6">
        <h1 class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl">{{ __('Documentation') }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-600">{{ __(':count step-by-step guides for using :platform. Pick one from the index or search for it by keyword.', ['count' => count($guides), 'platform' => platform_name()]) }}</p>
        <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm font-semibold text-slate-900">
            <a href="{{ route('tutorials') }}" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ __('Video tutorials →') }}</a>
            <a href="{{ route('docs.api') }}" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ __('API documentation →') }}</a>
        </p>

        <div class="mt-10 grid gap-8 lg:grid-cols-[15rem_1fr]">
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <label for="docs-search" class="sr-only">{{ __('Search the documentation') }}</label>
                <div class="relative">
                    <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="docs-search" type="search" data-docs-search autocomplete="off" placeholder="{{ __('Search: stamp, redemption, QR…') }}"
                           class="block h-11 w-full rounded-xl border-0 bg-white pl-9 pr-3 text-base text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-slate-900 sm:text-sm">
                </div>
                <nav aria-label="{{ __('Categories') }}" class="mt-5 hidden lg:block">
                    <ul class="space-y-0.5 text-sm">
                        @foreach ($categories as $key => $cat)
                            <li><a href="#{{ $key }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-slate-700 hover:bg-white hover:text-slate-900">
                                <span class="flex items-center gap-2"><x-ui.icon :name="$cat['icon']" class="size-4 text-slate-400" />{{ $cat['title'] }}</span>
                                <span class="text-xs text-slate-400">{{ count($cat['guides']) }}</span>
                            </a></li>
                        @endforeach
                    </ul>
                </nav>
            </aside>

            <div class="space-y-6">
                @foreach ($categories as $key => $cat)
                    <section id="{{ $key }}" data-docs-section aria-labelledby="{{ $key }}-title"
                             class="scroll-mt-28 rounded-3xl bg-white p-5 shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70 sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-slate-900 text-white" aria-hidden="true"><x-ui.icon :name="$cat['icon']" class="size-5" /></span>
                            <div>
                                <h2 id="{{ $key }}-title" class="text-xl font-semibold tracking-tight text-slate-900">{{ $cat['title'] }}</h2>
                                <p class="text-sm text-slate-600">{{ $cat['intro'] }} · {{ count($cat['guides']) }} {{ count($cat['guides']) === 1 ? __('guide') : __('guides') }}</p>
                            </div>
                        </div>
                        <ul class="mt-4 grid gap-1 sm:grid-cols-2">
                            @foreach ($cat['guides'] as $slug => $g)
                                <li data-docs-item data-text="{{ \App\Support\Guides::searchText($g) }}">
                                    <a href="{{ route('guides.show', $slug) }}" class="group flex h-full gap-3 rounded-2xl p-3 transition hover:bg-slate-50">
                                        <span class="min-w-0">
                                            <span class="block font-medium text-slate-900 group-hover:underline">{{ $g['title'] }}</span>
                                            <span class="mt-0.5 block text-sm text-slate-600">{{ $g['intro'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                <p data-docs-empty hidden class="rounded-2xl bg-white p-6 text-center text-slate-600 ring-1 ring-slate-200">
                    {!! __('We couldn’t find any guides with that word. Try another one or check the <a href=":url" class="font-semibold text-slate-900 underline">tutorials</a>.', ['url' => e(route('tutorials'))]) !!}
                </p>
            </div>
        </div>
    </div>
</x-layouts.marketing>
