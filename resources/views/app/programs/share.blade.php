<x-layouts.app :title="__('QR and links')">
    @php
        // Con ?src= (constructor de abajo) todos los enlaces y QR de la página llevan la etiqueta de origen.
        $url = $program->enrollmentUrl(array_filter(['src' => $src]));
        $text = __('Get your :program card from :business here: ', ['program' => $program->name, 'business' => tenant()->name]);
    @endphp
    <x-ui.page-header :title="__('Share your card')" :description="__('Your customers scan the QR or open the link, sign up in seconds and save the card to their Wallet.')" :back="route('app.programs.show', $program)" />

    @if (! $program->isActive())
        <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ __('The program isn’t active: the sign-up page will show that it isn’t available yet.') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-body text-center">
            <h2 class="font-semibold text-slate-900">{{ __('General QR') }}</h2>
            <div class="mx-auto mt-4 w-56 rounded-xl bg-white p-3 ring-1 ring-slate-200 [&_svg]:h-auto [&_svg]:w-full">{!! \App\Support\Qr::svg($url, 220) !!}</div>
            <a href="{{ route('app.programs.qr', [$program] + array_filter(['src' => $src])) }}" class="btn-secondary mt-4"><x-ui.icon name="download" class="size-4" /> {{ __('Download SVG for printing') }}</a>
        </div>

        <div class="card card-body space-y-5 lg:col-span-2">
            <div>
                <label class="field-label" for="enroll_url">{{ __('Sign-up link') }}</label>
                <div class="flex gap-2">
                    <input id="enroll_url" class="field-input font-mono text-xs" value="{{ $url }}" readonly>
                    <button type="button" class="btn-secondary" data-copy="{{ $url }}">{{ __('Copy') }}</button>
                </div>
            </div>
            <div>
                <p class="field-label">{{ __('Share') }}</p>
                <div class="flex flex-wrap gap-2">
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($text.$url) }}">WhatsApp</a>
                    <a class="btn-secondary" href="mailto:?subject={{ rawurlencode($program->name) }}&body={{ rawurlencode($text.$url) }}">{{ __('Email') }}</a>
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}">Facebook</a>
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://x.com/intent/post?text={{ urlencode($text) }}&url={{ urlencode($url) }}">X</a>
                </div>
            </div>
            <form method="GET" action="{{ route('app.programs.share', $program) }}" class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                <p class="font-medium text-slate-800">{{ __('Track where sign-ups come from') }}</p>
                <p class="mt-1">{!! __('Choose or type a tag and every link and QR on this page will carry it (<code class="rounded bg-white px-1">?src=</code>). Use a different link per channel: the source is saved on each customer’s profile.') !!}</p>
                <div class="mt-3 flex flex-wrap items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <label for="src" class="sr-only">{{ __('Source tag') }}</label>
                        <input id="src" name="src" value="{{ $src }}" maxlength="40" placeholder="{{ __('instagram, flyer, radio…') }}" class="field-input">
                    </div>
                    <button class="btn-secondary">{{ __('Apply tag') }}</button>
                    @if ($src)<a href="{{ route('app.programs.share', $program) }}" class="btn-ghost">{{ __('Remove') }}</a>@endif
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach (['instagram', 'facebook', 'whatsapp', 'volante'] as $tag)
                        <a href="{{ route('app.programs.share', [$program, 'src' => $tag]) }}" class="rounded-full bg-white px-3 py-1 text-xs font-medium ring-1 {{ $src === $tag ? 'text-brand-700 ring-brand-600' : 'text-slate-600 ring-slate-200 hover:text-slate-900' }}" @if ($src === $tag) aria-current="true" @endif>{{ $tag }}</a>
                    @endforeach
                </div>
                @if ($src)<p class="mt-3 text-xs text-slate-500">{{ __('Links and QR codes with the tag “:src”. Customers who sign up with them will show the source “Public form · :src”.', ['src' => $src]) }}</p>@endif
            </form>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ __('QR per branch') }}</h2>
            <p class="text-xs text-slate-500">{{ __('The customer is linked to the branch where they signed up (useful for per-branch reports and campaigns).') }}</p>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($branches as $branch)
                @php $branchUrl = $program->enrollmentUrl(array_filter(['b' => $branch->code, 'src' => $src])); @endphp
                <div class="rounded-xl border border-slate-200 p-4 text-center">
                    <p class="font-medium text-slate-900">{{ $branch->name }}</p>
                    <div class="mx-auto mt-3 w-32 [&_svg]:h-auto [&_svg]:w-full">{!! \App\Support\Qr::svg($branchUrl, 128) !!}</div>
                    <div class="mt-3 flex justify-center gap-2">
                        <a href="{{ route('app.programs.qr', [$program, 'b' => $branch->code] + array_filter(['src' => $src])) }}" class="btn-ghost text-xs">{{ __('Download') }}</a>
                        <button type="button" class="btn-ghost text-xs" data-copy="{{ $branchUrl }}">{{ __('Copy link') }}</button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('There are no active branches.') }}</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
