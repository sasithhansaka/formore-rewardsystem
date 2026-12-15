<x-layouts.app :title="__('Prize games')">
    @php $tz = tenant()->timezone; $colors = ['running' => 'green', 'scheduled' => 'blue', 'ended' => 'slate', 'paused' => 'amber']; @endphp
    <x-ui.page-header :title="__('Prize games')" :description="__('Every few visits, your customers get a chance to spin a wheel or scratch a card on their card page. Create one game for all year or one per season with its own dates and prizes.')">
        @can('campaigns.manage')
            <x-slot:actions><a href="{{ route('app.games.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New game') }}</a></x-slot:actions>
        @endcan
    </x-ui.page-header>

    @unless ($included)
        <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ __('Your current plan doesn’t include the prize game: customers won’t get chances to play.') }}</div>
    @endunless

    @if ($games->isNotEmpty())
        <div class="mb-6 rounded-xl px-4 py-3 text-sm ring-1 {{ $current ? 'bg-emerald-50 text-emerald-900 ring-emerald-200' : 'bg-slate-50 text-slate-700 ring-slate-200' }}">
            {{ $current ? __('Giving chances now: :name. If two games run on the same dates, the one that started last is used.', ['name' => $current->name]) : __('No game is giving chances right now.') }}
        </div>
    @endif

    <div class="card overflow-hidden">
        @if ($games->isEmpty())
            <x-ui.empty icon="gift" :title="__('No prize games')" :description="__('Create your first game: choose wheel or scratch card, the prizes and their chances.')" />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($games as $game)
                    @php $status = $game->status(); @endphp
                    <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                                <a href="{{ route('app.games.show', $game) }}" class="hover:underline">{{ $game->name }}</a>
                                <x-ui.badge :color="$colors[$status]">{{ __(\App\Models\PrizeGame::STATUSES[$status]) }}</x-ui.badge>
                            </p>
                            <p class="mt-0.5 text-sm text-slate-500">
                                {{ __(\App\Models\PrizeGame::STYLES[$game->style]) }}
                                · {{ $game->starts_at || $game->ends_at
                                    ? __(':from to :to', ['from' => $game->starts_at?->timezone($tz)->format('d/m/Y') ?? __('now'), 'to' => $game->ends_at?->timezone($tz)->format('d/m/Y') ?? __('no end date')])
                                    : __('No dates') }}
                                · {{ trans_choice('{1} A chance every visit|[2,*] A chance every :count visits', $game->every_visits) }}
                                · {{ trans_choice('{1} :count prize|[2,*] :count prizes', $game->prizes->count()) }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ __('Chances: :given · Played: :played · Won: :won', ['given' => number_format($game->plays_count), 'played' => number_format($game->played_count), 'won' => number_format($game->won_count)]) }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('app.games.show', $game) }}" class="btn-secondary text-xs"><x-ui.icon name="chart" class="size-4" /> {{ __('Report') }}</a>
                            @can('campaigns.manage')
                                <a href="{{ route('app.games.edit', $game) }}" class="btn-secondary text-xs">{{ __('Edit') }}</a>
                                @if ($game->plays_count)
                                    <span class="btn-ghost cursor-not-allowed text-xs text-slate-400" title="{{ __('This game already has plays, so it can’t be deleted. Pause it or give it an end date instead.') }}">{{ __('Delete') }}</span>
                                @else
                                    <form method="POST" action="{{ route('app.games.destroy', $game) }}" data-confirm="{{ __('Delete the game :name?', ['name' => $game->name]) }}">@csrf @method('DELETE')<button class="btn-ghost text-xs text-red-600">{{ __('Delete') }}</button></form>
                                @endif
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
