<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Marketing\TenantMailer;
use App\Marketing\WhatsAppChannel;
use App\Models\Integration;
use App\Onboarding\CreatorCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('app.settings', [
            'tenant' => tenant(),
            'whatsapp' => Integration::where('provider', WhatsAppChannel::PROVIDER)->first(),
            'smtp' => Integration::where('provider', TenantMailer::PROVIDER)->first(),
        ]);
    }

    public function business(Request $request)
    {
        $tenant = tenant();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'legal_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:200'],
            'address' => ['nullable', 'string', 'max:255'],
            'country' => ['required', Rule::in(array_keys(CreatorCatalog::countries()))],
            'currency' => ['required', Rule::in(array_keys(CreatorCatalog::currencies()))],
            'timezone' => ['required', 'timezone:all'],
            'locale' => ['sometimes', Rule::in(array_keys(available_locales()))],
            'brand_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'custom_domain' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i', Rule::unique('tenants')->ignore($tenant->id)],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:min_width=160,min_height=160'],
        ]);
        if ($request->hasFile('logo')) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->storeAs("tenants/{$tenant->id}", 'logo-'.Str::random(10).'.'.$request->file('logo')->extension(), 'public');
        }
        $tenant->update(collect($data)->except('logo')->all());
        audit('tenant.updated', $tenant, ['changes' => array_keys($tenant->getChanges())]);

        return back()->with('success', __('Business details saved.'));
    }

    public function rules(Request $request)
    {
        $data = $request->validate([
            'rfm.period_days' => ['required', 'integer', 'min:30', 'max:1095'],
            'rfm.recent_days' => ['required', 'integer', 'min:1', 'lt:rfm.at_risk_days'],
            'rfm.at_risk_days' => ['required', 'integer', 'min:2', 'lt:rfm.lost_days'],
            'rfm.lost_days' => ['required', 'integer', 'min:3', 'max:1095'],
            'rfm.loyal_min_purchases' => ['required', 'integer', 'min:1', 'lte:rfm.champion_min_purchases'],
            'rfm.champion_min_purchases' => ['required', 'integer', 'min:1'],
            'rfm.champion_min_spend' => ['required', 'numeric', 'min:0'],
            'messaging.max_marketing_per_week' => ['required', 'integer', 'min:0', 'max:21'],
            'operations.scan_cooldown_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
            'operations.max_earn_operations_per_day' => ['required', 'integer', 'min:0', 'max:100'],
            'privacy_policy_url' => ['nullable', 'url', 'max:255'],
        ], [], [
            'rfm.recent_days' => __('recent customer days'), 'rfm.at_risk_days' => __('days for "at risk"'), 'rfm.lost_days' => __('days for "lost"'),
            'rfm.loyal_min_purchases' => __('purchases for "loyal"'), 'rfm.champion_min_purchases' => __('purchases for "champion"'),
        ]);
        $data['rfm']['champion_min_spend'] = (int) round($data['rfm']['champion_min_spend'] * 100);
        $tenant = tenant();
        $tenant->update(['settings' => array_replace_recursive($tenant->settings ?? [], $data)]);
        audit('tenant.settings_updated', $tenant, $data);

        return back()->with('success', __('Rules saved. RFM segments are recalculated every night (or with the recalculate button).'));
    }

    /** Reseñas de Google: pedirle al cliente una reseña después de su visita (ReviewRequests). */
    public function reviews(Request $request)
    {
        \App\Marketing\ReviewRequests::save(tenant(), ['enabled' => $request->boolean('enabled')] + $request->only('url', 'after_visits', 'delay_minutes', 'message'));

        return back()->with('success', __('Google review settings saved.'));
    }

    public function whatsapp(Request $request, WhatsAppChannel $channel)
    {
        abort_unless(tenant()->hasFeature('whatsapp'), 403, __('Your plan does not include WhatsApp.'));
        $current = Integration::where('provider', WhatsAppChannel::PROVIDER)->first();
        $data = $request->validate([
            'phone_number_id' => ['required', 'string', 'max:40', 'regex:/^\d+$/'],
            'access_token' => [$current ? 'nullable' : 'required', 'string', 'max:500'],
            'template_name' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'],
            'template_language' => ['required', 'string', 'max:10'],
            'is_active' => ['boolean'],
        ]);
        $credentials = $data + ['access_token' => $current?->credentials['access_token'] ?? null];
        $credentials['access_token'] = $data['access_token'] ?: $credentials['access_token'];
        // Se prueba con Meta antes de guardar: un número o token equivocado no queda activo en silencio.
        try {
            $account = $channel->verify($credentials['phone_number_id'], $credentials['access_token']);
        } catch (RuntimeException $e) {
            return back()->withInput($request->except('access_token'))->withErrors(['access_token' => $e->getMessage()]);
        }
        Integration::updateOrCreate(['provider' => WhatsAppChannel::PROVIDER], [
            'credentials' => collect($credentials)->except('is_active')->all(),
            'settings' => $account,
            'is_active' => $request->boolean('is_active'),
            'last_verified_at' => now(),
        ]);
        audit('integration.whatsapp_updated', null, ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', __('Connection verified with Meta (:account). The token is stored encrypted.', ['account' => $account['verified_name'] ?? $account['display_phone'] ?? __('number')]));
    }

    /** Remitente propio: antes de guardar se envía un correo de prueba al usuario con esos datos. */
    public function smtp(Request $request, TenantMailer $mailer)
    {
        $current = Integration::where('provider', TenantMailer::PROVIDER)->first();
        $data = $request->validate([
            'host' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9.-]+$/i'],
            'port' => ['required', 'integer', Rule::in([25, 465, 587, 2525])],
            'encryption' => ['required', Rule::in(['tls', 'ssl'])],
            'username' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'max:200'],
            'from_address' => ['required', 'email', 'max:150'],
            'from_name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ], [], ['host' => __('server'), 'port' => __('port'), 'from_address' => __('sender email'), 'from_name' => __('sender name')]);
        $credentials = collect($data)->except('is_active')->all();
        $credentials['password'] = ($data['password'] ?? null) ?: ($current?->credentials['password'] ?? null);
        if ($request->boolean('is_active')) {
            try {
                $mailer->fromCredentials($credentials, 'tenant-test-'.tenant()->id)->raw(
                    __('Test email from :business: your campaigns will be sent from :address.', ['business' => tenant()->name, 'address' => $data['from_address']]),
                    fn ($m) => $m->to($request->user()->email)->subject(__('Custom sender test')));
            } catch (\Throwable $e) {
                return back()->withInput($request->except('password'))->withErrors(['host' => __('Could not send with those details: :error', ['error' => mb_substr($e->getMessage(), 0, 200)])]);
            }
        }
        Integration::updateOrCreate(['provider' => TenantMailer::PROVIDER], [
            'credentials' => $credentials, 'is_active' => $request->boolean('is_active'),
            'last_verified_at' => $request->boolean('is_active') ? now() : $current?->last_verified_at,
        ]);
        audit('integration.smtp_updated', null, ['is_active' => $request->boolean('is_active'), 'host' => $data['host']]);

        return back()->with('success', $request->boolean('is_active')
            ? __('Custom sender active. We sent a test email to :email.', ['email' => $request->user()->email])
            : __('Details saved. Emails keep being sent from the platform until you activate the sender.'));
    }

    /** Envía la plantilla a un número para comprobar que llega (cuenta como conversación en Meta). */
    public function whatsappTest(Request $request, WhatsAppChannel $channel)
    {
        abort_unless(tenant()->hasFeature('whatsapp'), 403, __('Your plan does not include WhatsApp.'));
        $data = $request->validate(['test_phone' => ['required', 'string', 'max:20', 'regex:/^\+?\d{8,15}$/']], [], ['test_phone' => __('test number')]);
        try {
            $channel->sendToPhone(tenant()->id, $data['test_phone'], __('Test message from :business. If you receive it, WhatsApp is ready.', ['business' => tenant()->name]));
        } catch (RuntimeException $e) {
            return back()->withErrors(['test_phone' => $e->getMessage()]);
        }
        audit('integration.whatsapp_tested');

        return back()->with('success', __('Test message sent to :phone.', ['phone' => $data['test_phone']]));
    }
}
