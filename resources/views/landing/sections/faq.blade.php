{{-- Preguntas frecuentes. Datos en App\Support\Faq (también alimentan el JSON-LD FAQPage de la portada). --}}
@php($faqs = \App\Support\Faq::all())

{{-- Abajo menos aire en móvil: el pie ya trae su margen (antes quedaban ~120 px vacíos). --}}
<section id="preguntas" class="scroll-mt-24 pb-6 pt-20 sm:py-28" aria-labelledby="preguntas-title">
    <div class="mx-auto max-w-3xl px-4 sm:px-6">
        <h2 id="preguntas-title" class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl">{{ __('Frequently asked questions.') }}</h2>

        <div class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
            @foreach ($faqs as $key => $faq)
                <details class="group" @if (is_string($key)) id="pregunta-{{ $key }}" @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-medium text-slate-900 hover:text-brand-700 [&::-webkit-details-marker]:hidden">
                        {{ $faq[0] }}
                        <span aria-hidden="true" class="text-xl leading-none text-slate-500 transition-transform group-open:rotate-45 motion-reduce:transition-none">+</span>
                    </summary>
                    <div class="pb-5 text-slate-600">
                        <p>{{ $faq[1] }}</p>
                        @isset($faq[2])
                            <a href="{{ $faq[2][1] }}" class="mt-2 inline-block font-medium text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ $faq[2][0] }}</a>
                        @endisset
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</section>
