<?php
/**
 * Static link check — no server, no database.
 *
 *   php tests/links_test.php
 *
 * Every .php reference in the application (includes, form actions, href,
 * location.href, dcss_require_post targets, ...) must resolve to a file that
 * exists, relative to the referencing file's folder or to the site root.
 * Catches a page that points at a script that was moved or renamed.
 */

$root = dirname(__DIR__);
$failures = 0;
$files = 0;
$checked = 0;

function norm_path(string $p): string
{
    $parts = [];
    foreach (explode('/', str_replace('\\', '/', $p)) as $seg) {
        if ($seg === '' || $seg === '.') continue;
        if ($seg === '..') { array_pop($parts); continue; }
        $parts[] = $seg;
    }
    return implode('/', $parts);
}

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$targets = [];
foreach ($it as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'php') continue;
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    if (preg_match('#^(vendor|admin/tcpdf|tests|database)/#', $rel)) continue;
    $targets[] = $rel;
}
sort($targets);

$pattern = '/(?<![A-Za-z0-9_\-\$])((?:\/|\.\.\/|\.\/)?[A-Za-z0-9_\-]+(?:\/[A-Za-z0-9_\-]+)*\.php)(?![A-Za-z0-9_\-])/';

foreach ($targets as $rel) {
    $files++;
    $src = file_get_contents("$root/$rel");
    $dir = dirname($rel);
    if ($dir === '.') $dir = '';
    preg_match_all($pattern, $src, $matches, PREG_OFFSET_CAPTURE);
    foreach ($matches[1] as [$token, $offset]) {
        $checked++;
        $stripped = ltrim($token, '/');
        $candidates = [
            norm_path(($dir !== '' ? "$dir/" : '') . $stripped),
            norm_path($stripped),
        ];
        // Staff route identifiers are relative to the admin console, not app/.
        $lineStart = strrpos(substr($src, 0, $offset), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;
        $linePrefix = substr($src, $lineStart, $offset - $lineStart);
        $isStaffRoute = ($rel === 'app/access.php' && preg_match("/^'\\s*=>/", substr($src, $offset + strlen($token))))
            || ($rel === 'app/connection.php' && str_contains($linePrefix, 'in_array($dcssRelative, ['));
        if ($isStaffRoute) {
            $candidates = [norm_path('admin/' . $stripped)];
        }
        $ok = false;
        foreach ($candidates as $cand) {
            if ($cand !== '' && is_file("$root/$cand")) { $ok = true; break; }
        }
        if (!$ok) {
            $line = substr_count(substr($src, 0, $offset), "\n") + 1;
            $failures++;
            echo "  FAIL  $rel:$line  ->  $token\n";
        }
    }
}

echo "checked $checked references in $files files\n";
echo $failures === 0 ? "All links resolve.\n" : "$failures unresolved reference(s).\n";
exit($failures === 0 ? 0 : 1);
