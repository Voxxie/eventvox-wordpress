<?php
/**
 * Instellingen > EventVOX: the organisation ID (tenant UUID, from EventVOX: Webshop > Delen), the addresses of EventVOX
 * (only to change for a test environment) and the pages of this site that hold the webshop, the volunteer page and the
 * Pick-Up form (the widgets link there; without one they link to EventVOX itself). Kept in one option, eventvox_settings.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Settings
{
    const OPTION = 'eventvox_settings';
    const DEFAULTS = [
        'tenant_uuid' => '',
        'app_url' => 'https://eventvox.nl',
        'api_url' => 'https://api.eventvox.nl',
        'shop_page' => 0,
        'volunteer_page' => 0,
        'pickup_page' => 0,
        // A page of this site for each event (EventVOX_Event_Page); 0: none, the lists link to the shop
        'event_page' => 0,
        // Uiterlijk (EventVOX_Style): theme (from the theme, own values win), custom (own values only) or off
        'style_mode' => 'theme',
        'style_accent' => '',
        'style_text' => '',
        'style_background' => '',
        'style_font' => '',
        'style_font_url' => '',
        'style_radius' => '',
        // The text size in px (12-24); '' from the theme
        'style_size' => '',
        // Short notes on the site for a logged-in site manager (an event not found, an ID that is no ID, ...); visitors
        // never see them
        'admin_notices' => true,
    ];
    // Former default addresses: saved by versions before 0.2 (they stored the default), cleared so the default above applies
    const OLD_DEFAULTS = [
        'app_url' => ['https://frontend.ingestel.nl'],
        'api_url' => ['https://backend.ingestel.nl'],
    ];
    // Which address migration has run (option eventvox_settings_version): 2 the former defaults, 3 www. dropped
    const SETTINGS_VERSION = 3;

    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'register']);
        add_action('admin_notices', [__CLASS__, 'notice']);
        add_action('init', [__CLASS__, 'migrate']);
    }

    /** The settings as saved (an address left empty: the default) */
    public static function saved()
    {
        $saved = get_option(self::OPTION, []);
        return array_merge(self::DEFAULTS, ['app_url' => '', 'api_url' => ''], is_array($saved) ? $saved : []);
    }

    /** All settings, with the defaults for what is not set */
    public static function all()
    {
        $all = self::saved();
        foreach (['app_url', 'api_url'] as $key) {
            if ((string) $all[$key] === '') {
                $all[$key] = self::DEFAULTS[$key];
            }
        }
        return $all;
    }

    /**
     * Once after an update: an address that is a former default (EventVOX moved to eventvox.nl) is cleared, so the
     * current default applies. An address someone entered on purpose (a test environment) stays, without www. (see
     * without_www).
     */
    public static function migrate()
    {
        if ((int) get_option('eventvox_settings_version', 0) >= self::SETTINGS_VERSION) {
            return;
        }
        $saved = get_option(self::OPTION, null);
        if (is_array($saved)) {
            $changed = false;
            foreach (self::OLD_DEFAULTS as $key => $olds) {
                $value = untrailingslashit(strtolower(trim((string) ($saved[$key] ?? ''))));
                if ($value !== '' && (in_array($value, $olds, true) || $value === self::DEFAULTS[$key])) {
                    $saved[$key] = '';
                    $changed = true;
                }
            }
            $app = (string) ($saved['app_url'] ?? '');
            if ($app !== '' && self::without_www($app) !== $app) {
                $saved['app_url'] = self::without_www($app);
                $changed = true;
            }
            if ($changed) {
                update_option(self::OPTION, $saved);
                EventVOX_API::flush();
            }
        }
        update_option('eventvox_settings_version', self::SETTINGS_VERSION);
    }

    public static function get($key)
    {
        return self::all()[$key] ?? null;
    }

    public static function is_uuid($value)
    {
        return is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value);
    }

    /**
     * A source code (herkomst, EventVOX > event > Delen > Bron) as EventVOX stores it: lower case a-z, 0-9 and single
     * hyphens, at most 40; '' when nothing is left
     */
    public static function bron($value)
    {
        if (!is_string($value) && !is_int($value)) {
            return '';
        }
        $code = strtolower(remove_accents(str_replace('ß', 'ss', trim((string) $value))));
        $code = trim((string) preg_replace('/[^a-z0-9]+/', '-', $code), '-');
        return rtrim(substr($code, 0, 40), '-');
    }

    /**
     * The source for links to the shop: ?bron= in the address of this page (a poster's QR code pointing to this site)
     * wins over the one set in the shortcode, block or widget
     */
    public static function link_bron($set = '')
    {
        $from_page = isset($_GET['bron']) ? self::bron(sanitize_text_field(wp_unslash($_GET['bron']))) : '';
        return $from_page !== '' ? $from_page : self::bron($set);
    }

    /**
     * The event ID (uuid) in what someone typed: the ID itself, or a pasted shop link with ?event= (or ?evx_event=);
     * '' when there is none (a placeholder such as "..." or the event's name)
     */
    public static function event_id($value)
    {
        $value = trim((string) $value);
        $uuid = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';
        if (preg_match('/(?:^|[?&])(?:evx_)?event=(' . $uuid . ')/i', $value, $m) || preg_match('/^(' . $uuid . ')$/i', $value, $m)) {
            return strtolower($m[1]);
        }
        return '';
    }

    /** Whether to show the plugin's notes on the site: a site manager who has not switched them off */
    public static function admin_notes()
    {
        return current_user_can('manage_options') && !empty(self::get('admin_notices'));
    }

    /** The organisation ID, or '' when it is not (properly) set */
    public static function tenant()
    {
        $tenant = strtolower((string) self::get('tenant_uuid'));
        return self::is_uuid($tenant) ? $tenant : '';
    }

    /** An address of the EventVOX app (shop/, shop/volunteer, shop/buy, pickup-embed/), with the organisation in it */
    public static function app_link($path, array $query = [])
    {
        return add_query_arg(array_map('rawurlencode', $query), untrailingslashit(self::get('app_url')) . '/' . ltrim($path, '/'));
    }

    /** The page of this site with the given shortcode (shop_page, volunteer_page, pickup_page), or null */
    public static function page_link($key)
    {
        $id = (int) self::get($key);
        if ($id <= 0 || get_post_status($id) !== 'publish') {
            return null;
        }
        return get_permalink($id) ?: null;
    }

    public static function menu()
    {
        add_options_page(__('EventVOX', 'eventvox'), __('EventVOX', 'eventvox'), 'manage_options', 'eventvox', [__CLASS__, 'page']);
    }

    public static function register()
    {
        register_setting('eventvox', self::OPTION, ['type' => 'array', 'sanitize_callback' => [__CLASS__, 'sanitize'], 'default' => self::DEFAULTS]);
    }

    public static function sanitize($input)
    {
        $input = is_array($input) ? $input : [];
        $old = self::all();
        $out = self::saved();

        $tenant = strtolower(trim((string) ($input['tenant_uuid'] ?? '')));
        if ($tenant === '' || self::is_uuid($tenant)) {
            $out['tenant_uuid'] = $tenant;
        } else {
            add_settings_error(self::OPTION, 'tenant', __('Het organisatie-ID klopt niet. Kopieer het uit EventVOX: Webshop > Delen.', 'eventvox'));
        }

        foreach (['app_url', 'api_url'] as $key) {
            $url = untrailingslashit(esc_url_raw(trim((string) ($input[$key] ?? '')), ['https', 'http']));
            if ($key === 'app_url') {
                $url = self::without_www($url);
            }
            // The default (or nothing) is not stored, so a new default reaches this site with an update
            if ($url === '' || strtolower($url) === self::DEFAULTS[$key]) {
                $out[$key] = '';
            } elseif (wp_parse_url($url, PHP_URL_SCHEME) === 'https' || self::is_local($url)) {
                $out[$key] = $url;
            } else {
                add_settings_error(self::OPTION, $key, __('Een adres van EventVOX moet met https:// beginnen.', 'eventvox'));
            }
        }

        foreach (['shop_page', 'volunteer_page', 'pickup_page', 'event_page'] as $key) {
            $out[$key] = absint($input[$key] ?? 0);
        }

        // Uiterlijk
        $mode = (string) ($input['style_mode'] ?? 'theme');
        $out['style_mode'] = in_array($mode, EventVOX_Style::MODES, true) ? $mode : 'theme';
        foreach (['style_accent', 'style_text', 'style_background'] as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            $out[$key] = EventVOX_Style::hex($value);
            if ($value !== '' && $out[$key] === '') {
                add_settings_error(self::OPTION, $key, __('Een kleur is een code als #1d4e89.', 'eventvox'));
            }
        }
        $font = trim((string) ($input['style_font'] ?? ''));
        $out['style_font'] = EventVOX_Style::font_name($font);
        if ($font !== '' && $out['style_font'] === '') {
            add_settings_error(self::OPTION, 'style_font', __('Een lettertype heeft alleen letters, cijfers, spaties en - _ \' in de naam.', 'eventvox'));
        }
        $font_url = esc_url_raw(trim((string) ($input['style_font_url'] ?? '')), ['https', 'http']);
        $out['style_font_url'] = $font_url !== '' && (wp_parse_url($font_url, PHP_URL_SCHEME) === 'https' || self::is_local($font_url)) ? $font_url : '';
        $radius = (string) ($input['style_radius'] ?? '');
        $out['style_radius'] = array_key_exists($radius, EventVOX_Style::RADII) ? $radius : '';
        $size = trim((string) ($input['style_size'] ?? ''));
        $out['style_size'] = $size === '' ? '' : (string) max(EventVOX_Style::MIN_SIZE, min(EventVOX_Style::MAX_SIZE, (int) $size));

        $out['admin_notices'] = !empty($input['admin_notices']);

        // Other organisation or address: what is cached belongs to the old one
        if ($out['tenant_uuid'] !== $old['tenant_uuid'] || ($out['api_url'] ?: self::DEFAULTS['api_url']) !== $old['api_url']) {
            EventVOX_API::flush();
        }
        return $out;
    }

    /**
     * The EventVOX app without www.: it sends www. to the bare address, so the frame's messages come from there, and
     * a frame opened on www. would never grow (assets/embed.js checks the origin)
     */
    public static function without_www($url)
    {
        return (string) preg_replace('#^(https?://)www\.#i', '$1', (string) $url);
    }

    /** http:// only for a test installation on this computer */
    private static function is_local($url)
    {
        return in_array(wp_parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true);
    }

    /** Until the organisation ID is set: a note on the dashboard and the plugin list */
    public static function notice()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!current_user_can('manage_options') || self::tenant() !== '' || !$screen || !in_array($screen->id, ['dashboard', 'plugins'], true)) {
            return;
        }
        printf('<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
            esc_html__('EventVOX is bijna klaar: vul het organisatie-ID in.', 'eventvox'),
            esc_url(admin_url('options-general.php?page=eventvox')),
            esc_html__('Naar de instellingen', 'eventvox'));
    }

    public static function page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = self::all();
        $raw = self::saved();
        $name = self::OPTION;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('EventVOX', 'eventvox'); ?></h1>
            <?php settings_errors(self::OPTION); ?>
            <?php self::status(); ?>
            <form method="post" action="options.php">
                <?php settings_fields('eventvox'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="eventvox-tenant"><?php esc_html_e('Organisatie-ID', 'eventvox'); ?></label></th>
                        <td>
                            <input type="text" class="regular-text code" id="eventvox-tenant" name="<?php echo esc_attr($name); ?>[tenant_uuid]" value="<?php echo esc_attr($s['tenant_uuid']); ?>"
                                placeholder="00000000-0000-0000-0000-000000000000" autocomplete="off" spellcheck="false">
                            <p class="description"><?php esc_html_e('In EventVOX bij Webshop > Delen, onder WordPress-plugin.', 'eventvox'); ?></p>
                        </td>
                    </tr>
                    <?php foreach (['shop_page' => [__('Pagina met de webshop', 'eventvox'), '[eventvox_webshop]'],
                        'volunteer_page' => [__('Pagina voor vrijwilligers', 'eventvox'), '[eventvox_vrijwilligers]'],
                        'pickup_page' => [__('Pagina met het Pick-Up formulier', 'eventvox'), '[eventvox_pickup]']] as $key => [$label, $code]) : ?>
                        <tr>
                            <th scope="row"><label for="eventvox-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                            <td>
                                <?php wp_dropdown_pages(['name' => $name . '[' . $key . ']', 'id' => 'eventvox-' . $key, 'selected' => (int) $s[$key],
                                    'show_option_none' => __('— Geen: naar EventVOX zelf —', 'eventvox'), 'option_none_value' => '0']); ?>
                                <p class="description"><?php
                                    /* translators: %s: a shortcode */
                                    printf(esc_html__('De pagina waar %s op staat. De widgets linken hiernaartoe.', 'eventvox'), '<code>' . esc_html($code) . '</code>'); ?></p>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th scope="row"><label for="eventvox-event_page"><?php esc_html_e('Pagina per event', 'eventvox'); ?></label></th>
                        <td>
                            <?php wp_dropdown_pages(['name' => $name . '[event_page]', 'id' => 'eventvox-event_page', 'selected' => (int) $s['event_page'],
                                'show_option_none' => __('— Geen: de lijsten linken naar de webshop —', 'eventvox'), 'option_none_value' => '0']); ?>
                            <p class="description"><?php
                                /* translators: %s: example address */
                                printf(esc_html__('Elk event krijgt een eigen pagina op je site onder deze pagina, zoals %s: met de afbeelding, de datum, de beschrijving en de tickets, en goed vindbaar in Google. Komende events linkt er dan naartoe.', 'eventvox'),
                                    '<code>' . esc_html(($id = (int) $s['event_page']) > 0 && get_permalink($id) ? trailingslashit(get_permalink($id)) . 'nieuwjaarsconcert/' : home_url('/agenda/nieuwjaarsconcert/')) . '</code>'); ?></p>
                            <p class="description"><?php
                                /* translators: %s: a shortcode */
                                printf(esc_html__('Zet %s op die pagina waar het event moet komen (zonder event in het adres staan daar de komende events), of laat hem weg: dan toont de pagina alleen het event.', 'eventvox'), '<code>[eventvox_event]</code>'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Meldingen voor beheerders', 'eventvox'); ?></th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($name); ?>[admin_notices]" value="1" <?php checked(!empty($s['admin_notices'])); ?>>
                                <?php esc_html_e('Korte meldingen op de site tonen als ik ben ingelogd', 'eventvox'); ?></label>
                            <p class="description"><?php esc_html_e('Bijvoorbeeld dat er geen evenement is gevonden met de naam uit event_naam, of dat het organisatie-ID ontbreekt. Bezoekers zien deze meldingen nooit.', 'eventvox'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php self::style_fields($s, $name); ?>
                <details>
                    <summary><?php esc_html_e('Geavanceerd', 'eventvox'); ?></summary>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="eventvox-app"><?php esc_html_e('Adres van EventVOX', 'eventvox'); ?></label></th>
                            <td><input type="url" class="regular-text code" id="eventvox-app" name="<?php echo esc_attr($name); ?>[app_url]" value="<?php echo esc_attr($raw['app_url']); ?>" placeholder="<?php echo esc_attr(self::DEFAULTS['app_url']); ?>"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="eventvox-api"><?php esc_html_e('Adres van de EventVOX API', 'eventvox'); ?></label></th>
                            <td>
                                <input type="url" class="regular-text code" id="eventvox-api" name="<?php echo esc_attr($name); ?>[api_url]" value="<?php echo esc_attr($raw['api_url']); ?>" placeholder="<?php echo esc_attr(self::DEFAULTS['api_url']); ?>">
                                <p class="description"><?php esc_html_e('Alleen aanpassen als EventVOX je dat vraagt. Leeg: het standaardadres.', 'eventvox'); ?></p>
                            </td>
                        </tr>
                    </table>
                </details>
                <?php submit_button(); ?>
            </form>

            <h2><?php esc_html_e('Gebruiken', 'eventvox'); ?></h2>
            <p><?php esc_html_e('Zet een blok (zoek op "EventVOX") of een shortcode op een pagina, of kies een widget bij Weergave > Widgets.', 'eventvox'); ?>
                <a href="#eventvox-builder"><?php esc_html_e('Of maak hieronder een shortcode met de shortcode-maker.', 'eventvox'); ?></a></p>
            <table class="widefat striped" style="max-width: 60rem">
                <thead><tr><th><?php esc_html_e('Shortcode', 'eventvox'); ?></th><th><?php esc_html_e('Wat', 'eventvox'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ([
                        '[eventvox_webshop]' => __('De webshop in een iframe die meegroeit met de inhoud.', 'eventvox'),
                        '[eventvox_vrijwilligers]' => __('De aanmeldpagina voor vrijwilligers (iframe).', 'eventvox'),
                        '[eventvox_pickup]' => __('Het Pick-Up aanmeldformulier (iframe).', 'eventvox'),
                        '[eventvox_events aantal="5"]' => __('Lijst met komende events, met een link naar de webshop.', 'eventvox'),
                        '[eventvox_events weergave="kaarten" niet="Besloten"]' => __('Dezelfde events als kaarten (weergave="lijst", "kaarten", "compact" of "zijbalk"), zonder de events waarvan de naam begint met Besloten (niet="…": namen of evenement-ID\'s, met komma\'s).', 'eventvox'),
                        '[eventvox_pickup_rondes aantal="5"]' => __('De Pick-Up rondes die nog plaats hebben, met een aanmeldknop.', 'eventvox'),
                        '[eventvox_vrijwilliger_worden]' => __('Je tekst voor nieuwe vrijwilligers met een aanmeldknop.', 'eventvox'),
                        '[eventvox_sponsoren]' => __('De logo\'s van je sponsoren van dit jaar, per pakket, met een link naar hun site.', 'eventvox'),
                        '[eventvox_knop tekst="Kaarten kopen"]' => __('Eén knop naar de webshop (met event="…" naar één evenement), in de knopstijl van je thema.', 'eventvox'),
                    ] as $code => $what) : ?>
                        <tr><td><code><?php echo esc_html($code); ?></code></td><td><?php echo esc_html($what); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php EventVOX_Builder::section(); ?>
            <p class="description"><?php
                printf(esc_html__('Versie %s. Nieuwe versies verschijnen bij Plugins zoals bij andere plugins.', 'eventvox'), esc_html(EVENTVOX_VERSION)); ?></p>
        </div>
        <?php
    }

    /** Uiterlijk: where the style comes from, own values, and what the theme gives (EventVOX_Style) */
    private static function style_fields(array $s, $name)
    {
        $theme = EventVOX_Style::from_theme();
        $field = function ($key) use ($name) {
            return esc_attr($name . '[' . $key . ']');
        };
        $found = [];
        foreach (['a' => __('accent', 'eventvox'), 't' => __('tekst', 'eventvox'), 'b' => __('achtergrond', 'eventvox')] as $short => $label) {
            if (!empty($theme[$short])) {
                $found[] = '<span style="display:inline-block;width:.9em;height:.9em;border:1px solid #8c8f94;vertical-align:-.1em;background:' . esc_attr($theme[$short]) . '"></span> '
                    . esc_html($label . ' ' . $theme[$short]);
            }
        }
        if (!empty($theme['f'])) {
            $found[] = esc_html(sprintf(__('lettertype %s', 'eventvox'), $theme['f']));
        }
        if (isset($theme['r'])) {
            $found[] = esc_html(sprintf(__('hoeken %d px', 'eventvox'), $theme['r']));
        }
        if (isset($theme['z'])) {
            /* translators: %d: text size in px */
            $found[] = esc_html(sprintf(__('tekst %d px', 'eventvox'), $theme['z']));
        }
        ?>
        <h2><?php esc_html_e('Uiterlijk', 'eventvox'); ?></h2>
        <p><?php esc_html_e('De webshop, de vrijwilligerspagina en het Pick-Up formulier in de stijl van deze site: de kleuren, het lettertype, de tekstgrootte en de hoeken. In het kader schijnt de achtergrond van je site door. Ook een link of knop die rechtstreeks naar EventVOX gaat (zonder eigen pagina hierboven) krijgt deze stijl mee. Per blok of shortcode kun je de stijl weglaten (stijl="nee").', 'eventvox'); ?></p>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e('Stijl', 'eventvox'); ?></th>
                <td><fieldset>
                    <?php foreach (['theme' => __('Automatisch uit het thema (wat je hieronder invult gaat voor)', 'eventvox'),
                        'custom' => __('Alleen wat ik hieronder invul', 'eventvox'),
                        'off' => __('Uit: de stijl van EventVOX', 'eventvox')] as $mode => $label) : ?>
                        <label style="display:block;margin-bottom:.25rem"><input type="radio" name="<?php echo $field('style_mode'); ?>" value="<?php echo esc_attr($mode); ?>" <?php checked($s['style_mode'], $mode); ?>> <?php echo esc_html($label); ?></label>
                    <?php endforeach; ?>
                    <p class="description"><?php
                        echo $found ? esc_html__('Gevonden in het thema:', 'eventvox') . ' ' . implode(' · ', $found) // each part escaped above
                            : esc_html__('Het thema geeft geen stijl door (een klassiek thema): vul hieronder zelf in wat je wilt.', 'eventvox'); ?></p>
                </fieldset></td>
            </tr>
            <?php foreach (['style_accent' => __('Accentkleur (knoppen, links)', 'eventvox'), 'style_text' => __('Tekstkleur', 'eventvox'),
                'style_background' => __('Achtergrond van de site', 'eventvox')] as $key => $label) : ?>
                <tr>
                    <th scope="row"><label for="eventvox-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                    <td><input type="text" class="code" size="9" maxlength="7" id="eventvox-<?php echo esc_attr($key); ?>" name="<?php echo $field($key); ?>" value="<?php echo esc_attr($s[$key]); ?>" placeholder="#1d4e89">
                        <?php if ($key === 'style_background') : ?><p class="description"><?php esc_html_e('Alleen om te weten of je site donker is: dan houdt de webshop zijn eigen achtergrond, anders is die doorzichtig.', 'eventvox'); ?></p><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <th scope="row"><label for="eventvox-style_font"><?php esc_html_e('Lettertype', 'eventvox'); ?></label></th>
                <td><input type="text" class="regular-text" id="eventvox-style_font" name="<?php echo $field('style_font'); ?>" value="<?php echo esc_attr($s['style_font']); ?>" placeholder="Manrope">
                    <input type="url" class="regular-text code" id="eventvox-style_font_url" name="<?php echo $field('style_font_url'); ?>" value="<?php echo esc_attr($s['style_font_url']); ?>" placeholder="https://…/lettertype.woff2" aria-label="<?php esc_attr_e('Adres van het lettertypebestand', 'eventvox'); ?>">
                    <p class="description"><?php esc_html_e('De naam, en eventueel het adres van het bestand (.woff2). Het lettertype van het thema levert de plugin zelf; een bestand elders laadt alleen als die site dat toestaat.', 'eventvox'); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="eventvox-style_radius"><?php esc_html_e('Hoeken', 'eventvox'); ?></label></th>
                <td><select id="eventvox-style_radius" name="<?php echo $field('style_radius'); ?>">
                    <?php foreach (['' => __('Uit het thema', 'eventvox'), 'square' => __('Recht', 'eventvox'), 'slight' => __('Licht afgerond', 'eventvox'), 'round' => __('Rond', 'eventvox')] as $value => $label) : ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($s['style_radius'], $value); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select></td>
            </tr>
            <tr>
                <th scope="row"><label for="eventvox-style_size"><?php esc_html_e('Tekstgrootte', 'eventvox'); ?></label></th>
                <td><input type="number" class="small-text" min="<?php echo (int) EventVOX_Style::MIN_SIZE; ?>" max="<?php echo (int) EventVOX_Style::MAX_SIZE; ?>" id="eventvox-style_size" name="<?php echo $field('style_size'); ?>" value="<?php echo esc_attr($s['style_size']); ?>" placeholder="<?php echo esc_attr(isset($theme['z']) ? (string) $theme['z'] : '16'); ?>"> px
                    <p class="description"><?php esc_html_e('De grootte van de gewone tekst, bijvoorbeeld 14 (klein), 16 (normaal) of 18 (groot); knoppen, velden en kopjes groeien mee. Leeg: uit het thema (anders die van EventVOX, 14 px).', 'eventvox'); ?></p></td>
            </tr>
        </table>
        <?php
    }

    /** Whether EventVOX answers for this organisation, and which parts are available */
    private static function status()
    {
        $tenant = self::tenant();
        if ($tenant === '') {
            echo '<div class="notice notice-info inline"><p>' . esc_html__('Vul het organisatie-ID in om te beginnen.', 'eventvox') . '</p></div>';
            return;
        }
        $shop = EventVOX_API::get('/public/shop/' . $tenant, 60);
        $pickups = EventVOX_API::get('/public/pickups/' . $tenant, 60);
        $name = !is_wp_error($shop) ? ($shop['name'] ?? '') : (!is_wp_error($pickups) ? ($pickups['tenant_name'] ?? '') : '');
        if ($name === '') {
            $error = is_wp_error($shop) ? $shop : $pickups;
            $text = EventVOX_API::is_not_found($error)
                ? __('EventVOX kent deze organisatie niet, of de webshop en Pick-Up staan uit. Controleer het organisatie-ID.', 'eventvox')
                /* translators: %s: error message */
                : sprintf(__('EventVOX is niet bereikbaar: %s', 'eventvox'), $error->get_error_message());
            echo '<div class="notice notice-warning inline"><p>' . esc_html($text) . '</p></div>';
            return;
        }
        $parts = [
            __('Webshop', 'eventvox') => !is_wp_error($shop),
            __('Vrijwilligers', 'eventvox') => !is_wp_error($shop) && !empty($shop['volunteer_signup']),
            __('Pick-Up', 'eventvox') => !is_wp_error($pickups),
            __('Sponsoren', 'eventvox') => !is_wp_error(EventVOX_API::get('/public/sponsors/' . $tenant, 60)),
        ];
        echo '<div class="notice notice-success inline"><p>';
        /* translators: %s: organisation name */
        printf(esc_html__('Verbonden met %s.', 'eventvox'), '<strong>' . esc_html($name) . '</strong>');
        foreach ($parts as $label => $on) {
            echo ' &nbsp;<span>' . ($on ? '✓ ' : '✗ ') . esc_html($label) . '</span>';
        }
        echo '</p></div>';
    }
}
