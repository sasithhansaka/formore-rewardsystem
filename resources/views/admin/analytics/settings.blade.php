<x-layouts.admin :title="__('Website analytics settings')">
    <x-ui.page-header :title="__('Website analytics settings')" :description="__('Built-in tracking of public site visits (home, agencies, API, guides and legal pages).')" :back="route('admin.analytics.overview')" />

    <div class="grid max-w-5xl gap-6 lg:grid-cols-5">
        <form method="POST" action="{{ route('admin.analytics.settings.save') }}" class="card card-body grid gap-5 lg:col-span-3">
            @csrf @method('PUT')
            <x-ui.checkbox name="enabled" :label="__('Track public site visits')" :checked="$enabled"
                           :help="__('When off, the site does not load the tracker and nothing new is saved. Data already saved stays visible in the Overview until its retention period ends.')" />
            <x-ui.input name="retention_days" type="number" min="30" max="1095" step="1" :label="__('Retention days')" :value="$retention" required
                        :help="__('Older visits, clicks and events are deleted automatically every day. Between 30 and 1095 days (default 400).')" class="max-w-xs" />
            <div><button class="btn-primary">{{ __('Save') }}</button></div>
        </form>

        <section class="card card-body lg:col-span-2">
            <h2 class="font-semibold text-slate-900">{{ __('What is stored and what is not') }}</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
                <li>{{ __('No cookies or browser storage, and no Google or other third-party services.') }}</li>
                <li>{{ __('The IP is not stored: each visitor is a code that changes every day, so nobody is tracked across days.') }}</li>
                <li>{{ __('Do Not Track and Global Privacy Control are respected; bots and link previews are ignored.') }}</li>
                <li>{{ __('Per visit: page, title, referring site (domain only), UTM parameters, device type, browser, system, language, country (reported by Cloudflare), time and scroll depth.') }}</li>
                <li>{{ __('Heatmap: where the click happened and the visible text of the button or link, never what is typed into a field.') }}</li>
                <li>{{ __('Only public site pages are tracked; never customer cards or the admin panels.') }}</li>
                <li>{!! __('This is explained in the <a href=":privacy" class=":class">privacy policy</a> and the <a href=":cookies" class=":class">cookie policy</a>.', ['privacy' => e(route('legal', 'privacidad')), 'cookies' => e(route('legal', 'cookies')), 'class' => 'font-medium text-brand-700 underline underline-offset-2']) !!}</li>
            </ul>
        </section>
    </div>
</x-layouts.admin>
