<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Con la suscripción suspendida, cancelada o la prueba vencida la cuenta queda en solo lectura. */
class EnsureSubscriptionOperational
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || tenant()?->subscription?->isOperational()) {
            return $next($request);
        }

        $message = tenant()?->subscription?->blockedByAgency()
            ? __("Your agency's subscription is not active: this sub-account is in read-only mode.")
            : __('Your subscription is not active: the account is in read-only mode.');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['error' => ['code' => 'subscription_inactive', 'message' => $message]], 402);
        }

        return redirect()->route('app.billing')->with('error', $message);
    }
}
