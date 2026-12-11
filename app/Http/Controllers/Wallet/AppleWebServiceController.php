<?php

namespace App\Http\Controllers\Wallet;

use App\Http\Controllers\Controller;
use App\Models\ApplePassRegistration;
use App\Models\WalletPass;
use App\Wallet\AppleWallet;
use App\Wallet\WalletException;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Servicio web de PassKit (Apple). Los dispositivos se registran para recibir avisos de cambios,
 * consultan qué pases cambiaron y descargan la versión nueva. Autenticación: "ApplePass <authenticationToken>".
 */
class AppleWebServiceController extends Controller
{
    public function register(Request $request, string $device, string $passType, string $serial)
    {
        $pass = $this->authorizedPass($request, $passType, $serial);
        $pushToken = (string) $request->json('pushToken');
        if ($pushToken === '' || strlen($pushToken) > 128) {
            return response('', 400);
        }

        $registration = ApplePassRegistration::firstOrNew(['device_library_identifier' => mb_substr($device, 0, 128), 'wallet_pass_id' => $pass->id]);
        $created = ! $registration->exists;
        $registration->push_token = $pushToken;
        $registration->save();

        return response('', $created ? 201 : 200);
    }

    public function unregister(Request $request, string $device, string $passType, string $serial)
    {
        $pass = $this->authorizedPass($request, $passType, $serial);
        ApplePassRegistration::where('device_library_identifier', $device)->where('wallet_pass_id', $pass->id)->delete();

        return response('', 200);
    }

    /** Números de serie de los pases del dispositivo actualizados desde `passesUpdatedSince`. */
    public function serials(Request $request, string $device, string $passType)
    {
        abort_unless($passType === config('wallet.apple.pass_type_identifier'), 404);
        $since = $request->query('passesUpdatedSince');

        $passes = WalletPass::withoutGlobalScopes()->with('card:id,serial')
            ->whereIn('id', ApplePassRegistration::where('device_library_identifier', $device)->select('wallet_pass_id'))
            ->when(is_numeric($since), fn ($q) => $q->where('content_updated_at', '>', Carbon::createFromTimestamp((int) $since)))
            ->get();

        if ($passes->isEmpty()) {
            return response('', 204);
        }

        return response()->json([
            'serialNumbers' => $passes->map(fn ($p) => $p->card->serial)->values(),
            'lastUpdated' => (string) ($passes->max('content_updated_at')?->timestamp ?? now()->timestamp),
        ]);
    }

    /** Última versión del pase. Responde 304 si no cambió desde If-Modified-Since. */
    public function pass(Request $request, string $passType, string $serial, AppleWallet $apple)
    {
        $pass = $this->authorizedPass($request, $passType, $serial);
        $lastModified = $pass->content_updated_at ?? $pass->updated_at;

        if ($request->headers->has('If-Modified-Since') && $lastModified
            && $lastModified->timestamp <= strtotime((string) $request->header('If-Modified-Since'))) {
            return response('', 304);
        }

        try {
            $binary = $apple->build($pass);
        } catch (WalletException $e) {
            report($e);

            return response('', 500);
        }

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.apple.pkpass',
            'Last-Modified' => $lastModified->toRfc7231String(),
        ]);
    }

    public function log(Request $request)
    {
        $lines = array_slice(array_filter((array) $request->json('logs', []), 'is_string'), 0, 20);
        foreach ($lines as $line) {
            Log::channel(config('logging.default'))->warning('apple_wallet.device_log', ['message' => mb_substr($line, 0, 500)]);
        }
        // También en Superadmin › Apple / Google Wallet, porque en hosting compartido el log no se ve.
        \App\Wallet\WalletHealth::recordDeviceLog($lines);

        return response('', 200);
    }

    private function authorizedPass(Request $request, string $passType, string $serial): WalletPass
    {
        abort_unless($passType === config('wallet.apple.pass_type_identifier'), Response::HTTP_NOT_FOUND);

        $pass = WalletPass::withoutGlobalScopes()->where('platform', 'apple')
            ->whereHas('card', fn ($q) => $q->withoutGlobalScopes()->where('serial', $serial))
            ->with(['card' => fn ($q) => $q->withoutGlobalScopes()])->first();

        $token = (string) preg_replace('/^ApplePass\s+/i', '', (string) $request->header('Authorization'));
        abort_unless($pass && $pass->auth_token && hash_equals($pass->auth_token, $token), Response::HTTP_UNAUTHORIZED);

        return $pass;
    }
}
