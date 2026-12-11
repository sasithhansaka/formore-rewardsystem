@extends('legal.layout', ['title' => __('Privacy policy')])

@section('content')
    <p>
        {{ __('This policy explains what personal data we process in :platform, for what purpose, who we share it with and how you can exercise your rights. It applies to the website, the businesses’ dashboard, the team scanner, the digital cards and the API.', ['platform' => platform_name()]) }}
    </p>

    <h2>{{ __('1. Controller') }}</h2>
    <p>{{ __('[Legal name], domiciled at [Address], Honduras. Privacy contact: [Legal email].') }}</p>

    <h2>{{ __('2. Our role depending on the type of data') }}</h2>
    <ul>
        <li>{!! __('<strong>As controller:</strong> data of the businesses that subscribe to the Platform, of their team and of visitors to this site.') !!}</li>
        <li>{!! __('<strong>As processor:</strong> data of each business’s end customers. The business decides what data it requests and what it uses it for; we process it only according to its instructions and to provide the service.') !!}</li>
    </ul>

    <h2>{{ __('3. What data we process') }}</h2>
    <h3>{{ __('Businesses and their team') }}</h3>
    <ul>
        <li>{{ __('Name, email, phone, business name and details, branches.') }}</li>
        <li>{{ __('Password (stored only as an encrypted hash) and, if you turn it on, two-step verification.') }}</li>
        <li>{{ __('Activity and security logs: IP address, browser, date and action performed.') }}</li>
        <li>{{ __('Plan billing details. We don’t store bank card details.') }}</li>
    </ul>
    <h3>{{ __('Each business’s end customers') }}</h3>
    <ul>
        <li>{{ __('Sign-up form details: usually name and phone; email, birthday or other fields only if the business asks for them.') }}</li>
        <li>{{ __('Card activity: stamps, points, balances, redemptions, recorded purchase amounts and branch.') }}</li>
        <li>{{ __('Consents given or withdrawn (terms, promotions by email, by WhatsApp), with date, version and IP.') }}</li>
        <li>{{ __('Technical identifiers of the pass in Apple Wallet or Google Wallet needed to update it.') }}</li>
        <li>{{ __('Segments calculated from activity (for example, "at risk"), depending on the business’s plan.') }}</li>
    </ul>

    <h3>{{ __('Public site visitors') }}</h3>
    <p>
        {{ __('We measure visits to the public pages (home, agencies, API, guides and legal pages) pseudonymously with our own tool, without cookies, without storage in your browser and without sending anything to third parties. We never measure your card or the dashboards.') }}
    </p>
    <ul>
        <li>{!! __('<strong>What we store:</strong> the page and its title, the domain of the site you come from (not the full address), the link’s campaign parameters (UTM), the device type, browser, operating system and language, the country when our network provider (Cloudflare) reports it, how long you stay on the page and how far you scroll, and clicks on the page with the visible text of the button or link.') !!}</li>
        <li>{!! __('<strong>What we don’t store in the measurement:</strong> your IP address, what you type into forms or any permanent identifier. Each visitor is counted with a pseudonymous code that is calculated and changes every day, so we can’t follow you from one day to the next.') !!}</li>
        <li>{!! __('<strong>Site session:</strong> for forms to work (CSRF protection) the site opens a technical session that records the IP and browser for security; it is deleted automatically when the session expires and isn’t used for measurement.') !!}</li>
        <li>{!! __('<strong>Your choice:</strong> if your browser has Do Not Track or Global Privacy Control turned on, nothing is measured.') !!}</li>
        <li>{!! __('<strong>Retention:</strong> this data is deleted automatically after :days days.', ['days' => e(\App\WebAnalytics\Visit::retentionDays())]) !!}</li>
    </ul>

    <h2>{{ __('4. What we use it for') }}</h2>
    <ul>
        <li>{{ __('Providing the service: issuing and updating cards, recording transactions, showing reports.') }}</li>
        <li>{{ __('Sending the messages the business schedules, only to those who gave their consent where the law requires it.') }}</li>
        <li>{{ __('Protecting the Platform: authentication, fraud prevention, auditing and usage limits.') }}</li>
        <li>{{ __('Handling support, billing and legal obligations.') }}</li>
        <li>{{ __('Knowing which pages of the public site are of interest and where their visitors come from, with the pseudonymous measurement described above.') }}</li>
    </ul>
    <p>{{ __('We don’t sell personal data or use it for our own or third-party advertising.') }}</p>

    <h2>{{ __('5. Legal basis for processing') }}</h2>
    <p>
        {{ __('Performance of the contract with the business, the end customer’s consent (recorded separately for each promotions channel), our legitimate interest in keeping the service secure and compliance with legal obligations.') }}
    </p>

    <h2>{{ __('6. Who we share it with') }}</h2>
    <ul>
        <li>{!! __('<strong>Apple and Google</strong>, as providers of Apple Wallet and Google Wallet, receive the pass content to display and update it on the customer’s phone.') !!}</li>
        <li>{!! __('<strong>Meta (WhatsApp)</strong>, only if the business enables that channel with its own WhatsApp Business account.') !!}</li>
        <li>{!! __('<strong>Our email provider</strong>, to send transactional and promotional emails.') !!}</li>
        <li>{!! __('<strong>Our hosting provider</strong>, where the application and database are stored.') !!}</li>
        <li>{!! __('<strong>fonts.bunny.net</strong>, which delivers the site’s fonts and receives your IP address to do so.') !!}</li>
        <li>{{ __('Systems the business itself connects through the API or webhooks, under its responsibility.') }}</li>
        <li>{{ __('Authorities, when required by law or a competent order.') }}</li>
    </ul>
    <p>{{ __('Some of these providers may process data outside Honduras. We choose providers with appropriate security measures.') }}</p>

    <h2>{{ __('7. How long we keep it') }}</h2>
    <ul>
        <li>{{ __('Account and end-customer data: while the business’s account is active; after it closes, only for as long as needed to meet legal obligations or handle claims.') }}</li>
        <li>{{ __('Audit logs: :days days.', ['days' => (int) config('app.audit_retention_days')]) }}</li>
        <li>{{ __('Technical keys to prevent duplicate transactions: 24 hours.') }}</li>
        <li>{{ __('Pseudonymous measurement of public site visits: :days days.', ['days' => \App\WebAnalytics\Visit::retentionDays()]) }}</li>
        <li>{{ __('When an end customer requests deletion, their data is anonymized; the transaction history is kept without data that identifies them.') }}</li>
    </ul>

    <h2>{{ __('8. Your rights') }}</h2>
    <p>
        {{ __('You can request access to, rectification or deletion of your data, or object to its processing, and withdraw your consent at any time.') }}
    </p>
    <ul>
        <li>{!! __('<strong>End customers:</strong> contact the business that issued your card; it can export or anonymize your data from its dashboard. You can also write to us at [Legal email] and we’ll forward your request. You can unsubscribe from promotions with one click from each message or from your card.') !!}</li>
        <li>{!! __('<strong>Businesses and their team:</strong> write to us at [Legal email]. We’ll respond as soon as possible and within the period set by law.') !!}</li>
    </ul>

    <h2>{{ __('9. Security') }}</h2>
    <p>
        {{ __('We isolate each business’s data, encrypt credentials and integration secrets, store passwords with hashing algorithms, offer two-step verification, log sensitive actions and use encrypted connections. A card’s QR code contains no personal data. No system is infallible: if we detect an incident affecting your data, we’ll notify you as required by law.') }}
    </p>

    <h2>{{ __('10. Minors') }}</h2>
    <p>
        {{ __('The Platform is not directed at minors. Businesses must not sign up minors without the authorization of their parent or guardian where the law requires it.') }}
    </p>

    <h2>{{ __('11. Cookies') }}</h2>
    <p>{!! __('We only use necessary cookies; visit measurement doesn’t use cookies. The details are in the <a href=":url">cookie policy</a>.', ['url' => e(route('legal', 'cookies'))]) !!}</p>

    <h2>{{ __('12. Changes') }}</h2>
    <p>{{ __('We’ll publish any change on this page with its update date and, if it’s significant, we’ll notify you by email or in the dashboard.') }}</p>
@endsection
