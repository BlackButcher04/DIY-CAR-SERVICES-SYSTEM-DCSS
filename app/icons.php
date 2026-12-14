<?php
/**
 * Keyline icon rendering.
 *
 * Icons are vendored as plain SVG (assets/icons/, MIT) and inlined server-side,
 * which removes the Lucide CDN script and its SRI tag from every page.
 *
 * Authoring is unchanged: write <i data-lucide="save"></i> and the response is
 * rewritten before it leaves PHP. Names are Lucide names; the handful that
 * Keyline spells differently are translated here.
 */

/** Lucide name => Keyline name, for the ones that differ. */
function dcss_icon_alias(): array
{
    return [
        'calendar-clock'      => 'calendar-check',
        'lock-keyhole'        => 'lock',
        'user-round'          => 'user',
        'trash-2'             => 'bin-2',
        'pencil'              => 'pen',
        'message-square-text' => 'message-lines',
        'circle-check-big'    => 'circle-check',
        'check-check'         => 'double-check',
        'calendar-range'      => 'calendar-arrow-right',
    ];
}

/** Resolve a Lucide name to the vendored file name. */
function dcss_icon_file(string $name): ?string
{
    $alias  = dcss_icon_alias();
    $target = $alias[$name] ?? $name;
    $path   = __DIR__ . '/../assets/icons/' . basename($target) . '.svg';

    return is_file($path) ? $path : null;
}

/**
 * One inline <svg> for an icon name.
 *
 * Extra attributes (class, style, aria-label) are folded onto the <svg> so
 * per-call sizing keeps working.
 */
function dcss_icon(string $name, string $extraAttrs = ''): string
{
    $file = dcss_icon_file($name);
    if ($file === null) {
        // Unknown name: emit nothing rather than a broken box.
        return '';
    }

    $svg = file_get_contents($file);
    // Strip the XML prologue and any width/height the source carries; sizing is
    // the stylesheet's job (svg.lucide), as it was under the icon font.
    $svg = preg_replace('/<\?xml.*?\?>\s*/s', '', $svg);
    $svg = preg_replace('/\s(width|height)="[^"]*"/', '', $svg, 2);

    // Merge author attributes into the opening tag. Class is always set to
    // "lucide [author classes]" in a single attribute — the stylesheet keys off
    // svg.lucide, and a duplicated class attribute is invalid HTML.
    $authorClass = '';
    $extraAttrs  = trim($extraAttrs);
    if ($extraAttrs !== '' && preg_match('/\bclass="([^"]*)"/', $extraAttrs, $m)) {
        $authorClass = ' ' . trim($m[1]);
        $extraAttrs  = trim(str_replace($m[0], '', $extraAttrs));
    }

    $svg = str_replace(
        '<svg ',
        '<svg class="lucide' . $authorClass . '" ',
        $svg
    );
    if ($extraAttrs !== '') {
        $svg = preg_replace('/^<svg([^>]*?)class="[^"]*"/', '<svg$1class="lucide' . $authorClass . '" ' . $extraAttrs, $svg, 1);
    }

    // Decorative by default: the surrounding text or aria-label carries meaning.
    if (!str_contains($svg, 'aria-hidden') && !str_contains($svg, 'aria-label')) {
        $svg = str_replace('<svg ', '<svg aria-hidden="true" focusable="false" ', $svg);
    }

    return $svg;
}

/**
 * Replace every <i data-lucide="..."> in a finished document.
 *
 * Runs as an output-buffer callback so no page has to change how it writes
 * markup.
 */
function dcss_render_icons_in(string $html): string
{
    return preg_replace_callback(
        '/<i\s+([^>]*?)data-lucide="([a-z0-9-]+)"([^>]*?)>\s*<\/i>/i',
        function (array $m): string {
            $attrs = trim($m[1] . ' ' . $m[3]);
            $name  = strtolower($m[2]);

            // Title elements may hide icons from assistive tech; keep it simple.
            $svg = dcss_icon($name, $attrs);
            return $svg !== '' ? $svg : '';
        },
        $html
    );
}

/** Start buffering a page so its icons are inlined on the way out. */
function dcss_icons_start(): void
{
    static $started = false;
    if ($started) {
        return;
    }
    $started = true;
    ob_start('dcss_render_icons_in');
}
