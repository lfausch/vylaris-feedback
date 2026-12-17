<?php

// Webbasierter Installer. Nach erfolgreicher Installation gesperrt (storage/installed.lock).
use App\Support\Installer;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__);
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'");

if (version_compare(PHP_VERSION, '8.3.0', '<') || ! is_file($root.'/vendor/autoload.php')) {
    http_response_code(500);
    exit('VylarisFeedback braucht PHP 8.3 oder neuer und den Ordner "vendor" (Release-Archiv verwenden).');
}
require $root.'/app/Support/Installer.php';

if (Installer::locked($root)) {
    http_response_code(404);
    exit('Die Installation ist abgeschlossen. Der Installer ist gesperrt.');
}

$https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => $https]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$checks = Installer::requirements($root);
$ready = ! in_array(false, $checks, true);
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$old = [
    'url' => ($https ? 'https://' : 'http://').($_SERVER['HTTP_HOST'] ?? 'localhost').$base,
    'db_host' => 'localhost', 'db_port' => '3306', 'db_database' => '', 'db_username' => '',
    'app_name' => 'VylarisFeedback', 'locale' => 'de', 'organization' => '', 'project' => '', 'name' => '', 'email' => '',
];
$error = null;
$done = false;

if ($ready && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $in = array_map(fn ($v) => is_string($v) ? trim($v) : '', $_POST);
    $old = array_merge($old, array_intersect_key($in, $old));
    try {
        if (! hash_equals($_SESSION['csrf'], $in['csrf'] ?? '')) {
            throw new RuntimeException('Die Sitzung ist abgelaufen. Bitte lade die Seite neu.');
        }
        foreach (['url', 'db_host', 'db_database', 'db_username', 'app_name', 'organization', 'name', 'email'] as $field) {
            if (($in[$field] ?? '') === '') {
                throw new RuntimeException('Bitte fülle alle Pflichtfelder aus.');
            }
        }
        if (! filter_var($in['email'], FILTER_VALIDATE_EMAIL) || ! filter_var($in['url'], FILTER_VALIDATE_URL)) {
            throw new RuntimeException('E-Mail-Adresse oder URL ist ungültig.');
        }
        if (strlen($_POST['password'] ?? '') < 10) {
            throw new RuntimeException('Das Passwort braucht mindestens 10 Zeichen.');
        }
        $db = ['host' => $in['db_host'], 'port' => (int) ($in['db_port'] ?: 3306), 'database' => $in['db_database'], 'username' => $in['db_username'], 'password' => (string) ($_POST['db_password'] ?? '')];
        try {
            Installer::testDatabase($db);
        } catch (PDOException $ex) {
            throw new RuntimeException('Die Datenbankverbindung ist fehlgeschlagen (Code '.$ex->getCode().').');
        }
        $key = 'base64:'.base64_encode(random_bytes(32));
        if (file_put_contents($root.'/.env', Installer::env($db, $in['url'], $key)) === false) {
            throw new RuntimeException('.env konnte nicht geschrieben werden.');
        }
        @chmod($root.'/.env', 0600);
        foreach (glob($root.'/bootstrap/cache/*.php') ?: [] as $cached) {
            @unlink($cached);
        }
        require $root.'/vendor/autoload.php';
        $app = require $root.'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        @set_time_limit(300);
        Installer::install(['email' => $in['email'], 'name' => $in['name'], 'password' => $_POST['password'], 'app_name' => $in['app_name'],
            'locale' => in_array($in['locale'], ['de', 'en', 'fr', 'it'], true) ? $in['locale'] : 'de', 'organization' => $in['organization'], 'project' => $in['project']], $root);
        session_destroy();
        $done = true;
    } catch (Throwable $ex) {
        $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Installation fehlgeschlagen. Details stehen in storage/logs.';
        error_log('VylarisFeedback setup: '.$ex->getMessage());
    }
}

$input = function (string $name, string $label, string $type = 'text', bool $required = true) use (&$old, $e) {
    echo '<label>'.$e($label).'<input type="'.$type.'" name="'.$name.'" value="'.($type === 'password' ? '' : $e($old[$name] ?? '')).'"'.($required ? ' required' : '').'></label>';
};
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>VylarisFeedback – Installation</title>
<style>
:root{color-scheme:light dark;--bg:#f6f7fb;--card:#fff;--text:#111827;--muted:#64748b;--line:#e2e8f0;--a:#6366f1}
@media(prefers-color-scheme:dark){:root{--bg:#0b0d14;--card:#131722;--text:#e5e7eb;--muted:#94a3b8;--line:#252b3b}}
body{margin:0;background:var(--bg);color:var(--text);font:15px/1.6 system-ui,sans-serif}
main{max-width:640px;margin:0 auto;padding:40px 20px}
section{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:24px;margin:0 0 16px}
h1{margin:0 0 4px}h2{margin:0 0 12px;font-size:16px}p{color:var(--muted)}
label{display:block;margin:0 0 12px;font-weight:600;font-size:13px}
input,select{display:block;width:100%;box-sizing:border-box;margin-top:4px;padding:10px 12px;border-radius:10px;border:1px solid var(--line);background:var(--bg);color:var(--text);font:inherit;font-weight:400}
button{background:var(--a);color:#fff;border:0;border-radius:10px;padding:12px 20px;font:600 15px system-ui;cursor:pointer}
ul{list-style:none;padding:0;columns:2;margin:0}.ok{color:#16a34a}.no{color:#dc2626;font-weight:700}
.err{border-color:#dc2626;color:#dc2626}
</style>
</head>
<body><main>
<h1>VylarisFeedback</h1>
<?php if ($done) { ?>
<section><h2>Installation abgeschlossen</h2><p>Der Installer ist jetzt gesperrt. Richte als Nächstes den Cron-Aufruf ein (Verwaltung → System → Status) und den E-Mail-Versand.</p><p><a href="<?= $e($base) ?>/login">Zur Anmeldung</a></p></section>
<?php } else { ?>
<p>Installation in wenigen Schritten.</p>
<section><h2>1. Systemvoraussetzungen und PHP-Erweiterungen</h2><ul>
<?php foreach ($checks as $name => $ok) { echo '<li class="'.($ok ? 'ok">OK ' : 'no">Fehlt: ').$e($name).'</li>'; } ?>
</ul></section>
<?php if ($error) { echo '<section class="err" role="alert">'.$e($error).'</section>'; } ?>
<?php if ($ready) { ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
<section><h2>2. Datenbank (MySQL oder MariaDB)</h2>
<?php $input('db_host', 'Host'); $input('db_port', 'Port', 'number'); $input('db_database', 'Datenbankname'); $input('db_username', 'Benutzer'); $input('db_password', 'Passwort', 'password', false); ?>
</section>
<section><h2>3. Administratorkonto</h2>
<?php $input('name', 'Name'); $input('email', 'E-Mail-Adresse', 'email'); $input('password', 'Passwort (mindestens 10 Zeichen)', 'password'); ?>
</section>
<section><h2>4. Grundkonfiguration</h2>
<?php $input('url', 'Adresse der Anwendung', 'url'); $input('app_name', 'Name der Plattform'); $input('organization', 'Erste Organisation'); $input('project', 'Erstes Projekt (optional)', 'text', false); ?>
<label>Sprache<select name="locale"><?php foreach (['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'it' => 'Italiano'] as $k => $v) { echo '<option value="'.$k.'"'.($old['locale'] === $k ? ' selected' : '').'>'.$v.'</option>'; } ?></select></label>
<button type="submit">Installation starten</button>
</section>
</form>
<?php } else { ?><section class="err">Bitte behebe die markierten Punkte und lade die Seite neu.</section><?php } ?>
<?php } ?>
</main></body></html>
