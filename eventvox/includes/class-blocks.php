<?php
/**
 * Blocks for the block editor (search for "EventVOX"), drawn on the server like the shortcodes, so there is no build
 * step: assets/blocks.js only gives the editor a preview and the settings in the side panel. The iframes show a
 * placeholder in the editor; the lists their real content.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Blocks
{
    /** name => [title, description, icon, attributes, render] */
    private static function blocks()
    {
        $height = function ($default) {
            return ['height' => ['type' => 'number', 'default' => $default, 'label' => __('Starthoogte (px)', 'eventvox')],
                // The style of this site (Instellingen > EventVOX > Uiterlijk) on the page in the frame, on by default
                'site_style' => ['type' => 'boolean', 'default' => true, 'label' => __('Stijl van de site toepassen', 'eventvox')]];
        };
        $limit = ['limit' => ['type' => 'number', 'default' => 5, 'label' => __('Aantal', 'eventvox')]];
        $button = ['button' => ['type' => 'string', 'default' => '', 'label' => __('Tekst van de knop (leeg: standaard)', 'eventvox')]];
        // A link straight to EventVOX (no page of this site set) gets the style of this site, on by default
        $link_style = ['site_style' => ['type' => 'boolean', 'default' => true, 'label' => __('Stijl van de site meegeven (link naar EventVOX)', 'eventvox')]];
        $bron = ['bron' => ['type' => 'string', 'default' => '', 'label' => __('Bron (code uit EventVOX > Delen; leeg: geen)', 'eventvox')]];
        // Nothing to show: an own text, or nothing at all (no box with a message the theme has to recognise)
        $empty = [
            'empty' => ['type' => 'string', 'default' => '', 'label' => __('Tekst als er niets is (leeg: standaard)', 'eventvox')],
            'hide_empty' => ['type' => 'boolean', 'default' => false, 'label' => __('Niets tonen als het leeg is', 'eventvox')],
        ];
        return [
            'webshop' => [__('EventVOX webshop', 'eventvox'), __('De webshop in een iframe die meegroeit met de inhoud.', 'eventvox'), 'cart',
                $height(900) + ['event' => ['type' => 'string', 'default' => '', 'label' => __('Evenement', 'eventvox'), 'events' => true], 'event_name' => ['type' => 'string', 'default' => '', 'label' => __('Of op naam: het eerstvolgende evenement waarvan de naam begint met', 'eventvox')], 'bron' => ['type' => 'string', 'default' => '', 'label' => __('Bron (code uit EventVOX > Delen; leeg: geen)', 'eventvox')]],
                function ($a) { return EventVOX_Embeds::render('webshop', $a); }],
            'vrijwilligers' => [__('EventVOX vrijwilligers', 'eventvox'), __('De aanmeldpagina voor vrijwilligers in een iframe.', 'eventvox'), 'groups',
                $height(700), function ($a) { return EventVOX_Embeds::render('vrijwilligers', $a); }],
            'pickup' => [__('EventVOX Pick-Up formulier', 'eventvox'), __('Het Pick-Up aanmeldformulier in een iframe.', 'eventvox'), 'car',
                $height(800), function ($a) { return EventVOX_Embeds::render('pickup', $a); }],
            'aanbod' => [__('EventVOX aanbod', 'eventvox'), __('Wat er nog te koop is: tickets met prijs en beschikbaarheid, en de producten.', 'eventvox'), 'tickets-alt',
                [
                    'event' => ['type' => 'string', 'default' => '', 'label' => __('Evenement', 'eventvox'), 'events' => true],
                    'event_name' => ['type' => 'string', 'default' => '', 'label' => __('Of op naam: het eerstvolgende evenement waarvan de naam begint met', 'eventvox')],
                    'products' => ['type' => 'boolean', 'default' => true, 'label' => __('Producten tonen', 'eventvox')],
                ] + $limit + $button + $bron + $link_style + $empty,
                function ($a) { return EventVOX_Lists::offer(['products' => !empty($a['products']) ? 'ja' : 'nee'] + $a); }],
            'events' => [__('EventVOX komende events', 'eventvox'), __('De komende events uit de webshop.', 'eventvox'), 'calendar-alt',
                [
                    'event' => ['type' => 'string', 'default' => '', 'label' => __('Alleen dit evenement', 'eventvox'), 'events' => true],
                    'event_name' => ['type' => 'string', 'default' => '', 'label' => __('Of op naam: alleen de evenementen waarvan de naam begint met', 'eventvox')],
                    'exclude' => ['type' => 'string', 'default' => '', 'label' => __('Niet tonen: evenementen waarvan de naam begint met (of hun ID), met komma\'s', 'eventvox')],
                    'view' => ['type' => 'string', 'default' => 'lijst', 'label' => __('Weergave', 'eventvox'), 'options' => EventVOX_Lists::event_view_choices()],
                    'buy_text' => ['type' => 'string', 'default' => '', 'label' => __('Tekst van de knop op een kaart (leeg: Kopen)', 'eventvox')],
                    'soldout_text' => ['type' => 'string', 'default' => '', 'label' => __('Tekst van die knop als het uitverkocht is (leeg: Bekijken)', 'eventvox')],
                    'columns' => ['type' => 'string', 'default' => '', 'label' => __('Kaarten naast elkaar', 'eventvox'), 'options' => EventVOX_Lists::column_choices()],
                    'all' => ['type' => 'boolean', 'default' => false, 'label' => __('Ook events zonder tickets (als agenda)', 'eventvox')],
                    'no_tickets_text' => ['type' => 'string', 'default' => '', 'label' => __('Tekst bij een event zonder tickets (bijv. Vrij toegankelijk)', 'eventvox')],
                    'hide_soldout' => ['type' => 'boolean', 'default' => false, 'label' => __('Uitverkochte events niet tonen', 'eventvox')],
                    'label_left' => ['type' => 'boolean', 'default' => true, 'label' => __('Label Nog 12 tickets', 'eventvox')],
                    'label_last' => ['type' => 'boolean', 'default' => true, 'label' => __('Label Laatste kans', 'eventvox')],
                    'label_day' => ['type' => 'boolean', 'default' => true, 'label' => __('Label Nu bezig / Vandaag / Morgen', 'eventvox')],
                    'date_tile' => ['type' => 'boolean', 'default' => true, 'label' => __('Datumvlak bij een event zonder afbeelding', 'eventvox')],
                    'seo' => ['type' => 'boolean', 'default' => true, 'label' => __('Gegevens voor zoekmachines (Google)', 'eventvox')],
                    'button_align' => ['type' => 'string', 'default' => 'links', 'label' => __('Plaats van de knop naar de webshop', 'eventvox'), 'options' => EventVOX_Lists::button_align_choices()],
                    'filter' => ['type' => 'boolean', 'default' => false, 'label' => __('Zoeken en filteren (plaats, maand) boven de lijst', 'eventvox')],
                    'event_page' => ['type' => 'boolean', 'default' => true, 'label' => __('Naar de pagina van het event op deze site (als die er is)', 'eventvox')],
                    'past' => ['type' => 'boolean', 'default' => false, 'label' => __('Voorbije events (terugblik), de laatste eerst', 'eventvox')],
                    'year' => ['type' => 'string', 'default' => '', 'label' => __('Bij voorbije events: alleen dit jaar (bijv. 2026; leeg: alle)', 'eventvox')],
                    'place' => ['type' => 'string', 'default' => '', 'label' => __('Alleen op deze plaats (deel van de naam, per komma; leeg: overal)', 'eventvox')],
                    'search' => ['type' => 'string', 'default' => '', 'label' => __('Alleen events met deze woorden in de naam of plaats', 'eventvox')],
                ] + $limit + $button + $bron + $link_style + $empty, function ($a) { return EventVOX_Lists::events($a); }],
            'pickup-rondes' => [__('EventVOX Pick-Up rondes', 'eventvox'), __('De Pick-Up rondes met plaats, met een aanmeldknop.', 'eventvox'), 'clock',
                $limit + $button + $link_style + $empty, function ($a) { return EventVOX_Lists::pickups($a); }],
            'vrijwilliger-worden' => [__('EventVOX vrijwilliger worden', 'eventvox'), __('Een oproep om vrijwilliger te worden.', 'eventvox'), 'heart',
                ['intro' => ['type' => 'boolean', 'default' => true, 'label' => __('Tekst tonen (uit: alleen de knop)', 'eventvox')],
                    'text' => ['type' => 'string', 'default' => '', 'label' => __('Tekst (leeg: de tekst uit EventVOX)', 'eventvox'), 'multiline' => true]] + $button + $link_style,
                function ($a) { return EventVOX_Lists::volunteer($a); }],
            'sponsoren' => [__('EventVOX sponsoren', 'eventvox'), __('De logo\'s van je sponsoren van dit jaar, per pakket, met een link naar hun site.', 'eventvox'), 'awards',
                [
                    'packages' => ['type' => 'string', 'default' => '', 'label' => __('Alleen deze pakketten (bijv. goud, platinum; leeg: alle)', 'eventvox')],
                    'group' => ['type' => 'boolean', 'default' => true, 'label' => __('Per pakket, met een kopje', 'eventvox')],
                    'names' => ['type' => 'boolean', 'default' => false, 'label' => __('Naam onder het logo', 'eventvox')],
                    'year' => ['type' => 'number', 'default' => 0, 'label' => __('Jaar (0: dit jaar)', 'eventvox')],
                    'limit' => ['type' => 'number', 'default' => 0, 'label' => __('Hoogstens zoveel sponsoren (0: alle)', 'eventvox')],
                    'logos_only' => ['type' => 'boolean', 'default' => false, 'label' => __('Alleen sponsoren met een logo', 'eventvox')],
                ] + $empty,
                function ($a) { return EventVOX_Lists::sponsors($a); }],
            'aftellen' => [__('EventVOX aftellen', 'eventvox'), __('Aftellen tot een event of tot de start van de kaartverkoop.', 'eventvox'), 'clock',
                [
                    'until' => ['type' => 'string', 'default' => 'start', 'label' => __('Aftellen tot', 'eventvox'), 'options' => EventVOX_Countdown::target_choices()],
                    'event' => ['type' => 'string', 'default' => '', 'label' => __('Evenement (leeg: het eerstvolgende)', 'eventvox'), 'events' => true],
                    'event_name' => ['type' => 'string', 'default' => '', 'label' => __('Of op naam: het eerstvolgende evenement waarvan de naam begint met', 'eventvox')],
                    'done_text' => ['type' => 'string', 'default' => '', 'label' => __('Tekst als het zover is (leeg: Nu bezig of De kaartverkoop is begonnen!)', 'eventvox')],
                    'seconds' => ['type' => 'boolean', 'default' => true, 'label' => __('Seconden tonen', 'eventvox')],
                ] + $button + $bron + $link_style + $empty,
                function ($a) { return EventVOX_Countdown::render($a); }],
            'event' => [__('EventVOX event', 'eventvox'), __('Op de pagina per event: het event uit het adres; zonder event de komende events.', 'eventvox'), 'calendar',
                [], function ($a) { return EventVOX_Event_Page::shortcode([]); }],
            'knop' => [__('EventVOX knop', 'eventvox'), __('Een knop naar de webshop of naar één evenement, in de knopstijl van je thema.', 'eventvox'), 'button',
                [
                    'text' => ['type' => 'string', 'default' => '', 'label' => __('Tekst (leeg: Kaarten kopen)', 'eventvox')],
                    'event' => ['type' => 'string', 'default' => '', 'label' => __('Evenement', 'eventvox'), 'events' => true],
                    'event_name' => ['type' => 'string', 'default' => '', 'label' => __('Of op naam: het eerstvolgende evenement waarvan de naam begint met', 'eventvox')],
                ] + $bron + $link_style,
                function ($a) { return EventVOX_Lists::knop($a); }],
        ];
    }

    public static function init()
    {
        add_action('init', [__CLASS__, 'register']);
        add_action('enqueue_block_assets', [__CLASS__, 'editor_scripts']);
    }

    /** The scripts that make the content of the blocks live (the countdown runs, the calendar pages, the filter
     * filters), also in the preview in the editor: enqueue_block_assets reaches the editor's frame too. The site
     * itself loads each only on a page that has the block (the render functions enqueue it). */
    public static function editor_scripts()
    {
        if (!is_admin()) {
            return;
        }
        foreach (self::LIVE_SCRIPTS as $handle => $file) {
            wp_enqueue_script($handle, EVENTVOX_URL . 'assets/' . $file, [], EVENTVOX_VERSION, true);
        }
    }

    /** handle => file of the scripts for the content of the blocks */
    const LIVE_SCRIPTS = ['eventvox-countdown' => 'countdown.js', 'eventvox-filter' => 'filter.js', 'eventvox-calendar' => 'calendar.js'];

    public static function register()
    {
        if (!function_exists('register_block_type')) {
            return;
        }
        wp_register_script('eventvox-blocks', EVENTVOX_URL . 'assets/blocks.js',
            ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n'], EVENTVOX_VERSION, true);
        wp_register_style('eventvox', EVENTVOX_URL . 'assets/eventvox.css', [], EVENTVOX_VERSION);

        $client = [];
        // The events to choose from: only for the editor (asked from EventVOX, cached a few minutes)
        $choices = null;
        foreach (self::blocks() as $name => [$title, $description, $icon, $attributes, $render]) {
            foreach ($attributes as $key => $attribute) {
                if (!empty($attribute['events'])) {
                    if ($choices === null) {
                        $choices = is_admin() ? EventVOX_Lists::event_choices() : [];
                    }
                    $attributes[$key]['options'] = $choices;
                    unset($attributes[$key]['events']);
                }
            }
            $schema = [];
            foreach ($attributes as $key => $attribute) {
                $schema[$key] = ['type' => $attribute['type'], 'default' => $attribute['default']];
            }
            register_block_type('eventvox/' . $name, [
                'api_version' => 2,
                'title' => $title,
                'description' => $description,
                'category' => 'widgets',
                'icon' => $icon,
                'keywords' => ['eventvox'],
                'attributes' => $schema,
                'supports' => ['html' => false],
                'editor_script' => 'eventvox-blocks',
                'editor_style' => 'eventvox',
                'render_callback' => $render,
            ]);
            $client[] = ['name' => 'eventvox/' . $name, 'title' => $title, 'description' => $description, 'icon' => $icon,
                'attributes' => $attributes, 'frame' => in_array($name, ['webshop', 'vrijwilligers', 'pickup'], true)];
        }
        wp_add_inline_script('eventvox-blocks', 'window.eventvoxBlocks = ' . wp_json_encode([
            'blocks' => $client,
            'configured' => EventVOX_Settings::tenant() !== '',
            'settingsUrl' => admin_url('options-general.php?page=eventvox'),
            'frameNote' => __('Op de pagina staat hier de EventVOX-pagina zelf; die groeit mee met de inhoud.', 'eventvox'),
            'setupNote' => __('Vul eerst het organisatie-ID in bij Instellingen > EventVOX.', 'eventvox'),
            'settingsTitle' => __('Instellingen', 'eventvox'),
            /* translators: an event chosen earlier that is no longer on sale */
            'pastEvent' => __('Eerder gekozen evenement (nu niet te koop)', 'eventvox'),
        ]) . ';', 'before');
    }
}
