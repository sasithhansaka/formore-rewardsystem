<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    // El nombre de la plataforma se edita en Marca y SEO (BrandingController).
    public const KEYS = ['default_locale', 'support_email', 'status_message', 'trial_plan_code', 'trial_days',
        'legal_name', 'legal_address', 'legal_rtn', 'legal_email', 'legal_updated_at',
        'paypal_enabled', 'paypal_mode', 'paypal_client_id', 'ai_enabled', 'ai_provider', 'anthropic_model', 'openai_model'];

    public function edit()
    {
        return view('admin.settings', [
            'values' => collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => platform_setting($k)]),
            'plans' => SubscriptionPlan::where('is_active', true)->pluck('name', 'code'),
            'paypalSecretSaved' => (bool) platform_setting('paypal_secret'),
            'anthropicKeySaved' => (bool) platform_setting('anthropic_api_key'),
            'openaiKeySaved' => (bool) platform_setting('openai_api_key'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'default_locale' => ['nullable', Rule::in(array_keys(available_locales()))],
            'support_email' => ['nullable', 'email', 'max:150'],
            'status_message' => ['nullable', 'string', 'max:300'],
            'trial_plan_code' => ['nullable', 'exists:subscription_plans,code'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            // Empresa responsable que aparece en las páginas legales (/legal/*).
            'legal_name' => ['nullable', 'string', 'max:150'],
            'legal_address' => ['nullable', 'string', 'max:255'],
            'legal_rtn' => ['nullable', 'regex:/^\d{4}-?\d{4}-?\d{6}$/'],
            'legal_email' => ['nullable', 'email', 'max:150'],
            'legal_updated_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            // PayPal: el Secret solo se reemplaza si se escribe uno nuevo; se guarda cifrado y nunca se muestra.
            'paypal_enabled' => ['boolean'],
            'paypal_mode' => ['nullable', Rule::in(['sandbox', 'live'])],
            'paypal_client_id' => ['nullable', 'required_if_accepted:paypal_enabled', 'string', 'max:200'],
            'paypal_secret' => ['nullable', 'string', 'max:200', Rule::requiredIf(fn () => $request->boolean('paypal_enabled') && ! platform_setting('paypal_secret'))],
            // Asistente con IA (panel y app): Claude u OpenAI. Las claves se guardan cifradas y nunca se muestran, como el
            // Secret de PayPal; solo se exige la del proveedor activo.
            'ai_enabled' => ['boolean'],
            'ai_provider' => ['nullable', Rule::in(array_keys(\App\Assistant\HelpAssistant::PROVIDERS))],
            'anthropic_api_key' => ['nullable', 'string', 'max:300', 'starts_with:sk-ant-', Rule::requiredIf(fn () => $request->boolean('ai_enabled')
                && $request->input('ai_provider', 'anthropic') === 'anthropic' && ! platform_setting('anthropic_api_key'))],
            'openai_api_key' => ['nullable', 'string', 'max:300', 'starts_with:sk-', Rule::requiredIf(fn () => $request->boolean('ai_enabled')
                && $request->input('ai_provider') === 'openai' && ! platform_setting('openai_api_key'))],
            'anthropic_model' => ['nullable', Rule::in(array_keys(\App\Assistant\HelpAssistant::MODELS['anthropic']))],
            'openai_model' => ['nullable', Rule::in(array_keys(\App\Assistant\HelpAssistant::MODELS['openai']))],
        ], [
            'legal_rtn.regex' => __('The RTN must have 14 digits (with or without dashes: 0801-1990-123456).'),
            'paypal_client_id.required_if_accepted' => __('The Client ID is required to charge with PayPal.'),
            'paypal_secret.required' => __('The Secret is required to charge with PayPal.'),
            'anthropic_api_key.required' => __('The Anthropic API key is required to enable the assistant.'),
            'anthropic_api_key.starts_with' => __('The Anthropic key starts with sk-ant-.'),
            'openai_api_key.required' => __('The OpenAI API key is required to use OpenAI.'),
            'openai_api_key.starts_with' => __('The OpenAI key starts with sk-.'),
        ]);
        $secret = $data['paypal_secret'] ?? null;
        $aiKey = $data['anthropic_api_key'] ?? null;
        $openAiKey = $data['openai_api_key'] ?? null;
        unset($data['paypal_secret'], $data['anthropic_api_key'], $data['openai_api_key']);
        $data['ai_provider'] ??= 'anthropic';
        $data['paypal_enabled'] = $request->boolean('paypal_enabled');
        $data['ai_enabled'] = $request->boolean('ai_enabled');
        foreach ($data as $key => $value) {
            PlatformSetting::put($key, $value);
        }
        if ($secret) {
            PlatformSetting::put('paypal_secret', Crypt::encryptString($secret));
        }
        if ($aiKey) {
            PlatformSetting::put('anthropic_api_key', Crypt::encryptString($aiKey));
        }
        if ($openAiKey) {
            PlatformSetting::put('openai_api_key', Crypt::encryptString($openAiKey));
        }
        audit('platform.settings_updated', null, $data + ['paypal_secret_changed' => (bool) $secret, 'anthropic_key_changed' => (bool) $aiKey, 'openai_key_changed' => (bool) $openAiKey]);

        \App\Seo\LlmsGenerator::refreshQuietly(); // llms.txt lleva el nombre, la descripción, los planes y el contacto

        return back()->with('success', __('Platform settings saved.'));
    }
}
