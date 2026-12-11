<?php

namespace App\Http\Controllers\Public;

use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

/** Baja de comunicaciones con un clic (enlace firmado incluido en cada mensaje). */
class UnsubscribeController extends Controller
{
    public function __invoke(Request $request, int $customer, string $channel, CustomerService $customers)
    {
        abort_unless(in_array($channel, ['email', 'whatsapp'], true), 404);
        $model = Customer::withoutGlobalScopes()->with('tenant')->findOrFail($customer);
        $type = 'marketing_'.$channel;

        if ($model->{$type}) {
            $customers->recordConsent($model, $type, false, 'unsubscribe_link', $request->ip());
        }

        return view('public.unsubscribed', ['tenant' => $model->tenant, 'channel' => $channel]);
    }
}
