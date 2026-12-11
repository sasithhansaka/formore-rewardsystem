<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function __invoke(Request $request)
    {
        $logs = AuditLog::with('user:id,name')
            ->when($request->query('action'), fn ($q, $a) => $q->where('action', 'like', $a.'%'))
            ->latest('id')->paginate(40)->withQueryString();

        return view('audit', ['logs' => $logs, 'layout' => 'app', 'tz' => tenant()->timezone]);
    }
}
