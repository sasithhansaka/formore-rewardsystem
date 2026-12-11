<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `Idempotency-Key` en POST: repetir la misma petición devuelve la respuesta original sin volver a ejecutarla.
 * La misma clave con un cuerpo distinto se rechaza (409). Las claves se conservan 24 h.
 */
class HandleIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        if ($request->isMethodSafe() || $key === null) {
            return $next($request);
        }
        if (strlen($key) > 100) {
            return response()->json(['error' => ['code' => 'invalid_idempotency_key', 'message' => __('Idempotency-Key accepts up to 100 characters.')]], 422);
        }

        $apiKey = $request->attributes->get('api_key');
        $hash = hash('sha256', $request->method().'|'.$request->path().'|'.$request->getContent());

        try {
            $record = IdempotencyKey::create(['api_key_id' => $apiKey->id, 'key' => $key, 'request_hash' => $hash]);
        } catch (UniqueConstraintViolationException) {
            $existing = IdempotencyKey::where('api_key_id', $apiKey->id)->where('key', $key)->first();

            if ($existing->request_hash !== $hash) {
                return response()->json(['error' => ['code' => 'idempotency_conflict', 'message' => __('The Idempotency-Key was already used with a different request.')]], 409);
            }
            if ($existing->response_status === null) {
                return response()->json(['error' => ['code' => 'request_in_progress', 'message' => __('The original request is still being processed.')]], 409);
            }

            return response($existing->response_body, $existing->response_status, ['Content-Type' => 'application/json', 'Idempotent-Replayed' => 'true']);
        }

        $response = $next($request);

        if ($response->getStatusCode() >= 500) {
            $record->delete(); // un error del servidor se puede reintentar con la misma clave
        } else {
            $record->forceFill(['response_status' => $response->getStatusCode(), 'response_body' => $response->getContent()])->save();
        }

        return $response;
    }
}
