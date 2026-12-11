<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ReferralEvent;

class ReferralController extends Controller
{
    public function __invoke()
    {
        $stats = ReferralEvent::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $rejections = ReferralEvent::where('status', 'rejected')->selectRaw('reject_reason, COUNT(*) as n')->groupBy('reject_reason')->pluck('n', 'reject_reason');
        $top = ReferralEvent::where('status', 'rewarded')->selectRaw('referrer_customer_id, COUNT(*) as n')->groupBy('referrer_customer_id')
            ->orderByDesc('n')->limit(10)->with('referrer:id,name')->get();

        return view('app.referrals', [
            'stats' => $stats,
            'rejections' => $rejections,
            'top' => $top,
            'events' => ReferralEvent::with(['referrer:id,name', 'referred:id,name'])->latest('id')->paginate(25),
        ]);
    }
}
