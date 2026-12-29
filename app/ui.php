<?php
/* Shared UI helpers: brand colour mapping (W3 names in customize.colour),
   status tones, initials and money formatting. */

require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/theme.php';

// Every page that renders chrome includes this file, so starting the icon
// buffer here covers the whole response without touching page markup.
dcss_icons_start();

function dcss_brand(?string $w3): string
{
    $map = [
        'deep-purple' => '#5b21b6', 'purple' => '#7e22ce', 'indigo' => '#4338ca',
        'blue' => '#1d4ed8', 'light-blue' => '#0369a1', 'teal' => '#0f766e',
        'green' => '#15803d', 'dark-green' => '#166534', 'lime' => '#4d7c0f',
        'amber' => '#b45309', 'orange' => '#c2410c', 'deep-orange' => '#c2410c',
        'red' => '#b91c1c', 'dark-red' => '#991b1b', 'pink' => '#be185d',
        'brown' => '#8d5524', 'blue-grey' => '#475569', 'grey' => '#525252',
        'black' => '#111111', 'dark-grey' => '#303030',
    ];
    return $map[strtolower(trim((string) $w3))] ?? '#5b21b6';
}

function dcss_status_class(?string $status): string
{
    // Known statuses, matched exactly. The old keyword scan mapped unrelated
    // strings into a tone by accident ("unpaid" matched "paid" first, etc).
    $map = [
        'Book Successful'         => 'badge-warn',
        'Pending Service'         => 'badge-warn',
        'In Progress Service'     => 'badge-info',
        'Available for Pickup'    => 'badge-ok',
        'Pending Payment'         => 'badge-bad',
    ];
    if (isset($map[$status])) {
        return $map[$status];
    }
    // Unknown status: fall back to keywords so a new value still gets a tone.
    $s = strtolower((string) $status);
    if (str_contains($s, 'unsuccess') || str_contains($s, 'cancel') || str_contains($s, 'fail') || str_contains($s, 'unpaid') || str_contains($s, 'pending payment')) {
        return 'badge-bad';
    }
    if (str_contains($s, 'progress')) {
        return 'badge-info';
    }
    if (str_contains($s, 'success') || str_contains($s, 'complete') || str_contains($s, 'done') || str_contains($s, 'pickup')) {
        return 'badge-ok';
    }
    if (str_contains($s, 'pending') || str_contains($s, 'booked') || str_contains($s, 'paid')) {
        return 'badge-warn';
    }
    return '';
}

function dcss_payment_class(?string $status): string
{
    return trim((string) $status) === 'Valid' ? 'badge-ok' : 'badge-bad';
}

/** Five glyphs showing a 1-5 rating; values outside the range are clamped. */
function dcss_stars($rating): string
{
    $rating = max(1, min(5, (int) $rating));
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

/** Show only one initial per name, e.g. "Jun Hwa Lim" -> "J*** H*** L***". */
function dcss_mask_name(?string $name): string
{
    $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$parts) {
        return 'Verified customer';
    }
    $masked = [];
    foreach ($parts as $part) {
        $masked[] = mb_strtoupper(mb_substr($part, 0, 1)) . '***';
    }
    return implode(' ', $masked);
}

function dcss_initials(?string $first, ?string $last = ''): string
{
    $a = strtoupper(substr(trim((string) $first), 0, 1));
    $b = strtoupper(substr(trim((string) $last), 0, 1));
    return ($a . $b) ?: 'U';
}

function dcss_money($amount): string
{
    return 'RM ' . number_format((float) $amount, 2);
}

function dcss_active(string $file): string
{
    return basename($_SERVER['PHP_SELF'] ?? '') === $file ? ' is-active' : '';
}
