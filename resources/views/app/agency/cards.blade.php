<x-layouts.app :title="__('Franchise cards')">
    @php
        $initials = fn (string $name) => mb_strtoupper(collect(preg_split('/\s+/u', trim($name)))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join(''));
        $statusColor = ['active' => 'green', 'draft' => 'slate', 'paused' => 'amber', 'archived' => 'red'];
    @endphp
    <x-ui.page-header :title="__('Cards')" :description="__('Design a program in your agency and copy it to the businesses you choose. Each one gets a draft copy with the design, rewards, tiers, rules and automatic messages linked to the program, and activates it from its own dashboard.')" :back="route('app.agency.dashboard')">
        <x-slot:actions>
            @can('programs.manage')<a data-offcanvas="wide" href="{{ route('app.programs.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New template') }}</a>@endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if ($children->isEmpty())
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
            <x-ui.icon name="alert" class="size-5 shrink-0" />
            <p class="flex-1">{{ __('To assign cards you first need at least one sub-account.') }}</p>
            <a href="{{ route('app.agency.subaccounts') }}" class="font-medium underline">{{ __('Create sub-account') }}</a>
        </div>
    @endif

    @if ($programs->isEmpty())
        <div class="card"><x-ui.empty icon="card" :title="__('No templates yet')" :description="__('Templates are the programs in your own agency account. Create one, give it the design you want and then assign it.')">
            @can('programs.manage')<a data-offcanvas="wide" href="{{ route('app.programs.create') }}" class="btn-primary">{{ __('Create template') }}</a>@endcan
        </x-ui.empty></div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($programs as $program)
                <article class="card flex flex-col overflow-hidden">
                    <div class="flex h-24 items-end justify-between p-4" style="background: {{ $program->designValue('background_color') }}; color: {{ $program->designValue('foreground_color') }}">
                        <div class="min-w-0">
                            <p class="text-xs opacity-80">{{ __($program->typeLabel()) }}</p>
                            <h2 class="truncate text-lg font-semibold leading-tight">{{ $program->name }}</h2>
                        </div>
                        @if ($program->designValue('logo_path'))<img src="{{ $program->assetUrl($program->designValue('logo_path')) }}" alt="" class="h-10 max-w-20 object-contain">@endif
                    </div>
                    <div class="flex flex-1 flex-col gap-4 p-4">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <x-ui.badge :color="$statusColor[$program->status] ?? 'slate'">{{ __(\App\Models\LoyaltyProgram::STATUSES[$program->status] ?? $program->status) }}</x-ui.badge>
                            <span>{{ __(':rewards rewards · :tiers tiers · :rules rules', ['rewards' => $program->rewards_count, 'tiers' => $program->tiers_count, 'rules' => $program->rules_count]) }}</span>
                        </div>
                        @can('programs.manage')<a href="{{ route('app.programs.show', $program) }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('Edit template') }}</a>@endcan

                        @if ($children->isNotEmpty())
                            <details class="group mt-auto rounded-xl ring-1 ring-slate-200" @if ($errors->any() && old('program_id') == $program->id) open @endif>
                                <summary class="flex cursor-pointer items-center justify-between rounded-xl px-4 py-3 text-sm font-semibold text-slate-900 hover:bg-slate-50">
                                    {{ __('Assign to sub-accounts') }} <x-ui.icon name="plus" class="size-4 transition group-open:rotate-45" />
                                </summary>
                                <form method="POST" action="{{ route('app.agency.cards.assign', $program) }}" class="space-y-3 border-t border-slate-100 p-4">
                                    @csrf
                                    <input type="hidden" name="program_id" value="{{ $program->id }}">
                                    <fieldset>
                                        <legend class="mb-2 text-sm text-slate-600">{{ __('Assign “:program” to:', ['program' => $program->name]) }}</legend>
                                        <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                                            @foreach ($children as $child)
                                                <label class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 ring-1 ring-slate-200 transition hover:bg-slate-50 has-checked:bg-emerald-50 has-checked:ring-emerald-500">
                                                    <input type="checkbox" name="children[]" value="{{ $child->id }}" class="size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600"
                                                           @checked(old('program_id') == $program->id && in_array((string) $child->id, (array) old('children', []), true))>
                                                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-slate-900 text-[10px] font-semibold text-white" aria-hidden="true">{{ $initials($child->name) }}</span>
                                                    <span class="min-w-0 truncate text-sm font-medium text-slate-800">{{ $child->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <button class="btn-primary w-full">{{ __('Assign to selected') }}</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.app>
