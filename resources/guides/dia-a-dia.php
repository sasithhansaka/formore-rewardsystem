<?php

return [
    'app-de-escaneo' => [
        'category' => 'dia-a-dia',
        'title' => 'Fidelia Business mobile app',
        'intro' => 'With the "Fidelia Business" app your team works from the phone: the register, customers, the dashboard and more, each person with the permissions you give them.',
        'steps' => [
            'Install the "Fidelia Business" app on your team’s phones (Android or iPhone). If you’d rather not install anything, the web scanner does the register work from the browser.',
            'Open the app, choose "English" or "Español" at the top and sign in with your dashboard "Email" and "Password". If the user has two-step verification, also enter the 6-digit "Verification code".',
            'Each person sees only what their permissions allow: "Scan" (the register), "Home" (sales, key figures and quick actions), "Customers" and "Menu" (transactions, programs, coupons, campaigns, branches, team, audit log and language). Under "In the web panel" are the options that open the dashboard in the browser without signing in again, and the purple floating button opens the "AI Assistant".',
            'The camera opens automatically; allow it if the phone asks. At the top you see the business and the branch: if you have several, tap the branch name (or "More options" › "Change branch") and choose under "Which branch are you at?". You also have "Switch camera" and "Flashlight".',
            'Point at the QR on the customer’s pass. With "Stamp on scan" turned on, scanning a stamp card adds 1 stamp instantly; points, balance or coupon cards open so you can choose the transaction. Without the pass at hand, enter the "Card code or full phone number"; if there are several cards, choose one under "Choose the card". Below the search box are "Register new customer" and "Validate redemption code".',
            'On the card, use the "Earn" tab (for example "Add stamp" or "Record purchase" with the "Purchase amount") or "Redeem" (rewards, deduct balance or uses, or "Use coupon"). What appears depends on the program type. Further down, "Promo coupon" applies a code from Loyalty › Coupons. When you confirm, the "Transaction successful" message shows the result and, if it was a redemption, the "Redemption code". Below are the "Recent transactions": if you have permission to reverse, tap "Reverse" next to the transaction and enter the "Reason". Tap "Scan another card" to continue.',
        ],
        'note' => 'The session lasts 90 days and ends automatically if you deactivate the user, their password changes or they lose all their permissions. If the card earned a few seconds ago, a second entry is rejected (adjust it in Business › Settings, "Wait between earnings on the same card (s)"). The stamp selector doesn’t go past the program’s "Maximum stamps per purchase". The QR for "Give the card to the customer" is in the web scanner.',
        'related' => ['escaner', 'canjear-recompensa', 'equipo-y-permisos'],
    ],

    'canjear-recompensa' => [
        'category' => 'dia-a-dia',
        'title' => 'Redeem a reward',
        'intro' => 'Give a reward from the catalog and deduct its cost from the customer’s card.',
        'steps' => [
            'Have your rewards ready in Loyalty › Programs & cards: open the program and, under "Rewards", enter the "New reward", its "Cost", the "Stock" if it’s limited and click "Add".',
            'At the register, scan the QR on the pass or look up the card by its code or the customer’s full phone number.',
            'In the web scanner, scroll down to "Redeem reward": the ones the customer can already reach are in green and the others in gray. In the app, open the "Redeem" tab and check the "Available balance" under "Rewards".',
            'Tap the reward and confirm the "Redeem… for…?" message. The cost is deducted from the stamp or points balance.',
            'The 8-character "Redemption code" appears. Hand over the reward; the code is also saved on the customer’s profile, under "Activity".',
            'If the customer receives the reward later, open "Validate redemption code" (in the web scanner and in the app, below the search box), enter the code and click "Validate": you’ll see the reward, the customer, the date and the status. Hand over the reward and click "Mark as delivered".',
        ],
        'note' => 'Only stamp and points cards use rewards. The redemption is rejected if the card isn’t active, if the balance isn’t enough or if the reward is out of stock. A reward is marked as delivered only once: if it was already delivered, you’ll see "Delivered" with the date and who delivered it; a reversed redemption can’t be delivered. If you made a mistake, reverse the redemption transaction: the balance comes back and the stock is restored.',
        'related' => ['revertir-movimiento', 'escaner', 'app-de-escaneo'],
    ],

    'revertir-movimiento' => [
        'category' => 'dia-a-dia',
        'title' => 'Reverse a transaction',
        'intro' => 'Correct a purchase, stamp or redemption recorded by mistake without deleting the history.',
        'steps' => [
            'The Owner, the Admin and the Branch manager can do it ("Reverse transactions" permission); the manager, only on transactions from their branches. The Cashier doesn’t see this option.',
            'From the register: open the card in the web scanner. Under "Recent transactions", enter the "Reason" next to the transaction (at least 5 characters), click "Reverse" and confirm. In the scanning app, tap "Reverse" next to the transaction, enter the "Reason" and tap "Reverse".',
            'From the dashboard: go to Loyalty › Transactions and find the transaction with the filters (for example "Card" with its code). Click "Reverse", enter the "Reason (required)" and click "Confirm reversal".',
            'A "Reversal" transaction is created with the reason and the original is marked "Reversed". If it was a purchase, it’s canceled and the tier is recalculated; if it was a redemption, the balance comes back and the stock is restored.',
            'If the customer already used that balance, the system won’t let you reverse it. In that case open their profile in Customers › Customers (CRM) and, under "Cards and programs", use "Manual balance adjustment" with the "Amount (±)" and the "Reason", and click "Adjust".',
        ],
        'note' => 'Reversals and expirations can’t be reversed. Every reversal and every adjustment is recorded with user, date and reason. In the app, "Reverse" only appears on transactions from your branches that haven’t been reversed yet.',
        'related' => ['movimientos-y-reportes', 'escaner', 'equipo-y-permisos'],
    ],

    'qr-del-cliente' => [
        'category' => 'dia-a-dia',
        'title' => 'View a customer’s QR',
        'intro' => 'Show the QR of a customer’s card on screen when they don’t have their pass with them.',
        'steps' => [
            'Go to Customers › Customers (CRM) and find the person under "Search" by name, email or phone; click "Filter".',
            'In the "Card" column, click "QR". A window opens with each of the customer’s cards: the program, its status, the QR code and the 20-character code.',
            'Scan that QR from the screen with the "Fidelia Business" app or with the web scanner on another device, or enter the code under "Card code or full phone number".',
            'If you’ll work from that same computer, click "Use at the register" and the card opens in the web scanner. Close the window with the X.',
        ],
        'note' => 'It’s the same code as the pass in Apple Wallet or Google Wallet. The Owner, the Admin and the Branch manager see this list; the Cashier searches by full phone number or code from the scanner. On the customer’s profile, the "Open at register" button also opens their card at the register.',
        'related' => ['crm', 'escaner', 'app-de-escaneo'],
    ],

    'registrar-en-caja' => [
        'category' => 'dia-a-dia',
        'title' => 'Register a customer at the register',
        'intro' => 'Sign up a customer at the counter and give them their card on the spot.',
        'steps' => [
            'Open the web scanner (Cashier scanner) or the "Fidelia Business" app and check at the top that the branch you’re at is selected: the customer is linked to it.',
            'Below the search box, open "Register new customer at the register" (in the app, "Register new customer"). Choose the "Program" and enter the "Name", the "Phone" and, if you like, the "Email (optional)".',
            'Check "The customer accepted the program terms and the processing of their data" (required) and, only if the customer authorizes it, "The customer accepts promotions by WhatsApp".',
            'Click "Register and issue card". Their card opens, ready to record the first purchase. If the phone or email was already registered, you’ll see "The customer already existed; their card is being used."',
            'In the web scanner, open "Give the card to the customer": the customer scans that QR with their phone to open their card and save it to Apple Wallet or Google Wallet.',
        ],
        'note' => 'The option only appears if you have at least one active program. If the program has a welcome gift, it’s credited when the card is issued.',
        'related' => ['escaner', 'regalos', 'crm'],
    ],

    'equipo-y-permisos' => [
        'category' => 'dia-a-dia',
        'title' => 'Team and permissions',
        'intro' => 'Give each person on your team access with the role and branches that fit them.',
        'steps' => [
            'Go to Business › Team and click "New user". The form opens in a side panel, without leaving the list.',
            'Enter the "Name" and the "Email (login username)" and choose the "Role": Cashier (scan, earn and redeem only), Branch manager (also sees the dashboard, transactions, customers and campaigns, leaves notes and reverses), Admin (everything except the plan and billing) or Owner (everything; only another owner can assign it).',
            'Leave the "Password (optional)" empty so they receive an email and create their own, or enter one of at least 10 characters with letters and numbers. Under "Assigned branches (managers and cashiers)", check where they work. Owners and admins work in all of them; a manager or cashier with no branch can’t use the register.',
            'Under "Permissions", choosing the role ticks its permissions. Tick or untick them to give this person exactly what they need, for example a cashier who can also see customers. You can’t grant a permission you don’t have yourself.',
            'Leave "Active user" checked and click "Save". The cashier goes straight to the scanner; everyone else, to the dashboard.',
            'To change a person’s access, click their name or "Edit". To remove it, uncheck "Active user". At the bottom of the page, "Permissions by role" shows what each role includes.',
        ],
        'note' => 'The number of users depends on your plan. There must always be an active owner and you can’t deactivate your own user. Permission changes apply at once in the dashboard and in the Fidelia Business app. Each person can turn on two-step verification in "Account security"; in the list you’ll see the 2FA label.',
        'related' => ['escaner', 'app-de-escaneo', 'revertir-movimiento'],
    ],

    'asistente-ia' => [
        'category' => 'dia-a-dia',
        'title' => 'AI Assistant',
        'intro' => 'Ask how to do something in the dashboard or for ideas for your program, from the dashboard or from the app.',
        'steps' => [
            'In the dashboard, open "AI Assistant" in the side menu (General). In the Fidelia Business app, tap the purple floating button at the bottom right.',
            'Type your question or tap an example, such as "How do I create a 2-for-1 coupon for this weekend?" or "Give me 3 reward ideas for my program", and click "Ask".',
            'The answer explains the steps with the names of the menus and buttons and links to the guide that covers it. It also suggests rewards, campaigns and message texts that fit your business.',
            'Keep asking in the same conversation to refine the answer. Click "New conversation" to start over.',
        ],
        'note' => 'The assistant only reads and advises: it never changes anything in your account. Each conversation holds up to 10 questions and each business up to 60 a day. It appears when the platform has it turned on and the person has the "View dashboard and metrics" permission. It can make mistakes: check the steps in the guide it links.',
        'related' => ['conoce-el-panel', 'cupones', 'campanas-whatsapp'],
    ],

    'campanas-whatsapp' => [
        'category' => 'dia-a-dia',
        'title' => 'WhatsApp and email campaigns',
        'feature' => 'whatsapp',
        'intro' => 'Send a promotion by WhatsApp or email to the customers who agreed to receive it.',
        'steps' => [
            'WhatsApp only: go to Business › Settings › "WhatsApp". Fill in "Phone number ID", "Permanent access token", "Template name" and "Template language", turn on "Integration active" and click "Verify and save". If you want emails to come from your own address, first set up "Email (SMTP)" in the same menu.',
            'Go to Marketing › Campaigns and click "New campaign". Enter the "Internal name" and, under "Channel", choose "WhatsApp" or "Email".',
            'For email, the "Subject (email) / title (Wallet)" is the subject. In "Message" you can use {name}, {business}, {program}, {balance} and {link}. On WhatsApp, the message fills in the variable of your approved template.',
            'Define the "Audience" (RFM segments, tags, program or branch) and, under "Measurement", the "Control group (%)" and the date if you want to schedule it. Click "Save draft".',
            'Check how many customers it will reach and confirm with "Send now" or "Schedule". On the same page you see sent, skipped, conversion and the comparison with the control group.',
        ],
        'note' => 'WhatsApp requires a WhatsApp Business account verified with Meta, an enabled number and an approved template with a body variable; Meta charges for each conversation directly. Only people who accepted promotions on that channel receive the message, and the weekly cap from Settings is respected; every promotion includes an unsubscribe link (on WhatsApp, at the end of the text). If the account is read-only, a scheduled campaign waits until it can operate again. Email campaigns only require a plan with Campaigns.',
        'related' => ['mensajes', 'automatizaciones', 'crm'],
    ],

    'cupones' => [
        'category' => 'dia-a-dia',
        'title' => 'Promo coupons',
        'intro' => 'Create discount codes with a validity period and a usage limit, and validate them at the register.',
        'steps' => [
            'Go to Loyalty › Coupons and click "New coupon". The "Code" is suggested; you can change it to one like BIENVENIDA10 (letters, numbers and hyphens).',
            'Enter the "Internal name / product" and choose the "Benefit type": "Percentage", "Fixed amount" or "Free product". Put the number under "Value (% or amount)"; for a free product leave 0 and write the product in the name.',
            'If needed, set the "Minimum purchase", the "Total uses (empty = unlimited)", the "Uses per customer" and the "From" and "To" dates. For a coupon for a single customer, enter their full phone number or email under "Personal coupon (optional)". Leave "Coupon active" checked and click "Save coupon".',
            'Share the code with your customers, for example within a campaign’s text. In the list, personal coupons show "Personal:" with the customer’s name.',
            'At the register, open the customer’s card and expand "Apply promo coupon" in the web scanner (in the app, "Promo coupon"). Enter the "Code" and the purchase "Amount"; leave "Also record the purchase" checked to add the purchase to the card for the already-discounted amount. Click "Validate and apply": you’ll see the discount to apply or the product to hand over.',
        ],
        'note' => 'Fidelia validates the coupon and counts it as used, but you apply the discount at your register. It’s rejected if it’s inactive, expired, doesn’t reach the minimum purchase, has run out of uses or is personal to another customer. If the purchase can’t be recorded (for example, the card is suspended), the coupon isn’t counted either. "Also record the purchase" only appears on cards that record purchases.',
        'related' => ['campanas-whatsapp', 'escaner', 'movimientos-y-reportes'],
    ],

    'movimientos-y-reportes' => [
        'category' => 'dia-a-dia',
        'title' => 'Transactions and reports',
        'intro' => 'See how your program is doing and look up every transaction recorded at the register.',
        'steps' => [
            'Go to General › Dashboard. It shows the last 30 days; change "From", "To", "Branch", "Program" or "Campaign" and click "Apply filters".',
            'At the top are the metrics: "Registered customers", "Cards issued", "Recorded purchases", "Average ticket", "Returning customers", "Rewards redeemed", "At-risk customers" and "Passes in Wallet". At the bottom, "Metric definitions" explains each one.',
            'Further down, check "Purchases per day", "New customers per day", "Issuance and redemption by program", "Performance by branch" and "Campaign performance".',
            'For the details, go to Loyalty › Transactions and filter by "Card", "Type" (earning, redemption, reversal, adjustment…), "Program", "Branch", "From" and "To". Click "Filter".',
            'Each row shows date, customer and program, type, amount, resulting balance, details with the rules applied, and the user and branch. Tap the customer’s name to open their profile.',
            'To take the list with you, click "CSV" or "Excel" at the top right: the transactions are downloaded with the filters you have set.',
        ],
        'note' => 'The Owner, the Admin and the Branch manager can see it; the manager only sees the Dashboard and the transactions of their branches. Transactions are never deleted: corrections remain as reversals or adjustments. The download depends on your plan including exports.',
        'related' => ['revertir-movimiento', 'crm', 'equipo-y-permisos'],
    ],
];
