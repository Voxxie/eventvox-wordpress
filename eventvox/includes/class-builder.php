<?php
/**
 * Shortcode maker on Settings > EventVOX: tick the options of [eventvox_events], see the shortcode and a preview of
 * what it shows, and copy it. The preview is rendered by the plugin itself (admin-ajax, only for administrators).
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Builder
{
    const ACTION = 'eventvox_preview';

    /**
     * The attributes the maker may send, with their default (an attribute at its default is left out of the shortcode).
     * Only these reach the preview; their values are sanitised as text.
     */
    const ATTRIBUTES = [
        'weergave' => 'lijst', 'aantal' => '', 'kolommen' => '', 'event' => '', 'niet' => '', 'alle' => '', 'uitverkocht' => 'ja',
        'zonder_tickets_tekst' => '', 'kooptekst' => '', 'uitverkocht_tekst' => '', 'knop' => '', 'knop_uitlijning' => 'links',
        'label_tickets' => 'ja', 'label_laatste_kans' => 'ja', 'label_dag' => 'ja', 'datumvlak' => 'ja', 'zoekmachines' => 'ja', 'leeg' => '',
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
        wp_localize_script('eventvox-builder', 'eventvoxBuilder', [
            'ajax' => admin_url('admin-ajax.php'),
            'action' => self::ACTION,
            'nonce' => wp_create_nonce(self::ACTION),
            'defaults' => self::ATTRIBUTES,
            'copied' => __('Gekopieerd', 'eventvox'),
            'copy' => __('Kopiëren', 'eventvox'),
            'failed' => __('Het voorbeeld kon niet worden geladen.', 'eventvox'),
        ]);
    }

    /** The shortcode for these attributes: only those not at their default, values without quotes or brackets */
    public static function shortcode(array $atts)
    {
        $out = '[eventvox_events';
        foreach (self::ATTRIBUTES as $key => $default) {
            $value = trim(str_replace(['"', '[', ']'], '', sanitize_text_field((string) ($atts[$key] ?? $default))));
            if ($value !== '' && $value !== $default) {
                $out .= ' ' . $key . '="' . $value . '"';
            }
        }
        return $out . ']';
    }

    /** admin-ajax: the HTML of the shortcode (escaped by EventVOX_Lists), for an administrator with a valid nonce */
    public static function preview()
    {
        if (!current_user_can('manage_options') || !check_ajax_referer(self::ACTION, 'nonce', false)) {
            wp_send_json_error(null, 403);
        }
        $atts = isset($_POST['atts']) && is_array($_POST['atts']) ? wp_unslash($_POST['atts']) : [];
        $code = self::shortcode(array_intersect_key($atts, self::ATTRIBUTES));
        wp_send_json_success(['shortcode' => $code, 'html' => do_shortcode($code)]);
    }

    /** The maker on the settings page */
    public static function section()
    {
        $views = EventVOX_Lists::event_view_choices();
        $columns = EventVOX_Lists::column_choices();
        $aligns = EventVOX_Lists::button_align_choices();
        $events = EventVOX_Settings::tenant() !== '' ? EventVOX_Lists::event_choices() : [];
        $select = function ($key, array $choices) {
            echo '<select id="evx-b-' . esc_attr($key) . '" data-att="' . esc_attr($key) . '">';
            foreach ($choices as $choice) {
                echo '<option value="' . esc_attr($choice['value']) . '"' . selected($choice['value'], self::ATTRIBUTES[$key], false) . '>' . esc_html($choice['label']) . '</option>';
            }
            echo '</select>';
        };
        $text = function ($key, $placeholder = '') {
            echo '<input type="text" class="regular-text" id="evx-b-' . esc_attr($key) . '" data-att="' . esc_attr($key) . '" placeholder="' . esc_attr($placeholder) . '">';
        };
        // A checkbox: ticked gives $on, not ticked $off ('' = leave out)
        $check = function ($key, $label, $on, $off, $checked) {
            echo '<label><input type="checkbox" data-att="' . esc_attr($key) . '" data-on="' . esc_attr($on) . '" data-off="' . esc_attr($off) . '"' . checked($checked, true, false) . '> '
                . esc_html($label) . '</label><br>';
        };
        ?>
        <h2 id="eventvox-builder"><?php esc_html_e('Shortcode maken: komende events', 'eventvox'); ?></h2>
        <p><?php esc_html_e('Kies wat je wilt tonen. Hieronder zie je meteen hoe het eruitziet en de shortcode om op je pagina te zetten.', 'eventvox'); ?></p>
        <div class="evx-builder">
            <table class="form-table" role="presentation">
                <tr><th scope="row"><label for="evx-b-weergave"><?php esc_html_e('Weergave', 'eventvox'); ?></label></th><td><?php $select('weergave', $views); ?></td></tr>
                <tr><th scope="row"><label for="evx-b-aantal"><?php esc_html_e('Aantal events', 'eventvox'); ?></label></th>
                    <td><input type="number" min="1" max="50" class="small-text" id="evx-b-aantal" data-att="aantal" placeholder="5">
                        <p class="description"><?php esc_html_e('Leeg: 5 (bij de zijbalk 3).', 'eventvox'); ?></p></td></tr>
                <tr><th scope="row"><label for="evx-b-kolommen"><?php esc_html_e('Kaarten naast elkaar', 'eventvox'); ?></label></th><td><?php $select('kolommen', $columns); ?></td></tr>
                <?php if ($events) : ?>
                    <tr><th scope="row"><label for="evx-b-event"><?php esc_html_e('Alleen dit evenement', 'eventvox'); ?></label></th><td><?php $select('event', $events); ?></td></tr>
                <?php endif; ?>
                <tr><th scope="row"><label for="evx-b-niet"><?php esc_html_e('Niet tonen', 'eventvox'); ?></label></th>
                    <td><?php $text('niet', __('Besloten, Bestuursvergadering', 'eventvox')); ?>
                        <p class="description"><?php esc_html_e('Het begin van de naam, per komma.', 'eventvox'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Welke events', 'eventvox'); ?></th>
                    <td><?php
                        $check('alle', __('Ook events zonder tickets (als agenda)', 'eventvox'), 'ja', '', false);
                        $check('uitverkocht', __('Uitverkochte events tonen', 'eventvox'), '', 'nee', true); ?></td></tr>
                <tr><th scope="row"><label for="evx-b-zonder_tickets_tekst"><?php esc_html_e('Tekst bij een event zonder tickets', 'eventvox'); ?></label></th>
                    <td><?php $text('zonder_tickets_tekst', __('Vrij toegankelijk', 'eventvox')); ?></td></tr>
                <tr><th scope="row"><?php esc_html_e('Labels', 'eventvox'); ?></th>
                    <td><?php
                        $check('label_tickets', __('Nog 12 tickets', 'eventvox'), '', 'nee', true);
                        $check('label_laatste_kans', __('Laatste kans', 'eventvox'), '', 'nee', true);
                        $check('label_dag', __('Nu bezig / Vandaag / Morgen', 'eventvox'), '', 'nee', true);
                        $check('datumvlak', __('Datumvlak bij een event zonder afbeelding', 'eventvox'), '', 'nee', true); ?></td></tr>
                <tr><th scope="row"><label for="evx-b-kooptekst"><?php esc_html_e('Knoppen op de kaarten', 'eventvox'); ?></label></th>
                    <td><?php $text('kooptekst', __('Kopen', 'eventvox')); ?> <?php $text('uitverkocht_tekst', __('Bekijken', 'eventvox')); ?>
                        <p class="description"><?php esc_html_e('De tekst op de knop, en die bij een uitverkocht event.', 'eventvox'); ?></p></td></tr>
                <tr><th scope="row"><label for="evx-b-knop"><?php esc_html_e('Knop onder de lijst', 'eventvox'); ?></label></th>
                    <td><?php $text('knop', __('Naar de webshop', 'eventvox')); ?> <?php $select('knop_uitlijning', $aligns); ?></td></tr>
                <tr><th scope="row"><label for="evx-b-leeg"><?php esc_html_e('Tekst als er niets is', 'eventvox'); ?></label></th>
                    <td><?php $text('leeg', __('Kaartverkoop start 1 juli', 'eventvox')); ?></td></tr>
                <tr><th scope="row"><?php esc_html_e('Google', 'eventvox'); ?></th>
                    <td><?php $check('zoekmachines', __('Gegevens voor zoekmachines meegeven', 'eventvox'), '', 'nee', true); ?></td></tr>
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
