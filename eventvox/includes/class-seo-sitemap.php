<?php
/**
 * The pages of the events in the sitemap of Yoast SEO or Rank Math. Those turn off the sitemap of WordPress
 * (wp-sitemap.xml, includes/class-sitemap.php), so the events would be missing: this site serves them in its own small
 * sitemap (/eventvox-sitemap.xml, without pretty permalinks /?eventvox_sitemap=1) and adds that to their index.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_SEO_Sitemap
{
    const QUERY_VAR = 'eventvox_sitemap';
    const FILE = 'eventvox-sitemap.xml';

    public static function init()
    {
        add_action('init', [__CLASS__, 'serve'], 30);
        add_filter('wpseo_sitemap_index', [__CLASS__, 'index_entry']);
        add_filter('rank_math/sitemap/index', [__CLASS__, 'index_entry']);
    }

    public static function url()
    {
        return get_option('permalink_structure') ? home_url('/' . self::FILE) : add_query_arg(self::QUERY_VAR, '1', home_url('/'));
    }

    /** One <sitemap> more in the index of Yoast or Rank Math (both give the entries as XML text) */
    public static function index_entry($xml)
    {
        if (!EventVOX_Event_Page::page_id()) {
            return $xml;
        }
        return $xml . '<sitemap><loc>' . esc_url(self::url()) . '</loc><lastmod>' . esc_html(gmdate('c')) . '</lastmod></sitemap>' . "\n";
    }

    /** The request is for our sitemap: the list of the pages of the events, then stop */
    public static function serve()
    {
        if (!self::asked() || !EventVOX_Event_Page::page_id()) {
            return;
        }
        $urls = '';
        foreach (EventVOX_Event_Page::events() as $event) {
            $url = EventVOX_Event_Page::url($event);
            if ($url) {
                $urls .= "\t<url><loc>" . esc_url($url) . "</loc></url>\n";
            }
        }
        status_header(200);
        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Robots-Tag: noindex, follow', true);
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n" . $urls . '</urlset>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
        exit;
    }

    private static function asked()
    {
        if (isset($_GET[self::QUERY_VAR])) {
            return true;
        }
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
        $home = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
        return $path === rtrim($home, '/') . '/' . self::FILE;
    }
}
