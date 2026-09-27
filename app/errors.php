<?php
/*
 * Error handling:
 *   - every error is written to data/error.log (incl. address + stack trace)
 *   - visitors see a friendly error page, with debug on (local) the details
 *   - optional: a mail to config "error_mail", at most once per hour
 * If PHP itself fails, .htaccess shows the static public/500.html.
 */

declare(strict_types=1);

const ERROR_LOG_MAX_BYTES = 5 * 1024 * 1024;   // bigger -> moved to error.log.old
const ERROR_MAIL_INTERVAL = 3600;              // seconds between two error mails

function errors_register(): void
{
    // output is buffered, so a half-rendered page can be replaced by the error page
    ob_start();
    set_exception_handler('error_handle');

    // fatal errors (e.g. out of memory) are no exceptions, they arrive here
    register_shutdown_function(function () {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            error_handle(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
        }
    });
}

function error_log_path(): string
{
    return dirname((string) config('db_path')) . '/error.log';
}

function error_handle(Throwable $error): void
{
    error_write($error);
    error_notify($error);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, (string) $error . "\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if (config('debug')) {
        echo '<pre style="padding:24px;white-space:pre-wrap;font:14px/1.5 monospace">' . e((string) $error) . '</pre>';
        exit;
    }
    require APP_PATH . '/views/error.php';
    exit;
}

function error_write(Throwable $error): void
{
    $file = error_log_path();
    if (!is_dir(dirname($file))) {
        @mkdir(dirname($file), 0775, true);
    }
    if (is_file($file) && filesize($file) > ERROR_LOG_MAX_BYTES) {
        @rename($file, $file . '.old');
    }
    $entry = sprintf(
        "[%s] %s %s\n%s: %s\nin %s:%d\n%s\n\n",
        date('Y-m-d H:i:s'),
        $_SERVER['REQUEST_METHOD'] ?? 'CLI',
        $_SERVER['REQUEST_URI'] ?? '',
        get_class($error),
        $error->getMessage(),
        $error->getFile(),
        $error->getLine(),
        $error->getTraceAsString()
    );
    @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);
}

/* One mail per hour at most, so a broken page doesn't flood the inbox */
function error_notify(Throwable $error): void
{
    $to = (string) config('error_mail');
    $marker = dirname(error_log_path()) . '/error-mail.last';
    if ($to === '' || (is_file($marker) && time() - (int) filemtime($marker) < ERROR_MAIL_INTERVAL)) {
        return;
    }
    @touch($marker);
    try {
        send_mail($to, 'Fehler auf der MainQuest-Website',
            "Auf " . config('base_url') . " ist ein Fehler aufgetreten:\n\n"
            . $error->getMessage() . "\nin " . $error->getFile() . ':' . $error->getLine() . "\n"
            . 'Adresse: ' . ($_SERVER['REQUEST_URI'] ?? '-') . "\n\n"
            . "Details stehen in data/error.log (Admin → Einstellungen → Fehlerprotokoll).\n"
            . 'Weitere Fehler innerhalb der nächsten Stunde werden nur protokolliert.');
    } catch (Throwable) {
        // the error mail must never cause a new error
    }
}

/**
 * Last entries of the error log (newest first) for the admin.
 * @return array<int, array{time: string, request: string, message: string}>
 */
function error_log_entries(int $limit = 20): array
{
    $file = error_log_path();
    if (!is_file($file)) {
        return [];
    }
    $entries = [];
    foreach (array_reverse(preg_split('/\n\n(?=\[)/', trim((string) file_get_contents($file)))) as $block) {
        $lines = explode("\n", $block);
        if (!preg_match('/^\[(.+?)\] (.*)$/', $lines[0] ?? '', $head)) {
            continue;
        }
        $entries[] = ['time' => $head[1], 'request' => $head[2], 'message' => trim(($lines[1] ?? '') . ' ' . ($lines[2] ?? ''))];
        if (count($entries) >= $limit) {
            break;
        }
    }
    return $entries;
}
