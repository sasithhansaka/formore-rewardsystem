<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Marketing\ReviewRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Reseñas de Google desde la app Fidelia Business (permiso «Configuración del negocio», igual que en el panel). */
class ReviewSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->payload()]);
    }

    public function update(Request $request): JsonResponse
    {
        ReviewRequests::save(tenant(), $request->only('enabled', 'url', 'after_visits', 'delay_minutes', 'message'));

        return response()->json(['data' => $this->payload() + ['saved' => __('Google review settings saved.')]]);
    }

    private function payload(): array
    {
        $tenant = tenant()->fresh();

        return ReviewRequests::settings($tenant) + [
            'default_message' => ReviewRequests::defaultMessage($tenant),
            'delays' => collect(ReviewRequests::DELAYS)->map(fn ($label, $minutes) => ['minutes' => $minutes, 'label' => __($label)])->values(),
            'stats' => ReviewRequests::stats($tenant),
        ];
    }
}
