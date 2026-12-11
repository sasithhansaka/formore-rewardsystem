<x-layouts.app :title="__('Programs')">
    <x-ui.page-header :title="__('Programs and cards')" :description="__('Each program has its own card type, rules, rewards and design.')">
        <x-slot:actions><a data-offcanvas="wide" href="{{ route('app.programs.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New program') }}</a></x-slot:actions>
    </x-ui.page-header>

    @if ($programs->isEmpty())
        <div class="card"><x-ui.empty icon="card" :title="__('No programs yet')" :description="__('Create a stamp, points, cashback, coupon, gift, membership or visit pack card.')">
            <a data-offcanvas="wide" href="{{ route('app.programs.create') }}" class="btn-primary">{{ __('Create program') }}</a>
        </x-ui.empty></div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($programs as $program)
                <a href="{{ route('app.programs.show', $program) }}" class="card group overflow-hidden transition hover:shadow-md hover:ring-brand-200">
                    <div class="flex h-24 items-end justify-between p-4" style="background: {{ $program->designValue('background_color') }}; color: {{ $program->designValue('foreground_color') }}">
                        <div>
                            <p class="text-xs opacity-80">{{ __($program->typeLabel()) }}</p>
                            <p class="text-lg font-semibold leading-tight">{{ $program->name }}</p>
                        </div>
                        @if ($program->designValue('logo_path'))<img src="{{ $program->assetUrl($program->designValue('logo_path')) }}" alt="" class="h-10 max-w-20 object-contain">@endif
                    </div>
                    <div class="flex items-center justify-between p-4 text-sm">
                        <span class="text-slate-500">{{ __(':cards cards · :active active', ['cards' => number_format($program->cards_count), 'active' => number_format($program->active_cards_count)]) }}</span>
                        <x-ui.badge :color="['active' => 'green', 'draft' => 'slate', 'paused' => 'amber', 'archived' => 'red'][$program->status]">{{ __(\App\Models\LoyaltyProgram::STATUSES[$program->status]) }}</x-ui.badge>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.app>
