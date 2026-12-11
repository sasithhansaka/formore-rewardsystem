<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Loyalty\ProgramCopier;
use App\Models\Branch;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\WalletPass;
use App\Onboarding\EnrollmentForm;
use App\Referrals\ReferralService;
use App\Support\Qr;
use App\Support\StampIcons;
use App\Wallet\AppleWallet;
use App\Wallet\PassContent;
use App\Wallet\WalletSyncService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProgramController extends Controller
{
    private const STAMP_COLORS = ['stamp_area_color', 'stamp_bg_color', 'stamp_border_color', 'stamp_active_color', 'stamp_inactive_color'];

    public function index()
    {
        $programs = LoyaltyProgram::withCount(['cards', 'cards as active_cards_count' => fn ($q) => $q->where('status', 'active')])->latest()->get();

        return view('app.programs.index', compact('programs'));
    }

    public function create(Request $request)
    {
        $types = collect(config('loyalty.types'))->map(fn ($class) => app($class));
        $type = $types->has($request->query('type')) ? $types[$request->query('type')] : null;

        return view('app.programs.create', compact('types', 'type'));
    }

    public function store(Request $request)
    {
        $engine = app(config('loyalty.types.'.$request->input('type')) ?? abort(422));
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(config('loyalty.types')))],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'welcome_bonus' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'birthday_bonus' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ] + $engine->validationRules(), [], $this->attributeNames($engine));

        $program = LoyaltyProgram::create([
            'type' => $data['type'],
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'terms' => $data['terms'] ?? null,
            'status' => 'draft',
            'config' => $engine->normalizeConfig($request->input('config', [])),
            'design' => ['logo_text' => tenant()->name, 'background_color' => tenant()->brand_color] + LoyaltyProgram::DEFAULT_DESIGN,
            'welcome_bonus' => $data['welcome_bonus'] ?? 0,
            'birthday_bonus' => $data['birthday_bonus'] ?? 0,
        ]);
        if ($engine->key() === 'stamps') {
            $program->rewards()->create(['name' => $program->cfg('reward_name'), 'cost' => $program->cfg('stamps_target')]);
        }
        audit('program.created', $program, ['type' => $program->type]);

        return redirect()->route('app.programs.design', $program)->with('success', __('Program created as a draft. Now customize the card design.'));
    }

    public function show(LoyaltyProgram $program)
    {
        $program->load(['rewards.minTier', 'tiers', 'rules']);
        $stats = [
            'cards' => $program->cards()->count(),
            'active' => $program->cards()->where('status', 'active')->count(),
            'wallet' => WalletPass::where('status', 'issued')->whereHas('card', fn ($q) => $q->where('loyalty_program_id', $program->id))->count(),
            'balance' => (int) $program->cards()->sum('balance'),
        ];

        return view('app.programs.show', [
            'program' => $program,
            'engine' => $program->engine(),
            'stats' => $stats,
            'referral' => ReferralService::settings($program),
            'branches' => Branch::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function edit(LoyaltyProgram $program)
    {
        return view('app.programs.edit', ['program' => $program, 'engine' => $program->engine()]);
    }

    public function update(Request $request, LoyaltyProgram $program)
    {
        $engine = $program->engine();
        // Formulario de inscripción: «standard» = lista vacía; «custom» = mismas reglas del creador del sitio.
        $customForm = $request->input('form_mode') === 'custom';
        if ($customForm) {
            $request->merge(['form_fields' => EnrollmentForm::withKeys($request->input('form_fields'))]);
        }
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'welcome_bonus' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'birthday_bonus' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'enrollment_open' => ['boolean'],
            'form_mode' => ['nullable', Rule::in(['standard', 'custom'])],
        ] + ($customForm ? EnrollmentForm::rules() : []) + $engine->validationRules(), array_map(fn ($m) => __($m), EnrollmentForm::MESSAGES), $this->attributeNames($engine) + array_map(fn ($a) => __($a), EnrollmentForm::ATTRIBUTES))
            ->after(function ($v) use ($customForm, $request) {
                if ($customForm) {
                    EnrollmentForm::check($v, $request->input('form_fields'));
                }
            })->validate();

        $oldTarget = $program->cfg('stamps_target');
        $oldReward = $program->cfg('reward_name');
        // Las claves ajenas al motor (referral, form_fields del creador, …) no están en este formulario: se conservan.
        $config = $engine->normalizeConfig($request->input('config', [])) + array_diff_key($program->config ?? [], $engine->fields());
        if ($request->filled('form_mode')) {
            $config['form_fields'] = $customForm ? EnrollmentForm::normalize($data['form_fields']) : [];
        }
        $program->update(['config' => $config, 'welcome_bonus' => $data['welcome_bonus'] ?? 0, 'birthday_bonus' => $data['birthday_bonus'] ?? 0]
            + collect($data)->only(['name', 'description', 'terms', 'enrollment_open'])->all());

        // Sellos: la recompensa de completar la tarjeta sigue al total de sellos y al «Premio al completar».
        if ($engine->key() === 'stamps' && ($oldTarget !== $program->cfg('stamps_target') || $oldReward !== $program->cfg('reward_name'))) {
            $program->rewards()->where('cost', $oldTarget)->update(['cost' => $program->cfg('stamps_target'), 'name' => $program->cfg('reward_name')]);
        }
        audit('program.updated', $program, ['changes' => array_keys($program->getChanges())]);
        $this->refreshPasses($program);

        return redirect()->route('app.programs.show', $program)->with('success', __('Program rules updated.'));
    }

    public function design(LoyaltyProgram $program)
    {
        return view('app.programs.design', ['program' => $program->load('rewards', 'tiers'), 'fieldSources' => PassContent::FIELD_SOURCES]);
    }

    public function updateDesign(Request $request, LoyaltyProgram $program)
    {
        $hex = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $source = Rule::in(array_keys(PassContent::FIELD_SOURCES)); // mismo catálogo que dibuja el pase
        $data = $request->validate([
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'foreground_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'label_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo_text' => ['nullable', 'string', 'max:30'],
            'header_message' => ['nullable', 'string', 'max:60'],
            'back_text' => ['nullable', 'string', 'max:1000'],
            // Solo PNG/JPG (nunca SVG: riesgo de XSS). Dimensiones mínimas según Apple/Google.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:min_width=160,min_height=50,max_width=2000,max_height=2000'],
            'icon' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:min_width=87,min_height=87,max_width=2000,max_height=2000,ratio=1'],
            'strip' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:min_width=750,min_height=246,max_width=3000,max_height=1500'],
            'remove_strip' => ['boolean'],
            'barcode_format' => ['nullable', Rule::in(['qr', 'pdf417'])],
            'stamp_icon_active' => ['nullable', 'string', Rule::in(StampIcons::keys())],
            'stamp_icon_inactive' => ['nullable', 'string', Rule::in(StampIcons::keys())],
            'field_1' => ['nullable', 'array'], 'field_1.source' => ['required_with:field_1', $source], 'field_1.label' => ['nullable', 'string', 'max:20'],
            'field_2' => ['nullable', 'array'], 'field_2.source' => ['required_with:field_2', $source], 'field_2.label' => ['nullable', 'string', 'max:20'],
            'links' => ['nullable', 'array', 'max:5'], 'links.*' => ['array'],
            'links.*.label' => ['nullable', 'required_with:links.*.url', 'string', 'max:30'],
            'links.*.url' => ['nullable', 'required_with:links.*.label', 'url:https', 'max:255'],
            'terms_url' => ['nullable', 'url:https', 'max:255'],
        ] + array_fill_keys(self::STAMP_COLORS, $hex), [
            'logo.dimensions' => __('The logo must be at least 160×50 px and at most 2000×2000 px.'),
            'icon.dimensions' => __('The icon must be square and at least 87×87 px (max. 2000×2000 px).'),
            'strip.dimensions' => __('The strip image must be at least 750×246 px (roughly a 3:1 ratio).'),
            'links.*.url.url' => __('Each link must be a valid https:// address.'),
            'terms_url.url' => __('The terms link must be a valid https:// address.'),
            '*.regex' => __('Use a hex color such as #1E1B4B.'),
            'stamp_icon_active.in' => $galleryIcon = __('Choose an icon from the gallery.'), 'stamp_icon_inactive.in' => $galleryIcon,
        ], ['field_1.label' => __('data field 1 label'), 'field_2.label' => __('data field 2 label'), 'links.*.label' => __('link text'), 'links.*.url' => __('link')]);

        if ($request->hasFile('strip')) {
            [$w, $h] = getimagesize($request->file('strip')->getRealPath());
            if ($w / $h < 2.2 || $w / $h > 3.8) {
                return back()->withInput()->withErrors(['strip' => __('The strip must be horizontal with a ratio close to 3:1 (e.g. 1125×369 px).')]);
            }
        }

        // Las claves ausentes del formulario (p. ej. sellos en programas que no son de sellos) conservan su valor.
        $design = array_merge($program->design ?? [], collect($data)->only([
            'background_color', 'foreground_color', 'label_color', 'logo_text', 'header_message', 'back_text', 'barcode_format',
            'stamp_icon_active', 'stamp_icon_inactive', 'field_1', 'field_2', 'terms_url', ...self::STAMP_COLORS,
        ])->all());
        foreach (['field_1', 'field_2'] as $f) {
            if (isset($design[$f])) {
                $design[$f] = ['source' => $design[$f]['source'], 'label' => $design[$f]['label'] ?? null];
            }
        }
        // El formulario siempre envía la lista completa de enlaces: filas vacías se descartan.
        $design['links'] = collect($data['links'] ?? [])->filter(fn ($l) => filled($l['url'] ?? null))
            ->map(fn ($l) => ['label' => $l['label'], 'url' => $l['url']])->values()->all();
        if ($request->hasFile('logo')) {
            $design['logo_path'] = $this->storeImage($request->file('logo'), $program, 'logo', $design['logo_path'] ?? null);
        }
        if ($request->hasFile('icon')) {
            $design['icon_path'] = $this->storeImage($request->file('icon'), $program, 'icon', $design['icon_path'] ?? null);
        }
        if ($request->hasFile('strip')) {
            $design['strip_path'] = $this->storeImage($request->file('strip'), $program, 'strip', $design['strip_path'] ?? null);
        } elseif ($request->boolean('remove_strip') && ! empty($design['strip_path'])) {
            Storage::disk('public')->delete($design['strip_path']);
            $design['strip_path'] = null;
        }

        $program->forceFill(['design' => $design, 'design_version' => $program->design_version + 1])->save();
        audit('program.design_updated', $program, ['version' => $program->design_version]);
        $queued = $this->refreshPasses($program);

        return back()->with('success', $program->isActive()
            ? __('Design saved. An update was scheduled for :count pass(es) already issued.', ['count' => $queued])
            : __('Design saved. Activate the program to start issuing cards.'));
    }

    public function status(Request $request, LoyaltyProgram $program, PlanLimits $limits)
    {
        $status = $request->validate(['status' => ['required', Rule::in(['active', 'paused', 'archived'])]])['status'];
        // Activos y pausados cuentan para el límite del plan (igual que la API); «Restaurar» un archivado lo deja en pausa.
        if (in_array($status, ['active', 'paused'], true) && ! in_array($program->status, ['active', 'paused'], true)) {
            $limits->assertCanAdd(tenant(), 'programs');
        }
        $from = $program->status;
        $program->forceFill(['status' => $status, 'published_at' => $program->published_at ?? ($status === 'active' ? now() : null)])->save();
        audit('program.status_changed', $program, ['status' => $status]);
        if ($status === 'active') {
            $this->refreshPasses($program);
        }

        return back()->with('success', match (true) {
            $status === 'archived' => __('Program archived: it no longer accepts sign-ups or operations. You can restore it whenever you want.'),
            $from === 'archived' => __('Program restored as paused. Click “Activate” when you want to receive customers again.'),
            default => __('Program status: :status.', ['status' => __(LoyaltyProgram::STATUSES[$status])]),
        });
    }

    /** Copia en borrador dentro de la misma empresa, con sus sucursales en las reglas. */
    public function duplicate(LoyaltyProgram $program, PlanLimits $limits, ProgramCopier $copier)
    {
        $limits->assertCanAdd(tenant(), 'programs');
        $copy = $copier->copy($program, tenant(), __(':name (copy)', ['name' => Str::limit($program->name, 72, '')]));
        audit('program.duplicated', $copy, ['source_id' => $program->id]);

        return redirect()->route('app.programs.show', $copy)->with('success', __('We created “:name” as a draft. Review its rules and design, and activate it when it is ready.', ['name' => $copy->name]));
    }

    public function share(Request $request, LoyaltyProgram $program)
    {
        return view('app.programs.share', [
            'program' => $program,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            // Etiqueta de origen (?src=) para los enlaces: «Volante centro» → volante-centro.
            'src' => Str::limit(Str::slug((string) $request->query('src')), 40, '') ?: null,
        ]);
    }

    public function qr(Request $request, LoyaltyProgram $program)
    {
        $branch = $request->query('b') ? Branch::where('code', $request->query('b'))->firstOrFail() : null;
        $url = $program->enrollmentUrl(array_filter(['b' => $branch?->code, 'src' => $request->query('src')]));

        return response(Qr::svg($url, (int) min(1200, max(200, $request->integer('size', 600)))), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="qr-'.$program->slug.($branch ? '-'.$branch->code : '').'.svg"',
        ]);
    }

    /** Pase sin firmar (solo desarrollo) para revisar pass.json e imágenes. */
    public function applePreview(LoyaltyCard $card, AppleWallet $apple)
    {
        abort_if(app()->isProduction(), 404);
        $pass = WalletPass::firstOrCreate(['loyalty_card_id' => $card->id, 'platform' => 'apple'], ['status' => 'pending', 'auth_token' => Str::random(40)]);

        return response($apple->buildUnsignedPreview($pass), 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="preview-'.$card->serial.'.zip"',
        ]);
    }

    private function refreshPasses(LoyaltyProgram $program): int
    {
        return $program->isActive() ? app(WalletSyncService::class)->programChanged($program) : 0;
    }

    private function storeImage(UploadedFile $file, LoyaltyProgram $program, string $kind, ?string $previous): string
    {
        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return $file->storeAs("programs/{$program->tenant_id}/{$program->id}", $kind.'-'.Str::random(10).'.'.$file->extension(), 'public');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'programa', 60, '');
        $slug = $base;
        for ($i = 2; LoyaltyProgram::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function attributeNames($engine): array
    {
        return collect($engine->fields())->mapWithKeys(fn ($f, $k) => ["config.$k" => mb_strtolower(__($f['label']))])->all();
    }
}
