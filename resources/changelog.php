<?php

/*
| Novedades de cada versión: alimenta la página pública /changelog (traducida con __()) y el CHANGELOG.md que
| release:package pone en la raíz del zip (en inglés). La versión más reciente va primero. Textos en inglés; su traducción
| al español está en lang/es.json.
*/

return [
    'versions' => [
        [
            'version' => '1.3.1',
            'date' => '2026-12-03',
            'sections' => [
                'New' => [
                    'Superadmin › Plans: delete a plan that no business uses and that has no payments, with the Delete button on its card. Plans in use are retired by unticking “Available for new subscriptions”; the trial plan for new sign-ups and the last active plan cannot be deleted. Deletions are recorded in the audit log.',
                    'Google reviews: from the visit number you choose, each customer is asked once for a Google review with a notice on their Wallet card, and the back of the card and the card page show a “Review us on Google” button. Set it up in Settings › Google reviews or in the mobile app, with the delay and your own text, and see how many customers were asked and how many opened the link.',
                    'Superadmin › Languages: add a language (for example French) without editing files. It has a translation table with search and filters, automatic translation of one text or of all the missing ones (Google Translate by default, or Claude / ChatGPT with the AI Assistant settings), a live preview, and download or upload of the translations as a .json file. A new language stays hidden until you make it visible.',
                    'Visible languages appear in the language selectors, in each business’s language for its customers and in the Fidelia Business mobile app, which downloads their translations.',
                    'The language selector is now a drop-down list everywhere (website, sign-in, customer card page, cashier scanner, API documentation and panels), so it shows every language you add.',
                    'Superadmin › Countries & currencies: built-in countries and currencies can also be removed while no business uses them. They move to “Removed from the list”, where Restore brings them back.',
                    'Superadmin › Apple / Google Wallet › Automatic updates: shows why cards already in Wallet don’t update after a stamp or a message. It checks the cron, the updates that failed, the HTTPS address and how many iPhones registered for updates, and lists the latest error messages sent by the iPhones.',
                    'Superadmin › Updates: a window with a progress bar shows the upload of the package, the installation and then the result or the error, without leaving the page.',
                    'Profile menu in the top bar of every panel, with the user’s photo, name, email and role, My account and Log out. The profile photo is uploaded in My account (PNG, JPG or WebP, up to 1 MB); without a photo, the user’s initial is shown.',
                ],
                'Fixed' => [
                    'With Fidelia installed in a subfolder, logging out ended the session but left the page unchanged, because the home address without a final slash returned an error 403. It now opens the home page.',
                    'Superadmin › Updates: if the configuration had been cached (optimize) before the installation was moved to another folder, the update was written to the old folder, so the history showed the new version while the site kept the old one. Updates now always go to the folder the site runs from.',
                ],
                'Update notes' => [
                    'Includes two database migrations (Google review requests and profile photos). From 1.3.0, upload updates/update_1.3.1.zip in Superadmin › Updates, which runs them for you. The Google reviews screen and the added languages in the mobile app need Fidelia Business 1.1.0 (sold separately).',
                ],
            ],
        ],
        [
            'version' => '1.3.0',
            'date' => '2026-11-30',
            'sections' => [
                'New' => [
                    'Superadmin › Apple / Google Wallet: load the Apple certificates and the Google service account from the panel, with the status of each item. Files are stored privately and passwords encrypted; the .env variables keep working as a fallback.',
                    'AI Assistant with two providers, Claude (Anthropic) or ChatGPT (OpenAI), and the model chosen from each provider’s list in Superadmin › Settings › AI Assistant. Businesses use it in the dashboard and in the mobile app.',
                    'Public demo (APP_DEMO=true): the AI Assistant is always visible and simulates its answers without calling the AI.',
                    'Team: per-user permissions. Choosing a role ticks its permissions and each one can be adjusted; nobody can grant a permission they don’t have.',
                    'Dashboards with charts and comparison with the previous period, for the superadmin (businesses, revenue, activity) and for each business (sales, customers, team, rewards ready to redeem and recent activity).',
                    'Top bar with quick access to the most used settings and a language menu.',
                    'The panels work without reloading the page. New and Edit in coupons, branches, team, campaigns, automations, programs and plans, and the customer and campaign records, open in a side panel.',
                    'Confirmations (delete, cancel, impersonate…) appear in a window with the panel’s style.',
                    'Platform and business Settings are organized in sections with a side menu, cards and switches.',
                    'Documentation with screenshots of the main panel screens and a section on Fidelia Business, the staff mobile app for Android and iOS (sold separately).',
                    'The team API used by the Fidelia Business mobile app covers every function by permission (dashboard, customers, transactions, programs, coupons, campaigns, branches, team, audit log and AI Assistant) and the superadmin support mode.',
                ],
                'Fixed' => [
                    'On XAMPP for Windows, forms whose address matches a project folder (for example the AI Assistant at /app/assistant) lost their data because of a redirect. The root .htaccess now includes DirectorySlash Off.',
                    'Dashboard: on the last day of a 30-day month, “30 days” and “This month” were highlighted at the same time.',
                    'Browsers no longer autofill saved logins into the WhatsApp credential fields in Settings.',
                ],
                'Update notes' => [
                    'Includes a database migration (per-user permissions and the superadmin support mode in the app); Superadmin › Updates runs it for you. If you customized the root .htaccess, add DirectorySlash Off.',
                ],
            ],
        ],
        [
            'version' => '1.2.0',
            'date' => '2026-11-29',
            'sections' => [
                'New' => [
                    'Superadmin › Countries & currencies: add and edit the countries and currencies businesses can choose. The forms open in a side panel and the list updates without reloading the page.',
                    'Built-in countries and currencies can be edited too; “Restore original” brings back the default values. Added entries can be removed while no business or country uses them.',
                    'Each business picks its own country and currency in Settings › Business and brand (for example, a café in the United States charging in US dollars). They also appear in the card creator on the public site.',
                    'Customers’ local phone numbers are completed with the calling code of the business’s country, and the sign-up form shows a phone example with that country’s number of digits.',
                    'Superadmin › Updates: upload the update_X.Y.Z.zip package and Fidelia replaces the changed files, runs the database migrations and clears the caches, keeping a backup of the replaced files.',
                    'The installed version is shown at the bottom of the dashboard menu, and this changelog is published at /changelog.',
                ],
                'Fixed' => [
                    'Logos, favicon and card images (strip) not showing after saving on hosting where the public/storage link cannot be created (PHP symlink() disabled). Fidelia now serves them itself.',
                ],
                'Update notes' => [
                    'No database changes. Coming from 1.1.0, this update is installed manually (the Updates page arrives with this version); from 1.2.0 on, use Superadmin › Updates.',
                ],
            ],
        ],
        [
            'version' => '1.1.0',
            'date' => '2026-11-27',
            'sections' => [
                'New' => [
                    'English and Spanish interface, with English as the default. Everyone can switch with the language selector, and signed-in users keep their choice.',
                    'Platform default language in the installer and in Superadmin › Settings; each business chooses the language of its customer pages, Wallet passes, emails and messages.',
                    'Complete English documentation (documentation/index.html) plus a Spanish version (documentation/es.html).',
                    'Campaign and automation messages accept {name}, {business}, {program}, {balance}, {missing} and {link}. The Spanish variables keep working.',
                ],
                'Update notes' => [
                    'Adds the users’ language preference: run migrate --force. An existing installation keeps the language of APP_LOCALE until the default language is changed in Superadmin › Settings.',
                ],
            ],
        ],
        [
            'version' => '1.0.0',
            'date' => '2026-11-14',
            'sections' => [
                'New' => ['First release.'],
            ],
        ],
    ],

    // Cómo actualizar (desde la 1.2.0 se usa Superadmin › Actualizaciones).
    'update_steps' => [
        'Back up the database (cPanel › phpMyAdmin › Export) and download a copy of your .env file and the storage folder.',
        'Download the new version from your Codester account (Downloads) and unzip it on your computer.',
        'From version 1.2.0 on: go to Superadmin › Updates, upload updates/update_X.Y.Z.zip and wait for the confirmation. The files, migrations and caches are updated automatically.',
        'Coming from 1.0.0 or 1.1.0 (no Updates page yet): upload the contents of the fidelia folder over your installation, replacing files, without deleting .env or storage. Then run migrate --force and optimize:clear in Superadmin › Terminal.',
        'Optional: run storage:link in Superadmin › Terminal so the web server delivers images directly (faster). If it fails, nothing to do: images still work.',
        'Check the version at the bottom of the dashboard menu and that your logo and card images show.',
    ],
];
