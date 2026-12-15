<?php

namespace App\Http\Controllers\Public;

use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Models\LoyaltyCard;
use App\Models\WalletPass;
use App\Referrals\ReferralService;
use App\Tenancy\TenantContext;
use App\Wallet\AppleWallet;
use App\Wallet\GoogleWallet;
use App\Wallet\WalletException;
use App\Wallet\WalletSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Tarjeta del cliente. El enlace secreto (48 caracteres aleatorios) es su credencial; no requiere cuenta. */
class CardController extends Controller
{
    public function show(string $token, ReferralService $referrals, AppleWallet $apple, GoogleWallet $google)
    {
        $card = $this->card($token);
        $program = $card->program;

        return response()->view('public.card', [
            'card' => $card,
            'program' => $program,
            'tenant' => $program->tenant,
            'engine' => $card->engine(),
            'transactions' => $card->transactions()->latest('id')->limit(10)->get(),
            'rewards' => $program->engine()->usesRewards() ? $program->rewards->where('is_active', true) : collect(),
            'referralUrl' => $referrals->isEnabled($program) && $card->isUsable()
                ? $program->enrollmentUrl(['ref' => $referrals->codeFor($card)->code]) : null,
            'appleReady' => $apple->isConfigured(),
            'googleReady' => $google->isConfigured(),
            // Reseñas de Google: el botón aparece desde la visita configurada (o si ya se le pidió).
            'reviewUrl' => \App\Marketing\ReviewRequests::url($program->tenant)
                && ($card->customer->review_requested_at || \App\Marketing\ReviewRequests::visits($card->customer) >= \App\Marketing\ReviewRequests::settings($program->tenant)['after_visits'])
                ? route('public.card.review', $token) : null,
            'game' => \App\Marketing\PrizeGames::forCard($card, $program->tenant),
        ])->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }

    /** Botón «Déjanos una reseña en Google» (página de la tarjeta y reverso del pase): cuenta el toque y lleva a Google. */
    public function review(string $token)
    {
        $card = $this->card($token);
        $url = \App\Marketing\ReviewRequests::url($card->program->tenant);
        abort_unless($url, 404);
        if (! $card->customer->review_clicked_at) {
            $card->customer->forceFill(['review_clicked_at' => now()])->save();
        }

        return redirect()->away($url);
    }

    /** Juego de premios: juega la oportunidad pendiente. El resultado lo decide el servidor; la página lo anima. */
    public function play(Request $request, string $token, \App\Marketing\PrizeGames $games)
    {
        $card = $this->card($token);
        $tenant = $card->program->tenant;
        $play = $tenant->hasFeature('games') && $card->isUsable() ? \App\Marketing\PrizeGames::pending($card) : null;
        abort_unless($play, 404);
        $result = \App\Marketing\PrizeGames::result($games->play($play), $tenant);

        return $request->expectsJson() ? response()->json($result) : back()->with($result['won'] ? 'success' : 'warning', $result['title'].' '.$result['text']);
    }

    /** Descarga el .pkpass firmado. Solo se marca "emitido" si la firma se generó correctamente. */
    public function apple(string $token, AppleWallet $apple, WalletSyncService $sync)
    {
        $card = $this->card($token);
        abort_unless($card->isUsable() || $card->status === 'used', 410);
        $sync->prepare($card);
        $pass = WalletPass::where('loyalty_card_id', $card->id)->where('platform', 'apple')->firstOrFail();
        $pass->auth_token ??= Str::random(40);

        try {
            $binary = $apple->build($pass->setRelation('card', $card));
        } catch (WalletException $e) {
            $pass->forceFill(['last_error' => $e->getMessage(), 'status' => $pass->status === 'issued' ? 'issued' : 'pending_credentials'])->save();
            report($e);

            return back()->with('error', __("Apple Wallet isn't available for this card yet. You can use the QR code on this page."));
        }

        $pass->forceFill(['status' => 'issued', 'external_id' => $card->serial, 'last_synced_at' => now(), 'last_error' => null,
            'content_hash' => sha1(json_encode($apple->passJson($pass))), 'content_updated_at' => $pass->content_updated_at ?? now()])->save();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.apple.pkpass',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($card->program->name).'.pkpass"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Crea/actualiza el objeto en Google y redirige al enlace oficial "Guardar en Google Wallet". */
    public function google(string $token, GoogleWallet $google, WalletSyncService $sync)
    {
        $card = $this->card($token);
        abort_unless($card->isUsable() || $card->status === 'used', 410);
        $sync->prepare($card);
        $pass = WalletPass::where('loyalty_card_id', $card->id)->where('platform', 'google')->firstOrFail()->setRelation('card', $card);

        try {
            if ($pass->status !== 'issued') {
                $google->upsertObject($pass);
                $pass->forceFill(['status' => 'issued', 'last_synced_at' => now(), 'last_error' => null])->save();
            }

            return redirect()->away($google->saveUrl($pass));
        } catch (WalletException $e) {
            $pass->forceFill(['last_error' => $e->getMessage()])->save();
            report($e);

            return back()->with('error', __("Google Wallet isn't available for this card yet. You can use the QR code on this page."));
        }
    }

    public function preferences(Request $request, string $token, CustomerService $customers)
    {
        $card = $this->card($token);
        $customer = $card->customer;
        foreach (['marketing_email', 'marketing_whatsapp'] as $type) {
            $granted = $request->boolean($type);
            if ($customer->{$type} !== $granted) {
                $customers->recordConsent($customer, $type, $granted, 'portal', $request->ip());
            }
        }

        return back()->with('success', __('Communication preferences saved.'));
    }

    private function card(string $token): LoyaltyCard
    {
        abort_unless(strlen($token) === 48 && ctype_alnum($token), 404);
        $card = LoyaltyCard::withoutGlobalScopes()->where('public_token', $token)
            ->with(['program' => fn ($q) => $q->withoutGlobalScopes()->with('tenant.subscription', 'rewards', 'tiers'), 'customer' => fn ($q) => $q->withoutGlobalScopes(), 'tier'])
            ->firstOrFail();
        abort_if($card->customer->anonymized_at !== null, 404);
        app(TenantContext::class)->set($card->program->tenant);
        \App\Http\Middleware\SetLocale::apply(request(), $card->program->tenant);

        return $card;
    }
}
