<?php
/*
 * Admin console: users, test accounts, reset, backups, checks - without the browser.
 *
 *   php console.php                 menu (in a terminal)
 *   php console.php help            all commands
 *   console.cmd …                   the same on Windows, finds PHP by itself (double click = menu)
 *
 * Destructive commands (reset, restore, test accounts) never run on env = live.
 * Before every reset / restore a backup is written to data/backups/.
 * Documentation: README.md → "Skripte & Konsole".
 * Same console as in the Grundstein scaffold (Desktop/grundstein), adapted to MainQuest.
 */

declare(strict_types=1);

const ROOT_PATH = __DIR__ . '/..';

const CONSOLE_COMMANDS = [
    'status' => ['Umgebung, Datenbank, Benutzer, Migrationen', ''],
    'config:init' => ['app/config.php mit zufälligen Secrets anlegen', '[--env=local|test|live] [--base-url=https://…] [--force]'],
    'user:list' => ['Alle Zugänge anzeigen', ''],
    'user:create' => ['Zugang anlegen (ohne --password: zufälliges Passwort wird angezeigt)', '<email> [--name="Vor Nach"] [--role=admin|editor] [--password=…] [--invite]'],
    'user:password' => ['Neues Passwort setzen (meldet überall ab)', '<email> [--password=…]'],
    'user:link' => ['Einmal-Link zum Passwort-Setzen ausgeben (Einladung / Reset)', '<email>'],
    'user:role' => ['Rolle ändern', '<email> <admin|editor>'],
    'user:delete' => ['Zugang löschen', '<email> [--yes]'],
    'test:users' => ['Standard-Testzugänge anlegen (nicht auf live)', ''],
    'test:clean' => ['Standard-Testzugänge wieder löschen', ''],
    'db:backup' => ['Sicherung der Datenbank nach data/backups/', ''],
    'db:restore' => ['Sicherung zurückspielen (nicht auf live)', '[<datei>] [--yes]'],
    'db:reset' => ['ALLE Daten löschen: Datenbank, Uploads, Pitch-Decks, Logs (nicht auf live)', '[--keep-users] [--seed] [--yes]'],
    'db:seed' => ['Demo-Events einspielen, wenn es noch keine gibt (app/seeds/*.php)', ''],
    'security:check' => ['Sicherheits-Check: Konfiguration, Uploads, gefährliche PHP-Funktionen', ''],
];

/* ---------- entry ---------- */

/* Framework commands + own commands of the project (APP_CONSOLE_COMMANDS in app/, same format) */
function console_commands(): array
{
    return CONSOLE_COMMANDS + (defined('APP_CONSOLE_COMMANDS') ? APP_CONSOLE_COMMANDS : []);
}

/** @param string[] $argv arguments without the script name */
function console_run(array $argv): int
{
    [$command, $args, $options] = console_parse($argv);

    if ($command === null) {
        return console_is_interactive() ? console_menu() : console_help();
    }
    if (in_array($command, ['help', '--help', '-h'], true)) {
        return console_help();
    }
    if (!array_key_exists($command, console_commands())) {
        console_error("Unbekannter Befehl „{$command}“.");
        console_help();
        return 1;
    }

    try {
        $function = 'console_cmd_' . str_replace([':', '-'], '_', $command);
        return $function($args, $options);
    } catch (ConsoleAbort $abort) {
        console_error($abort->getMessage());
        return 1;
    }
}

final class ConsoleAbort extends RuntimeException
{
}

/**
 * "user:create a@b.de --role=admin --yes" -> ['user:create', ['a@b.de'], ['role' => 'admin', 'yes' => true]]
 * @return array{0: ?string, 1: string[], 2: array<string, string|true>}
 */
function console_parse(array $argv): array
{
    $args = [];
    $options = [];
    foreach ($argv as $argument) {
        if (preg_match('/^--([a-z][a-z0-9-]*)(?:=(.*))?$/s', $argument, $match)) {
            $options[$match[1]] = $match[2] ?? true;
        } else {
            $args[] = $argument;
        }
    }
    return [array_shift($args), $args, $options];
}

/* ---------- output ---------- */

function console_out(string $text = ''): void
{
    fwrite(STDOUT, $text . PHP_EOL);
}

function console_error(string $text): void
{
    fwrite(STDERR, "Fehler: {$text}" . PHP_EOL);
}

function console_ok(string $text): void
{
    console_out("✓ {$text}");
}

function console_is_interactive(): bool
{
    return function_exists('stream_isatty') && stream_isatty(STDIN);
}

function console_ask(string $question, string $default = ''): string
{
    fwrite(STDOUT, $question . ($default !== '' ? " [{$default}]" : '') . ': ');
    $answer = trim((string) fgets(STDIN));
    return $answer !== '' ? $answer : $default;
}

/* Asks "yes/no". --yes answers yes, without a terminal the answer is no. */
function console_confirm(string $question, array $options): bool
{
    if (isset($options['yes'])) {
        return true;
    }
    if (!console_is_interactive()) {
        console_out("{$question} -> abgebrochen (ohne Terminal: mit --yes bestätigen)");
        return false;
    }
    return in_array(strtolower(console_ask("{$question} (j/n)", 'n')), ['j', 'ja', 'y', 'yes'], true);
}

function console_help(): int
{
    console_out('MainQuest – Admin-Konsole');
    console_out();
    console_out('Aufruf:  php console.php <befehl> [optionen]      (Windows: console.cmd <befehl>)');
    console_out();
    $width = max(array_map('strlen', array_keys(console_commands())));
    foreach (console_commands() as $name => [$description, $usage]) {
        console_out('  ' . str_pad($name, $width + 2) . $description);
        if ($usage !== '') {
            console_out('  ' . str_repeat(' ', $width + 2) . $usage);
        }
    }
    console_out();
    console_out('Ohne Befehl im Terminal: Menü. Details: README.md → „Skripte & Konsole“');
    return 0;
}

/* ---------- menu (php console.php without arguments) ---------- */

function console_menu(): int
{
    $entries = [
        '1' => ['Status anzeigen', fn() => console_cmd_status([], [])],
        '2' => ['Admin-Zugang anlegen', function () {
            $email = console_ask('E-Mail');
            $name = console_ask('Name (optional)');
            $role = console_ask('Rolle (admin/editor)', 'admin');
            return console_cmd_user_create([$email], ['name' => $name, 'role' => $role]);
        }],
        '3' => ['Alle Zugänge anzeigen', fn() => console_cmd_user_list([], [])],
        '4' => ['Passwort neu setzen', fn() => console_cmd_user_password([console_ask('E-Mail')], [])],
        '5' => ['Testzugänge anlegen', fn() => console_cmd_test_users([], [])],
        '6' => ['Testzugänge löschen', fn() => console_cmd_test_clean([], [])],
        '7' => ['Sicherung anlegen', fn() => console_cmd_db_backup([], [])],
        '8' => ['Alles zurücksetzen (Benutzer behalten)', fn() => console_cmd_db_reset([], ['keep-users' => true])],
        '9' => ['Alles zurücksetzen (auch Benutzer)', fn() => console_cmd_db_reset([], [])],
        'd' => ['Demo-Events einspielen', fn() => console_cmd_db_seed([], [])],
        's' => ['Sicherheits-Check', fn() => console_cmd_security_check([], [])],
    ];

    while (true) {
        console_out();
        console_out('MainQuest – Admin-Konsole (' . config('env') . ')');
        foreach ($entries as $key => [$label]) {
            console_out("  {$key}  {$label}");
        }
        console_out('  q  Beenden');
        $choice = strtolower(console_ask('Auswahl'));
        if ($choice === 'q' || $choice === '') {
            return 0;
        }
        if (!isset($entries[$choice])) {
            console_out('Unbekannte Auswahl.');
            continue;
        }
        console_out();
        try {
            $entries[$choice][1]();
        } catch (ConsoleAbort $abort) {
            console_error($abort->getMessage());
        }
    }
}

/* ---------- guards ---------- */

function console_require_not_live(string $what): void
{
    if (config('env') === 'live') {
        throw new ConsoleAbort("{$what} ist auf der Live-Umgebung gesperrt (env = live in app/config.php).");
    }
}

function console_user(string $email): array
{
    if ($email === '') {
        throw new ConsoleAbort('Bitte eine E-Mail-Adresse angeben.');
    }
    return user_find_by_email($email) ?? throw new ConsoleAbort("Kein Zugang mit der E-Mail-Adresse {$email}.");
}

function console_random_password(): string
{
    // without easily confused characters (0/O, 1/l/I)
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $password = '';
    for ($i = 0; $i < 16; $i++) {
        $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $password;
}

/* Password from --password, otherwise a random one. Returns [password, was generated] */
function console_password(array $options): array
{
    if (isset($options['password']) && $options['password'] !== true) {
        $password = (string) $options['password'];
        if ($problem = password_problem($password, $password)) {
            throw new ConsoleAbort($problem);
        }
        return [$password, false];
    }
    return [console_random_password(), true];
}

/* ---------- commands: status + config ---------- */

function console_cmd_status(array $args, array $options): int
{
    $dbPath = (string) config('db_path');
    $applied = db()->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
    $pending = array_diff(array_map('basename', glob(APP_PATH . '/migrations/*.sql') ?: []), $applied);
    $testUsers = array_filter(TEST_USERS, fn($test) => user_find_by_email($test['email']));

    console_out('MainQuest (PHP ' . PHP_VERSION . ')');
    console_out('Umgebung:    ' . config('env') . (config('debug') ? ' (debug an)' : ''));
    console_out('Adresse:     ' . config('base_url'));
    console_out('Datenbank:   ' . (realpath($dbPath) ?: $dbPath) . (is_file($dbPath) ? ' (' . format_bytes((int) filesize($dbPath)) . ')' : ''));
    console_out('Migrationen: ' . count($applied) . ' ausgeführt' . ($pending ? ', offen: ' . implode(', ', $pending) : ''));
    console_out('Benutzer:    ' . users_count() . ' (davon ' . users_count('admin') . ' Admin)' . ($testUsers ? ', ' . count($testUsers) . ' Testzugang/-zugänge' : ''));
    console_out('Inhalte:     ' . console_count('events') . ' Events, ' . console_count('contact_messages') . ' Anfragen, ' . console_count('pitch_decks') . ' Pitch-Decks');
    console_out('Mails:       ' . (empty(config('mail')['enabled']) ? 'aus, landen in data/mail.log' : 'an'));
    if (users_count() === 0) {
        console_out();
        console_out('Noch kein Zugang. Anlegen mit:  php console.php user:create deine@mail.de --role=admin');
    }
    if (config('env') !== 'local' && ($problems = console_config_problems())) {
        console_out();
        console_out('PROBLEM: ' . implode('; ', $problems));
    }
    return 0;
}

function console_count(string $table): int
{
    return (int) db()->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();   // only fixed table names from the code
}

/* What has to be right on test / live (the site itself doesn't check this) */
function console_config_problems(): array
{
    $problems = [];
    if (!in_array(config('env'), ['local', 'test', 'live'], true)) {
        $problems[] = "env muss local, test oder live sein";
    }
    if (!str_starts_with((string) config('base_url'), 'https://')) {
        $problems[] = 'base_url muss mit https:// beginnen';
    }
    if (strlen((string) config('app_secret')) < 32) {
        $problems[] = 'app_secret fehlt oder ist kürzer als 32 Zeichen';
    }
    if (config('env') === 'live' && config('debug')) {
        $problems[] = 'debug ist auf live an';
    }
    return $problems;
}

/* Creates app/config.php from app/config.example.php with random secrets. Runs without bootstrap. */
function console_cmd_config_init(array $args, array $options): int
{
    $target = APP_PATH_CONSOLE() . '/config.php';
    if (is_file($target) && !isset($options['force'])) {
        if (!isset($options['quiet'])) {
            console_out('app/config.php gibt es schon (überschreiben mit --force).');
        }
        return 0;
    }
    $env = (string) ($options['env'] ?? 'local');
    if (!in_array($env, ['local', 'test', 'live'], true)) {
        throw new ConsoleAbort('--env muss local, test oder live sein.');
    }
    $config = (string) file_get_contents(APP_PATH_CONSOLE() . '/config.example.php');
    $replace = [
        "'env' => 'local'" => "'env' => '{$env}'",
        "'setup_token' => ''" => "'setup_token' => '" . bin2hex(random_bytes(24)) . "'",
        "'app_secret' => ''" => "'app_secret' => '" . bin2hex(random_bytes(32)) . "'",
    ];
    if ($env !== 'local') {
        $replace["'debug' => true"] = "'debug' => false";
    }
    if (isset($options['base-url']) && is_string($options['base-url'])) {
        $replace["'base_url' => 'http://localhost:8000'"] = "'base_url' => " . var_export(rtrim($options['base-url'], '/'), true);
    }
    file_put_contents($target, strtr($config, $replace));
    if (!isset($options['quiet'])) {
        console_ok("app/config.php angelegt (env = {$env}, zufälliges app_secret + setup_token).");
        if ($env !== 'local') {
            console_out('Bitte noch prüfen: base_url (https://…), mail-Einstellungen.');
        }
    }
    return 0;
}

function APP_PATH_CONSOLE(): string
{
    return __DIR__;
}

/* ---------- commands: users ---------- */

function console_cmd_user_list(array $args, array $options): int
{
    $users = users_all();
    if (!$users) {
        console_out('Noch keine Zugänge.');
        return 0;
    }
    $testEmails = array_map('strtolower', array_column(TEST_USERS, 'email'));
    foreach ($users as $user) {
        $state = $user['password_hash']
            ? ($user['last_login_at'] ? 'zuletzt ' . $user['last_login_at'] : 'nie angemeldet')
            : 'Einladung ' . (user_has_open_invite((int) $user['id']) ? 'offen' : 'abgelaufen');
        console_out(sprintf('  %-34s %-7s %-22s %s%s', $user['email'], $user['role'], $user['name'], $state,
            in_array(strtolower($user['email']), $testEmails, true) ? '  [Test]' : ''));
    }
    return 0;
}

function console_cmd_user_create(array $args, array $options): int
{
    $email = trim($args[0] ?? '');
    $role = (string) ($options['role'] ?? 'admin');
    $name = is_string($options['name'] ?? null) ? trim($options['name']) : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new ConsoleAbort('Bitte eine gültige E-Mail-Adresse angeben:  user:create mail@example.com');
    }
    if (!array_key_exists($role, ROLES)) {
        throw new ConsoleAbort('--role muss ' . implode(' oder ', array_keys(ROLES)) . ' sein.');
    }
    if (user_find_by_email($email)) {
        throw new ConsoleAbort("Zu {$email} gibt es schon einen Zugang (Passwort ändern: user:password {$email}).");
    }

    if (isset($options['invite'])) {
        $id = user_create($email, $name, $role);
        console_ok("Zugang {$email} ({$role}) angelegt. Einladungs-Link (" . TOKEN_HOURS['invite'] . ' Stunden gültig):');
        console_out('  ' . password_link(token_create($id, 'invite')));
        return 0;
    }

    [$password, $generated] = console_password($options);
    user_create($email, $name, $role, $password);
    console_ok("Zugang {$email} ({$role}) angelegt.");
    if ($generated) {
        console_out("  Passwort: {$password}");
        console_out('  (wird nur jetzt angezeigt – nach dem Login unter „Passwort vergessen“ oder per user:password änderbar)');
    }
    console_out('  Login: ' . absolute_url('/admin/login.php'));
    return 0;
}

function console_cmd_user_password(array $args, array $options): int
{
    $user = console_user(trim($args[0] ?? ''));
    [$password, $generated] = console_password($options);
    user_set_password((int) $user['id'], $password);
    console_ok("Neues Passwort für {$user['email']} gesetzt, alle bestehenden Anmeldungen sind beendet.");
    if ($generated) {
        console_out("  Passwort: {$password}");
    }
    return 0;
}

function console_cmd_user_link(array $args, array $options): int
{
    $user = console_user(trim($args[0] ?? ''));
    $type = $user['password_hash'] ? 'reset' : 'invite';
    console_ok(($type === 'invite' ? 'Einladungs-Link' : 'Passwort-Link') . " für {$user['email']} (" . TOKEN_HOURS[$type] . ' Stunden gültig):');
    console_out('  ' . password_link(token_create((int) $user['id'], $type)));
    return 0;
}

function console_cmd_user_role(array $args, array $options): int
{
    $user = console_user(trim($args[0] ?? ''));
    $role = (string) ($args[1] ?? '');
    if (!array_key_exists($role, ROLES)) {
        throw new ConsoleAbort('Rolle muss ' . implode(' oder ', array_keys(ROLES)) . ' sein.');
    }
    if ($role !== 'admin' && $user['role'] === 'admin' && users_count('admin') <= 1) {
        throw new ConsoleAbort('Das ist der letzte Admin – es muss mindestens einen geben.');
    }
    user_set_role((int) $user['id'], $role);
    console_ok("{$user['email']} ist jetzt {$role}.");
    return 0;
}

function console_cmd_user_delete(array $args, array $options): int
{
    $user = console_user(trim($args[0] ?? ''));
    if ($user['role'] === 'admin' && users_count('admin') <= 1 && users_count() > 1) {
        throw new ConsoleAbort('Das ist der letzte Admin, die anderen Zugänge wären dann nicht mehr verwaltbar. Erst einen anderen Admin anlegen.');
    }
    if (!console_confirm("Zugang {$user['email']} löschen?", $options)) {
        return 1;
    }
    user_delete((int) $user['id']);
    console_ok("{$user['email']} gelöscht.");
    return 0;
}

/* ---------- commands: test accounts ---------- */

function console_cmd_test_users(array $args, array $options): int
{
    console_require_not_live('Testzugänge anzulegen');
    foreach (TEST_USERS as $test) {
        $existing = user_find_by_email($test['email']);
        if ($existing) {
            user_set_password((int) $existing['id'], TEST_PASSWORD);
            user_set_role((int) $existing['id'], $test['role']);
            console_ok("{$test['email']} gab es schon – Passwort + Rolle zurückgesetzt.");
        } else {
            user_create($test['email'], $test['name'], $test['role'], TEST_PASSWORD);
            console_ok("{$test['email']} ({$test['role']}) angelegt.");
        }
    }
    console_out('  Passwort für alle: ' . TEST_PASSWORD);
    console_out('  Login: ' . absolute_url('/admin/login.php'));
    console_out('  Wieder löschen:  php console.php test:clean');
    return 0;
}

function console_cmd_test_clean(array $args, array $options): int
{
    $deleted = 0;
    foreach (TEST_USERS as $test) {
        if ($user = user_find_by_email($test['email'])) {
            user_delete((int) $user['id']);
            $deleted++;
        }
    }
    console_ok($deleted ? "{$deleted} Testzugang/-zugänge gelöscht." : 'Keine Testzugänge vorhanden.');
    if ($deleted && users_count('admin') === 0) {
        console_out('  Achtung: Jetzt gibt es keinen Admin mehr. Anlegen mit:  php console.php user:create deine@mail.de');
    }
    return 0;
}

/* ---------- commands: database ---------- */

function console_backup_dir(): string
{
    $directory = dirname((string) config('db_path')) . '/backups';
    protected_dir($directory);
    return $directory;
}

/* Consistent copy of the database (VACUUM INTO also works while the site is in use). Returns the file. */
function console_backup(string $reason = 'backup'): string
{
    $base = console_backup_dir() . '/' . pathinfo((string) config('db_path'), PATHINFO_FILENAME) . '-' . date('Y-m-d-His') . "-{$reason}";
    $file = "{$base}.sqlite";
    for ($number = 2; is_file($file); $number++) {   // two backups in the same second
        $file = "{$base}-{$number}.sqlite";
    }
    db()->prepare('VACUUM INTO ?')->execute([$file]);
    return $file;
}

function console_cmd_db_backup(array $args, array $options): int
{
    $file = console_backup();
    console_ok('Sicherung: ' . console_relative($file) . ' (' . format_bytes((int) filesize($file)) . ')');
    console_out('  Hochgeladene Bilder (public/uploads) und Pitch-Deck-PDFs (data/pitch-decks) sind nicht enthalten – die bei Bedarf selbst kopieren.');
    return 0;
}

function console_cmd_db_restore(array $args, array $options): int
{
    console_require_not_live('Eine Sicherung zurückzuspielen');
    $backups = glob(console_backup_dir() . '/*.sqlite') ?: [];
    rsort($backups);
    if (!$backups) {
        throw new ConsoleAbort('Keine Sicherungen in ' . console_relative(console_backup_dir()) . '.');
    }

    $file = $args[0] ?? null;
    if ($file === null) {
        console_out('Sicherungen (neueste zuerst):');
        foreach (array_slice($backups, 0, 10) as $index => $backup) {
            console_out('  ' . ($index + 1) . '  ' . basename($backup) . ' (' . format_bytes((int) filesize($backup)) . ')');
        }
        if (!console_is_interactive()) {
            console_out('Zurückspielen mit:  php console.php db:restore <dateiname> --yes');
            return 0;
        }
        $choice = (int) console_ask('Welche Nummer?', '1');
        $file = $backups[$choice - 1] ?? throw new ConsoleAbort('Ungültige Auswahl.');
    } else {
        $candidates = [$file, console_backup_dir() . '/' . basename($file)];
        $file = current(array_filter($candidates, 'is_file')) ?: throw new ConsoleAbort("Datei {$file} nicht gefunden.");
    }

    if (!console_confirm('Die aktuelle Datenbank durch ' . basename($file) . ' ersetzen?', $options)) {
        return 1;
    }
    $safety = console_backup('vor-restore');
    console_replace_database($file);
    console_ok('Sicherung zurückgespielt. Der vorherige Stand liegt in ' . console_relative($safety) . '.');
    return 0;
}

function console_cmd_db_reset(array $args, array $options): int
{
    console_require_not_live('Das Zurücksetzen');
    $keepUsers = isset($options['keep-users']);
    console_out('Gelöscht werden: alle Events, Inhalte, Anfragen, Pitch-Decks und Einstellungen, alle hochgeladenen Bilder + PDFs, die Logs'
        . ($keepUsers ? '.' : ' und alle Zugänge.'));
    console_out('Texte und Bilder der Startseite / Collabs gehen auf die Standardwerte zurück.');
    console_out('Vorher wird eine Sicherung angelegt (data/backups/).');
    if (!console_confirm('Wirklich alles zurücksetzen?', $options)) {
        return 1;
    }

    $users = $keepUsers ? db()->query('SELECT * FROM users')->fetchAll() : [];
    $backup = console_backup('vor-reset');
    console_replace_database(null);

    if ($users) {
        $columns = array_keys($users[0]);
        $insert = db()->prepare('INSERT INTO users (' . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')');
        foreach ($users as $user) {
            $insert->execute(array_values($user));
        }
    }

    $removed = console_clear_uploads() + console_clear_pitch_decks();
    $dataDir = dirname((string) config('db_path'));
    foreach (['error.log', 'error.log.old', 'mail.log', 'error-mail.last'] as $log) {
        @unlink("{$dataDir}/{$log}");
    }

    console_ok('Zurückgesetzt: neue leere Datenbank' . ($users ? ', ' . count($users) . ' Zugang/Zugänge behalten' : '') . ", {$removed} Datei(en) gelöscht.");
    console_out('  Sicherung des alten Stands: ' . console_relative($backup));
    if (isset($options['seed'])) {
        console_cmd_db_seed([], []);
    }
    if (!$users) {
        console_out('  Nächster Schritt:  php console.php user:create deine@mail.de   oder   php console.php test:users');
    }
    return 0;
}

/* Replaces the database file (null = delete it) and opens it again (migrations run on a new one) */
function console_replace_database(?string $source): void
{
    $path = (string) config('db_path');
    db_close();
    foreach (['', '-wal', '-shm', '-journal'] as $suffix) {
        if (is_file($path . $suffix) && !unlink($path . $suffix)) {
            throw new ConsoleAbort("Konnte {$path}{$suffix} nicht löschen – läuft die Datei noch in einem anderen Programm?");
        }
    }
    if ($source !== null) {
        copy($source, $path);
    }
    db();   // reconnect: creates + migrates a new database
}

/* Deletes all uploaded files (the .htaccess of the uploads folder stays). Returns the number of files. */
function console_clear_uploads(): int
{
    $base = realpath((string) config('uploads_path'));
    if (!$base) {
        return 0;
    }
    $count = 0;
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $path = $item->getPathname();
        if ($item->isDir()) {
            @rmdir($path);
        } elseif (!($item->getFilename() === '.htaccess' && dirname($path) === $base)) {
            unlink($path);
            $count++;
        }
    }
    return $count;
}

/* Deletes all pitch deck PDFs (the .htaccess stays). Returns the number of files. */
function console_clear_pitch_decks(): int
{
    $files = glob(pitch_deck_dir() . '/*.pdf') ?: [];
    array_map('unlink', $files);
    return count($files);
}

function console_cmd_db_seed(array $args, array $options): int
{
    $files = glob(APP_PATH . '/seeds/*.php') ?: [];
    sort($files);
    if (!$files) {
        console_out('Keine Demo-Daten (app/seeds/*.php).');
        return 0;
    }
    foreach ($files as $file) {
        $result = (function () use ($file) {
            return require $file;
        })();
        console_ok(basename($file) . (is_string($result) ? ": {$result}" : ''));
    }
    return 0;
}

function console_relative(string $path): string
{
    $root = realpath(ROOT_PATH) . DIRECTORY_SEPARATOR;
    $real = realpath($path) ?: $path;
    return str_starts_with($real, $root) ? str_replace('\\', '/', substr($real, strlen($root))) : $real;
}

/* ---------- command: security check ---------- */

/* PHP functions that can run code or shell commands. In this project they are never needed. */
const SECURITY_DANGEROUS_CALLS = [
    'eval', 'assert', 'create_function', 'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen',
    'pcntl_exec', 'unserialize', 'extract', 'parse_str', 'call_user_func', 'call_user_func_array', 'dl', 'mail',
];
/* Places where one of them is used on purpose (file => functions) */
const SECURITY_ALLOWED_CALLS = [
    'app/helpers.php' => ['extract'],       // view(): variables of the view, EXTR_SKIP, never request data
    'app/mail.php' => ['mail'],             // sending mails, headers are fixed / cleaned
];

function console_cmd_security_check(array $args, array $options): int
{
    $problems = [];
    $notes = [];

    // 1. configuration
    foreach (console_config_problems() as $problem) {
        if (config('env') === 'local') {
            $notes[] = "Konfiguration (lokal erlaubt, auf test/live Pflicht): {$problem}";
        } else {
            $problems[] = "Konfiguration: {$problem}";
        }
    }
    if (config('env') === 'live' && config('setup_token')) {
        $notes[] = 'setup_token ist noch gesetzt – nach der Einrichtung leeren (app/config.php).';
    }

    // 2. uploads: only images, scripts blocked
    $uploads = (string) config('uploads_path');
    $pitchDir = dirname((string) config('db_path')) . '/pitch-decks';
    if (is_dir($pitchDir) && !is_file("{$pitchDir}/.htaccess")) {
        $problems[] = 'data/pitch-decks/.htaccess fehlt.';
    }
    if (!is_file("{$uploads}/.htaccess")) {
        $problems[] = 'public/uploads/.htaccess fehlt (blockiert Skripte im Upload-Ordner).';
    }
    if (is_dir($uploads)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && $file->getFilename() !== '.htaccess' && !preg_match('/\.(webp|jpe?g|png|avif|gif|svg|pdf)$/i', $file->getFilename())) {
                $problems[] = 'Unerwartete Datei im Upload-Ordner: ' . console_relative($file->getPathname());
            }
        }
    }
    foreach (['app', 'data'] as $folder) {
        if (is_dir(ROOT_PATH . "/{$folder}") && !is_file(ROOT_PATH . "/{$folder}/.htaccess")) {
            $notes[] = "{$folder}/.htaccess fehlt (Sicherheitsnetz, falls die Domain versehentlich auf den Projektordner zeigt).";
        }
    }

    // 3. code: dangerous functions, include with variables, request data in SQL
    // security-check: ignore (the search pattern itself)
    $pattern = '/(?<![\w$>:\\\\])(' . implode('|', SECURITY_DANGEROUS_CALLS) . ')\s*\(|`[^`\n]*\$[^`\n]*`|\b(include|require)(_once)?\s*\(?\s*\$_|\$_(GET|POST|REQUEST|COOKIE)\[[^\]]+\]\s*\.\s*["\']\s*(?:AND|OR|WHERE|SET)\b/i';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(realpath(ROOT_PATH), FilesystemIterator::SKIP_DOTS));
    $checked = 0;
    foreach ($files as $file) {
        $relative = console_relative($file->getPathname());
        if ($file->getExtension() !== 'php' || preg_match('#^(data|vendor|node_modules|\.git)/#', $relative)) {
            continue;
        }
        $checked++;
        $previous = '';
        foreach (file($file->getPathname()) ?: [] as $number => $line) {
            // "security-check: ignore" in the line itself or in a comment line right above skips it - always say why
            $skip = str_contains($line, 'security-check: ignore')
                || (str_contains($previous, 'security-check: ignore') && preg_match('#^\s*//#', $previous));
            $previous = $line;
            if ($skip) {
                continue;
            }
            $code = preg_replace('#^\s*(//|\*|/\*|\#).*#', '', $line);
            if (!preg_match_all($pattern, $code, $matches, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($matches as $match) {
                $function = strtolower($match[1] ?? '');
                if ($function !== '' && in_array($function, SECURITY_ALLOWED_CALLS[$relative] ?? [], true)) {
                    continue;
                }
                $problems[] = "{$relative}:" . ($number + 1) . ' – ' . trim($match[0]) . '  →  ' . trim($line);
            }
        }
    }

    // 4. PHP itself
    if (ini_get('allow_url_include')) {
        $problems[] = 'PHP: allow_url_include ist an (sollte aus sein).';
    }
    if (config('env') === 'live' && ini_get('display_errors') && ini_get('display_errors') !== '0') {
        $notes[] = 'PHP: display_errors ist in der php.ini an (die Seite schaltet es selbst aus, schöner wäre aus).';
    }

    console_out("Sicherheits-Check: {$checked} PHP-Dateien, Konfiguration, Upload-Ordner");
    foreach ($notes as $note) {
        console_out("  Hinweis: {$note}");
    }
    if (!$problems) {
        console_ok('Keine Probleme gefunden.');
        return 0;
    }
    foreach ($problems as $problem) {
        console_out("  ✗ {$problem}");
    }
    console_out(count($problems) . ' Problem(e). Erklärungen: README.md → „Sicherheit“');
    return 1;
}
