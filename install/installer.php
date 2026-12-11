<?php

/**
 * Instalador web de Fidelia. public/index.php lo carga mientras no exista storage/app/installed.
 * Pasos: requisitos → URL, base de datos y superadministrador → instalación.
 * Corre sin Laravel arrancado (aún no hay .env); al final escribe el .env y arranca la consola de Laravel en este mismo
 * proceso para migrar, sembrar y crear el administrador (en hosting compartido no siempre hay exec ni SSH).
 */

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Output\BufferedOutput;

$root = dirname(__DIR__);
session_name('fidelia_installer');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

// Textos en inglés; con Español (?lang=es, queda en la sesión) se traducen con $es. Sin Laravel: no hay __().
// Los pasos de install/steps agregan sus textos a $es. Parámetros: $t('Hola :name', [':name' => …]).
$lang = $_SESSION['lang'] = in_array($_GET['lang'] ?? null, ['en', 'es'], true) ? $_GET['lang'] : ($_SESSION['lang'] ?? 'en');
$es = [
    'PHP 8.2 or later (this server: :version)' => 'PHP 8.2 o superior (este servidor: :version)',
    'Extension :ext' => 'Extensión :ext',
    'Write permission on :dir' => 'Permiso de escritura en :dir',
    'the root folder (for the .env)' => 'la carpeta raíz (para el .env)',
    'Setup' => 'Configuración',
    'Done' => 'Listo',
    'The installer session expired. Submit the form again.' => 'La sesión del instalador expiró. Vuelve a enviar el formulario.',
    'Fix the requirements marked with ✗ and reload the page.' => 'Corrige los requisitos marcados con ✗ y recarga la página.',
    'The site URL is not valid (it must start with http:// or https://).' => 'La URL del sitio no es válida (debe empezar con http:// o https://).',
    'The administrator email is not valid.' => 'El correo del administrador no es válido.',
    'The administrator password must be at least 10 characters long, with letters and numbers.' => 'La contraseña del administrador debe tener al menos 10 caracteres, con letras y números.',
    'The administrator passwords do not match.' => 'Las contraseñas del administrador no coinciden.',
    'Could not connect to the database: :error' => 'No se pudo conectar a la base de datos: :error',
    'Could not write the .env file in the root folder.' => 'No se pudo escribir el archivo .env en la carpeta raíz.',
    'Creating the tables failed: :output' => 'Falló la creación de las tablas: :output',
    'Administrator' => 'Administrador',
    'The installation stopped: :error' => 'La instalación se detuvo: :error',
    'Install Fidelia' => 'Instalar Fidelia',
    'Loyalty platform with Apple Wallet and Google Wallet.' => 'Plataforma de fidelización con Apple Wallet y Google Wallet.',
    'Language' => 'Idioma',
    'Server requirements' => 'Requisitos del servidor',
    'Continue' => 'Continuar',
    'Installing… (this may take a minute)' => 'Instalando… (puede tardar un minuto)',
    'Site' => 'Sitio',
    'Site URL' => 'URL del sitio',
    'With HTTPS in production (Apple Wallet and Google Wallet require it).' => 'Con HTTPS en producción (Apple Wallet y Google Wallet lo exigen).',
    'Default language' => 'Idioma por defecto',
    'For visitors, new users and new businesses. Everyone can switch language from the menu; each business chooses the language of its cards and messages.' => 'Para visitantes, usuarios nuevos y empresas nuevas. Cualquiera puede cambiar el idioma desde el menú; cada empresa elige el idioma de sus tarjetas y mensajes.',
    'Database (MySQL 8 or MariaDB 10.4+)' => 'Base de datos (MySQL 8 o MariaDB 10.4+)',
    'Host' => 'Servidor',
    'Port' => 'Puerto',
    'Database name (already created and empty)' => 'Nombre de la base (ya creada y vacía)',
    'Username' => 'Usuario',
    'Password' => 'Contraseña',
    'Superadmin' => 'Superadministrador',
    'Name' => 'Nombre',
    'Email' => 'Correo',
    'Password (10+ characters, letters and numbers)' => 'Contraseña (10+ caracteres, letras y números)',
    'Repeat the password' => 'Repite la contraseña',
    'Install' => 'Instalar',
    'Fidelia is installed' => 'Fidelia quedó instalada',
    'The tables, the initial plans and the superadmin have been created.' => 'Las tablas, los planes iniciales y el superadministrador están creados.',
    'Next steps: log in and turn on two-step verification; set up the <code>schedule:run</code> cron (Superadmin › Queues & jobs shows it ready to copy); SMTP email and Apple/Google Wallet are configured in the <code>.env</code>. Everything is explained in the included documentation.' => 'Siguientes pasos: inicia sesión y activa la verificación en dos pasos; configura el cron de <code>schedule:run</code> (Superadmin › Colas y trabajos lo muestra listo para copiar); el correo SMTP y Apple/Google Wallet se configuran en el <code>.env</code>. Todo está explicado en la documentación incluida.',
    'Log in' => 'Iniciar sesión',
];
$t = function (string $text, array $params = []) use (&$es, $lang): string {
    return strtr($lang === 'es' ? ($es[$text] ?? $text) : $text, $params);
};

$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$siteUrl = ($https ? 'https://' : 'http://').($_SERVER['HTTP_HOST'] ?? 'localhost').$base;

$checks = [$t('PHP 8.2 or later (this server: :version)', [':version' => PHP_VERSION]) => version_compare(PHP_VERSION, '8.2.0', '>=')];
foreach (['openssl', 'pdo_mysql', 'mbstring', 'gd', 'zip', 'intl', 'bcmath', 'fileinfo', 'curl'] as $ext) {
    $checks[$t('Extension :ext', [':ext' => $ext])] = extension_loaded($ext);
}
foreach (['' => $t('the root folder (for the .env)'), '/storage' => 'storage/', '/bootstrap/cache' => 'bootstrap/cache/', '/public' => 'public/'] as $dir => $label) {
    $checks[$t('Write permission on :dir', [':dir' => $label])] = is_writable($root.$dir);
}
$ready = ! in_array(false, $checks, true);

// Paso previo opcional: install/steps/*.php (si la edición trae uno) devuelve un objeto con title(), form(), submit() y check().
$extra = ($stepFile = glob(__DIR__.'/steps/*.php')[0] ?? null) ? require $stepFile : null;
$steps = ($extra ? ['extra' => $extra->title()] : []) + ['setup' => $t('Setup'), 'done' => $t('Done')];
$step = $extra && empty($_SESSION['extra_done']) ? 'extra' : 'setup';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (! hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $error = $t('The installer session expired. Submit the form again.');
    } elseif (! $ready) {
        $error = $t('Fix the requirements marked with ✗ and reload the page.');
    } elseif ($step === 'extra') {
        $error = $extra->submit($_POST);
        [$_SESSION['extra_done'], $step] = $error === null ? [true, 'setup'] : [null, 'extra'];
    } else {
        $error = fidelia_install($root, $_POST, $extra, $t);
        $step = $error === null ? 'done' : ($extra && empty($_SESSION['extra_done']) ? 'extra' : 'setup');
    }
}

/** Devuelve null si terminó o el mensaje de error para mostrar. */
function fidelia_install(string $root, array $in, ?object $extra, Closure $t): ?string
{
    $in = array_map(fn ($v) => is_string($v) ? $v : '', $in) + array_fill_keys(['app_url', 'db_host', 'db_port', 'db_name', 'db_user', 'db_pass', 'admin_name', 'admin_email', 'admin_password', 'admin_password_confirmation', 'locale'], '');
    $url = rtrim(trim($in['app_url']), '/');
    if (! preg_match('#^https?://#', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
        return $t('The site URL is not valid (it must start with http:// or https://).');
    }
    if (! filter_var(trim($in['admin_email']), FILTER_VALIDATE_EMAIL)) {
        return $t('The administrator email is not valid.');
    }
    if (strlen($in['admin_password']) < 10 || ! preg_match('/\pL/u', $in['admin_password']) || ! preg_match('/\d/', $in['admin_password'])) {
        return $t('The administrator password must be at least 10 characters long, with letters and numbers.');
    }
    if ($in['admin_password'] !== $in['admin_password_confirmation']) {
        return $t('The administrator passwords do not match.');
    }
    $locale = $in['locale'] === 'es' ? 'es' : 'en';

    // El paso previo se vuelve a comprobar justo antes de instalar (no basta con la sesión).
    if ($extra && ($problem = $extra->check()) !== null) {
        unset($_SESSION['extra_done']);

        return $problem;
    }

    $db = ['DB_HOST' => trim($in['db_host']) ?: '127.0.0.1', 'DB_PORT' => trim($in['db_port']) ?: '3306', 'DB_DATABASE' => trim($in['db_name']), 'DB_USERNAME' => trim($in['db_user']), 'DB_PASSWORD' => $in['db_pass']];
    try {
        new PDO("mysql:host={$db['DB_HOST']};port={$db['DB_PORT']};dbname={$db['DB_DATABASE']};charset=utf8mb4", $db['DB_USERNAME'], $db['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]);
    } catch (PDOException $e) {
        return $t('Could not connect to the database: :error', [':error' => $e->getMessage()]);
    }

    $env = file_get_contents($root.'/.env.example');
    foreach ($db + [
        'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        'APP_URL' => $url,
        'APP_LOCALE' => $locale,
        'APP_FAKER_LOCALE' => $locale === 'es' ? 'es_ES' : 'en_US',
        'SESSION_SECURE_COOKIE' => str_starts_with($url, 'https://') ? 'true' : 'false', // sin HTTPS la cookie segura impide iniciar sesión
        'MAIL_FROM_ADDRESS' => 'no-reply@'.parse_url($url, PHP_URL_HOST),
    ] as $key => $value) {
        $line = $key.'='.(preg_match('#^[\w.:/@-]*$#', $value) ? $value : (str_contains($value, "'") ? '"'.addcslashes($value, '"\\').'"' : "'{$value}'"));
        $env = preg_match("/^{$key}=.*$/m", $env) ? preg_replace_callback("/^{$key}=.*$/m", fn () => $line, $env, 1) : $env."\n".$line;
    }
    if (file_put_contents($root.'/.env', $env, LOCK_EX) === false) {
        return $t('Could not write the .env file in the root folder.');
    }
    @unlink($root.'/bootstrap/cache/config.php'); // una configuración cacheada ignoraría el .env nuevo

    @set_time_limit(300);
    try {
        $app = require $root.'/bootstrap/app.php';
        $kernel = $app->make(Kernel::class);
        $out = new BufferedOutput;
        if ($kernel->call('migrate', ['--force' => true, '--seed' => true], $out) !== 0) {
            return $t('Creating the tables failed: :output', [':output' => $out->fetch()]);
        }
        try {
            $kernel->call('storage:link', [], $out);
        } catch (Throwable) {
            // Hosting sin symlink(): las imágenes las sirve la ruta storage/{path} (routes/web.php).
        }
        $user = User::withoutGlobalScopes()->firstOrNew(['email' => strtolower(trim($in['admin_email']))]);
        $user->fill(['name' => trim($in['admin_name']) ?: $t('Administrator'), 'password' => $in['admin_password'], 'is_active' => true]);
        $user->is_superadmin = true;
        $user->save();
    } catch (Throwable $e) {
        return $t('The installation stopped: :error', [':error' => $e->getMessage()]);
    }

    file_put_contents($root.'/storage/app/installed', platform_version($root).' '.date('c'));
    $_SESSION = [];
    $GLOBALS['installedUrl'] = $url;

    return null;
}

$h = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old = fn (string $k, string $default = '') => $h($_POST[$k] ?? $default);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $t('Install Fidelia') ?></title>
    <style>
        :root { --brand: #4f46e5; --ink: #0f172a; --muted: #64748b; --line: #e2e8f0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: var(--ink); font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 560px; margin: 40px auto; padding: 0 16px; }
        h1 { font-size: 24px; margin: 0 0 4px; } h2 { font-size: 16px; margin: 24px 0 8px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 24px; margin-top: 20px; }
        .steps { display: flex; gap: 8px; margin-top: 16px; } .steps span { flex: 1; text-align: center; font-size: 13px; padding: 6px; border-radius: 8px; background: #e2e8f0; color: var(--muted); }
        .steps .on { background: var(--brand); color: #fff; font-weight: 600; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 14px 0 4px; }
        input, select { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; }
        .row { display: grid; grid-template-columns: 2fr 1fr; gap: 12px; }
        button, .btn { display: inline-block; margin-top: 20px; background: var(--brand); color: #fff; border: 0; border-radius: 8px; padding: 10px 18px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        button:disabled { opacity: .5; cursor: not-allowed; }
        .alert { padding: 10px 12px; border-radius: 8px; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; margin-bottom: 12px; }
        ul.checks { list-style: none; padding: 0; margin: 0; font-size: 14px; } ul.checks li { padding: 3px 0; } .ok { color: #047857; } .ko { color: #b91c1c; font-weight: 600; }
        .muted { color: var(--muted); font-size: 13px; }
    </style>
</head>
<body>
<main>
    <nav class="muted" aria-label="<?= $t('Language') ?>" style="float:right">
        <a href="?lang=en" <?= $lang === 'en' ? 'aria-current="true"' : '' ?>>English</a> · <a href="?lang=es" <?= $lang === 'es' ? 'aria-current="true"' : '' ?>>Español</a>
    </nav>
    <h1><?= $t('Install Fidelia') ?> <span class="muted"><?= $h(platform_version($root)) ?></span></h1>
    <p class="muted"><?= $t('Loyalty platform with Apple Wallet and Google Wallet.') ?></p>
    <div class="steps"><?php foreach ($steps as $key => $label): ?><span class="<?= $key === $step ? 'on' : '' ?>"><?= $label ?></span><?php endforeach ?></div>

    <div class="card">
        <?php if ($error): ?><div class="alert" role="alert"><?= $h($error) ?></div><?php endif ?>

        <?php if ($step === array_key_first($steps)): ?>
            <h2 style="margin-top:0"><?= $t('Server requirements') ?></h2>
            <ul class="checks">
                <?php foreach ($checks as $label => $ok): ?><li class="<?= $ok ? 'ok' : 'ko' ?>"><?= $ok ? '✓' : '✗' ?> <?= $h($label) ?></li><?php endforeach ?>
            </ul>
            <?php if (! $ready): ?><p class="muted"><?= $t('Fix the requirements marked with ✗ and reload the page.') ?></p><?php endif ?>
        <?php endif ?>

        <?php if ($step === 'extra'): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                <?php $extra->form($old) ?>
                <button type="submit" <?= $ready ? '' : 'disabled' ?>><?= $t('Continue') ?></button>
            </form>

        <?php elseif ($step === 'setup'): ?>
            <form method="post" onsubmit="const b=this.querySelector('button');b.disabled=true;b.textContent=<?= $h(json_encode($t('Installing… (this may take a minute)'), JSON_UNESCAPED_UNICODE)) ?>">
                <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                <h2><?= $t('Site') ?></h2>
                <label for="app_url"><?= $t('Site URL') ?></label>
                <input id="app_url" name="app_url" type="url" value="<?= $old('app_url', $siteUrl) ?>" required>
                <p class="muted"><?= $t('With HTTPS in production (Apple Wallet and Google Wallet require it).') ?></p>
                <label for="locale"><?= $t('Default language') ?></label>
                <select id="locale" name="locale">
                    <?php foreach (['en' => 'English', 'es' => 'Español'] as $code => $name): ?><option value="<?= $code ?>" <?= ($_POST['locale'] ?? $lang) === $code ? 'selected' : '' ?>><?= $name ?></option><?php endforeach ?>
                </select>
                <p class="muted"><?= $t('For visitors, new users and new businesses. Everyone can switch language from the menu; each business chooses the language of its cards and messages.') ?></p>

                <h2><?= $t('Database (MySQL 8 or MariaDB 10.4+)') ?></h2>
                <div class="row">
                    <div><label for="db_host"><?= $t('Host') ?></label><input id="db_host" name="db_host" value="<?= $old('db_host', '127.0.0.1') ?>" required></div>
                    <div><label for="db_port"><?= $t('Port') ?></label><input id="db_port" name="db_port" value="<?= $old('db_port', '3306') ?>" inputmode="numeric" required></div>
                </div>
                <label for="db_name"><?= $t('Database name (already created and empty)') ?></label>
                <input id="db_name" name="db_name" value="<?= $old('db_name') ?>" required>
                <label for="db_user"><?= $t('Username') ?></label>
                <input id="db_user" name="db_user" value="<?= $old('db_user') ?>" required autocomplete="off">
                <label for="db_pass"><?= $t('Password') ?></label>
                <input id="db_pass" name="db_pass" type="password" autocomplete="new-password">

                <h2><?= $t('Superadmin') ?></h2>
                <label for="admin_name"><?= $t('Name') ?></label>
                <input id="admin_name" name="admin_name" value="<?= $old('admin_name', $t('Administrator')) ?>">
                <label for="admin_email"><?= $t('Email') ?></label>
                <input id="admin_email" name="admin_email" type="email" value="<?= $old('admin_email') ?>" required autocomplete="username">
                <label for="admin_password"><?= $t('Password (10+ characters, letters and numbers)') ?></label>
                <input id="admin_password" name="admin_password" type="password" minlength="10" required autocomplete="new-password">
                <label for="admin_password_confirmation"><?= $t('Repeat the password') ?></label>
                <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" minlength="10" required autocomplete="new-password">

                <button type="submit" <?= $ready ? '' : 'disabled' ?>><?= $t('Install') ?></button>
            </form>

        <?php else: ?>
            <h2 style="margin-top:0"><?= $t('Fidelia is installed') ?></h2>
            <p><?= $t('The tables, the initial plans and the superadmin have been created.') ?></p>
            <p class="muted"><?= $t('Next steps: log in and turn on two-step verification; set up the <code>schedule:run</code> cron (Superadmin › Queues & jobs shows it ready to copy); SMTP email and Apple/Google Wallet are configured in the <code>.env</code>. Everything is explained in the included documentation.') ?></p>
            <a class="btn" href="<?= $h($GLOBALS['installedUrl'].'/login') ?>"><?= $t('Log in') ?></a>
        <?php endif ?>
    </div>
</main>
</body>
</html>
