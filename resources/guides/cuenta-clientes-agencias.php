<?php

return [
    // ── Tu cuenta ──────────────────────────────────────────────────────────────

    'plan-y-pagos' => [
        'category' => 'cuenta',
        'title' => 'Pay for or change your plan',
        'intro' => 'Choose your plan and how often to pay for it, pay online with PayPal or with a debit or credit card, print your receipts or cancel the plan.',
        'steps' => [
            'Go to Business › Plan & billing. At the top you see your current plan, its status, the "Trial until" or "Paid through" date and how much of each plan limit you use.',
            'Under "Pay for my plan", choose how often to pay: "Monthly", "Quarterly" (10 % off) or "Yearly" (2 months free). Prices are in dollars (USD).',
            'Tap a plan and click "Pay" (your current plan) or "Change and pay" (another plan). You can switch to a "Cheaper" one if your usage fits in it; if it doesn’t, its card doesn’t show the button and tells you why.',
            'Review the "Payment summary": plan, cycle, period and total. If you change plans and still have paid time, the new plan starts today and that time doesn’t carry over and isn’t refunded; to continue, check "I understand and want to change plans".',
            'Pay with your PayPal account or with a card, without creating a PayPal account. When you see "Payment confirmed", click "Close". The payment appears in "Payment history": click "Receipt" to view it and print it or save it as a PDF.',
            'If you don’t want to renew, click "Cancel my plan" and confirm. The plan stays active until the end of the paid period, with no refund, and then the account becomes read-only. Before that date you can click "Resume".',
        ],
        'note' => 'Only the owner sees this section. Payment doesn’t renew automatically: repeat it before your period ends (we remind you by email 7 days and 1 day before). To avoid losing paid time when switching to a cheaper plan, switch when your period is about to end. If you pay for the same plan, the new period is added to the one you already had; if you pay during the free trial, it starts when the trial ends. If online payments aren’t enabled, write to the support email shown on the page to record your payment.',
        'related' => ['cuenta-en-solo-lectura', 'pagos-de-agencia'],
    ],

    'cuenta-en-solo-lectura' => [
        'category' => 'cuenta',
        'title' => 'If your plan expires',
        'intro' => 'If your trial or paid period ends without a new payment, the account becomes read-only, but you don’t lose anything.',
        'steps' => [
            'Check your dates in Business › Plan & billing: "Trial until" or "Paid through". During the trial, a banner at the top of the dashboard tells you how many days are left.',
            'We notify you by email, with the link to Plan & billing: 3 days and 1 day before the trial ends, 7 days and 1 day before the paid period expires, and when the account becomes read-only. The emails go to the owner.',
            'If the trial ends without payment, the account becomes read-only that same day. If a paid period ends, you have 3 grace days before it’s suspended; if you canceled your plan, it becomes read-only when the period ends, with no grace days.',
            'In read-only mode, a red banner warns you and the status is marked in red. You can view everything, but you can’t save changes or record purchases or redemptions in the scanner; automations stop and no one new can get your card.',
            'To reactivate it, click "View plan" in the red banner (or go to Business › Plan & billing) and pay for your plan. As soon as the payment is confirmed, the account works again.',
        ],
        'note' => 'Your customers, cards and history are kept. If support suspended the account, paying doesn’t reactivate it: write to the support email shown in Plan & billing.',
        'related' => ['plan-y-pagos', 'pagos-de-agencia'],
    ],

    'comunicaciones-y-proteccion' => [
        'category' => 'cuenta',
        'title' => 'Message cap and protection',
        'intro' => 'Limit how many promotions each customer receives, stop repeated earnings and link your privacy policy.',
        'steps' => [
            'Go to Business › Settings and click "Messaging and protection" in the settings menu.',
            'Under "Max. marketing messages per customer / week", enter the cap (up to 21). With 0 there’s no cap.',
            'Under "Wait between earnings on the same card (s)", set how many seconds must pass before a card can earn again, and under "Max. earnings per card / day", how many times it can earn per day. With 0 there’s no limit.',
            'Under "Your privacy policy URL", paste the link to your policy. It appears at the bottom of the form where your customers get the card.',
            'Click "Save rules". The same button saves that card’s "RFM segmentation".',
        ],
        'note' => 'The weekly cap counts campaigns and promotional automations from the last 7 days. The wait and the daily maximum apply to what your team records at the register; API transactions don’t use them.',
        'related' => ['conectar-whatsapp', 'datos-de-clientes', 'automatizaciones'],
    ],

    'conectar-whatsapp' => [
        'category' => 'cuenta',
        'title' => 'Connect WhatsApp Business',
        'feature' => 'whatsapp',
        'intro' => 'Connect your WhatsApp Business number to send campaigns, automations and card links by WhatsApp.',
        'steps' => [
            'First, in Meta: have a verified WhatsApp Business account, a number enabled in WhatsApp Cloud API and an approved template with a variable in the body ({{1}}). That variable holds the text of each message.',
            'In the dashboard, go to Business › Settings and click "WhatsApp" in the settings menu.',
            'Copy the "Phone number ID" (numbers only) and the "Permanent access token" from Meta. The token is stored encrypted; if you later edit other details, leave that field empty to keep it.',
            'Enter the "Template name" exactly as in Meta (lowercase letters, numbers and underscores) and the "Template language", for example es.',
            'Turn on "Integration active" and click "Verify and save". The number and token are checked with Meta: if something is wrong you’ll see the reason and nothing is saved; if everything is fine, "Verified with Meta" appears with the number’s name.',
            'To test sending, enter your own number with the country code under "Send test message to" and click "Send test". You’ll receive the template with test text.',
        ],
        'note' => 'Meta charges for each conversation based on its category and country, and bills you directly (including the test one). Only customers who opted in receive WhatsApp messages, and every promotion ends with a link to stop receiving them. If your plan doesn’t include WhatsApp, the button appears disabled.',
        'related' => ['campanas-whatsapp', 'remitente-propio', 'comunicaciones-y-proteccion'],
    ],
    'remitente-propio' => [
        'category' => 'cuenta',
        'title' => 'Emails from your own sender',
        'intro' => 'Have email campaigns and automations sent from your business’s address.',
        'steps' => [
            'Ask whoever manages your email (Google Workspace, Microsoft 365 or your hosting) for the SMTP details: server, port, username and a password or app password.',
            'In the dashboard, go to Business › Settings and click "Email (SMTP)" in the settings menu.',
            'Fill in "SMTP server", "Port", "Security", "Username" and "Password or app password", and enter the "Sender email" and the "Sender name" your customers will see.',
            'Turn on "Use this sender" and click "Test and save". We send you a test email with those details: if it fails, you’ll see the reason and it isn’t enabled.',
        ],
        'note' => 'It applies to messages for your customers (email campaigns and automations). Your account notices, like payment reminders, still come from the platform. To go back to the platform’s email, turn off "Use this sender" and save; the password stays stored encrypted.',
        'related' => ['campanas-whatsapp', 'automatizaciones', 'configura-tu-negocio'],
    ],

    'verificacion-en-dos-pasos' => [
        'category' => 'cuenta',
        'title' => 'Two-step verification',
        'intro' => 'Protect your dashboard access by asking, in addition to your password, for a code from your phone.',
        'steps' => [
            'Tap your name, at the bottom of the side menu, to open "Account security".',
            'Under "Two-step verification", click "Enable 2FA". If asked, enter your password and click "Confirm".',
            'Scan the QR code with an authenticator app, like Google Authenticator or 1Password, enter the 6-digit code it shows and click "Confirm". You’ll see the "Active" label.',
            'Open "View recovery codes" and store them somewhere safe, away from your phone.',
            'From now on, when you log in you’ll be asked for the "6-digit code". If you don’t have the app at hand, use one of your codes under "Or recovery code"; each one works only once.',
        ],
        'note' => 'It’s recommended for owners and admins. To remove it, click "Disable 2FA" on the same page.',
        'related' => ['tu-contrasena', 'equipo-y-permisos'],
    ],

    'tu-contrasena' => [
        'category' => 'cuenta',
        'title' => 'Change or recover your password',
        'intro' => 'Change your password from the dashboard or create a new one if you forgot it.',
        'steps' => [
            'To change it, tap your name at the bottom of the side menu. Under "Change password", enter your "Current password", the "New password" and repeat it under "Confirm". Click "Update".',
            'If you forgot it, on the login screen tap "Forgot your password?".',
            'Enter the "Email" you log in with and click "Send link".',
            'Open the link you receive by email, enter your "New password", repeat it under "Confirm password" and click "Save password".',
        ],
        'note' => 'The password must be at least 10 characters long, with letters and numbers. If you have two-step verification turned on, you’ll also be asked for the code when you log in.',
        'related' => ['verificacion-en-dos-pasos'],
    ],

    'datos-de-clientes' => [
        'category' => 'cuenta',
        'title' => 'Your customers’ data requests',
        'intro' => 'Give a customer a copy of their data or delete it when they ask.',
        'steps' => [
            'Go to Customers › Customers (CRM), find the customer by name, email or phone and open their profile.',
            'To give them a copy, click "Export data". A JSON file is downloaded with their details, consents, cards with their transactions, and purchases.',
            'To delete them, click "Delete personal data" and accept the warning. For security, you may be asked for your password.',
            'Their name, phone, email, birthday, tags, additional fields and notes are deleted, and their cards are revoked. Purchases and transactions are kept without data that identifies them, so your books still balance.',
        ],
        'note' => 'Only the owner and admins see these buttons. Deletion can’t be undone and can be done even if the account is read-only. Your customers see your "Contact email" (Business › Settings) as the place to make these requests.',
        'related' => ['crm', 'comunicaciones-y-proteccion', 'preferencias-de-mensajes'],
    ],

    // ── Para tus clientes ─────────────────────────────────────────────────────

    'obtener-tu-tarjeta' => [
        'category' => 'clientes',
        'title' => 'Get your card',
        'intro' => 'Sign up in seconds from your phone, without downloading any app.',
        'steps' => [
            'Scan the store’s QR code with your phone’s camera, or open the link the business shared with you.',
            'Fill in your details. Usually your name and phone are requested; email and date of birth are optional, but your email lets you recover your card if you change phones.',
            'Check the required box to accept the program terms and the processing of your data. Promotions by WhatsApp or email are optional. If the business published its rules, read them under "View program terms".',
            'Tap "Get my card". Your card page opens, with your code, your rewards and your latest transactions.',
            'Save it to Apple Wallet or Google Wallet with the button below and show the code at the register every time you buy.',
        ],
        'note' => 'If you were already registered, no new card is created: we send the link to yours to the email or WhatsApp you registered. If you see "This program is not available right now", ask the business’s staff.',
        'related' => ['guardar-en-iphone', 'guardar-en-android', 'recuperar-tu-tarjeta'],
    ],

    'guardar-en-iphone' => [
        'category' => 'clientes',
        'title' => 'Save your card on iPhone',
        'intro' => 'Carry your card in Apple Wallet and show it at the register without looking for links.',
        'steps' => [
            'Open your card on your iPhone: it appears when you finish signing up, or open it with the link you received by email or WhatsApp.',
            'Tap "Add to Apple Wallet".',
            'Check the pass preview and confirm to add it to your Wallet.',
            'At the register, open the pass in the Wallet app and show the code to earn or redeem. Your balance updates automatically on the pass.',
            'In the pass details there’s "View my card", which opens your page with rewards and transactions again.',
        ],
        'note' => 'If you don’t see the Apple Wallet button, the business doesn’t have it available yet: show the code from your card page at the register and save that page to your bookmarks or home screen.',
        'related' => ['guardar-en-android', 'recuperar-tu-tarjeta', 'preferencias-de-mensajes'],
    ],

    'guardar-en-android' => [
        'category' => 'clientes',
        'title' => 'Save your card on Android',
        'intro' => 'Carry your card in Google Wallet and show it at the register without looking for links.',
        'steps' => [
            'Open your card on your phone: it appears when you finish signing up, or open it with the link you received by email or WhatsApp.',
            'Tap "Save to Google Wallet".',
            'Google Wallet opens: confirm to save the pass with your Google account.',
            'At the register, open the pass in Google Wallet and show the code to earn or redeem. Your balance updates automatically on the pass.',
            'In the pass details there’s "View my card", which opens your page with rewards and transactions again.',
        ],
        'note' => 'If you don’t see the Google Wallet button, the business doesn’t have it available yet: show the code from your card page at the register and save that page to your bookmarks or home screen.',
        'related' => ['guardar-en-iphone', 'recuperar-tu-tarjeta', 'preferencias-de-mensajes'],
    ],

    'recuperar-tu-tarjeta' => [
        'category' => 'clientes',
        'title' => 'Recover your card',
        'intro' => 'If you changed phones or deleted the pass, recover your card with the same balance.',
        'steps' => [
            'Scan the store’s QR code again (or open the business’s link) and, at the bottom of the page, tap "Already have a card? Recover it".',
            'Under "Phone or email", enter the detail you signed up with and tap "Send me the link".',
            'Check your email: you’ll receive "Your cards from" followed by the business name, with a button for each card. If you didn’t register an email, the link arrives by WhatsApp.',
            'Open your card from that link and save it again to Apple Wallet or Google Wallet.',
            'If you changed your number and didn’t register an email, ask for help at the register: the staff can show you a code to open your card on your phone.',
        ],
        'note' => 'For security, the link is only sent to the contact you registered and the on-screen message is the same whether or not you’re registered. Don’t share your card link: it works as your access key.',
        'related' => ['obtener-tu-tarjeta', 'guardar-en-iphone', 'guardar-en-android'],
    ],

    'preferencias-de-mensajes' => [
        'category' => 'clientes',
        'title' => 'Choose which messages you receive',
        'intro' => 'Turn WhatsApp or email messages on or off whenever you want, without losing your card.',
        'steps' => [
            'Open your card page, with "View my card" in your pass details or with the link in your email.',
            'At the bottom, open "Communications and privacy".',
            'Check or uncheck "Receive promotions by WhatsApp" and "Receive promotions by email", and tap "Save preferences".',
            'To stop receiving emails instantly, tap "Unsubscribe" at the bottom of any promotional email. You’ll see "Done, you won’t receive promotions anymore".',
            'To request a copy of your data or have it deleted, write to the business at the email shown under "Communications and privacy".',
        ],
        'note' => 'Unsubscribing doesn’t affect your card or your balance. Notifications shown inside the pass don’t depend on these boxes: you control them from your Wallet notifications.',
        'related' => ['recuperar-tu-tarjeta', 'obtener-tu-tarjeta'],
    ],

    // ── Agencias y franquicias ────────────────────────────────────────────────

    'plan-de-agencia' => [
        'category' => 'agencias',
        'title' => 'Activate your agency account',
        'intro' => 'With an agency plan you manage several businesses from a single account, each with its own dashboard.',
        'steps' => [
            'Create your account with the free trial from the website’s agencies page. That same account will be your agency’s main account and keeps whatever you do during the trial.',
            'Go to Business › Plan & billing. Below the plans for businesses are the "Agency plans": each one shows its "Included sub-accounts" (seats) and the price of each additional sub-account.',
            'Choose the cycle and the agency plan, click "Change and pay" and pay with PayPal or with a card from the "Payment summary".',
            'Once the payment is confirmed, your account becomes an agency: the "Franchise" section appears in the menu, with "Dashboard", "Sub-accounts", "Leaderboard" and "Cards".',
            'Check your seats in Franchise › Sub-accounts, under "Your plan usage": "Included seats" and "In use".',
        ],
        'note' => 'Only the owner pays for the plan; the owner and admins see the "Franchise" section. Each sub-account works with the business plan shown on the agencies page. The dashboard carries the platform’s brand; each card shows its business’s name, logo and colors.',
        'related' => ['crear-subcuenta', 'pagos-de-agencia'],
    ],

    'crear-subcuenta' => [
        'category' => 'agencias',
        'title' => 'Create a sub-account',
        'intro' => 'Add a business to your agency, with its own dashboard, customers and cards.',
        'steps' => [
            'Go to Franchise › Sub-accounts.',
            'Under "New sub-account", enter the "Business name".',
            'If the owner will have their own access, fill in "Owner name" and "Owner email". They receive an email with a link to create their password.',
            'Click "Create sub-account". The business is active, with its main branch and with your same currency and time zone.',
            'The business appears in the list with its plan and status, ready for you to go in and set it up.',
        ],
        'note' => 'When you use all your seats, the button is disabled. The owner buys additional sub-accounts in Plan & billing, at the price shown under "Your plan usage".',
        'related' => ['entrar-a-subcuenta', 'copiar-plantilla', 'plan-de-agencia'],
    ],

    'entrar-a-subcuenta' => [
        'category' => 'agencias',
        'title' => 'Manage a sub-account',
        'intro' => 'Open the dashboard of any business in your agency without asking for its password.',
        'steps' => [
            'Go to Franchise › Sub-accounts and click "Enter" on the business’s row.',
            'That business’s dashboard opens. A blue banner at the top reminds you that you’re managing it from your agency.',
            'Work as you would in your own account: programs, branches, customers and settings. To give access to the owner or their cashiers, use Business › Team inside the sub-account.',
            'When you’re done, click "Back to my agency" in the blue banner.',
        ],
        'note' => 'Every entry and exit is recorded in your agency’s audit log and in the business’s. Only the agency’s owner and admins can enter, and only while the agency’s subscription is active.',
        'related' => ['crear-subcuenta', 'copiar-plantilla', 'equipo-y-permisos'],
    ],

    'copiar-plantilla' => [
        'category' => 'agencias',
        'title' => 'Copy a program to your sub-accounts',
        'intro' => 'Design a card once in your agency and distribute it to the businesses you choose.',
        'steps' => [
            'Go to Franchise › Cards. Templates are the programs in your agency account: create one with "New template" or adjust one with "Edit template".',
            'On the template you want to distribute, open "Assign to sub-accounts".',
            'Check the businesses that will receive it and click "Assign to selected".',
            'Each business receives a draft copy with the design, rewards, tiers, rules and automations linked to the program. Rules limited to your agency’s branches apply to all of the business’s branches.',
            'To publish it, go into the sub-account (or ask the business to do it), open the program in Loyalty › Programs & cards and click "Activate".',
        ],
        'note' => 'It’s an independent copy: if you later change the template, the sub-accounts aren’t updated. It isn’t copied to businesses that have already reached their plan’s program limit; the notice tells you which ones. To copy a program within the same account, open it and click "Duplicate": there the rules keep their branches.',
        'related' => ['entrar-a-subcuenta', 'regalos', 'automatizaciones'],
    ],

    'resultados-de-franquicia' => [
        'category' => 'agencias',
        'title' => 'Your franchise results',
        'intro' => 'See the sales and customers of all your businesses together and compare them with each other.',
        'steps' => [
            'Go to Franchise › Dashboard: you’ll see purchases, amount sold, registered and returning customers, referrals and sub-accounts in use.',
            'Under "Period", choose "Today", "7 days", "30 days" or "12 months", or enter the dates under "From" and "To" and click "Apply". The maximum is one year.',
            'The chart shows purchases per day across all your sub-accounts. Open "How each number is calculated" to see each metric’s definition.',
            'In Franchise › Leaderboard, sort your businesses by "Purchases", "Amount" or "New customers".',
        ],
        'note' => 'If your businesses use different currencies, the amount is shown by currency and the leaderboard by amount is sorted within each currency.',
        'related' => ['crear-subcuenta', 'entrar-a-subcuenta'],
    ],

    'pagos-de-agencia' => [
        'category' => 'agencias',
        'title' => 'Paying for the agency plan',
        'intro' => 'Your agency pays for a single plan that covers all its sub-accounts, plus any additional sub-accounts it needs.',
        'steps' => [
            'From your agency account (not from a sub-account), go to Business › Plan & billing. That’s where the agency plans and the "Sub-accounts" usage appear.',
            'Choose the cycle and the plan and pay like any plan: with PayPal or with a card, from the "Payment summary". If you already have more sub-accounts than the plan includes, the summary adds the additional ones at their monthly price for each month of the cycle.',
            'To create more sub-accounts before your period ends, enter how many you want under "Additional sub-accounts" and click "Buy sub-accounts". You pay for each remaining month of your period (a started month counts in full) and the limit goes up as soon as the payment is confirmed.',
            'Sub-accounts aren’t paid for separately: inside each one, Plan & billing says it’s covered by your agency’s subscription.',
            'If the agency plan expires, the agency and all its sub-accounts become read-only (sub-accounts with the status "Suspended by the agency") and you can’t go in to manage them until you pay.',
        ],
        'note' => 'What you charge each business is up to you and them; the platform only charges for the agency plan and its additional sub-accounts. Additional ones you don’t use don’t carry over to the next period.',
        'related' => ['plan-y-pagos', 'cuenta-en-solo-lectura', 'plan-de-agencia'],
    ],
];
