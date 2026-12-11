<?php

namespace App\Crm;

use App\Mail\CardLinks;
use App\Marketing\WhatsAppChannel;
use App\Models\Customer;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envía los enlaces de las tarjetas al contacto registrado del cliente (nunca a uno nuevo escrito en un formulario).
 * Así un tercero que conozca el teléfono de alguien no puede ver su tarjeta.
 */
class CardLinkSender
{
    public function __construct(private WhatsAppChannel $whatsapp) {}

    /** @return string|null canal usado (email|whatsapp) o null si no hay canal disponible */
    public function send(Customer $customer): ?string
    {
        $cards = $customer->cards()->with('program')->whereIn('status', ['active', 'used'])->get();
        if ($cards->isEmpty() || $customer->anonymized_at) {
            return null;
        }

        if ($customer->email) {
            Mail::to($customer->email)->locale($customer->tenant->locale)->send(new CardLinks($customer, $cards));

            return 'email';
        }

        if ($customer->phone) {
            try {
                $text = with_locale($customer->tenant->locale, fn () => __('Your cards from :business: :cards', [
                    'business' => $customer->tenant->name,
                    'cards' => $cards->map(fn ($c) => $c->program->name.' '.$c->publicUrl())->join(' | '),
                ]));
                $this->whatsapp->send($customer, $text);

                return 'whatsapp';
            } catch (Throwable $e) {
                report($e);
            }
        }

        return null;
    }
}
