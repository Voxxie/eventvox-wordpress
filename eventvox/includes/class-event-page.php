<?php
/**
 * A page of this site for each event (Instellingen > EventVOX > Pagina per event): under the chosen page every event
 * of the shop and the agenda has its own address, /agenda/nieuwjaarsconcert/, with the image, the date, the place, the
 * description, the tickets with a button to buy, and the event for search engines. Komende events and Aanbod link
 * there (eventpagina="nee": straight to the shop, as before). Off until a page is chosen.
 *
 * The page itself is an ordinary page of the site, in the theme's layout: without an event in the address it shows its
 * own content; with one, [eventvox_event] (or the block EventVOX event) shows the event, and a page without it shows
 * only the event. [eventvox_event] on the page without an event: the coming events as cards (weergave, aantal, alle).
 * The title of the page and the browser, the canonical link and the preview when shared (og:) are the event's; an
 * address of an event that is not (or no longer) there gives a 404. The events are in the sitemap of WordPress.
 *
 * The address of an event is its name (sanitize_title), with the date when two have the same name; an event ID works too.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Event_Page
{
    const QUERY_VAR = 'eventvox_event';
    // What the rewrite rule was made for, to make it again when the page or its address changes
    const REWRITE_OPTION = 'eventvox_rewrite';

    public static function init()
    {
        add_filter('query_vars', function ($vars) {
            $vars[] = self::QUERY_VAR;
            return $vars;
        });
        add_action('init', [__CLASS__, 'rewrite'], 20);
        add_action('template_redirect', [__CLASS__, 'not_found']);
        add_action('wp', [__CLASS__, 'head']);
        add_filter('the_content', [__CLASS__, 'content'], 20);
        add_filter('the_title', [__CLASS__, 'title'], 10, 2);
        add_shortcode('eventvox_event', function ($atts) {
            $atts = shortcode_atts(['weergave' => 'kaarten', 'aantal' => 20, 'alle' => 'ja', 'kolommen' => ''], $atts, 'eventvox_event');
            return self::shortcode(['view' => $atts['weergave'], 'limit' => $atts['aantal'], 'all' => $atts['alle'], 'columns' => $atts['kolommen']]);
        });
        add_action('init', function () {
            if (function_exists('wp_register_sitemap_provider') && class_exists('WP_Sitemaps_Provider') && self::page_id()) {
                require_once EVENTVOX_DIR . 'includes/class-sitemap.php';
                wp_register_sitemap_provider('eventvox', new EventVOX_Sitemap());
            }
        });
    }

    /** The page chosen for the events (published), else 0: then nothing of this is on */
    public static function page_id()
    {
        $id = (int) EventVOX_Settings::get('event_page');
        return $id > 0 && get_post_status($id) === 'publish' && get_post_type($id) === 'page' ? $id : 0;
    }

    /** /agenda/(name)/ to the page with the event in it; made again (flushed) only when the page or its address changed */
    public static function rewrite()
    {
        $id = self::page_id();
        $path = $id ? get_page_uri($id) : '';
        if ($id && $path !== '') {
            add_rewrite_rule('^' . preg_quote($path, '#') . '/([^/]+)/?$', 'index.php?page_id=' . $id . '&' . self::QUERY_VAR . '=$matches[1]', 'top');
        }
        $made = $id . '|' . $path . '|' . get_option('permalink_structure');
        if (get_option(self::REWRITE_OPTION) !== $made) {
            flush_rewrite_rules(false);
            update_option(self::REWRITE_OPTION, $made, true);
        }
    }

    /** The events that can have a page: those of the shop and the agenda (all=1), soonest first; [] on an error */
    public static function events()
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return [];
        }
        $answer = EventVOX_API::get('/public/shop/' . $tenant . '/events?limit=50&all=1');
        return is_wp_error($answer) ? [] : array_values(array_filter($answer['data'] ?? [], function ($e) {
            return EventVOX_Settings::is_uuid((string) ($e['event_uuid'] ?? ''));
        }));
    }

    /**
     * Per event its part of the address: the name, and with the date (and if need be the start of the ID) when an
     * earlier event in the list has the same
     * @return array uuid => slug
     */
    public static function slugs()
    {
        static $memo = null;
        if ($memo !== null) {
            return $memo;
        }
        $memo = [];
        $used = [];
        foreach (self::events() as $event) {
            $uuid = strtolower($event['event_uuid']);
            $slug = sanitize_title((string) ($event['name'] ?? '')) ?: 'event';
            if (isset($used[$slug])) {
                $day = substr((string) ($event['startdatetime'] ?? ''), 0, 10);
                $slug .= preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) ? '-' . $day : '';
                if (isset($used[$slug])) {
                    $slug .= '-' . substr($uuid, 0, 8);
                }
            }
            $used[$slug] = true;
            $memo[$uuid] = $slug;
        }
        return $memo;
    }

    /** The address of the page of this event, or null (no page chosen, or not an event of the list) */
    public static function url($event)
    {
        $id = self::page_id();
        $uuid = strtolower((string) (is_array($event) ? ($event['event_uuid'] ?? '') : $event));
        $slug = self::slugs()[$uuid] ?? '';
        if (!$id || $slug === '') {
            return null;
        }
        $page = get_permalink($id);
        if (!$page) {
            return null;
        }
        return get_option('permalink_structure') && get_page_uri($id) !== ''
            ? user_trailingslashit(trailingslashit($page) . $slug, 'single')
            : add_query_arg(self::QUERY_VAR, $slug, $page);
    }

    /** The event of this request (the page for the events with a name in the address), or null */
    public static function current()
    {
        static $memo = false;
        // Only once the request is known
        if (!did_action('wp')) {
            return null;
        }
        if ($memo !== false) {
            return $memo;
        }
        $memo = null;
        $id = self::page_id();
        $slug = sanitize_title((string) get_query_var(self::QUERY_VAR));
        if (!$id || $slug === '' || (int) get_queried_object_id() !== $id) {
            return null;
        }
        $uuid = array_search($slug, self::slugs(), true);
        if ($uuid === false && EventVOX_Settings::is_uuid($slug)) {
            $uuid = strtolower($slug);
        }
        foreach (self::events() as $event) {
            if (strtolower($event['event_uuid']) === $uuid) {
                $memo = $event;
                break;
            }
        }
        return $memo;
    }

    /** Whether this request asks for an event on the page for the events */
    private static function asked()
    {
        $id = self::page_id();
        return $id && (string) get_query_var(self::QUERY_VAR) !== '' && (int) get_queried_object_id() === $id;
    }

    /** An event that is not (or no longer) there: the 404 of the theme */
    public static function not_found()
    {
        global $wp_query;
        if (self::asked() && !self::current()) {
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
        }
    }

    /** The description as plain text, short, for search engines and a shared link */
    private static function summary(array $event)
    {
        $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) ($event['description'] ?? ''))));
        if ($text === '') {
            $text = trim(implode(' · ', array_filter([
                !empty($event['startdatetime']) ? EventVOX_Lists::when($event['startdatetime'], $event['enddatetime'] ?? null) : '',
                (string) ($event['location'] ?? ''),
            ])));
        }
        return mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157)) . '…' : $text;
    }

    /** On the page of an event: its title, canonical link and description, also for Yoast SEO and Rank Math */
    public static function head()
    {
        $event = self::current();
        if (!$event) {
            return;
        }
        $name = (string) ($event['name'] ?? '');
        $url = self::url($event);
        $summary = self::summary($event);
        $full = $name . ' – ' . get_bloginfo('name');
        add_filter('document_title_parts', function ($parts) use ($name) {
            $parts['title'] = $name;
            return $parts;
        }, 99);
        $give = function ($value) {
            return function () use ($value) {
                return $value;
            };
        };
        foreach (['wpseo_title', 'rank_math/frontend/title'] as $hook) {
            add_filter($hook, $give($full), 99);
        }
        foreach (['wpseo_opengraph_title', 'wpseo_twitter_title'] as $hook) {
            add_filter($hook, $give($name), 99);
        }
        foreach (['wpseo_canonical', 'wpseo_opengraph_url', 'rank_math/frontend/canonical'] as $hook) {
            add_filter($hook, $give($url), 99);
        }
        foreach (['wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description', 'rank_math/frontend/description'] as $hook) {
            add_filter($hook, $give($summary), 99);
        }
        // The page's own canonical link would send search engines to the page without the event
        remove_action('wp_head', 'rel_canonical');
        $image = !empty($event['image_url']) && wp_parse_url($event['image_url'], PHP_URL_SCHEME) === 'https' ? (string) $event['image_url'] : '';
        $seo_plugin = defined('WPSEO_VERSION') || class_exists('RankMath');
        add_action('wp_head', function () use ($name, $url, $summary, $image, $seo_plugin) {
            if (!$seo_plugin) {
                echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
                if ($summary !== '') {
                    echo '<meta name="description" content="' . esc_attr($summary) . '">' . "\n";
                }
                echo '<meta property="og:type" content="website">' . "\n"
                    . '<meta property="og:title" content="' . esc_attr($name) . '">' . "\n"
                    . '<meta property="og:url" content="' . esc_url($url) . '">' . "\n"
                    . ($summary !== '' ? '<meta property="og:description" content="' . esc_attr($summary) . '">' . "\n" : '')
                    . ($image !== '' ? '<meta property="og:image" content="' . esc_url($image) . '">' . "\n" : '');
            }
        }, 5);
    }

    /** The title of the page (in the theme, not in menus): the name of the event */
    public static function title($title, $id = 0)
    {
        if (is_admin() || (int) $id !== self::page_id() || !($event = self::current())) {
            return $title;
        }
        return esc_html((string) ($event['name'] ?? ''));
    }

    /** A page for the events without [eventvox_event] or the block on it: with an event in the address only the event */
    public static function content($content)
    {
        if (!in_the_loop() || !is_main_query() || (int) get_the_ID() !== self::page_id() || !($event = self::current())) {
            return $content;
        }
        $post = get_post();
        if ($post && (has_shortcode($post->post_content, 'eventvox_event') || (function_exists('has_block') && has_block('eventvox/event', $post)))) {
            return $content;
        }
        return self::render($event);
    }

    /** [eventvox_event] and the block: the event of the address, else the coming events as cards */
    public static function shortcode(array $args = [])
    {
        if ($event = self::current()) {
            return self::render($event);
        }
        return EventVOX_Lists::events([
            'view' => $args['view'] ?? 'kaarten',
            'limit' => $args['limit'] ?? 20,
            'all' => $args['all'] ?? 'ja',
            'columns' => $args['columns'] ?? '',
        ]);
    }

    /** The event: image, when, where, the labels, the description, the tickets with a button, and the way back */
    public static function render(array $event)
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        $uuid = strtolower((string) $event['event_uuid']);
        $state = EventVOX_Lists::offer_state($tenant);
        $prices = EventVOX_Lists::prices($state);
        $start = $event['startdatetime'] ?? null;
        $image = !empty($event['image_url']) && wp_parse_url($event['image_url'], PHP_URL_SCHEME) === 'https' ? (string) $event['image_url'] : '';
        $html = trim((string) ($event['description_html'] ?? ''));
        $body = $html !== '' ? wp_kses_post($html) : '';
        if (trim(wp_strip_all_tags($body)) === '') {
            $text = trim((string) ($event['description'] ?? ''));
            $body = $text !== '' ? '<p>' . nl2br(esc_html($text)) . '</p>' : '';
        }
        $sale = EventVOX_Lists::on_sale($event);
        // The tickets of this event (not the general products), with the button to buy
        $tickets = $sale ? EventVOX_Lists::offer(['event' => $uuid, 'hide_empty' => true, 'heading' => __('Tickets', 'eventvox'), 'event_products_only' => true]) : '';
        if ($sale && trim(wp_strip_all_tags($tickets)) === '') {
            $tickets = EventVOX_Lists::button(EventVOX_Lists::shop_link(EventVOX_Settings::page_link('shop_page'), $tenant, $uuid, []), __('Kaarten kopen', 'eventvox'));
        }
        $page = get_permalink(self::page_id());
        return EventVOX_Lists::structured_data([$event], $state, $tenant, EventVOX_Settings::page_link('shop_page'))
            . EventVOX_Lists::wrap('event',
                ($image !== '' ? '<img class="eventvox-event-image" src="' . esc_url($image) . '" alt="">' : '')
                . '<p class="eventvox-event-facts">'
                . ($start ? '<span class="eventvox-event-when">' . esc_html(EventVOX_Lists::when($start, $event['enddatetime'] ?? null)) . '</span>' : '')
                . (!empty($event['location']) ? '<span class="eventvox-event-where">' . esc_html((string) $event['location']) . '</span>' : '')
                . EventVOX_Lists::day_badge($start, $event['enddatetime'] ?? null)
                . ($sale ? ($prices[$uuid] ?? '') : '')
                . '</p>'
                . ($body !== '' ? '<div class="eventvox-event-text">' . $body . '</div>' : '')
                . $tickets
                . ($page ? '<p class="eventvox-event-back"><a href="' . esc_url($page) . '">' . esc_html__('← Alle events', 'eventvox') . '</a></p>' : ''));
    }
}
