<?php
/**
 * .env loader checks — no server, no database.
 *
 *   php tests/env_test.php
 *
 * Verifies parsing (comments, blank lines, quoted values), that a real
 * environment variable wins over .env, that a missing file is a no-op and that
 * values already set are never overridden on a second load.
 */

$root = dirname(__DIR__);
$failures = 0;

require_once $root . '/app/env.php';

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
    if (!$ok) {
        $failures++;
    }
}

$prefix = 'DCSS_TEST_' . strtoupper(bin2hex(random_bytes(4))) . '_';
$kPlain    = $prefix . 'PLAIN';
$kDouble   = $prefix . 'DOUBLE';
$kSingle   = $prefix . 'SINGLE';
$kExisting = $prefix . 'EXISTING';
$kDup      = $prefix . 'DUP';
$kBad      = $prefix . 'lowercase';
$cleanup = static function () use ($kPlain, $kDouble, $kSingle, $kExisting, $kDup, $kBad): void {
    foreach ([$kPlain, $kDouble, $kSingle, $kExisting, $kDup, $kBad] as $k) {
        putenv($k);
    }
};
register_shutdown_function($cleanup);

putenv($kExisting . '=from-server');

$tmp = tempnam(sys_get_temp_dir(), 'dcss-env-');
file_put_contents($tmp, implode("\n", [
    '# a comment line',
    '',
    $kPlain . '=hello world',
    $kDouble . '="quoted value"',
    $kSingle . "='single quoted'",
    $kExisting . '=from-file',
    $kDup . '=first',
    $kDup . '=second',
    $kBad . '=ignored lowercase key',
    'this line has no equals sign',
    '=novalue',
]) . "\n");

dcss_load_env($tmp);

check('plain value is loaded', getenv($kPlain) === 'hello world', (string) getenv($kPlain));
check('double-quoted value is unwrapped', getenv($kDouble) === 'quoted value', (string) getenv($kDouble));
check('single-quoted value is unwrapped', getenv($kSingle) === 'single quoted', (string) getenv($kSingle));
check('a real environment variable wins over .env', getenv($kExisting) === 'from-server', (string) getenv($kExisting));
check('a repeated key keeps its first value', getenv($kDup) === 'first', (string) getenv($kDup));
check('a lowercase key is ignored', getenv($kBad) === false);

$before = getenv('PATH');
dcss_load_env('/no/such/file-' . bin2hex(random_bytes(4)) . '.env');
check('a missing file is a no-op', getenv('PATH') === $before);

// Reloading must never override values that are already set.
file_put_contents($tmp, $kPlain . "=changed\n");
dcss_load_env($tmp);
check('reloading does not override an already-set value', getenv($kPlain) === 'hello world', (string) getenv($kPlain));

@unlink($tmp);

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
