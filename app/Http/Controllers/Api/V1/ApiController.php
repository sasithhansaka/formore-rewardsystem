<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Integrations\WebhookDispatcher;
use App\Loyalty\LoyaltyException;
use App\Loyalty\OperationContext;
use App\Loyalty\OperationResult;
use App\Models\Branch;
use App\Models\LoyaltyCard;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Utilidades comunes de la API v1: forma de las respuestas, contexto de operación y búsqueda de tarjetas. */
abstract class ApiController extends Controller
{
    protected const PER_PAGE = ['per_page' => ['nullable', 'integer', 'min:1', 'max:100']];

    /** Lista paginada: `{data: [...], meta: {current_page, per_page, total, last_page}}`. */
    protected function paginated(LengthAwarePaginator $page, callable $present): JsonResponse
    {
        return response()->json(['data' => $page->getCollection()->map($present)->values(), 'meta' => [
            'current_page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage(),
        ]]);
    }

    protected function operation(OperationResult $r, int $status = 201): JsonResponse
    {
        return response()->json(['data' => [
            'transaction' => $r->transaction ? WebhookDispatcher::transactionPayload($r->transaction) : null,
            'card' => CardController::present($r->card),
            'discount' => $r->discount,
            'redemption' => $r->redemption ? ['id' => $r->redemption->id, 'code' => $r->redemption->code, 'reward_id' => $r->redemption->reward_id] : null,
            'replayed' => $r->replayed,
            'message' => $r->message(),
        ]], $r->replayed ? 200 : $status);
    }

    protected function card(string $serial): LoyaltyCard
    {
        return LoyaltyCard::with(['program.tenant.subscription', 'program.rewards', 'program.tiers', 'program.rules', 'customer', 'tier'])
            ->where('serial', Str::upper($serial))->firstOrFail();
    }

    /**
     * La referencia del libro mayor deriva de clave API + ruta + Idempotency-Key (si viene) o es única por petición.
     * Incluye la clave API porque cada integración tiene su propio espacio de Idempotency-Key.
     */
    protected function ctx(Request $request, ?string $branchCode = null, ?string $reference = null): OperationContext
    {
        $branchId = null;
        if ($branchCode) {
            $branchId = Branch::where('code', Str::upper($branchCode))->value('id') ?? throw new LoyaltyException(__('Unknown branch.'), 'unknown_branch');
        }
        $key = $request->header('Idempotency-Key');
        $apiKeyId = $request->attributes->get('api_key')->id;

        return new OperationContext(
            $reference ?? ('api:'.($key ? substr(hash('sha256', $apiKeyId.'|'.$request->path().'|'.$key), 0, 40) : Str::uuid())),
            'api', $branchId, null, $apiKeyId,
        );
    }

    /** Fecha local de la empresa a UTC. Una fecha sin hora se toma como inicio (o fin) del día. */
    protected function localDate(?string $value, bool $endOfDay = false): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        $date = CarbonImmutable::parse($value, tenant()->timezone);
        if (strlen($value) === 10) {
            $date = $endOfDay ? $date->endOfDay() : $date->startOfDay();
        }

        return $date->utc();
    }
}
