<?php

namespace App\Http\Controllers\App;

use App\Analytics\DashboardMetrics;
use App\Http\Controllers\Controller;
use App\Marketing\CampaignService;
use App\Models\Branch;
use App\Models\Campaign;
use App\Models\LoyaltyProgram;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CampaignService $campaigns)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer'], 'program_id' => ['nullable', 'integer'], 'campaign_id' => ['nullable', 'integer'],
        ]);
        // Un gerente solo ve sus sucursales: la elegida si es suya, si no todas las suyas.
        $scope = $request->user()->reportBranchIds();
        $branch = $filters['branch_id'] ?? null;
        if ($scope !== null) {
            $branch = $branch !== null && in_array((int) $branch, $scope, true) ? (int) $branch : $scope;
        }
        $metrics = new DashboardMetrics(tenant(), $filters['from'] ?? null, $filters['to'] ?? null, $branch, $filters['program_id'] ?? null);

        $campaignStats = Campaign::where('status', 'sent')
            ->when($filters['campaign_id'] ?? null, fn ($q, $id) => $q->whereKey($id), fn ($q) => $q->whereBetween('sent_at', $metrics->range()))
            ->latest('sent_at')->limit(5)->get()->map(fn ($c) => ['campaign' => $c] + $campaigns->performance($c));

        $summary = $metrics->summary();
        $before = $metrics->previous()->summary();
        // Variación contra el periodo anterior de igual duración, por indicador.
        $trend = collect(['new_customers', 'cards_issued', 'purchases', 'revenue', 'avg_ticket', 'returning', 'rewards_redeemed'])
            ->mapWithKeys(fn ($k) => [$k => DashboardMetrics::change($summary[$k], $before[$k])])->all();

        return view('app.dashboard', [
            'metrics' => $metrics,
            'summary' => $summary,
            'trend' => $trend,
            'dailyRevenue' => $metrics->dailyRevenue(),
            'staff' => $metrics->byStaff(),
            'rewardsReady' => $metrics->rewardsReady(),
            'activity' => $metrics->recentActivity(),
            'units' => $metrics->unitsByProgram(),
            'branches' => $metrics->byBranch(),
            'dailyPurchases' => $metrics->dailyPurchases(),
            'dailyCustomers' => $metrics->dailyNewCustomers(),
            'campaignStats' => $campaignStats,
            'filters' => $filters,
            'branchOptions' => Branch::when($scope !== null, fn ($q) => $q->whereKey($scope))->orderBy('name')->pluck('name', 'id'),
            'programOptions' => LoyaltyProgram::orderBy('name')->pluck('name', 'id'),
            'campaignOptions' => Campaign::where('status', 'sent')->latest('sent_at')->limit(50)->pluck('name', 'id'),
            'hasPrograms' => LoyaltyProgram::exists(),
        ]);
    }
}
