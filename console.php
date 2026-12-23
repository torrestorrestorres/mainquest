<?php
/*
 * Admin console - users, test accounts, reset, backups, security check.
 *
 *   php console.php            menu
 *   php console.php help       all commands (README.md → "Skripte & Konsole")
 *   console.cmd …              Windows: finds PHP by itself, double click opens the menu
 *
 * Outside of public/, so never reachable from the web.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/app/console.php';
$arguments = array_slice($argv, 1);

// config:init runs before everything else: without app/config.php the site can't start
if (($arguments[0] ?? '') === 'config:init') {
    [, $args, $options] = console_parse($arguments);
    try {
        exit(console_cmd_config_init($args, $options));
    } catch (ConsoleAbort $abort) {
        console_error($abort->getMessage());
        exit(1);
    }
}

require __DIR__ . '/app/bootstrap.php';

// bootstrap may buffer output for the error page - the console writes directly
while (ob_get_level() > 0) {
    ob_end_flush();
}

exit(console_run($arguments));
