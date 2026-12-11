<x-layouts.app :title="__('Referrals')">
    @php $reasons = ['self_referral' => __('Self-referral'), 'existing_customer' => __('Already a customer'), 'limit_reached' => __('Invitation limit'), 'suspicious_ip' => __('Burst from the same IP')]; @endphp
    <x-ui.page-header :title="__('Referrals')" :description="__('Rewards are only given when the invited person makes their first valid purchase. Turn it on in each program.')" />
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat :label="__('Invitations')" :value="number_format($stats->sum())" icon="share" />
        <x-ui.stat :label="__('Awaiting first purchase')" :value="number_format($stats['pending'] ?? 0)" icon="clock" tone="amber" />
        <x-ui.stat :label="__('Invitations rewarded')" :value="number_format($stats['rewarded'] ?? 0)" icon="gift" tone="green" />
        <x-ui.stat :label="__('Rejected (abuse)')" :value="number_format($stats['rejected'] ?? 0)" icon="shield" tone="red" :hint="$rejections->map(fn ($n, $r) => ($reasons[$r] ?? $r).': '.$n)->join(' · ')" />
    </div>
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('History') }}</h2>
            @if ($events->isEmpty())
                <x-ui.empty icon="share" :title="__('No referrals yet')" />
            @else
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Referrer') }}</th><th>{{ __('Referred') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>@foreach ($events as $e)
                        <tr>
                            <td class="text-slate-500">{{ $e->created_at->timezone(tenant()->timezone)->format('d/m/Y') }}</td>
                            <td>{{ $e->referrer?->name }}</td>
                            <td>{{ $e->referred?->name }}</td>
                            <td><x-ui.badge :color="['pending' => 'amber', 'rewarded' => 'green', 'rejected' => 'red'][$e->status]">{{ __(\App\Models\ReferralEvent::STATUSES[$e->status]) }}</x-ui.badge>
                                @if ($e->reject_reason)<span class="text-xs text-slate-500">{{ $reasons[$e->reject_reason] ?? $e->reject_reason }}</span>@endif</td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
                <div class="border-t border-slate-100 px-4 py-3">{{ $events->links() }}</div>
            @endif
        </div>
        <div class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Top ambassadors') }}</h2>
            <ol class="divide-y divide-slate-100">
                @forelse ($top as $row)
                    <li class="flex justify-between px-5 py-3 text-sm"><span>{{ $row->referrer?->name }}</span><span class="font-semibold">{{ $row->n }}</span></li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">{{ __('No data.') }}</li>
                @endforelse
            </ol>
        </div>
    </div>
</x-layouts.app>
