<?php
/**
 * Light / dark theme.
 *
 * The theme is a `data-theme="dark"` attribute on <html>; everything else is
 * CSS tokens (see the dark block in dcss.css). Three-state choice stored per
 * browser: "light", "dark", or unset = follow the OS.
 */

/**
 * Inline script for <head>, before any stylesheet paints.
 *
 * This must not be deferred: setting the attribute after first paint is what
 * makes theme-aware sites flash white. It is small and dependency-free.
 */
function dcss_theme_head(): string
{
    return <<<'HTML'
<script>
(function () {
  try {
    var saved = localStorage.getItem("dcss-theme");
    var dark = saved === "dark"
      || (!saved && window.matchMedia("(prefers-color-scheme: dark)").matches);
    if (dark) document.documentElement.setAttribute("data-theme", "dark");
  } catch (e) { /* private mode: fall through to the light default */ }
})();
</script>
HTML;
}

/**
 * The toggle itself. A real button, so it is keyboard reachable and announces
 * state; the icon and label are swapped by assets/js/dcss.js.
 */
function dcss_theme_toggle(string $class = 'icon-btn'): string
{
    return '<button type="button" class="' . $class . ' theme-toggle" data-theme-toggle'
        . ' aria-label="Switch to dark theme" title="Switch theme">'
        // Both are rendered; CSS (below) shows whichever matches the theme,
        // so the icon is correct before any JavaScript runs.
        . '<i data-lucide="sun" class="theme-icon-light"></i>'
        . '<i data-lucide="moon" class="theme-icon-dark"></i>'
        . '</button>';
}
