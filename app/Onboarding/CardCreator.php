<?php

namespace App\Onboarding;

use App\Actions\Fortify\PasswordValidationRules;
use App\Billing\TenantProvisioner;
use App\Loyalty\Types\ProgramType;
use App\Models\AutomationRule;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Referrals\ReferralService;
use App\Support\Marketing;
use App\Support\StampIcons;
use App\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Creador de tarjetas del sitio público: valida el borrador completo del asistente y, en una transacción, crea la
 * empresa (prueba), el propietario, la sucursal, el programa activo con su diseño, premios, niveles, horas felices
 * y avisos automáticos.
 */
class CardCreator
{
    use PasswordValidationRules;

    public const IMAGES = ['logo', 'icon', 'strip'];

    /** Escala de los niveles iniciales según la moneda (umbrales base pensados en lempiras). */
    private const TIER_SCALE = ['HNL' => 1, 'GTQ' => 0.3, 'NIO' => 1.5, 'CRC' => 20, 'MXN' => 0.7, 'COP' => 160, 'USD' => 0.04, 'EUR' => 0.04];

    public function __construct(private TenantProvisioner $provisioner, private TenantContext $context) {}

    /**
     * Valida el borrador (JSON del navegador + contraseña + imágenes) y devuelve los datos limpios.
     *
     * @param  array<string, UploadedFile|null>  $files
     */
    public function validate(array $input, array $files = []): array
    {
        $type = is_string($input['type'] ?? null) && array_key_exists($input['type'], config('loyalty.types')) ? $input['type'] : null;
        $engine = $type ? app(config("loyalty.types.$type")) : null;

        // Normaliza antes de validar: correo en minúsculas y configuración completa (valores por defecto + lo elegido).
        if (is_array($input['account'] ?? null) && is_string($input['account']['email'] ?? null)) {
            $input['account']['email'] = Str::lower(trim($input['account']['email']));
        }
        if ($engine) {
            $wizard = is_array($input['config'] ?? null) ? Arr::only($input['config'], CreatorCatalog::configKeys($type)) : [];
            if ($type === 'stamps') {
                $wizard['reward_name'] = $input['reward_name'] ?? null;
                if (($input['earn_mode'] ?? 'purchase') === 'purchase') {
                    $wizard['amount_per_stamp'] = 0;
                }
            }
            $input['config'] = array_replace(CreatorCatalog::formDefaults($engine), $wizard);
        }

        // Las imágenes solo pueden llegar como archivos, nunca dentro del JSON.
        $validator = Validator::make(Arr::except($input, self::IMAGES) + array_filter($files), $this->rules($type, $engine), EnrollmentForm::messages() + [
            'account.email.unique' => __('An account with that email already exists. Log in or use another email.'),
            'account.accept_terms.accepted' => __('You must accept the terms of service and the privacy policy.'),
            'icon.dimensions' => __('The icon must be square and at least 87×87 px.'),
            'logo.dimensions' => __('The logo must be at least 160×50 px and at most 2000×2000 px.'),
            'strip.dimensions' => __('The strip must be at least 750×246 px (close to a 3:1 ratio).'),
            'milestones.regex' => __('Enter numbers separated by commas, for example: 5,10.'),
            'terms.required_if_accepted' => __('Enter the terms or turn off “Show terms”.'),
        ], $this->attributeNames($engine));

        $validator->after(fn ($v) => $this->afterChecks($v, $input, $type, $files));

        return $validator->validate();
    }

    /**
     * Crea todo y devuelve [empresa, propietario, programa]. Recibe datos ya validados por validate().
     *
     * @param  array<string, UploadedFile|null>  $files
     * @return array{0: Tenant, 1: User, 2: LoyaltyProgram}
     */
    public function create(array $data, array $files = []): array
    {
        $type = $data['type'];
        $engine = app(config("loyalty.types.$type"));
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $stored = [];

        try {
            return DB::transaction(function () use ($data, $files, $type, $engine, $plan, &$stored) {
                [$tenant, $user] = $this->provisioner->provision([
                    'name' => $data['business_name'],
                    'email' => $data['account']['email'],
                    'phone' => self::phone($data['account']['phone'], $data['account']['phone_country']),
                    'country' => $data['country'],
                    'currency' => $data['currency'],
                    'timezone' => CreatorCatalog::countries()[$data['country']]['timezone'],
                ], ['name' => $data['account']['name'], 'email' => $data['account']['email'], 'password' => $data['password']], $plan, 'trial', $data['cycle']);

                return $this->context->run($tenant, function () use ($data, $files, $type, $engine, $tenant, $user, &$stored) {
                    $tenant->forceFill(['settings' => array_replace_recursive($tenant->settings ?? [], [
                        'operations' => ['max_earn_operations_per_day' => (int) $data['daily_limit']],
                    ])])->save();

                    $location = $data['location'] ?? [];
                    if (! empty($location['enabled'])) {
                        Branch::where('tenant_id', $tenant->id)->first()?->update([
                            'address' => $location['address'] ?? null,
                            'latitude' => $location['lat'] ?? null,
                            'longitude' => $location['lng'] ?? null,
                        ]);
                    }

                    $program = $this->program($data, $engine);
                    $this->rewards($program, $data);
                    $this->tiers($program, $data);
                    $this->happyHours($program, $data);
                    $this->automations($program, $data);

                    // Imágenes al final: si algo falla antes, no quedan archivos huérfanos.
                    $design = $program->design;
                    foreach (self::IMAGES as $kind) {
                        if (($file = $files[$kind] ?? null) instanceof UploadedFile) {
                            $design[$kind.'_path'] = $stored[] = $file->storeAs(
                                "programs/{$tenant->id}/{$program->id}", $kind.'-'.Str::random(10).'.'.$file->extension(), 'public');
                        }
                    }
                    $program->forceFill(['design' => $design])->save();

                    audit('creator.completed', $program, ['type' => $type, 'plan' => $tenant->subscription->plan->code, 'cycle' => $data['cycle']], $tenant->id);

                    return [$tenant, $user, $program];
                });
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($stored);
            throw $e;
        }
    }

    /** Teléfono del propietario en E.164 a partir del número local y el país elegido; null si no es válido. */
    public static function phone(?string $phone, string $country): ?string
    {
        [$code, $length] = CreatorCatalog::callingCode($country) ?? [null, null];
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($code === null || $digits === '') {
            return null;
        }
        if (strlen($digits) === $length) {
            return '+'.$code.$digits;
        }

        return str_starts_with($digits, $code) && strlen($digits) === strlen($code) + $length ? '+'.$digits : null;
    }

    private function rules(?string $type, ?ProgramType $engine): array
    {
        $hex = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $icon = ['required', 'string', fn ($attribute, $value, $fail) => is_string($value) && StampIcons::has($value) ? null : $fail(__('That stamp icon does not exist.'))];
        $source = ['required', Rule::in(array_keys(CreatorCatalog::FIELD_SOURCES))];
        $label = ['nullable', 'string', 'max:20'];

        $rules = [
            'type' => ['required', 'string', Rule::in(array_keys(config('loyalty.types')))],
            'barcode_format' => ['required', Rule::in(['qr', 'pdf417'])],
            'business_name' => ['required', 'string', 'min:2', 'max:80'],
            'card_name' => ['nullable', 'string', 'max:60'],
            'colors' => ['required', 'array'],
            'field_1' => ['required', 'array'], 'field_1.source' => $source, 'field_1.label' => $label,
            'field_2' => ['required', 'array'], 'field_2.source' => $source, 'field_2.label' => $label,
            'config' => ['required', 'array'],
            'country' => ['required', Rule::in(array_keys(CreatorCatalog::countries()))],
            'currency' => ['required', Rule::in(array_keys(CreatorCatalog::currencies()))],
            'location' => ['nullable', 'array'],
            'location.enabled' => ['boolean'],
            'location.address' => ['nullable', 'string', 'max:200'],
            'location.lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:location.lng'],
            'location.lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:location.lat'],
            'daily_limit' => ['required', 'integer', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'how_to_earn' => ['nullable', 'string', 'max:300'],
            'reward_text' => ['nullable', 'string', 'max:300'],
            'links' => ['nullable', 'array', 'max:5'],
            'links.*' => ['required', 'array'],
            'links.*.label' => ['required', 'string', 'max:30'],
            'links.*.url' => ['required', 'string', 'max:255', 'url:https'],
            'terms_enabled' => ['required', 'boolean'],
            'terms' => ['nullable', 'required_if_accepted:terms_enabled', 'string', 'max:3000'],
            'terms_url' => ['nullable', 'string', 'max:255', 'url:https'],
            // Solo planes de comercio a la venta y sin subcuentas (nunca uno de agencia).
            'plan_id' => ['required', 'integer', Rule::in(CreatorCatalog::plans()->pluck('id')->all())],
            'cycle' => ['required', Rule::in(array_keys(Marketing::CYCLES))],
            'account' => ['required', 'array'],
            'account.name' => ['required', 'string', 'min:2', 'max:120'],
            'account.email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'account.phone' => ['required', 'string', 'max:20'],
            'account.phone_country' => ['required', Rule::in(array_keys(CreatorCatalog::countries()))],
            'account.accept_terms' => ['accepted'],
            'password' => $this->passwordRules(),
            // Solo PNG/JPG (nunca SVG). Mismos mínimos que el diseñador del panel.
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:min_width=160,min_height=50,max_width=2000,max_height=2000'],
            'icon' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:min_width=87,min_height=87,max_width=2000,max_height=2000,ratio=1'],
            'strip' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:min_width=750,min_height=246,max_width=3000,max_height=1500'],
        ] + EnrollmentForm::rules();
        foreach (CreatorCatalog::COLOR_KEYS as $key) {
            $rules["colors.$key"] = $hex;
        }
        if ($engine) {
            $rules += $engine->validationRules();
        }
        if ($type === 'stamps') {
            $rules += [
                'stamp_icon_active' => $icon,
                'stamp_icon_inactive' => $icon,
                'earn_mode' => ['required', Rule::in(['purchase', 'amount'])],
                'milestones' => ['nullable', 'string', 'max:40', 'regex:/^\s*\d{1,2}(\s*,\s*\d{1,2})*\s*$/'],
            ];
        }
        if ($type === 'membership') {
            $rules += ['member' => ['required', 'array'], 'member.show' => ['boolean'], 'member.label' => ['nullable', 'string', 'max:20']];
        }
        if (in_array($type, CreatorCatalog::REWARD_TYPES, true)) {
            $rules += [
                'reward_name' => ['required', 'string', 'max:60'],
                'reward_kind' => ['nullable', Rule::in(array_keys(CreatorCatalog::REWARD_KINDS))],
                'welcome_bonus' => ['required', 'integer', 'min:0', 'max:1000'],
                'birthday_bonus' => ['required', 'integer', 'min:0', 'max:1000'],
            ];
        }
        if (in_array($type, CreatorCatalog::EARNING_TYPES, true)) {
            $rules += [
                'happy_hours' => ['nullable', 'array', 'max:5'],
                'happy_hours.*' => ['required', 'array'],
                'happy_hours.*.days' => ['required', 'array', 'min:1', 'max:7'],
                'happy_hours.*.days.*' => ['integer', 'between:1,7', 'distinct'],
                'happy_hours.*.from' => ['required', 'date_format:H:i'],
                'happy_hours.*.to' => ['required', 'date_format:H:i'],
                'happy_hours.*.multiplier' => ['required', 'numeric', 'min:1', 'max:10'],
                'referral_enabled' => ['boolean'],
                'messages' => ['nullable', 'array'],
                'messages.earned' => ['nullable', 'string', 'max:200'],
                'messages.reward' => ['nullable', 'string', 'max:200'],
            ];
        }

        return $rules;
    }

    /** Reglas que dependen de varios campos a la vez. */
    private function afterChecks($v, array $input, ?string $type, array $files): void
    {
        EnrollmentForm::check($v, $input['form_fields'] ?? null);

        if ($type === 'stamps' && is_string($input['milestones'] ?? null) && trim($input['milestones']) !== '') {
            $target = (int) ($input['config']['stamps_target'] ?? 0);
            $milestones = array_map('intval', explode(',', $input['milestones']));
            if (count($milestones) > 5 || min($milestones) < 1 || max($milestones) > $target) {
                $v->errors()->add('milestones', __('Use up to 5 numbers between 1 and :target (the total number of stamps).', ['target' => $target]));
            }
        }

        foreach (is_array($input['happy_hours'] ?? null) ? $input['happy_hours'] : [] as $i => $slot) {
            if (is_array($slot) && ($slot['from'] ?? null) !== null && ($slot['from'] ?? null) === ($slot['to'] ?? null)) {
                $v->errors()->add("happy_hours.$i.to", __('The end time must be different from the start time.'));
            }
        }

        $location = is_array($input['location'] ?? null) ? $input['location'] : [];
        if (! empty($location['enabled']) && blank($location['address'] ?? null) && blank($location['lat'] ?? null)) {
            $v->errors()->add('location.address', __('Enter your store’s address or use your location.'));
        }

        $account = is_array($input['account'] ?? null) ? $input['account'] : [];
        if (is_string($account['phone'] ?? null) && is_string($account['phone_country'] ?? null)
            && isset(CreatorCatalog::countries()[$account['phone_country']]) && self::phone($account['phone'], $account['phone_country']) === null) {
            $v->errors()->add('account.phone', __('The phone number does not match the format of the selected country.'));
        }

        $strip = $files['strip'] ?? null;
        if ($strip instanceof UploadedFile && $strip->isValid() && ($size = @getimagesize($strip->getRealPath()))) {
            $ratio = $size[0] / max(1, $size[1]);
            if ($ratio < 2.2 || $ratio > 3.8) {
                $v->errors()->add('strip', __('The strip must be horizontal, with a ratio close to 3:1 (e.g. 1125×369 px).'));
            }
        }
    }

    private function program(array $data, ProgramType $engine): LoyaltyProgram
    {
        $type = $data['type'];
        $config = $engine->normalizeConfig($data['config']) + ['form_fields' => EnrollmentForm::normalize($data['form_fields'])];
        if (in_array($type, CreatorCatalog::EARNING_TYPES, true)) {
            $config['referral'] = ['enabled' => (bool) ($data['referral_enabled'] ?? false)] + ReferralService::DEFAULTS;
        }

        $field1 = $type === 'membership' && ! empty($data['member']['show'])
            ? ['source' => 'name', 'label' => ($data['member']['label'] ?? null) ?: __('Member')]
            : $this->field($data['field_1']);
        $termsOn = (bool) $data['terms_enabled'];
        $back = implode("\n\n", array_filter([
            filled($data['how_to_earn'] ?? null) ? __('How to earn: :text', ['text' => $data['how_to_earn']]) : null,
            filled($data['reward_text'] ?? null) ? __('Reward: :text', ['text' => $data['reward_text']]) : null,
        ]));

        $program = new LoyaltyProgram([
            'type' => $type,
            'name' => filled($data['card_name'] ?? null) ? $data['card_name'] : $engine->label(),
            'slug' => Str::limit(Str::slug($data['card_name'] ?? '') ?: Str::slug($engine->label()), 60, ''),
            'description' => $data['description'] ?? null,
            'terms' => $termsOn ? ($data['terms'] ?? null) : null,
            'status' => 'active',
            'config' => $config,
            'design' => [
                ...array_map(fn ($c) => Str::upper($c), Arr::only($data['colors'], CreatorCatalog::COLOR_KEYS)),
                'logo_text' => Str::limit($data['business_name'], 30, ''),
                'logo_path' => null, 'icon_path' => null, 'strip_path' => null,
                'header_message' => null,
                'back_text' => $back !== '' ? $back : null,
                'barcode_format' => $data['barcode_format'],
                'stamp_icon_active' => $data['stamp_icon_active'] ?? 'star',
                'stamp_icon_inactive' => $data['stamp_icon_inactive'] ?? 'star',
                'field_1' => $field1,
                'field_2' => $this->field($data['field_2']),
                'links' => array_values(array_map(fn ($l) => ['label' => $l['label'], 'url' => $l['url']], $data['links'] ?? [])),
                'terms_url' => $termsOn && filled($data['terms_url'] ?? null) ? $data['terms_url'] : null,
            ],
            'welcome_bonus' => (int) ($data['welcome_bonus'] ?? 0),
            'birthday_bonus' => (int) ($data['birthday_bonus'] ?? 0),
        ]);
        $program->published_at = now();
        $program->save();

        return $program;
    }

    private function field(array $field): array
    {
        return ['source' => $field['source'], 'label' => (string) ($field['label'] ?? '')];
    }

    /**
     * Sellos: un premio en cada hito («5,10») más el de completar la tarjeta. Puntos: catálogo inicial editable.
     * El tipo de premio elegido queda como descripción del premio.
     */
    private function rewards(LoyaltyProgram $program, array $data): void
    {
        $kind = isset(CreatorCatalog::REWARD_KINDS[$data['reward_kind'] ?? '']) ? __(CreatorCatalog::REWARD_KINDS[$data['reward_kind']]) : null;
        if ($program->type === 'stamps') {
            $target = (int) $program->cfg('stamps_target');
            $costs = collect(explode(',', (string) ($data['milestones'] ?? '')))->map(fn ($n) => (int) trim($n))
                ->filter(fn ($n) => $n >= 1 && $n <= $target)->push($target)->unique()->sort()->values();
            $costs->each(fn ($cost) => $program->rewards()->create(['name' => $data['reward_name'], 'description' => $kind, 'cost' => $cost]));
        } elseif ($program->type === 'points') {
            foreach ([100 => [$data['reward_name'], $kind], 250 => [__('Product of your choice'), null], 500 => [__('Grand prize'), null]] as $cost => [$name, $description]) {
                $program->rewards()->create(['name' => $name, 'description' => $description, 'cost' => $cost]);
            }
        }
    }

    /** Membresía y descuento: Bronce, Plata, Oro y Platino por gasto acumulado (editables en el panel). */
    private function tiers(LoyaltyProgram $program, array $data): void
    {
        if (! in_array($program->type, CreatorCatalog::TIER_TYPES, true)) {
            return;
        }
        $scale = self::TIER_SCALE[$data['currency']] ?? 1;
        $base = (float) $program->cfg('base_percent', 0);
        $uses = (int) $program->cfg('default_uses', 0);
        $tiers = [
            ['Bronze', 0, 0, 0, '#B45309'],
            ['Silver', 250000, 3, 2, '#64748B'],
            ['Gold', 750000, 5, 4, '#CA8A04'],
            ['Platinum', 1500000, 10, 8, '#334155'],
        ];
        foreach ($tiers as [$name, $threshold, $extraPercent, $extraUses, $color]) {
            $program->tiers()->create([
                'name' => __($name),
                'threshold' => (int) round($threshold * $scale),
                'discount_percent' => $program->type === 'discount' ? min(100, $base + $extraPercent) : $extraPercent,
                'included_uses' => $program->type === 'membership' ? $uses + $extraUses : null,
                'color' => $color,
            ]);
        }
    }

    /** Horas felices: multiplicador por días de la semana y franja horaria (hora local de la empresa). */
    private function happyHours(LoyaltyProgram $program, array $data): void
    {
        foreach ($data['happy_hours'] ?? [] as $slot) {
            $program->rules()->create([
                'name' => __('Happy hour ×:multiplier (:from–:to)', ['multiplier' => rtrim(rtrim(number_format((float) $slot['multiplier'], 2), '0'), '.'), 'from' => $slot['from'], 'to' => $slot['to']]),
                'kind' => 'multiplier',
                'value' => (float) $slot['multiplier'],
                'conditions' => [
                    'weekdays' => array_values(array_unique(array_map('intval', $slot['days']))),
                    'time_from' => $slot['from'],
                    'time_to' => $slot['to'],
                ],
            ]);
        }
    }

    /** Avisos del pase en Wallet al ganar y al tener un premio disponible ({faltan} y {nombre}). */
    private function automations(LoyaltyProgram $program, array $data): void
    {
        $messages = [
            'earned' => in_array($program->type, CreatorCatalog::EARNING_TYPES, true) ? ($data['messages']['earned'] ?? null) : null,
            'reward_available' => in_array($program->type, CreatorCatalog::REWARD_TYPES, true) ? ($data['messages']['reward'] ?? null) : null,
        ];
        foreach (array_filter($messages, 'filled') as $trigger => $message) {
            AutomationRule::create([
                'name' => $trigger === 'earned' ? __('Notice when earning') : __('Reward available notice'),
                'trigger' => $trigger,
                'conditions' => ['loyalty_program_id' => $program->id],
                'action' => 'send_message',
                'action_config' => ['channel' => 'wallet', 'subject' => $program->name, 'message' => $message],
            ]);
        }
    }

    private function attributeNames(?ProgramType $engine): array
    {
        return array_map(fn (string $name) => __($name), [
            'business_name' => 'name of the business', 'card_name' => 'card name', 'reward_name' => 'reward name', 'reward_kind' => 'reward type',
            'account.name' => 'your name', 'account.email' => 'email', 'account.phone' => 'phone', 'password' => 'password',
            'description' => 'description', 'how_to_earn' => 'how to earn', 'reward_text' => 'reward description',
            'daily_limit' => 'daily limit', 'welcome_bonus' => 'welcome gift', 'birthday_bonus' => 'birthday gift',
            'links.*.label' => 'link text', 'links.*.url' => 'link address', 'terms_url' => 'terms link',
            'happy_hours.*.multiplier' => 'multiplier', 'happy_hours.*.days' => 'days',
            'happy_hours.*.from' => 'start time', 'happy_hours.*.to' => 'end time', 'plan_id' => 'plan',
            'location.address' => 'address', 'logo' => 'logo', 'icon' => 'icon', 'strip' => 'strip',
        ]) + collect($engine?->fields() ?? [])->mapWithKeys(fn ($f, $k) => ["config.$k" => mb_strtolower(__($f['label']))])->all()
          + collect(CreatorCatalog::COLOR_KEYS)->mapWithKeys(fn ($k) => ["colors.$k" => 'color'])->all() + EnrollmentForm::attributes();
    }
}
