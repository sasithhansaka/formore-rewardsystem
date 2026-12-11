<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class CardLinks extends Mailable
{
    public function __construct(public Customer $customer, public Collection $cards) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your cards from :business', ['business' => $this->customer->tenant->name]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.card-links', with: ['tenant' => $this->customer->tenant]);
    }
}
