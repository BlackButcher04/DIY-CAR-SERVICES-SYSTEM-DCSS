<?php
/**
 * Optional .env loader.
 *
 * The project reads its server settings through getenv(): DCSS_DB_*, DCSS_BASE_URL,
 * DCSS_TOYYIB_SANDBOX and the optional DCSS_MAIL_KEY. A deployment can set those in
 * Apache/nginx/system config, or drop a .env file in the project root (copy
 * .env.example). Precedence, highest first:
 *
 *   1. a real environment variable already set by the web server or shell
 *   2. a line in .env
 *   3. the default compiled into the code
 *
 * Format: one KEY=value per line; blank lines and lines starting with # are
 * ignored; a value wrapped in single or double quotes is unwrapped. Values are
 * taken literally (no escapes, no inline comments). A key that appears more
 * than once keeps its first value: later lines never override what is set.
 */

/**
 * Load a .env file into the process environment without overriding anything
 * that is already set. Missing or unreadable files are a silent no-op.
 */
function dcss_load_env(?string $path = null): void
{
    $path = $path ?? dirname(__DIR__) . '/.env';
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
            continue;
        }
        $value = trim($value);
        $len = strlen($value);
        if ($len >= 2 && (($value[0] === '"' && $value[$len - 1] === '"') || ($value[0] === "'" && $value[$len - 1] === "'"))) {
            $value = substr($value, 1, -1);
        }
        // The server's real environment always wins.
        if (getenv($key) !== false) {
            continue;
        }
        putenv("$key=$value");
        $_ENV[$key]   = $value;
        $_SERVER[$key] = $value;
    }
}

// Load the project-root .env once when this file is first included.
dcss_load_env();
