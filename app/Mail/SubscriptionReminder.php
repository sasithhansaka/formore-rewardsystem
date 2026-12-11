<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Aviso al propietario antes de que venza la prueba o el periodo pagado, y cuando la cuenta pasa a solo lectura
 * (subscriptions:remind). $billingUrl ya viene armada con APP_URL (subcarpeta incluida).
 */
class SubscriptionReminder extends Mailable
{
    public const KINDS = ['trial_3', 'trial_1', 'paid_7', 'paid_1', 'read_only'];

    public function __construct(public Subscription $subscription, public string $kind, public int $days, public string $billingUrl) {}

    public function envelope(): Envelope
    {
        $when = match (true) {
            $this->days <= 0 => __('today'),
            $this->days === 1 => __('tomorrow'),
            default => __('in :days days', ['days' => $this->days]),
        };

        return new Envelope(subject: match ($this->kind) {
            'trial_3', 'trial_1' => __('Your :platform trial ends :when', ['platform' => platform_name(), 'when' => $when]),
            'paid_7', 'paid_1' => __('Your :platform plan expires :when', ['platform' => platform_name(), 'when' => $when]),
            default => __('Your :platform account is read-only', ['platform' => platform_name()]),
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.subscription-reminder', with: ['tenant' => $this->subscription->tenant]);
    }
}
