<?php

namespace App\Http\Controllers\Public;

use App\Crm\CardLinkSender;
use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;

/** Recuperación de acceso: el enlace siempre se envía al contacto registrado; la respuesta no revela si existe. */
class RecoverController extends Controller
{
    public function show(Tenant $tenant)
    {
        return view('public.recover', ['tenant' => $tenant]);
    }

    public function send(Request $request, Tenant $tenant, CustomerService $customers, CardLinkSender $links)
    {
        app(TenantContext::class)->set($tenant);
        $data = $request->validate(['contact' => ['required', 'string', 'max:150']], [], ['contact' => __('phone or email')]);
        $contact = trim($data['contact']);
        $isEmail = str_contains($contact, '@');

        if ($customer = $customers->find($tenant, $isEmail ? null : $contact, $isEmail ? $contact : null)) {
            $links->send($customer->load('tenant'));
        }

        return back()->with('success', __('If we found your record, we sent the link to your card to your registered email or WhatsApp.'));
    }
}
