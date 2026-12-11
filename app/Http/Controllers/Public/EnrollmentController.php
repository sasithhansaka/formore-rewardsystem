<?php

namespace App\Http\Controllers\Public;

use App\Crm\CardLinkSender;
use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\Branch;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Onboarding\CreatorCatalog;
use App\Referrals\ReferralService;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Página pública de inscripción: marca del comercio, condiciones, datos mínimos y consentimiento. */
class EnrollmentController extends Controller
{
    /** Validación por tipo de campo del formulario personalizado (loyalty_programs.config.form_fields). */
    private const FIELD_RULES = [
        'first_name' => ['string', 'min:1', 'max:60'],
        'last_name' => ['string', 'max:60'],
        'phone' => ['string', 'min:8', 'max:20', 'regex:/^[0-9+\s\-()]+$/'],
        'email' => ['email:rfc', 'max:150'],
        'birthday' => ['date', 'before:today', 'after:1900-01-01'],
        'text' => ['string', 'max:200'],
        'number' => ['numeric', 'between:-1000000000,1000000000'],
        'date' => ['date', 'after:1900-01-01', 'before:2200-01-01'],
        'url' => ['url:http,https', 'max:255'],
    ];

    public function show(Request $request, Tenant $tenant, LoyaltyProgram $program)
    {
        app(TenantContext::class)->set($tenant);

        return view('public.enroll', [
            'tenant' => $tenant,
            'program' => $program,
            'available' => $this->available($tenant, $program),
            'ref' => $request->query('ref'),
            'formFields' => $this->formFields($program),
        ]);
    }

    public function store(Request $request, Tenant $tenant, LoyaltyProgram $program, CustomerService $customers, LoyaltyService $loyalty, ReferralService $referrals, CardLinkSender $links)
    {
        app(TenantContext::class)->set($tenant);
        abort_unless($this->available($tenant, $program), 403, __('This program is not accepting sign-ups right now.'));

        if ($request->filled('website')) { // honeypot anti-bots
            return redirect()->route('public.enroll', [$tenant, $program]);
        }

        $formFields = $this->formFields($program);
        [$data, $custom] = $formFields ? $this->customData($request, $formFields) : [$request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\s\-()]+$/'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'birthday' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'accept_terms' => ['accepted'],
            'marketing_email' => ['boolean'],
            'marketing_whatsapp' => ['boolean'],
            'ref' => ['nullable', 'string', 'max:16'],
        ], ['accept_terms.accepted' => __('You must accept the terms and the processing of your data.')], ['phone' => __('phone'), 'birthday' => __('date of birth')]), []];

        // Si ya existe, nunca mostramos su tarjeta aquí: enviamos el enlace a su contacto registrado.
        if ($existing = $customers->find($tenant, $data['phone'], $data['email'] ?? null)) {
            $hasCard = LoyaltyCard::where('loyalty_program_id', $program->id)->where('customer_id', $existing->id)->exists();
            if (! $hasCard) {
                $loyalty->issueCard($program, $existing, new OperationContext('enroll:'.$program->id.':'.$existing->id, 'public'));
            }
            $channel = $links->send($existing->load('tenant'));

            return back()->with($channel ? 'success' : 'warning', match ($channel) {
                'email' => __('You were already registered. We sent the link to your card to the email you registered.'),
                'whatsapp' => __('You were already registered. We sent the link to your card via WhatsApp.'),
                default => __('You are already registered. Ask the staff at :business to help you recover your card.', ['business' => $tenant->name]),
            });
        }

        $branch = $request->query('b') ? Branch::where('code', $request->query('b'))->first() : null;
        [$customer, $card] = DB::transaction(function () use ($tenant, $program, $data, $custom, $request, $branch, $customers, $loyalty) {
            [$customer, $created] = $customers->findOrCreate($tenant, $data + ['branch_id' => $branch?->id], 'public_form', $request->query('src'));
            if ($created && $custom) {
                $customer->update(['custom_fields' => $custom]);
            }
            foreach (['terms' => true, 'privacy' => true, 'marketing_email' => $request->boolean('marketing_email'), 'marketing_whatsapp' => $request->boolean('marketing_whatsapp')] as $type => $granted) {
                $customers->recordConsent($customer, $type, $granted, 'enrollment', $request->ip());
            }
            $card = $loyalty->issueCard($program, $customer, new OperationContext('enroll:'.$program->id.':'.$customer->id, 'public', $branch?->id));

            return [$customer, $card];
        });

        if ($code = $data['ref'] ?? null) {
            $referrals->register($code, $customer, $program, true, $request->ip());
        }

        return redirect()->route('public.card', $card->public_token)->with('success', __('All set! Your card has been created. Save it to your Wallet.'));
    }

    private function available(Tenant $tenant, LoyaltyProgram $program): bool
    {
        return $program->isActive() && $program->enrollment_open && (bool) $tenant->subscription?->isOperational();
    }

    /** Formulario personalizado del programa (config.form_fields) o [] para usar el formulario estándar. */
    private function formFields(LoyaltyProgram $program): array
    {
        return array_values(array_filter((array) data_get($program->config, 'form_fields', []),
            fn ($f) => is_array($f) && isset($f['key'], $f['type'], self::FIELD_RULES[$f['type']])));
    }

    /**
     * Valida el formulario personalizado (campos «f[clave]»). Los tipos estándar van a las columnas del cliente
     * (nombre + apellido → name) y el resto a customers.custom_fields.
     *
     * @return array{0: array, 1: array}
     */
    private function customData(Request $request, array $fields): array
    {
        $rules = ['accept_terms' => ['accepted'], 'marketing_email' => ['boolean'], 'marketing_whatsapp' => ['boolean'], 'ref' => ['nullable', 'string', 'max:16']];
        $names = [];
        foreach ($fields as $f) {
            $rules["f.{$f['key']}"] = [empty($f['required']) ? 'nullable' : 'required', ...self::FIELD_RULES[$f['type']]];
            $names["f.{$f['key']}"] = mb_strtolower((string) ($f['label'] ?? $f['key']));
        }
        $valid = $request->validate($rules, ['accept_terms.accepted' => __('You must accept the terms and the processing of your data.')], $names);

        $values = $valid['f'] ?? [];
        $standard = [];
        $custom = [];
        foreach ($fields as $f) {
            $value = $values[$f['key']] ?? null;
            if (in_array($f['type'], CreatorCatalog::STANDARD_FORM_TYPES, true)) {
                $standard[$f['type']] = $value;
            } elseif ($value !== null && $value !== '') {
                $custom[$f['key']] = $value;
            }
        }
        $hasContact = collect($fields)->contains(fn ($f) => in_array($f['type'], ['phone', 'email'], true));
        if ($hasContact && blank($standard['phone'] ?? null) && blank($standard['email'] ?? null)) {
            $first = collect($fields)->first(fn ($f) => in_array($f['type'], ['phone', 'email'], true));
            throw ValidationException::withMessages(["f.{$first['key']}" => __('Enter your phone number or email to identify your card.')]);
        }

        $data = [
            'name' => trim(($standard['first_name'] ?? '').' '.($standard['last_name'] ?? '')) ?: __('Customer'),
            'phone' => $standard['phone'] ?? null,
            'email' => $standard['email'] ?? null,
            'birthday' => $standard['birthday'] ?? null,
            'ref' => $valid['ref'] ?? null,
        ];

        return [$data, $custom];
    }
}
