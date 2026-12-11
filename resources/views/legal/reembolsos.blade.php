@extends('legal.layout', ['title' => __('Refund policy')])

@section('content')
    @php($trial = \App\Support\Marketing::trialDays())

    <p>
        {{ __('This policy explains when we refund payments made for :platform plans. We recommend using the free trial before subscribing: that way you can check that the Platform works for you without paying anything.', ['platform' => platform_name()]) }}
    </p>

    <h2>{{ __('1. Free trial') }}</h2>
    <p>
        {{ __('New accounts get a :days-day trial at no cost and without registering a credit card. If you don’t activate a plan, you aren’t charged anything: the account switches to read-only mode.', ['days' => $trial]) }}
    </p>

    <h2>{{ __('2. How payment works') }}</h2>
    <p>
        {{ __('Plans are paid in advance for a monthly, quarterly or yearly cycle, in US dollars (USD).') }}
        @if (\App\Billing\PayPal::enabled())
            {{ __('Payment is made from the dashboard with PayPal (PayPal account or debit or credit card processed by PayPal). The Platform does not receive or store card details.') }}
        @else
            {{ __('Payment is arranged with our team and recorded in your account. The Platform does not process card payments.') }}
        @endif
    </p>

    <h2>{{ __('3. Cancellation') }}</h2>
    <p>
        {{ __('You can cancel at any time from Plan & billing ("Cancel my plan") or by writing to [Legal email] or to support. The plan doesn’t renew and the service stays active until the end of the period already paid.') }}
    </p>

    <h2>{{ __('4. When refunds apply') }}</h2>
    <ul>
        <li>{!! __('<strong>Duplicate charges or billing errors:</strong> we refund the amount overcharged.') !!}</li>
        <li>{!! __('<strong>Serious outage attributable to us:</strong> if the Platform was unavailable for more than 24 consecutive hours due to causes within our control, we refund or credit the proportional amount.') !!}</li>
        <li>{!! __('<strong>Quarterly and yearly plans:</strong> we don’t refund unused months; the service stays active until the end of the paid period.') !!}</li>
        <li>{!! __('<strong>Anything required by law</strong> under applicable consumer protection rules.') !!}</li>
    </ul>
    <p>{{ __('Outside these cases, we don’t give prorated refunds for periods already started.') }}</p>

    <h2>{{ __('5. How to request one') }}</h2>
    <ul>
        <li>{{ __('Write to [Legal email] within 30 days of the charge, with the business name, the date and the amount.') }}</li>
        <li>{{ __('We’ll reply within 10 business days at most.') }}</li>
        <li>{{ __('If applicable, we refund through the same payment method (for PayPal payments, to the same account or card) or one we agree on with you, within 15 business days.') }}</li>
    </ul>

    <h2>{{ __('6. Plan changes') }}</h2>
    <p>
        @if (\App\Billing\PayPal::enabled())
            {{ __('You can change plans from Plan & billing: the new plan and its period start on the day of payment and whatever remained of the previous plan isn’t prorated. If you pay for the same plan, the new period is added to the one you already had.') }}
        @else
            {{ __('Plan changes are arranged with support. The price difference is adjusted on the next charge.') }}
        @endif
    </p>

    <h2>{{ __('7. End customers’ benefits') }}</h2>
    <p>
        {{ __('The stamps, points, cashback and balances on loyalty cards are benefits each business grants its customers. They aren’t money and aren’t refunded through the Platform; any claim about them must be directed to the business.') }}
    </p>

    <h2>{{ __('8. Contact') }}</h2>
    <p>{{ __('[Legal name] · [Address] · [Legal email]') }}</p>
@endsection
