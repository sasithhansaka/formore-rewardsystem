<x-layouts.app :title="__('New program')">
    <x-ui.page-header :title="$type ? __('New: :type', ['type' => __($type->label())]) : __('What type of card do you want to create?')" :back="route('app.programs.index')"
                      :description="$type ? __($type->description()) : __('Each type has its own rules engine. The type can’t be changed after cards are issued.')" />

    @if (! $type)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($types as $key => $t)
                <a data-offcanvas="wide" href="{{ route('app.programs.create', ['type' => $key]) }}" class="card p-5 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-300">
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600">
                        <x-ui.icon :name="['stamps' => 'check', 'points' => 'chart', 'cashback' => 'credit', 'discount' => 'ticket', 'coupon' => 'ticket', 'gift_card' => 'gift', 'membership' => 'shield', 'visits' => 'clock'][$key]" />
                    </span>
                    <h2 class="mt-4 font-semibold text-slate-900">{{ __($t->label()) }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __($t->description()) }}</p>
                </a>
            @endforeach
        </div>
    @else
        <form method="POST" action="{{ route('app.programs.store') }}" class="grid gap-6 lg:grid-cols-3">
            @csrf
            <input type="hidden" name="type" value="{{ $type->key() }}">
            <div class="space-y-6 lg:col-span-2">
                <div class="card card-body space-y-5">
                    <h2 class="font-semibold text-slate-900">{{ __('General details') }}</h2>
                    <x-ui.input name="name" :label="__('Program name')" required maxlength="80" :placeholder="__('Coffee club')" />
                    <x-ui.textarea name="description" :label="__('Short description')" :help="__('Shown on the sign-up page and on the back of the pass.')" />
                    <x-ui.textarea name="terms" :label="__('Program terms and conditions')" rows="4" :help="__('Validity periods, restrictions, exclusions. Shown to the customer before signing up and on the back of the pass.')" />
                </div>
                <div class="card card-body space-y-5">
                    <h2 class="font-semibold text-slate-900">{{ __('Rules for :type', ['type' => mb_strtolower(__($type->label()))]) }}</h2>
                    @include('app.programs._config', ['engine' => $type])
                </div>
            </div>
            <div class="space-y-6">
                @if (in_array($type->key(), ['stamps', 'points', 'cashback']))
                    <div class="card card-body space-y-5">
                        <h2 class="font-semibold text-slate-900">{{ __('Automatic gifts') }}</h2>
                        <x-ui.input name="welcome_bonus" type="number" min="0" :label="__('Welcome gift')" :value="0" :help="$type->key() === 'cashback' ? __('In cents of balance.') : __('Units given with the card so it doesn’t start empty.')" />
                        <x-ui.input name="birthday_bonus" type="number" min="0" :label="__('Birthday gift')" :value="0" :help="__('Credited once a year on the customer’s birthday.')" />
                    </div>
                @endif
                <div class="card card-body">
                    <p class="text-sm text-slate-500">{!! __('The program is created as a <strong>draft</strong>. Then you can design the card, add rewards and activate it.') !!}</p>
                    <button class="btn-primary mt-4 w-full">{{ __('Create and design card') }}</button>
                </div>
            </div>
        </form>
    @endif
</x-layouts.app>
