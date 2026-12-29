<?php
/**
 * The style of this site for the EventVOX pages in a frame (the webshop, the volunteer page, the Pick-Up form): they
 * get it as ?stijl=<json> { a: accent, t: text, b: background, f: font name, u: font file, r: corner radius px,
 * z: text size px }
 * (EventVOX's js/site-style.js checks and applies it; in a frame the page's background goes, so the site shows through).
 *
 * Instellingen > EventVOX > Uiterlijk: automatically from the theme (block themes: theme.json, the button colour, the
 * text and background colours, the font and the button's corner radius), with own values that win; own values only;
 * or off (EventVOX's look). Each block and shortcode can leave it out (site_style / stijl="nee").
 *
 * A font file of the theme is served by this site with Access-Control-Allow-Origin (?eventvox_font=<path in the
 * theme>): browsers only load a font from another site when that site allows it, which most sites do not.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Style
{
    const MODES = ['theme', 'custom', 'off'];
    const RADII = ['' => null, 'square' => 0, 'slight' => 6, 'round' => 16];
    const FONT_TYPES = ['woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'otf' => 'font/otf'];
    // The text size EventVOX accepts (z, px)
    const MIN_SIZE = 12;
    const MAX_SIZE = 24;

    public static function init()
    {
        add_action('init', [__CLASS__, 'serve_font'], 1);
    }

    /** The style to pass, or null (off, or nothing found) */
    public static function current()
    {
        $mode = EventVOX_Settings::get('style_mode');
        if ($mode === 'off') {
            return null;
        }
        $style = $mode === 'custom' ? [] : self::from_theme();
        // Own values win
        foreach (['style_accent' => 'a', 'style_text' => 't', 'style_background' => 'b'] as $key => $short) {
            $color = self::hex(EventVOX_Settings::get($key));
            if ($color !== '') {
                $style[$short] = $color;
            }
        }
        $font = self::font_name(EventVOX_Settings::get('style_font'));
        if ($font !== '') {
            $style['f'] = $font;
            $url = esc_url_raw((string) EventVOX_Settings::get('style_font_url'), ['https', 'http']);
            if ($url !== '') {
                $style['u'] = $url;
            } else {
                unset($style['u']);
            }
        }
        $radius = (string) EventVOX_Settings::get('style_radius');
        if ($radius !== '' && array_key_exists($radius, self::RADII)) {
            $style['r'] = self::RADII[$radius];
        }
        $size = (int) EventVOX_Settings::get('style_size');
        if ($size >= self::MIN_SIZE && $size <= self::MAX_SIZE) {
            $style['z'] = $size;
        }
        return $style ?: null;
    }

    /**
     * The buttons of the lists (CSS custom properties on their box): the accent of the site's style as background, a
     * readable text colour on it (white, or dark on a light accent) and the corner radius; '' without a style, then
     * eventvox.css gives a dark button with white text. So the theme's link colour never makes the text unreadable.
     */
    public static function button_vars()
    {
        $style = self::current() ?: [];
        $vars = '';
        $accent = self::hex($style['a'] ?? '');
        if ($accent !== '') {
            $vars .= '--evx-btn:' . $accent . ';--evx-btn-text:' . (self::luminance($accent) > 0.5 ? '#111111' : '#ffffff') . ';';
        }
        if (isset($style['r'])) {
            $vars .= '--evx-btn-radius:' . (int) $style['r'] . 'px;';
        }
        return $vars;
    }

    /** Relative luminance of a #rrggbb colour (0 black, 1 white) */
    public static function luminance($hex)
    {
        $out = 0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
            $c = hexdec(substr($hex, 1 + 2 * $i, 2)) / 255;
            $out += $weight * ($c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4));
        }
        return $out;
    }

    /** ?stijl= for a frame: the JSON of the style, or '' */
    public static function param()
    {
        $style = self::current();
        return $style ? wp_json_encode($style, JSON_UNESCAPED_SLASHES) : '';
    }

    /** What the theme gives (block themes, WordPress 5.9+): [a, t, b, f, u, r], only what is found */
    public static function from_theme()
    {
        if (!function_exists('wp_get_global_settings') || !function_exists('wp_get_global_styles')) {
            return [];
        }
        $settings = wp_get_global_settings();
        $styles = wp_get_global_styles();
        $style = [];
        $button = self::hex(self::resolve($styles['elements']['button']['color']['background'] ?? '', $settings));
        $link = self::hex(self::resolve($styles['elements']['link']['color']['text'] ?? '', $settings));
        $accent = $button !== '' ? $button : ($link !== '' ? $link : self::hex(self::palette($settings, ['primary', 'accent', 'accent-1'])));
        if ($accent !== '') {
            $style['a'] = $accent;
        }
        $text = self::hex(self::resolve($styles['color']['text'] ?? '', $settings));
        if ($text !== '') {
            $style['t'] = $text;
        }
        $background = self::hex(self::resolve($styles['color']['background'] ?? '', $settings));
        if ($background !== '') {
            $style['b'] = $background;
        }
        // The body's font: a family of the theme, its first name and its first file (inside the theme)
        $family = (string) ($styles['typography']['fontFamily'] ?? '');
        if (preg_match('/^var\(--wp--preset--font-family--([a-z0-9-]+)\)$/', $family, $m)) {
            foreach (($settings['typography']['fontFamilies']['theme'] ?? []) as $font) {
                if (($font['slug'] ?? '') !== $m[1]) {
                    continue;
                }
                $name = self::font_name(trim(explode(',', (string) ($font['fontFamily'] ?? ''))[0], " \"'"));
                if ($name !== '') {
                    $style['f'] = $name;
                    $src = $font['fontFace'][0]['src'] ?? '';
                    $src = is_array($src) ? (string) reset($src) : (string) $src;
                    if (strpos($src, 'file:./') === 0) {
                        $path = substr($src, 7);
                        if (self::theme_font_file($path)) {
                            $style['u'] = add_query_arg('eventvox_font', rawurlencode($path), home_url('/'));
                        }
                    }
                }
            }
        }
        // The body text's size: a preset (var(--wp--preset--font-size--medium)) or a value; fluid (it grows with the
        // screen, e.g. 18px on a phone to 22px on a wide screen) the middle of its smallest and largest
        $size = self::px(self::resolve_size($styles['typography']['fontSize'] ?? '', $settings));
        if ($size !== null) {
            $style['z'] = $size;
        }
        $radius = (string) ($styles['elements']['button']['border']['radius'] ?? '');
        if (preg_match('/^(\d+(?:\.\d+)?)(px|rem|em)$/', $radius, $m)) {
            $style['r'] = (int) min(32, round((float) $m[1] * ($m[2] === 'px' ? 1 : 16)));
        }
        return $style;
    }

    /** A preset (var(--wp--preset--color--slug)) as its value from the palette, else the value itself */
    private static function resolve($value, array $settings)
    {
        $value = (string) $value;
        if (preg_match('/^var\(--wp--preset--color--([a-z0-9-]+)\)$/', $value, $m)) {
            return self::palette($settings, [$m[1]]);
        }
        return $value;
    }

    /** A font size preset (var(--wp--preset--font-size--slug)) as its size from the theme; fluid: clamp(min, , max) */
    private static function resolve_size($value, array $settings)
    {
        $value = is_string($value) ? trim($value) : '';
        if (!preg_match('/^var\(--wp--preset--font-size--([a-z0-9-]+)\)$/', $value, $m)) {
            return $value;
        }
        foreach (['theme', 'custom', 'default'] as $origin) {
            foreach (($settings['typography']['fontSizes'][$origin] ?? []) as $entry) {
                if (($entry['slug'] ?? '') === $m[1]) {
                    $fluid = $entry['fluid'] ?? null;
                    return is_array($fluid) && !empty($fluid['min']) && !empty($fluid['max'])
                        ? 'clamp(' . $fluid['min'] . ', 0, ' . $fluid['max'] . ')' : (string) ($entry['size'] ?? '');
                }
            }
        }
        return '';
    }

    /**
     * A CSS size (18px, 1.125rem; clamp(1rem, …, 1.375rem): the middle of its smallest and largest) as whole px within
     * the bounds, or null
     */
    public static function px($value)
    {
        $value = trim((string) $value);
        if (preg_match('/^clamp\((.*)\)$/i', $value, $m)) {
            $parts = array_map('trim', explode(',', $m[1]));
            $low = self::plain_px((string) reset($parts));
            $high = self::plain_px((string) end($parts));
            $px = $low !== null && $high !== null ? ($low + $high) / 2 : ($high ?? $low);
        } else {
            $px = self::plain_px($value);
        }
        if ($px === null) {
            return null;
        }
        $px = (int) round($px);
        return $px >= self::MIN_SIZE && $px <= self::MAX_SIZE ? $px : null;
    }

    /** 18px, 1.125rem or 1.125em as px (rem and em at 16), else null */
    private static function plain_px($value)
    {
        if (!preg_match('/^(\d+(?:\.\d+)?)(px|rem|em)$/i', trim($value), $m)) {
            return null;
        }
        return (float) $m[1] * (strtolower($m[2]) === 'px' ? 1 : 16);
    }

    /** The first colour of the palette with one of these slugs, or '' */
    private static function palette(array $settings, array $slugs)
    {
        foreach (['theme', 'custom', 'default'] as $origin) {
            foreach (($settings['color']['palette'][$origin] ?? []) as $entry) {
                if (in_array($entry['slug'] ?? '', $slugs, true)) {
                    return (string) ($entry['color'] ?? '');
                }
            }
        }
        return '';
    }

    /** #rrggbb (lower case) from #rgb or #rrggbb, else '' */
    public static function hex($value)
    {
        $value = strtolower(trim((string) $value));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m)) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : '';
    }

    /** A font name EventVOX accepts (letters, digits, spaces, - _ '), else '' */
    public static function font_name($value)
    {
        $value = trim((string) $value);
        return preg_match("/^[A-Za-z0-9 _'-]{1,60}$/", $value) ? $value : '';
    }

    /** The real path of a font file inside the active theme (or its parent), or null */
    private static function theme_font_file($path)
    {
        $path = (string) $path;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!isset(self::FONT_TYPES[$ext]) || strpos($path, '..') !== false || strpos($path, "\0") !== false) {
            return null;
        }
        foreach (array_unique([get_stylesheet_directory(), get_template_directory()]) as $dir) {
            $root = realpath($dir);
            $file = realpath($dir . '/' . ltrim($path, '/'));
            if ($root && $file && strpos($file, $root . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
                return $file;
            }
        }
        return null;
    }

    /** ?eventvox_font=<path>: a font file of the theme, for EventVOX's pages (another site) */
    public static function serve_font()
    {
        if (!isset($_GET['eventvox_font'])) {
            return;
        }
        $file = self::theme_font_file(sanitize_text_field(wp_unslash($_GET['eventvox_font'])));
        if (!$file) {
            status_header(404);
            exit;
        }
        header('Content-Type: ' . self::FONT_TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))]);
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: public, max-age=604800');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}
