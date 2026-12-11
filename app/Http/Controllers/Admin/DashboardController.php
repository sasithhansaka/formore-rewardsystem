<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\WalletPass;
use App\Models\WalletSyncJob;
use App\Wallet\AppleWallet;
use App\Wallet\GoogleWallet;
use Illuminate\Support\Facades\DB;

/** Estadísticas globales agregadas (sin datos personales de clientes). */
class DashboardController extends Controller
{
    public function __invoke(AppleWallet $apple, GoogleWallet $google, \App\Analytics\PlatformMetrics $platform)
    {
        return view('admin.dashboard', [
            // Gráficas (mismos datos que la app del superadmin).
            'dailyTransactions' => $platform->dailyTransactions(),
            'dailyCustomers' => $platform->dailyCustomers(),
            'monthlyTenants' => $platform->monthlyTenants(),
            'monthlyRevenue' => $platform->monthlyRevenue(),
            'subscriptionMix' => $platform->subscriptionsByStatus(),
            'topTenants' => $platform->topTenants(),
            'activity' => $platform->recentActivity(),
            'tenants' => Tenant::count(),
            'subscriptions' => Subscription::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
            'customers' => Customer::whereNull('anonymized_at')->count(),
            'cards' => LoyaltyCard::count(),
            'transactions30' => LoyaltyTransaction::where('created_at', '>=', now()->subDays(30))->count(),
            'passes' => WalletPass::where('status', 'issued')->selectRaw('platform, COUNT(*) as n')->groupBy('platform')->pluck('n', 'platform'),
            'walletFailed' => WalletSyncJob::where('status', 'failed')->count(),
            'failedJobs' => DB::table('failed_jobs')->count(),
            'pendingJobs' => DB::table('jobs')->count(),
            'revenue30' => SubscriptionPayment::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->pluck('total', 'currency'),
            'newTenants' => Tenant::with(['subscription.plan', 'subscription.agencySubscription'])->latest()->limit(8)->get(),
            'appleMissing' => $apple->missingRequirements(),
            'googleMissing' => $google->missingRequirements(),
            'goLive' => \App\Support\GoLive::checks(),
        ]);
    }
}
