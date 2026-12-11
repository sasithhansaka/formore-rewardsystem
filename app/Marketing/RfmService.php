<?php

namespace App\Marketing;

use App\Models\Customer;
use App\Models\Purchase;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Segmentación RFM a partir de compras reales y umbrales configurables por empresa (tenants.settings.rfm).
 *  R = días desde la última compra · F = compras en la ventana · M = monto en la ventana.
 * Orden de evaluación (gana la primera que aplica):
 *  sin compras → new (si se registró hace ≤ recent_days) o no_purchases
 *  R > lost_days → lost · R > at_risk_days → at_risk
 *  R ≤ recent_days y F ≥ champion_min_purchases y M ≥ champion_min_spend → champions
 *  F ≥ loyal_min_purchases → loyal
 *  primera compra hace ≤ recent_days → new · resto → potential
 */
class RfmService
{
    public static function classify(array $s, ?int $recency, int $frequency, int $monetary, ?int $firstPurchaseDaysAgo, int $registeredDaysAgo): string
    {
        return match (true) {
            $recency === null => $registeredDaysAgo <= $s['recent_days'] ? 'new' : 'no_purchases',
            $recency > $s['lost_days'] => 'lost',
            $recency > $s['at_risk_days'] => 'at_risk',
            $recency <= $s['recent_days'] && $frequency >= $s['champion_min_purchases'] && $monetary >= $s['champion_min_spend'] => 'champions',
            $frequency >= $s['loyal_min_purchases'] => 'loyal',
            $firstPurchaseDaysAgo !== null && $firstPurchaseDaysAgo <= $s['recent_days'] => 'new',
            default => 'potential',
        };
    }

    /** @return array<string, int> clientes por segmento */
    public function calculate(Tenant $tenant): array
    {
        $s = $tenant->setting('rfm');
        $now = now();
        $windowStart = $now->copy()->subDays((int) $s['period_days']);

        $stats = Purchase::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('status', 'completed')->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->selectRaw('customer_id, MAX(purchased_at) as last_at, MIN(purchased_at) as first_at,
                SUM(CASE WHEN purchased_at >= ? THEN 1 ELSE 0 END) as freq,
                SUM(CASE WHEN purchased_at >= ? THEN amount ELSE 0 END) as monetary', [$windowStart, $windowStart])
            ->get()->keyBy('customer_id');

        $counts = [];
        // ponytail: una actualización por cliente en lotes de 500; pasar a UPDATE ... CASE si hay >100k clientes por empresa.
        Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNull('anonymized_at')->select(['id', 'created_at'])
            ->chunkById(500, function ($customers) use ($stats, $s, $now, &$counts) {
                DB::transaction(function () use ($customers, $stats, $s, $now, &$counts) {
                    foreach ($customers as $c) {
                        $row = $stats->get($c->id);
                        $recency = $row ? (int) Carbon::parse($row->last_at)->diffInDays($now, true) : null;
                        $segment = self::classify($s, $recency, (int) ($row->freq ?? 0), (int) ($row->monetary ?? 0),
                            $row ? (int) Carbon::parse($row->first_at)->diffInDays($now, true) : null, (int) $c->created_at->diffInDays($now, true));
                        $counts[$segment] = ($counts[$segment] ?? 0) + 1;
                        Customer::withoutGlobalScopes()->whereKey($c->id)->update([
                            'rfm_segment' => $segment, 'rfm_recency_days' => $recency, 'rfm_frequency' => (int) ($row->freq ?? 0),
                            'rfm_monetary' => (int) ($row->monetary ?? 0), 'rfm_calculated_at' => $now,
                        ]);
                    }
                });
            });

        return $counts;
    }
}
