<?php
/*
 * Pitch decks: password-protected PDF downloads under a secret link. Not linked anywhere on the site.
 *
 *   /pitch/<token>             password form, after unlocking: download button   (public/pitch.php)
 *   /pitch/<token>/download    the PDF itself, only with a valid unlock cookie
 *   /admin/pitch-decks.php     upload, password, link, validity, download count (admins only)
 *
 * Security:
 *   - PDFs are stored in data/pitch-decks/ (outside of public/ + .htaccess "deny all"):
 *     there is no direct URL to the file, only this code delivers it after the password check
 *   - the link contains 96 random bits -> can't be guessed; not in the sitemap, noindex, no-store
 *   - passwords are only stored as hash (like user passwords) and shown once after saving
 *   - failed attempts are limited per IP and per deck (IP only stored as HMAC hash)
 *   - unlocking = signed, HttpOnly cookie only for this one link, valid PITCH_UNLOCK_MINUTES.
 *     A new password, a new link or deactivating ends every unlock at once.
 *   - uploads: the real content must be a PDF (%PDF- + finfo), random file name, size limit
 *   - the download is sent as attachment with "CSP: sandbox", so it is never run as a page of the site
 */

declare(strict_types=1);

const PITCH_DECK_MAX_BYTES = 50 * 1024 * 1024;  // largest accepted PDF (the server limit may be lower, see pitch_deck_upload_limit)
const PITCH_PASSWORD_MIN_LENGTH = 8;
const PITCH_UNLOCK_MINUTES = 60;                // how long the download stays open after entering the password
const PITCH_LIMIT_PER_IP = 5;                   // failed attempts per IP and deck ...
const PITCH_LIMIT_PER_DECK = 30;                // ... or for one deck from all IPs together ...
const PITCH_LIMIT_MINUTES = 15;                 // ... within this time -> blocked
const PITCH_TOKEN_PATTERN = '[a-f0-9]{24}';     // keep in sync with router.php + public/.htaccess
const PITCH_COOKIE = 'mq_pitch';
const PITCH_STATUS = ['active' => 'Aktiv', 'inactive' => 'Deaktiviert', 'expired' => 'Abgelaufen'];

/* ---------- storage ---------- */

/* data/pitch-decks/ (next to the database, never reachable from the web) */
function pitch_deck_dir(): string
{
    $directory = dirname((string) config('db_path')) . '/pitch-decks';
    protected_dir($directory);
    return $directory;
}

/* Full path of the PDF, or null. Only file names we created ourselves are accepted (no path tricks). */
function pitch_deck_file_path(array $deck): ?string
{
    if (!preg_match('/^[a-f0-9]{32}\.pdf$/', (string) $deck['file'])) {
        return null;
    }
    $path = pitch_deck_dir() . '/' . $deck['file'];
    return is_file($path) ? $path : null;
}

function pitch_deck_delete_file(?string $file): void
{
    if ($file && preg_match('/^[a-f0-9]{32}\.pdf$/', $file) && is_file(pitch_deck_dir() . '/' . $file)) {
        unlink(pitch_deck_dir() . '/' . $file);
    }
}

/* Largest PDF that can really be uploaded: own limit or the PHP limits of the server, whichever is lower */
function pitch_deck_upload_limit(): int
{
    $iniBytes = function (string $key): int {
        $value = trim((string) ini_get($key));
        $number = (int) $value;
        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        } ?: PHP_INT_MAX;
    };
    return min(PITCH_DECK_MAX_BYTES, $iniBytes('upload_max_filesize'), $iniBytes('post_max_size'));
}

/**
 * Checks + stores an uploaded PDF. Throws with a German message.
 * @return array{file: string, file_size: int, original_name: string}
 */
function pitch_deck_store_upload(array $file): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($file['error'], $file['name']));
    }
    if ($file['size'] > pitch_deck_upload_limit()) {
        throw new RuntimeException("„{$file['name']}“ ist zu groß (max. " . format_bytes(pitch_deck_upload_limit()) . ').');
    }

    // check the real content, not the file name
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $handle = fopen($file['tmp_name'], 'rb');
    $start = $handle ? (string) fread($handle, 5) : '';
    if ($handle) {
        fclose($handle);
    }
    if ($mime !== 'application/pdf' || $start !== '%PDF-') {
        throw new RuntimeException("„{$file['name']}“ ist keine PDF-Datei.");
    }

    $name = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], pitch_deck_dir() . '/' . $name)) {
        throw new RuntimeException("„{$file['name']}“ konnte nicht gespeichert werden.");
    }
    return [
        'file' => $name,
        'file_size' => (int) $file['size'],
        'original_name' => mb_substr((string) $file['name'], 0, 200),
    ];
}

/* ---------- database ---------- */

/** @return array<int, array> newest first */
function pitch_decks(): array
{
    return db()->query('SELECT * FROM pitch_decks ORDER BY created_at DESC, id DESC')->fetchAll();
}

function pitch_deck_find(int $id): ?array
{
    $statement = db()->prepare('SELECT * FROM pitch_decks WHERE id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function pitch_deck_find_by_token(string $token): ?array
{
    if (!preg_match('/^' . PITCH_TOKEN_PATTERN . '$/', $token)) {
        return null;
    }
    $statement = db()->prepare('SELECT * FROM pitch_decks WHERE token = ?');
    $statement->execute([$token]);
    return $statement->fetch() ?: null;
}

function pitch_deck_new_token(): string
{
    return bin2hex(random_bytes(12));
}

/**
 * Inserts or updates a deck. Only the known columns are written.
 * New decks need title, token, password_hash, file.
 */
function pitch_deck_save(array $values, ?int $id = null): int
{
    $columns = ['title', 'recipient', 'token', 'password_hash', 'file', 'file_size', 'original_name', 'is_active', 'expires_at'];
    $data = array_intersect_key($values, array_flip($columns));
    $data['updated_at'] = date('Y-m-d H:i:s');

    if ($id === null) {
        $data['created_at'] = $data['updated_at'];
        $names = array_keys($data);
        db()->prepare('INSERT INTO pitch_decks (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')')
            ->execute(array_values($data));
        return (int) db()->lastInsertId();
    }

    $assignments = implode(', ', array_map(fn($column) => "{$column} = ?", array_keys($data)));
    db()->prepare("UPDATE pitch_decks SET {$assignments} WHERE id = ?")->execute([...array_values($data), $id]);
    return $id;
}

function pitch_deck_delete(array $deck): void
{
    db()->prepare('DELETE FROM pitch_decks WHERE id = ?')->execute([$deck['id']]);
    pitch_deck_delete_file($deck['file']);
}

/* active | inactive | expired  (expires_at is valid until the end of that day) */
function pitch_deck_status(array $deck): string
{
    if (!$deck['is_active']) {
        return 'inactive';
    }
    if ($deck['expires_at'] && $deck['expires_at'] < date('Y-m-d')) {
        return 'expired';
    }
    return 'active';
}

function pitch_deck_url(array $deck): string
{
    return absolute_url('/pitch/' . $deck['token']);
}

/* Readable random password without easily confused characters (0/O, 1/l/I), e.g. "k7Qm-P9xT-3vwB" (~70 bits) */
function pitch_password_suggestion(): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $groups = [];
    for ($group = 0; $group < 3; $group++) {
        $groups[] = implode('', array_map(fn() => $alphabet[random_int(0, strlen($alphabet) - 1)], range(1, 4)));
    }
    return implode('-', $groups);
}

/* ---------- public page: password check, unlock, download ---------- */

/* Headers for every pitch response: never cached, never indexed, the secret link is never sent on as referrer */
function pitch_private_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
}

function pitch_unlock_blocked(array $deck): bool
{
    $since = date('Y-m-d H:i:s', time() - PITCH_LIMIT_MINUTES * 60);
    $statement = db()->prepare('SELECT
        (SELECT COUNT(*) FROM pitch_deck_attempts WHERE deck_id = :deck AND ip_hash = :ip AND attempted_at > :since),
        (SELECT COUNT(*) FROM pitch_deck_attempts WHERE deck_id = :deck AND attempted_at > :since)');
    $statement->execute(['deck' => $deck['id'], 'ip' => contact_ip_hash(), 'since' => $since]);
    [$byIp, $byDeck] = $statement->fetch(PDO::FETCH_NUM);

    // clean up old attempts now and then
    if (random_int(1, 50) === 1) {
        db()->prepare('DELETE FROM pitch_deck_attempts WHERE attempted_at < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);
    }
    return $byIp >= PITCH_LIMIT_PER_IP || $byDeck >= PITCH_LIMIT_PER_DECK;
}

/* true = correct password (unlock cookie is set), otherwise a German error message */
function pitch_unlock_attempt(array $deck, string $password): bool|string
{
    if (pitch_unlock_blocked($deck)) {
        return 'Zu viele Fehlversuche. Bitte versuch es in ' . PITCH_LIMIT_MINUTES . ' Minuten nochmal.';
    }
    if ($password === '' || !password_verify($password, $deck['password_hash'])) {
        db()->prepare('INSERT INTO pitch_deck_attempts (deck_id, ip_hash, attempted_at) VALUES (?, ?, ?)')
            ->execute([$deck['id'], contact_ip_hash(), date('Y-m-d H:i:s')]);
        return 'Das Passwort stimmt nicht.';
    }
    db()->prepare('DELETE FROM pitch_deck_attempts WHERE deck_id = ? AND ip_hash = ?')->execute([$deck['id'], contact_ip_hash()]);
    pitch_set_unlock_cookie($deck);
    return true;
}

/* Signature over everything that has to stay the same: new password / new link -> old unlocks are invalid */
function pitch_unlock_signature(array $deck, int $expires): string
{
    return hash_hmac('sha256', "pitch|{$deck['id']}|{$deck['token']}|{$deck['password_hash']}|{$expires}", app_secret());
}

function pitch_set_unlock_cookie(array $deck): void
{
    $expires = time() + PITCH_UNLOCK_MINUTES * 60;
    setcookie(PITCH_COOKIE, $expires . '.' . pitch_unlock_signature($deck, $expires), [
        'expires' => $expires,
        'path' => '/pitch/' . $deck['token'],   // only sent for this one link
        'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off' || str_starts_with((string) config('base_url'), 'https://'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function pitch_is_unlocked(array $deck): bool
{
    [$expires, $signature] = array_pad(explode('.', (string) ($_COOKIE[PITCH_COOKIE] ?? ''), 2), 2, '');
    return ctype_digit($expires)
        && (int) $expires > time()
        && hash_equals(pitch_unlock_signature($deck, (int) $expires), $signature);
}

/* Sends the PDF as download and counts it */
function pitch_deck_send(array $deck): never
{
    $path = pitch_deck_file_path($deck) ?? not_found();

    db()->prepare('UPDATE pitch_decks SET download_count = download_count + 1, last_download_at = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s'), $deck['id']]);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    // file name from the title, only a-z 0-9 - (safe in the header)
    $name = (slugify((string) $deck['title']) ?: 'pitch-deck') . '.pdf';
    pitch_private_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    // if a browser shows it anyway: no scripts, no access to the site
    header("Content-Security-Policy: sandbox; default-src 'none'");
    readfile($path);
    exit;
}
