<?php
/**
 * Shortcode maker on Settings > EventVOX: choose what to make (Komende events, Aanbod, Aftellen, the button, Sponsoren,
 * Pick-Up rondes, Vrijwilliger worden, or a page of EventVOX in a frame), tick its options, see the shortcode and a
 * preview of what it shows, and copy it. The preview is rendered by the plugin itself (admin-ajax, administrators only).
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Builder
{
    const ACTION = 'eventvox_preview';

    /**
     * Per shortcode the attributes the maker may send, with their default (an attribute at its default is left out of
     * the shortcode). Only these reach the preview; their values are sanitised as text.
     */
    const SHORTCODES = [
        'eventvox_events' => [
            'weergave' => 'lijst', 'aantal' => '', 'kolommen' => '', 'event' => '', 'niet' => '', 'alle' => '', 'uitverkocht' => 'ja', 'filter' => '',
            'zonder_tickets_tekst' => '', 'kooptekst' => '', 'uitverkocht_tekst' => '', 'knop' => '', 'knop_uitlijning' => 'links',
            'label_tickets' => 'ja', 'label_laatste_kans' => 'ja', 'label_dag' => 'ja', 'datumvlak' => 'ja', 'eventpagina' => 'ja', 'zoekmachines' => 'ja', 'leeg' => '',
            'voorbij' => '', 'jaar' => '', 'plaats' => '', 'zoek' => '',
        ],
        'eventvox_aanbod' => ['event' => '', 'event_naam' => '', 'aantal' => '', 'producten' => 'ja', 'knop' => '', 'leeg' => ''],
        'eventvox_aftellen' => ['tot' => 'start', 'event' => '', 'event_naam' => '', 'seconden' => 'ja', 'knop' => '', 'klaar' => '', 'leeg' => ''],
        'eventvox_knop' => ['tekst' => '', 'event' => '', 'event_naam' => ''],
        'eventvox_sponsoren' => ['pakketten' => '', 'groeperen' => 'ja', 'namen' => 'nee', 'alleen_logos' => 'nee', 'aantal' => '', 'jaar' => '', 'leeg' => ''],
        'eventvox_pickup_rondes' => ['aantal' => '', 'knop' => '', 'leeg' => ''],
        'eventvox_vrijwilliger_worden' => ['intro' => 'ja', 'tekst' => '', 'knop' => ''],
        'eventvox_webshop' => ['event' => '', 'event_naam' => '', 'bron' => '', 'hoogte' => ''],
        'eventvox_vrijwilligers' => ['hoogte' => ''],
        'eventvox_pickup' => ['hoogte' => ''],
    ];

    public static function init()
    {
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('wp_ajax_' . self::ACTION, [__CLASS__, 'preview']);
    }

    /** The script and the list style, only on the settings page of the plugin */
    public static function assets($hook)
    {
        if ($hook !== 'settings_page_eventvox') {
            return;
        }
        wp_enqueue_style('eventvox', EVENTVOX_URL . 'assets/eventvox.css', [], EVENTVOX_VERSION);
        wp_enqueue_script('eventvox-builder', EVENTVOX_URL . 'assets/builder.js', [], EVENTVOX_VERSION, true);
        // So the preview is live too: the countdown runs, the calendar pages, the filter filters
        foreach (EventVOX_Blocks::LIVE_SCRIPTS as $handle => $file) {
            wp_enqueue_script($handle, EVENTVOX_URL . 'assets/' . $file, [], EVENTVOX_VERSION, true);
        }
        wp_localize_script('eventvox-builder', 'eventvoxBuilder', [
            'ajax' => admin_url('admin-ajax.php'),
            'action' => self::ACTION,
            'nonce' => wp_create_nonce(self::ACTION),
            'shortcodes' => self::SHORTCODES,
            'copied' => __('Gekopieerd', 'eventvox'),
            'copy' => __('Kopiëren', 'eventvox'),
            'failed' => __('Het voorbeeld kon niet worden geladen.', 'eventvox'),
        ]);
    }

    /** The shortcode for these attributes: only those not at their default, values without quotes or brackets */
    public static function shortcode($code, array $atts)
    {
        if (!isset(self::SHORTCODES[$code])) {
            $code = 'eventvox_events';
        }
        $out = '[' . $code;
        foreach (self::SHORTCODES[$code] as $key => $default) {
            $value = trim(str_replace(['"', '[', ']'], '', sanitize_text_field((string) ($atts[$key] ?? $default))));
            if ($value !== '' && $value !== $default) {
                $out .= ' ' . $key . '="' . $value . '"';
            }
        }
        return $out . ']';
    }

    /** admin-ajax: the HTML of the shortcode (escaped where it is drawn), for an administrator with a valid nonce */
    public static function preview()
    {
        if (!current_user_can('manage_options') || !check_ajax_referer(self::ACTION, 'nonce', false)) {
            wp_send_json_error(null, 403);
        }
        $code = isset($_POST['code']) ? sanitize_key(wp_unslash($_POST['code'])) : '';
        $code = isset(self::SHORTCODES[$code]) ? $code : 'eventvox_events';
        $atts = isset($_POST['atts']) && is_array($_POST['atts']) ? wp_unslash($_POST['atts']) : [];
        $shortcode = self::shortcode($code, array_intersect_key($atts, self::SHORTCODES[$code]));
        wp_send_json_success(['shortcode' => $shortcode, 'html' => do_shortcode($shortcode)]);
    }

    /**
     * The fields per shortcode: [label, rows]; a row is [label, controls, description?]; a control is
     * ['select', att, choices] | ['text', att, placeholder] | ['number', att, placeholder] | ['check', att, label, on, off]
     * (a checkbox gives on when ticked and off when not, and starts ticked when its default is on)
     */
    private static function forms()
    {
        $events = EventVOX_Settings::tenant() !== '' ? EventVOX_Lists::event_choices() : [];
        $choose = $events ? [[__('Alleen dit evenement', 'eventvox'), [['select', 'event', $events]]]] : [];
        $named = [__('Of op naam', 'eventvox'), [['text', 'event_naam', __('Nieuwjaarsconcert', 'eventvox')]],
            __('Het eerstvolgende evenement waarvan de naam zo begint: dan hoef je elk jaar niets te veranderen.', 'eventvox')];
        $empty = [__('Tekst als er niets is', 'eventvox'), [['text', 'leeg', __('Kaartverkoop start 1 juli', 'eventvox')]]];
        $height = [__('Starthoogte (px)', 'eventvox'), [['number', 'hoogte', '']], __('De pagina groeit daarna vanzelf mee met de inhoud.', 'eventvox')];
        return [
            'eventvox_events' => [__('Komende events', 'eventvox'), array_merge([
                [__('Weergave', 'eventvox'), [['select', 'weergave', EventVOX_Lists::event_view_choices()]]],
                [__('Aantal events', 'eventvox'), [['number', 'aantal', '5']], __('Leeg: 5 (bij de zijbalk 3, met zoeken en filteren 20). De kalender toont alle komende events.', 'eventvox')],
                [__('Kaarten naast elkaar', 'eventvox'), [['select', 'kolommen', EventVOX_Lists::column_choices()]]],
            ], $choose, [
                [__('Niet tonen', 'eventvox'), [['text', 'niet', __('Besloten, Bestuursvergadering', 'eventvox')]], __('Het begin van de naam, per komma.', 'eventvox')],
                [__('Welke events', 'eventvox'), [
                    ['check', 'alle', __('Ook events zonder tickets (als agenda)', 'eventvox'), 'ja', ''],
                    ['check', 'uitverkocht', __('Uitverkochte events tonen', 'eventvox'), '', 'nee'],
                ]],
                [__('Alleen deze events', 'eventvox'), [['text', 'plaats', __('Plaats, bijv. Dorpshuis', 'eventvox')], ['text', 'zoek', __('Woorden, bijv. concert', 'eventvox')]],
                    __('Een vaste keuze voor deze lijst: de plaats bevat dit (meer plaatsen per komma), de naam of plaats bevat alle woorden.', 'eventvox')],
                [__('Zoeken', 'eventvox'), [['check', 'filter', __('Zoeken en filteren (plaats, maand) boven de lijst', 'eventvox'), 'ja', '']]],
                [__('Terugblik', 'eventvox'), [['check', 'voorbij', __('Voorbije events in plaats van komende, de laatste eerst', 'eventvox'), 'ja', ''], ['text', 'jaar', __('Jaar, bijv. 2026', 'eventvox')]],
                    __('Leeg jaar: alle jaren. Niet bij de kalender.', 'eventvox')],
                [__('Tekst bij een event zonder tickets', 'eventvox'), [['text', 'zonder_tickets_tekst', __('Vrij toegankelijk', 'eventvox')]]],
                [__('Labels', 'eventvox'), [
                    ['check', 'label_tickets', __('Nog 12 tickets', 'eventvox'), '', 'nee'],
                    ['check', 'label_laatste_kans', __('Laatste kans', 'eventvox'), '', 'nee'],
                    ['check', 'label_dag', __('Nu bezig / Vandaag / Morgen', 'eventvox'), '', 'nee'],
                    ['check', 'datumvlak', __('Datumvlak bij een event zonder afbeelding', 'eventvox'), '', 'nee'],
                ]],
                [__('Knoppen op de kaarten', 'eventvox'), [['text', 'kooptekst', __('Kopen', 'eventvox')], ['text', 'uitverkocht_tekst', __('Bekijken', 'eventvox')]],
                    __('De tekst op de knop, en die bij een uitverkocht event.', 'eventvox')],
                [__('Knop onder de lijst', 'eventvox'), [['text', 'knop', __('Naar de webshop', 'eventvox')], ['select', 'knop_uitlijning', EventVOX_Lists::button_align_choices()]]],
                $empty,
                [__('Links', 'eventvox'), [
                    ['check', 'eventpagina', __('Naar de pagina van het event op deze site (Pagina per event)', 'eventvox'), '', 'nee'],
                    ['check', 'zoekmachines', __('Gegevens voor zoekmachines meegeven', 'eventvox'), '', 'nee'],
                ]],
            ])],
            'eventvox_aanbod' => [__('Aanbod (tickets en producten)', 'eventvox'), array_merge($choose, [
                $named,
                [__('Aantal events', 'eventvox'), [['number', 'aantal', '5']]],
                [__('Producten', 'eventvox'), [['check', 'producten', __('Producten tonen', 'eventvox'), '', 'nee']]],
                [__('Tekst van de knop', 'eventvox'), [['text', 'knop', __('Kopen', 'eventvox')]]],
                $empty,
            ])],
            'eventvox_aftellen' => [__('Aftellen', 'eventvox'), array_merge([
                [__('Aftellen tot', 'eventvox'), [['select', 'tot', EventVOX_Countdown::target_choices()]]],
            ], $choose, [
                $named,
                [__('Seconden', 'eventvox'), [['check', 'seconden', __('Seconden tonen', 'eventvox'), '', 'nee']]],
                [__('Tekst van de knop', 'eventvox'), [['text', 'knop', __('Kaarten kopen', 'eventvox')]]],
                [__('Tekst als het zover is', 'eventvox'), [['text', 'klaar', __('Nu bezig', 'eventvox')]]],
                $empty,
            ])],
            'eventvox_knop' => [__('Knop naar de webshop', 'eventvox'), array_merge([
                [__('Tekst', 'eventvox'), [['text', 'tekst', __('Kaarten kopen', 'eventvox')]]],
            ], $choose, [$named])],
            'eventvox_sponsoren' => [__('Sponsoren', 'eventvox'), [
                [__('Alleen deze pakketten', 'eventvox'), [['text', 'pakketten', __('goud, platinum', 'eventvox')]], __('Leeg: alle pakketten.', 'eventvox')],
                [__('Weergave', 'eventvox'), [
                    ['check', 'groeperen', __('Per pakket, met een kopje', 'eventvox'), '', 'nee'],
                    ['check', 'namen', __('Naam onder het logo', 'eventvox'), 'ja', ''],
                    ['check', 'alleen_logos', __('Alleen sponsoren met een logo', 'eventvox'), 'ja', ''],
                ]],
                [__('Hoogstens', 'eventvox'), [['number', 'aantal', '']], __('Leeg: alle sponsoren.', 'eventvox')],
                [__('Jaar', 'eventvox'), [['number', 'jaar', wp_date('Y')]], __('Leeg: dit jaar.', 'eventvox')],
                $empty,
            ]],
            'eventvox_pickup_rondes' => [__('Pick-Up rondes', 'eventvox'), [
                [__('Aantal rondes', 'eventvox'), [['number', 'aantal', '5']]],
                [__('Tekst van de knop', 'eventvox'), [['text', 'knop', __('Aanmelden', 'eventvox')]]],
                $empty,
            ]],
            'eventvox_vrijwilliger_worden' => [__('Vrijwilliger worden', 'eventvox'), [
                [__('Tekst', 'eventvox'), [['check', 'intro', __('Een tekst tonen (uit: alleen de knop)', 'eventvox'), '', 'nee'],
                    ['text', 'tekst', __('Eigen tekst (leeg: die uit EventVOX)', 'eventvox')]]],
                [__('Tekst van de knop', 'eventvox'), [['text', 'knop', __('Word vrijwilliger', 'eventvox')]]],
            ]],
            'eventvox_webshop' => [__('De webshop (in de pagina)', 'eventvox'), array_merge($choose, [
                $named,
                [__('Bron', 'eventvox'), [['text', 'bron', __('facebook', 'eventvox')]], __('De code van een bron uit EventVOX > Delen, om te zien hoeveel bestellingen via deze pagina komen.', 'eventvox')],
                $height,
            ])],
            'eventvox_vrijwilligers' => [__('De aanmeldpagina voor vrijwilligers (in de pagina)', 'eventvox'), [$height]],
            'eventvox_pickup' => [__('Het Pick-Up formulier (in de pagina)', 'eventvox'), [$height]],
        ];
    }

    /** One control of a row (escaped HTML) */
    private static function control($code, array $control)
    {
        $kind = $control[0];
        $att = $control[1];
        $default = self::SHORTCODES[$code][$att];
        $id = 'evx-b-' . substr($code, 9) . '-' . $att;
        if ($kind === 'select') {
            $out = '<select id="' . esc_attr($id) . '" data-att="' . esc_attr($att) . '">';
            foreach ($control[2] as $choice) {
                $out .= '<option value="' . esc_attr($choice['value']) . '"' . selected($choice['value'], $default, false) . '>' . esc_html($choice['label']) . '</option>';
            }
            return $out . '</select> ';
        }
        if ($kind === 'check') {
            [, , $label, $on, $off] = $control;
            return '<label><input type="checkbox" data-att="' . esc_attr($att) . '" data-on="' . esc_attr($on) . '" data-off="' . esc_attr($off) . '"'
                . checked($default === $on || ($on === '' && $default !== $off), true, false) . '> ' . esc_html($label) . '</label><br>';
        }
        $type = $kind === 'number' ? 'number" min="1" class="small-text' : 'text" class="regular-text';
        return '<input type="' . $type . '" id="' . esc_attr($id) . '" data-att="' . esc_attr($att) . '" placeholder="' . esc_attr($control[2]) . '"> ';
    }

    /** The maker on the settings page */
    public static function section()
    {
        $forms = self::forms();
        ?>
        <h2 id="eventvox-builder"><?php esc_html_e('Shortcode maken', 'eventvox'); ?></h2>
        <p><?php esc_html_e('Kies wat je wilt tonen en de opties. Hieronder zie je meteen hoe het eruitziet, en de shortcode om op je pagina te zetten (in een blok Shortcode).', 'eventvox'); ?></p>
        <div class="evx-builder">
            <table class="form-table" role="presentation">
                <tr><th scope="row"><label for="evx-b-choice"><?php esc_html_e('Wat wil je maken?', 'eventvox'); ?></label></th>
                    <td><select id="evx-b-choice">
                        <?php foreach ($forms as $code => $form) : ?>
                            <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($form[0]); ?></option>
                        <?php endforeach; ?>
                    </select></td></tr>
                <?php foreach ($forms as $code => $form) : ?>
                    <tbody data-for="<?php echo esc_attr($code); ?>"<?php echo $code === 'eventvox_events' ? '' : ' hidden'; ?>>
                        <?php foreach ($form[1] as $row) :
                            $first = $row[1][0];
                            $for = $first[0] !== 'check' ? 'evx-b-' . substr($code, 9) . '-' . $first[1] : ''; ?>
                            <tr><th scope="row"><?php echo $for !== '' ? '<label for="' . esc_attr($for) . '">' . esc_html($row[0]) . '</label>' : esc_html($row[0]); ?></th>
                                <td><?php
                                    foreach ($row[1] as $control) {
                                        echo self::control($code, $control); // Escaped in control()
                                    }
                                    if (!empty($row[2])) {
                                        echo '<p class="description">' . esc_html($row[2]) . '</p>';
                                    } ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>
            <p><label for="evx-b-code"><strong><?php esc_html_e('Shortcode', 'eventvox'); ?></strong></label></p>
            <p><textarea class="large-text code" id="evx-b-code" rows="2" readonly>[eventvox_events]</textarea></p>
            <p><button type="button" class="button button-primary" id="evx-b-copy"><?php esc_html_e('Kopiëren', 'eventvox'); ?></button></p>
            <p><strong><?php esc_html_e('Voorbeeld', 'eventvox'); ?></strong></p>
            <div id="evx-b-preview" class="evx-builder-preview" style="max-width: 60rem; padding: 1em; background: #fff; border: 1px solid #c3c4c7;" aria-live="polite"></div>
        </div>
        <?php
    }
}
