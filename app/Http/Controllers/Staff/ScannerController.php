<?php

namespace App\Http\Controllers\Staff;

use App\Crm\CardLinkSender;
use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Staff\Concerns\RunsCardOperations;
use App\Loyalty\CouponService;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Operación en caja. El QR solo identifica la tarjeta: cada operación exige sesión del empleado, permiso,
 * sucursal asignada y una referencia única generada al mostrar el formulario (anti doble envío / repetición).
 */
class ScannerController extends Controller
{
    use RunsCardOperations;

    public function scan(Request $request)
    {
        return view('staff.scan', [
            'branch' => $this->currentBranch($request),
            'programs' => LoyaltyProgram::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'results' => collect(),
        ]);
    }

    public function branch(Request $request)
    {
        $id = (int) $request->input('branch_id');
        abort_unless($request->user()->allowedBranches()->contains('id', $id), 403);
        $request->session()->put('staff_branch_id', $id);

        return back()->with('success', __('Branch selected.'));
    }

    public function lookup(Request $request)
    {
        $code = Str::upper(trim((string) $request->query('code')));
        if ($code === '') {
            return redirect()->route('staff.scan');
        }
        if ($message = $this->notACardMessage((string) $request->query('code'))) {
            return back()->with('error', $message);
        }
        if (preg_match('/^[0-9A-F]{20}$/', $code)) {
            $card = LoyaltyCard::where('serial', $code)->first();

            return $card ? redirect()->route('staff.card', $card->serial) : back()->with('error', __('No card was found with that code at this business.'));
        }

        // Búsqueda por teléfono completo (no se permiten búsquedas parciales para proteger la privacidad).
        $phone = Customer::normalizePhone($code, tenant()->country);
        if (strlen((string) preg_replace('/\D/', '', $code)) < 8) {
            return back()->with('error', __("Scan the QR code, or type the 20-character code or the customer's full phone number."));
        }
        $cards = LoyaltyCard::with(['program', 'customer'])->whereHas('customer', fn ($q) => $q->where('phone', $phone))->get();
        if ($cards->count() === 1) {
            return redirect()->route('staff.card', $cards->first()->serial);
        }

        return view('staff.scan', [
            'branch' => $this->currentBranch($request),
            'programs' => LoyaltyProgram::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'results' => $cards,
            'searched' => true,
        ]);
    }

    public function enroll(Request $request, CustomerService $customers, LoyaltyService $loyalty)
    {
        [$card, $message] = $this->enrollAtRegister($request, $this->currentBranch($request), $customers, $loyalty);

        return redirect()->route('staff.card', $card->serial)->with('success', $message);
    }

    /** «Validar código de canje»: el premio, el cliente, la fecha y si ya se entregó. */
    public function redemption(Request $request)
    {
        $code = trim((string) $request->query('code'));
        if ($code === '') {
            return redirect()->route('staff.scan');
        }

        return view('staff.scan', [
            'branch' => $this->currentBranch($request),
            'programs' => LoyaltyProgram::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'results' => collect(),
            'redemption' => $this->findRedemption($code),
        ]);
    }

    public function deliver(Request $request, string $code)
    {
        $message = $this->deliverRedemption($this->findRedemption($code), $request->user());

        return redirect()->route('staff.redemption', ['code' => $code])->with('success', $message);
    }

    public function card(Request $request, string $serial)
    {
        $card = $this->findCard($serial);

        return view('staff.card', [
            'card' => $card,
            'engine' => $card->engine(),
            'branch' => $this->currentBranch($request),
            'rewards' => $card->engine()->usesRewards() ? $card->program->rewards->where('is_active', true) : collect(),
            'prizes' => \App\Marketing\PrizeGames::unused($card),
            'transactions' => $card->transactions()->with(['user:id,name', 'branch:id,name', 'reversal:id,reverses_transaction_id'])->latest('id')->limit(10)->get(),
            'reference' => (string) Str::uuid(),
        ]);
    }

    public function operate(Request $request, string $serial, string $operation, LoyaltyService $loyalty, CouponService $coupons, CardLinkSender $links)
    {
        $card = $this->findCard($serial);
        $branch = $this->currentBranch($request);
        $request->validate(['reference' => ['required', 'uuid']]);
        // Referencia = UUID del formulario + operación: reenviar el mismo formulario no duplica; otra operación sí procede.
        $ctx = new OperationContext('scan:'.$request->input('reference').':'.$operation, 'scanner', $branch->id, $request->user()->id);
        $result = $this->perform($request, $card, $operation, $ctx, $loyalty, $coupons);

        if ($operation === 'coupon_code') {
            return redirect()->route('staff.card', $card->serial)->with('success', $result);
        }
        if ($request->boolean('send_link')) {
            $links->send($card->customer->load('tenant'));
        }

        return redirect()->route('staff.card', $card->serial)->with('success', $result->message())
            ->with('last_redemption_code', $result->redemption?->code);
    }

    public function reverse(Request $request, LoyaltyTransaction $transaction, LoyaltyService $loyalty)
    {
        return back()->with('success', $this->reverseMovement($request, $transaction, $this->currentBranch($request)->id, $loyalty));
    }

    private function currentBranch(Request $request): Branch
    {
        $allowed = $request->user()->allowedBranches();
        abort_if($allowed->isEmpty(), 403, __("You don't have any branches assigned. Ask an administrator to assign you one."));

        return $allowed->firstWhere('id', $request->session()->get('staff_branch_id')) ?? $allowed->first();
    }
}
