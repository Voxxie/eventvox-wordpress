<?php
/**
 * [eventvox_aftellen event="" event_naam="" tot="start" knop="" klaar="" seconden="ja" bron="" stijl="ja" leeg=""]
 *
 * Counts down to an event: "Nog 12 dagen 4 uur ..." in tiles, with the name, the date and a button. tot="start" (the
 * default): to the start of the event (event="...", event_naam="...", else the next one in the shop); when it has
 * begun: Nu bezig (until the end). tot="verkoop": to the start of the ticket sale (the chosen event, else the next one
 * whose sale has not begun); once it has: De kaartverkoop is begonnen, with the button. klaar="..." the text for then.
 * The server draws the moment of the page; assets/countdown.js keeps it running in the browser (also on a cached page).
 * Also as a block (EventVOX aftellen) and a widget.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Countdown
{
    public static function init()
    {
        add_shortcode('eventvox_aftellen', function ($atts) {
            $hide = EventVOX_Lists::hide_empty($atts);
            $atts = shortcode_atts(['event' => '', 'event_naam' => '', 'tot' => 'start', 'knop' => '', 'klaar' => '', 'seconden' => 'ja',
                'bron' => '', 'stijl' => 'ja', 'leeg' => ''], $atts, 'eventvox_aftellen');
            return self::render(['event' => $atts['event'], 'event_name' => $atts['event_naam'], 'until' => $atts['tot'], 'button' => $atts['knop'],
                'done_text' => $atts['klaar'], 'seconds' => EventVOX_Lists::yes($atts['seconden'], true), 'bron' => $atts['bron'],
                'site_style' => EventVOX_Lists::yes($atts['stijl'], true), 'empty' => $atts['leeg'], 'hide_empty' => $hide]);
        });
        add_action('wp_enqueue_scripts', function () {
            wp_register_script('eventvox-countdown', EVENTVOX_URL . 'assets/countdown.js', [], EVENTVOX_VERSION, true);
        });
    }

    /** tot="...": start (the default) or verkoop */
    public static function target($value)
    {
        return strtolower(trim((string) $value)) === 'verkoop' ? 'verkoop' : 'start';
    }

    /** The targets to choose from in a block or widget */
    public static function target_choices()
    {
        return [
            ['value' => 'start', 'label' => __('Tot het event begint', 'eventvox')],
            ['value' => 'verkoop', 'label' => __('Tot de kaartverkoop begint', 'eventvox')],
        ];
    }

    /** A moment from EventVOX (Dutch time) as a timestamp, or null */
    private static function time($value)
    {
        if (!$value) {
            return null;
        }
        try {
            return (new DateTimeImmutable((string) $value, new DateTimeZone(EventVOX_Lists::TIMEZONE)))->getTimestamp();
        } catch (Exception $e) {
            return null;
        }
    }

    public static function render(array $args = [])
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        $until = self::target($args['until'] ?? '');
        $note = EventVOX_Lists::event_note($args['event'] ?? '');
        $chosen = EventVOX_Settings::event_id($args['event'] ?? '');
        $named = $chosen === '' ? trim((string) ($args['event_name'] ?? '')) : '';
        // The events of the shop and the agenda (all=1; an older EventVOX gives only those on sale)
        $answer = EventVOX_API::get('/public/shop/' . $tenant . '/events?limit=50&all=1');
        if (is_wp_error($answer)) {
            return $note . EventVOX_Lists::problem($answer);
        }
        $state = EventVOX_Lists::offer_state($tenant);
        $event = null;
        foreach ($answer['data'] ?? [] as $e) {
            $uuid = strtolower((string) ($e['event_uuid'] ?? ''));
            // event="...", else event_naam="..." (the soonest whose name begins with it), else the next on sale (or whose sale is still to begin)
            if ($chosen !== '' ? $uuid === $chosen
                : ($named !== '' ? mb_stripos(trim((string) ($e['name'] ?? '')), $named) === 0
                : ($until === 'verkoop' ? ($state[$uuid]['status'] ?? '') === 'soon' : EventVOX_Lists::on_sale($e) && isset($state[$uuid])))) {
                $event = $e;
                break;
            }
        }
        if (!$event && $named !== '' && EventVOX_Settings::admin_notes()) {
            /* translators: %s: the start of the name */
            $note .= '<p class="eventvox-notice">' . esc_html(sprintf(__('EventVOX: geen komend evenement waarvan de naam begint met "%s".', 'eventvox'), $named)) . '</p>';
        }
        if (!$event) {
            return $note . EventVOX_Lists::nothing('countdown', $args, $until === 'verkoop'
                ? __('Er is op dit moment geen kaartverkoop die nog moet beginnen.', 'eventvox')
                : __('Er staan op dit moment geen events in de verkoop.', 'eventvox'));
        }
        $uuid = strtolower((string) $event['event_uuid']);
        $s = $state[$uuid] ?? null;
        $start = self::time($event['startdatetime'] ?? null);
        $end = self::time($event['enddatetime'] ?? null);
        // To the sale: when it starts (passed or unknown: it has begun if there is something to buy)
        $at = $until === 'verkoop' ? self::time($s['soon'] ?? null) : $start;
        $now = time();
        if ($until === 'start' && $end && $end <= $now) {
            return $note . EventVOX_Lists::nothing('countdown', $args, __('Dit event is voorbij.', 'eventvox'));
        }
        $done = !$at || $at <= $now;
        $done_text = trim((string) ($args['done_text'] ?? ''))
            ?: ($until === 'verkoop' ? __('De kaartverkoop is begonnen!', 'eventvox') : __('Nu bezig', 'eventvox'));

        $detail = EventVOX_Event_Page::url($event);
        $shop = EventVOX_Lists::shop_link(EventVOX_Settings::page_link('shop_page'), $tenant, $uuid, $args);
        $name_link = $detail ?: (EventVOX_Lists::on_sale($event) ? $shop : '');
        $name = esc_html((string) ($event['name'] ?? ''));
        /* translators: %s: date and time the sale starts */
        $sale_text = $until === 'verkoop' && $at && !$done ? sprintf(__('Kaartverkoop vanaf %s', 'eventvox'), EventVOX_Lists::when($s['soon'])) : '';
        $meta = array_filter([
            !empty($event['startdatetime']) ? EventVOX_Lists::when($event['startdatetime'], $event['enddatetime'] ?? null) : '',
            (string) ($event['location'] ?? ''),
        ]);
        // The button: to buy, when there is (or will be, at the moment of the countdown) something to buy
        $buy = ($s['status'] ?? '') === 'buy' || $until === 'verkoop';
        $label = trim((string) ($args['button'] ?? '')) ?: __('Kaarten kopen', 'eventvox');
        $button = $buy ? EventVOX_Lists::button($shop, $label) : '';
        if ($button !== '' && $until === 'verkoop' && !$done) {
            // Shown by the script once the sale has begun
            $button = str_replace('<p class="eventvox-actions', '<p hidden class="eventvox-countdown-later eventvox-actions', $button);
        }
        $units = [
            'd' => [__('dag', 'eventvox'), __('dagen', 'eventvox')],
            'h' => [__('uur', 'eventvox'), __('uur', 'eventvox')],
            'm' => [__('minuut', 'eventvox'), __('minuten', 'eventvox')],
            's' => [__('seconde', 'eventvox'), __('seconden', 'eventvox')],
        ];
        if (isset($args['seconds']) && !EventVOX_Lists::yes($args['seconds'], true)) {
            unset($units['s']);
        }
        $left = max(0, (int) $at - $now);
        $values = ['d' => intdiv($left, DAY_IN_SECONDS), 'h' => intdiv($left % DAY_IN_SECONDS, HOUR_IN_SECONDS),
            'm' => intdiv($left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS), 's' => $left % MINUTE_IN_SECONDS];
        $tiles = '';
        foreach ($units as $unit => [$one, $many]) {
            $tiles .= '<span class="eventvox-countdown-tile"><span class="eventvox-countdown-value" data-unit="' . esc_attr($unit) . '">' . (int) $values[$unit] . '</span>'
                . '<span class="eventvox-countdown-unit" data-one="' . esc_attr($one) . '" data-many="' . esc_attr($many) . '">'
                . esc_html($values[$unit] === 1 ? $one : $many) . '</span></span>';
        }
        // Nu bezig only until the end (an event without an end: for the rest of that day)
        $over = $until === 'start' ? ($end ?: strtotime('tomorrow', (int) $start)) : 0;
        if (!$done) {
            wp_enqueue_script('eventvox-countdown');
        }
        $iso = function ($ts) {
            return $ts ? gmdate('Y-m-d\TH:i:s\Z', $ts) : '';
        };
        return $note . EventVOX_Lists::wrap('countdown',
            '<div class="eventvox-countdown-box" data-until="' . esc_attr($iso($at)) . '"' . ($over ? ' data-over="' . esc_attr($iso($over)) . '"' : '') . '>'
            . '<p class="eventvox-countdown-name">' . ($name_link !== '' ? '<a class="eventvox-title" href="' . esc_url($name_link) . '">' . $name . '</a>' : '<span class="eventvox-title">' . $name . '</span>') . '</p>'
            . '<p class="eventvox-countdown-tiles"' . ($done ? ' hidden' : '') . ' role="timer" aria-live="off">' . $tiles . '</p>'
            . '<p class="eventvox-countdown-done"' . ($done ? '' : ' hidden') . '>' . esc_html($done_text) . '</p>'
            . ($sale_text !== '' ? '<p class="eventvox-countdown-sale">' . esc_html($sale_text) . '</p>' : '')
            . ($meta ? '<p class="eventvox-meta">' . esc_html(implode(' · ', $meta)) . '</p>' : '')
            . $button
            . '</div>');
    }
}
