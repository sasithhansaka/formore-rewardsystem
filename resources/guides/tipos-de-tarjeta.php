<?php

return [
    'tarjeta-de-sellos' => [
        'category' => 'tipos',
        'title' => 'Stamp card',
        'intro' => 'Best when your customers come back often for something similar, like a coffee or a haircut: each purchase or visit adds a stamp and, when the card is full, they earn their reward.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "Stamp card" and fill in the "General details": name, short description and terms.',
            'In the rules, set "Stamps to complete the card" (2 to 30) and the "Reward for completing". The program’s first reward is created automatically with that name and that number of stamps.',
            'Choose how stamps are earned: "Stamps per purchase" gives a fixed amount on each purchase; if you fill in "Or: one stamp for every" (for example, L 100), it counts by amount and a L 350 purchase gives 3 stamps. A purchase below the "Minimum purchase for a stamp" is recorded but adds no stamps.',
            'Adjust the "Maximum stamps per purchase" and, if you want them to expire, "Stamps expire after days of inactivity (0 = never)". Click "Create and design card", finish the design and, on the program page, click "Activate". Under "Rewards" you can add other rewards with their own stamp cost.',
            'At the register, with the customer’s card open, enter the amount under "Record purchase" and click "Credit", or use "Stamp without amount (visit)" and "+ Stamp". In the scanning app they’re on the "Earn" tab as "Record purchase" and "Add stamp".',
            'To give the reward, tap it under "Redeem reward" ("Redeem" tab in the app) and confirm: the stamps it costs are deducted and a "Redemption code" appears. Extra stamps stay on the card for the next round, and the card shows under "Rewards" how many full rewards it has.',
        ],
        'note' => 'Neither "Credit" nor "+ Stamp" gives more stamps than the "Maximum stamps per purchase": the "Stamp without amount (visit)" field and the app’s stamp selector don’t go past that number. If you change the stamp goal, the reward that cost the previous goal now costs the new one. To avoid duplicate entries, set the "Wait between earnings on the same card (s)" and the "Max. earnings per card / day" in Business › Settings.',
        'related' => ['escaner', 'regalos', 'referidos', 'automatizaciones', 'tarjeta-de-puntos'],
    ],

    'tarjeta-de-puntos' => [
        'category' => 'tipos',
        'title' => 'Points card',
        'intro' => 'Best when the amount of each purchase varies a lot and you want to reward those who spend more, with a catalog of rewards of different values.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "Points card" and fill in the "General details".',
            'Set the conversion with "Points awarded" and "For every (purchase amount)": with 10 points for every L 100, a L 250 purchase adds 25 points. Under "Rounding" you decide what happens with fractions: "Down", "To the nearest" or "Up".',
            'Adjust the "Minimum purchase", the "Maximum points per purchase (0 = no limit)" and "Points expire after days of inactivity (0 = never)", which defaults to 365. Any transaction on the card resets that count. Create the program with "Create and design card".',
            'On the program page, build the catalog under "Rewards": name, "Cost" in points, "Stock" (empty is unlimited) and the "Actual cost" to the business. Then click "Activate".',
            'At the register, enter the amount under "Record purchase" and click "Credit": the system calculates the points. To redeem, "Redeem reward" only enables the rewards the balance covers; on confirming, the cost is deducted, the remaining points stay on the card and a "Redemption code" appears.',
        ],
        'note' => 'The card shows the "Next reward" and how many points are still needed. If you add "VIP tiers", each tier’s "Multiplier" increases the points from each purchase. When a reward’s stock reaches 0, it can no longer be redeemed.',
        'related' => ['tarjeta-niveles-vip', 'escaner', 'regalos', 'referidos', 'automatizaciones'],
    ],

    'tarjeta-de-cashback' => [
        'category' => 'tipos',
        'title' => 'Cashback',
        'intro' => 'Best when you want to give back a percentage of each purchase as credit for the next visit, without managing a rewards catalog.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "Cashback" and fill in the "General details".',
            'Set the "Cashback percentage" (with 5 %, a L 400 purchase gives back L 20), the "Minimum purchase" and the "Maximum per purchase (0 = no limit)".',
            'With "Maximum percentage of a purchase payable with credit" you limit how much of each bill can be covered with credit; it defaults to 50 %. With "Credit expires after days of inactivity (0 = never)" you decide when it expires; it defaults to 180.',
            'Create the program, design the card and click "Activate". At the register, record each purchase under "Record purchase" with "Credit" and the credit is added automatically.',
            'To use the credit, enter the "Credit to apply" and the "Purchase total" and click "Deduct" (in the app, "Redeem" tab › "Apply credit"). If you ask for more than allowed, the system tells you the maximum that applies to that purchase.',
        ],
        'note' => 'The credit is promotional: it can’t be withdrawn or transferred, and the pass says so. Applying credit doesn’t record the purchase; if it should also earn, record it separately under "Record purchase". If you add VIP tiers, their "Multiplier" multiplies the cashback (×2 with 5 % gives back 10 %).',
        'related' => ['escaner', 'regalos', 'referidos', 'tarjeta-niveles-vip'],
    ],

    'tarjeta-de-descuento' => [
        'category' => 'tipos',
        'title' => 'Discount card',
        'intro' => 'Best when you prefer an immediate benefit: the customer gets a percentage discount on every purchase, which can grow with their tier.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "Discount card" and fill in the "General details".',
            'Set the "Base discount", the "Minimum purchase to apply the discount" and the "Maximum discount per purchase (0 = no limit)". Create the program, design the card and click "Activate".',
            'If you want the discount to grow, add tiers under "VIP tiers" with their "From" amount and their "Discount %". A tier with 0 % uses the base discount.',
            'At the register, enter the total under "Record purchase" and click "Credit". The confirmation message shows the "Discount to apply", which you subtract when charging.',
            'Each recorded purchase adds to the customer’s total spending. When they reach a tier’s amount they move up automatically, and their new discount applies from the next purchase.',
        ],
        'note' => 'This card has no balance or rewards: the pass shows the current discount and the customer’s tier. If the purchase doesn’t reach the minimum, it’s recorded without a discount.',
        'related' => ['tarjeta-niveles-vip', 'escaner', 'crm'],
    ],

    'tarjeta-cupon' => [
        'category' => 'tipos',
        'title' => 'Coupon',
        'intro' => 'Best for attracting new customers with a single-use offer that’s saved in their Wallet.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "Coupon" and fill in the "General details".',
            'Write the "Offer" as the customer will see it and choose the "Benefit type": "Percentage", "Fixed amount" or "Free product". Fill in only the matching field: "Percentage (if applicable)" or "Fixed amount (if applicable)".',
            'Set the "Minimum purchase" and the "Validity in days from when it’s obtained" (1 to 365). Create the program, design the card, click "Activate" and share the code from "QR & links".',
            'At the register, the card shows the offer: enter the "Purchase amount", click "Use coupon" and confirm. With a percentage or fixed amount, the message shows the discount to apply; with "Free product", hand over what the offer says.',
            'Once used, the card is marked "Used" and can’t be used again. If the purchase doesn’t reach the minimum, the system rejects it and the coupon remains available.',
        ],
        'note' => 'Each customer gets this coupon only once per program. It’s not the same as the codes in Loyalty › Coupons, which are applied from "Apply promo coupon" on the customer’s card.',
        'related' => ['escaner', 'mensajes', 'tarjeta-de-descuento'],
    ],

    'tarjeta-de-regalo' => [
        'category' => 'tipos',
        'title' => 'Gift card',
        'intro' => 'Best for selling a prepaid balance that the customer spends or gives away at your business, with top-ups if you allow them.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "Gift card" and fill in the "General details".',
            'Decide whether to check "Allow top-ups", set each card’s "Maximum balance" and the "Validity in days from issue (0 = no expiration)", which defaults to 365. Create the program, design the card and click "Activate".',
            'The card starts with no balance. When the customer pays, open their card at the register, enter the amount under "Load gift balance" and click "Load" (in the app, "Load balance"), confirming that you received the payment.',
            'To spend it, enter the amount under "Spend" and click "Deduct" (in the app, "Redeem" tab › "Record spend"). If the spend exceeds the balance, the system rejects it and shows what’s available: deduct that amount and charge the difference separately.',
            'Without top-ups, the card accepts a single load. No load can push the balance above the "Maximum balance".',
        ],
        'note' => 'Validity counts from when the card is issued and doesn’t restart with top-ups. When it expires, the card becomes "Expired" and the remaining balance is written off.',
        'related' => ['escaner', 'api'],
    ],

    'tarjeta-membresia-vip' => [
        'category' => 'tipos',
        'title' => 'VIP membership',
        'intro' => 'Best for gyms, studios or clubs that charge per period and include a certain number of classes or services, with benefits that improve by tier.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "VIP membership" and fill in the "General details".',
            'Set the "Period length (days)", the "Uses included without a tier" and the "Name of the uses" (for example, "Classes"). Check "Move up tiers automatically based on total spending" if you want the tier to change with what the customer spends. If you charge for the membership before granting access, uncheck "Credit the uses on sign-up".',
            'Create the program and, under "VIP tiers", add tiers with their "From" amount, their "Discount %" and their "Uses/period". Design the card and click "Activate".',
            'When they get the card, the customer receives the "Uses included without a tier" and their first period begins. If you unchecked "Credit the uses on sign-up", the card starts with no uses and the period begins when you click "Renew" as you charge them. At the register, each visit is deducted under "Use classes" (or the name you chose) with "Deduct".',
            'Record their purchases under "Record purchase" with "Credit": the message shows their tier discount, if any, and the spending counts toward moving up a tier. The uses of a new tier arrive with the next renewal.',
            'When they pay for the next period, click "Renew" ("Renew membership for … days"). Uses they didn’t take expire, the new period’s uses are credited and validity counts again from that day, even if the card had already expired.',
        ],
        'note' => 'If it isn’t renewed in time, when the period ends the card becomes "Expired" and its uses are written off. With "Credit the uses on sign-up" checked (the usual setting in existing programs) the card has uses from day one. On the customer’s profile (Customers), "Tier and uses" lets you change their tier manually or click "Refill uses" to top up the period’s uses without changing the validity; both actions are recorded in the audit log.',
        'related' => ['tarjeta-niveles-vip', 'tarjeta-paquete-de-visitas', 'escaner'],
    ],

    'tarjeta-paquete-de-visitas' => [
        'category' => 'tipos',
        'title' => 'Subscription / visit pack',
        'intro' => 'Best when you sell sessions in advance, like 10 washes or 8 classes, and want to keep track of how many the customer has left.',
        'steps' => [
            'In Loyalty › Programs & cards click "New program", choose "Subscription / visit pack" and fill in the "General details".',
            'Set the "Visits per pack" (1 to 500), the "Service name" (for example, "Sessions") and the "Pack validity in days (0 = no expiration)", which defaults to 90. If you enter the "Pack price", each load counts as a sale of that amount on the Dashboard; with 0 no sale is recorded. You charge for it at your register.',
            'Create the program, design the card and click "Activate". Each customer’s card starts with 0 visits available.',
            'When the customer pays, open their card at the register and click "Load pack" ("New pack of …"), also on the app’s "Earn" tab. The pack’s visits are added and validity starts counting from that day.',
            'On each visit, enter how many they use under "Use sessions" (or the name of your service) and click "Deduct". If they don’t have enough, the system rejects it and shows the ones available.',
        ],
        'note' => 'If a pack load is reversed, its sale is canceled too. If they buy a new pack before finishing the previous one, the remaining visits are kept and added. When validity expires, the card becomes "Expired" and the remaining visits are written off; "Load pack" reactivates it.',
        'related' => ['tarjeta-membresia-vip', 'escaner'],
    ],

    'tarjeta-niveles-vip' => [
        'category' => 'tipos',
        'title' => 'VIP tiers',
        'intro' => 'Reward your best customers with tiers like Bronze, Silver or Gold that are earned with their total spending in the program.',
        'steps' => [
            'Tiers exist on points, cashback, discount and VIP membership cards. Open the program in Loyalty › Programs & cards and scroll down to "VIP tiers".',
            'Add each tier with its name under "Tier" and, under "From", the total spending that reaches it. Each tier needs a different amount; a tier from 0 is given to any customer with their first purchase.',
            'Define what each tier earns: "Discount %" applies to discount cards (with 0 % the base discount is used) and to memberships; "Multiplier" (1 to 10) increases points on points cards; "Uses/period" sets membership uses. With cashback, the "Multiplier" also multiplies the cashback percentage.',
            'The customer moves up automatically: each purchase recorded at the register adds to their spending in that program and, once recorded, they land in the highest tier whose "From" they’ve reached. The new tier’s benefits count from the next purchase (the register message says so: "Moves up to tier …! Benefits apply from the next purchase"); with memberships, its uses arrive with the next renewal.',
            'The spending the customer already had also counts: when you create tiers, each customer is placed in theirs with their next purchase. If a purchase is reversed, their spending goes down and they may drop a tier.',
            'To correct a tier, click "Edit" on its row: change the name, the "From" amount, the "Discount %", the "Multiplier", the "Uses/period", the "Benefits" (a note you see in this list) or the color. To move a customer manually, open their profile in Customers and use "Change tier".',
        ],
        'note' => 'With memberships, the automatic change only happens if "Move up tiers automatically based on total spending" is checked. Where the change is automatic, the next purchase places the customer by their spending again, even if you changed them manually. A tier with assigned customers can’t be deleted.',
        'related' => ['tarjeta-de-puntos', 'tarjeta-de-descuento', 'tarjeta-membresia-vip', 'automatizaciones'],
    ],
];
