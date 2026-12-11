<x-layouts.app :title="__('Campaigns')">
    <x-ui.page-header :title="__('Campaigns')" :description="__('Messages segmented by RFM, tags, program or branch. With a control group to measure the real impact.')">
        <x-slot:actions>
            @can('campaigns.manage')<a data-offcanvas="wide" href="{{ route('app.campaigns.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New campaign') }}</a>@endcan
        </x-slot:actions>
    </x-ui.page-header>
    <div class="card overflow-hidden">
        @if ($campaigns->isEmpty())
            <x-ui.empty icon="megaphone" :title="__('No campaigns')" :description="__('E.g. “We miss you” for at-risk customers, or “2-for-1 this Friday” for loyal customers.')" />
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Campaign') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Messages sent') }}</th><th>{{ __('Date') }}</th></tr></thead>
                <tbody>@foreach ($campaigns as $c)
                    <tr>
                        <td><a data-offcanvas="wide" href="{{ route('app.campaigns.show', $c) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $c->name }}</a></td>
                        <td>{{ __(\App\Models\Campaign::CHANNELS[$c->channel]) }}</td>
                        <td><x-ui.badge :color="['draft' => 'slate', 'scheduled' => 'blue', 'sending' => 'amber', 'sent' => 'green', 'canceled' => 'red'][$c->status]">{{ __(\App\Models\Campaign::STATUSES[$c->status]) }}</x-ui.badge></td>
                        <td class="text-right">{{ number_format($c->sent_count) }}</td>
                        <td class="text-slate-500">{{ ($c->sent_at ?? $c->scheduled_at ?? $c->created_at)->timezone(tenant()->timezone)->format('d/m/Y H:i') }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $campaigns->links() }}</div>
        @endif
    </div>
</x-layouts.app>
