<?php
/**
 * The small blocks of EventVOX information for a page or a sidebar, drawn on this server from the public API:
 *
 * [eventvox_events aantal="5" knop="Bekijk alle events" bron="" leeg="" event="" niet="" weergave="lijst" knop_uitlijning="midden" kolommen="3"]
 *                                                         coming events on sale, each linking to the shop, with "vanaf € 3,50"
 *                                                         or Uitverkocht from the offer; leeg="..." the text when nothing is
 *                                                         on sale; event="<id>[,<id>]" only those events; niet="..." leaves
 *                                                         events out: per comma an event ID (or shop link), or the start of
 *                                                         a name; weergave="lijst" (image left), "kaarten" (a grid of cards,
 *                                                         image on top, a Kopen button each, kooptekst="..." for another
 *                                                         text, uitverkocht_tekst="..." instead of Bekijken when sold out)
 *                                                         or "compact" (one line each:
 *                                                         date and name, no image); kolommen="1".."4" cards side by side;
 *                                                         knop_uitlijning="midden|rechts"; without an image a tile with
 *                                                         the date; "Nog 12 tickets" when 20 or fewer are left; the
 *                                                         events for search engines as schema.org JSON-LD
 *                                                         (zoekmachines="nee": not); alle="ja": also the events
 *                                                         without tickets on sale, as an agenda (no link, price or button);
 *                                                         weergave="kalender": a month at a time (?evx_maand=2027-02 for
 *                                                         another month), the coming events (at most 50) on their days;
 *                                                         voorbij="ja" [jaar="2026"]: the events that are over instead
 *                                                         (an archive, the last first; no price, link to the shop or
 *                                                         button); eventpagina="nee": links to the shop, not to the
 *                                                         event's page here; filter="ja": search, place and month
 * [eventvox_aanbod event="" producten="ja" aantal="5" knop="Kopen" bron=""]
 *                                                         what is on sale (EventVOX's page Aanbod): per event the ticket
 *                                                         types anyone may buy with price and Nog 12 / Uitverkocht, a
 *                                                         Kopen button per event, and the products; event="<uuid>" for
 *                                                         one event; "Leden zien na inloggen nog meer tickets" when there
 *                                                         are types for members
 * [eventvox_pickup_rondes aantal="5"]                     Pick-Up rounds with places left, with a sign-up button (to the
 *                                                         page with [eventvox_pickup], else EventVOX's own form page)
 * [eventvox_vrijwilliger_worden tekst="..." intro="nee"]  the organisation's text for new volunteers, with a button;
 *                                                         intro="nee": only the button
 * [eventvox_sponsoren pakketten="goud,platinum" groeperen="ja" namen="nee" jaar="" aantal="12" alleen_logos="ja"]
 *                                                         the active sponsors of the year (EventVOX > Sponsoring): logos
 *                                                         linking to their sites, grouped by package, highest first;
 *                                                         aantal: at most that many (the highest packages first);
 *                                                         alleen_logos: only sponsors with a logo
 *
 * [eventvox_knop tekst="Kaarten kopen" event="" bron=""]  one button to the shop (or to one event), in the theme's own
 *                                                         button style (the markup of the core Buttons block)
 *
 * leeg="...": the text when there is nothing (events, aanbod, pickup_rondes, sponsoren); leeg="" shows nothing at all, so
 * a theme or page needs not recognise a message (blocks: Niets tonen als het leeg is).
 * event_naam="Creatieve": instead of an ID, the soonest event whose name begins with it (in the shop now or soon), so a
 * page needs no new ID every year; nothing found: the whole shop (knop), the empty text (lists), a note for a manager.
 * event="<id>": the event ID from EventVOX > event > Delen, or that event's shop link pasted (EventVOX_Settings::event_id);
 * anything else (a placeholder, a name) is ignored, and a site manager sees a note why.
 * bron="<code>": the links to the shop carry that source's code (herkomst, EventVOX > Rapportages > Herkomst); ?bron= in
 * the address of the page wins (EventVOX_Settings::link_bron).
 * stijl="nee": a link straight to EventVOX (no page of this site set) without the style of this site
 * (Instellingen > EventVOX > Uiterlijk); on by default, so EventVOX's page looks like this site. Such a link also
 * carries this page as ?terug=, for "Terug naar <site>" in the shop.
 *
 * The same output in the widgets (class-widgets.php) and the blocks (class-blocks.php). Links go to the pages of this
 * site set in Instellingen > EventVOX, or else to EventVOX itself. Nothing to show: the shortcode shows nothing (for a
 * site manager a short note why).
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Lists
{
    // EventVOX keeps its dates and times in Dutch time
    const TIMEZONE = 'Europe/Amsterdam';

    public static function init()
    {
        add_shortcode('eventvox_events', function ($atts) {
            $hide = self::hide_empty($atts);
            $raw = is_array($atts) ? $atts : [];
            $atts = shortcode_atts(['aantal' => 5, 'knop' => '', 'bron' => '', 'stijl' => 'ja', 'leeg' => '', 'event' => '', 'event_naam' => '',
                'niet' => '', 'weergave' => 'lijst', 'kooptekst' => '', 'uitverkocht_tekst' => '', 'knop_uitlijning' => '', 'kolommen' => '', 'zoekmachines' => 'ja', 'alle' => '',
                'zonder_tickets_tekst' => '', 'uitverkocht' => 'ja', 'label_tickets' => 'ja', 'label_laatste_kans' => 'ja', 'label_dag' => 'ja',
                'datumvlak' => 'ja', 'eventpagina' => 'ja', 'filter' => '', 'voorbij' => '', 'jaar' => '', 'plaats' => '', 'zoek' => ''], $atts, 'eventvox_events');
            // weergave="zijbalk" without aantal: the next 3; filter="ja" without aantal: 20, so there is something to filter
            if (self::event_view($atts['weergave']) === 'zijbalk' && !isset($raw['aantal'])) {
                $atts['aantal'] = 3;
            } elseif (self::yes($atts['filter'], false) && !isset($raw['aantal'])) {
                $atts['aantal'] = 20;
            }
            return self::events(['limit' => $atts['aantal'], 'button' => $atts['knop'], 'bron' => $atts['bron'], 'site_style' => self::yes($atts['stijl'], true),
                'empty' => $atts['leeg'], 'hide_empty' => $hide, 'event' => $atts['event'], 'event_name' => $atts['event_naam'],
                'exclude' => $atts['niet'], 'view' => $atts['weergave'], 'buy_text' => $atts['kooptekst'], 'soldout_text' => $atts['uitverkocht_tekst'], 'button_align' => $atts['knop_uitlijning'], 'columns' => $atts['kolommen'], 'seo' => $atts['zoekmachines'], 'all' => $atts['alle'],
                'no_tickets_text' => $atts['zonder_tickets_tekst'], 'hide_soldout' => !self::yes($atts['uitverkocht'], true),
                'label_left' => $atts['label_tickets'], 'label_last' => $atts['label_laatste_kans'], 'label_day' => $atts['label_dag'], 'date_tile' => $atts['datumvlak'],
                'event_page' => $atts['eventpagina'], 'filter' => $atts['filter'], 'past' => $atts['voorbij'], 'year' => $atts['jaar'],
                'place' => $atts['plaats'], 'search' => $atts['zoek']]);
        });
        add_shortcode('eventvox_aanbod', function ($atts) {
            $hide = self::hide_empty($atts);
            $atts = shortcode_atts(['leeg' => '', 'event' => '', 'event_naam' => '', 'producten' => 'ja', 'aantal' => 5, 'knop' => '', 'bron' => '', 'stijl' => 'ja'], $atts, 'eventvox_aanbod');
            return self::offer(['event' => $atts['event'], 'event_name' => $atts['event_naam'], 'products' => $atts['producten'], 'limit' => $atts['aantal'], 'button' => $atts['knop'], 'bron' => $atts['bron'], 'empty' => $atts['leeg'], 'hide_empty' => $hide,
                'site_style' => self::yes($atts['stijl'], true)]);
        });
        add_shortcode('eventvox_pickup_rondes', function ($atts) {
            $hide = self::hide_empty($atts);
            $atts = shortcode_atts(['aantal' => 5, 'knop' => '', 'stijl' => 'ja', 'leeg' => ''], $atts, 'eventvox_pickup_rondes');
            return self::pickups(['limit' => $atts['aantal'], 'button' => $atts['knop'], 'site_style' => self::yes($atts['stijl'], true),
                'empty' => $atts['leeg'], 'hide_empty' => $hide]);
        });
        add_shortcode('eventvox_vrijwilliger_worden', function ($atts) {
            $atts = shortcode_atts(['tekst' => '', 'knop' => '', 'stijl' => 'ja', 'intro' => 'ja'], $atts, 'eventvox_vrijwilliger_worden');
            return self::volunteer(['text' => $atts['tekst'], 'button' => $atts['knop'], 'site_style' => self::yes($atts['stijl'], true),
                'intro' => self::yes($atts['intro'], true)]);
        });
        add_shortcode('eventvox_sponsoren', function ($atts) {
            $hide = self::hide_empty($atts);
            $atts = shortcode_atts(['pakketten' => '', 'groeperen' => 'ja', 'namen' => 'nee', 'jaar' => '', 'aantal' => '', 'alleen_logos' => 'nee', 'leeg' => ''], $atts, 'eventvox_sponsoren');
            return self::sponsors(['packages' => $atts['pakketten'], 'group' => $atts['groeperen'], 'names' => $atts['namen'], 'year' => $atts['jaar'],
                'limit' => $atts['aantal'], 'logos_only' => $atts['alleen_logos'], 'empty' => $atts['leeg'], 'hide_empty' => $hide]);
        });
        add_shortcode('eventvox_knop', function ($atts) {
            $atts = shortcode_atts(['tekst' => '', 'event' => '', 'event_naam' => '', 'bron' => '', 'stijl' => 'ja'], $atts, 'eventvox_knop');
            return self::knop(['text' => $atts['tekst'], 'event' => $atts['event'], 'event_name' => $atts['event_naam'], 'bron' => $atts['bron'], 'site_style' => self::yes($atts['stijl'], true)]);
        });
    }

    /**
     * To the shop page of this site with the event, or to the EventVOX shop itself; with the source's code (herkomst)
     * when there is one: the page's webshop frame passes ?bron= on, the shop keeps it for the order. Straight to
     * EventVOX: with this page for the way back (?terug=) and, unless $args says no, the style of this site (?stijl=).
     */
    public static function shop_link($page, $tenant, $uuid, array $args, $path = 'shop/buy')
    {
        $bron = EventVOX_Settings::link_bron($args['bron'] ?? '');
        $extra = $bron !== '' ? ['bron' => $bron] : [];
        $event = $uuid !== '' ? ['evx_event' => $uuid] : [];
        if ($page) {
            return $event + $extra ? add_query_arg(array_map('rawurlencode', $event + $extra), $page) : $page;
        }
        $back = EventVOX_Embeds::page_url();
        return self::styled(EventVOX_Settings::app_link($path, ['t' => $tenant] + ($uuid !== '' ? ['event' => $uuid] : []) + $extra
            + ($back !== '' ? ['terug' => $back] : [])), $args);
    }

    /** A link straight to EventVOX with ?stijl= (the style of this site), unless the block or shortcode leaves it out */
    private static function styled($url, array $args)
    {
        if (array_key_exists('site_style', $args) && !self::yes($args['site_style'], true)) {
            return $url;
        }
        $style = EventVOX_Style::param();
        return $style !== '' ? add_query_arg('stijl', rawurlencode($style), $url) : $url;
    }

    public static function limit($value)
    {
        return max(1, min(20, (int) $value ?: 5));
    }

    /** "za 14 nov 2026, 20:30" or with an end on the same day "za 14 nov 2026, 20:30–23:30" (in the site's language) */
    public static function when($start, $end = null, $with_time = true)
    {
        $tz = new DateTimeZone(self::TIMEZONE);
        try {
            $from = new DateTimeImmutable((string) $start, $tz);
        } catch (Exception $e) {
            return '';
        }
        $text = wp_date('D j M Y', $from->getTimestamp(), $tz);
        if ($with_time) {
            $text .= ', ' . wp_date('H:i', $from->getTimestamp(), $tz);
        }
        if ($end) {
            try {
                $to = new DateTimeImmutable((string) $end, $tz);
                if ($to->format('Y-m-d') === $from->format('Y-m-d')) {
                    $text .= $with_time ? '–' . wp_date('H:i', $to->getTimestamp(), $tz) : '';
                } else {
                    $text .= ' – ' . wp_date('D j M Y', $to->getTimestamp(), $tz);
                }
            } catch (Exception $e) {
                // Only the start then
            }
        }
        return $text;
    }

    /**
     * Nothing to show: the own text (leeg="..."), else the standard one; leeg="" (hide_empty) nothing at all, so a theme
     * or page does not have to recognise the message
     */
    public static function nothing($kind, array $args, $standard, $after = '')
    {
        if (!empty($args['hide_empty'])) {
            return '';
        }
        $text = trim((string) ($args['empty'] ?? '')) ?: $standard;
        return self::wrap($kind, '<p class="eventvox-empty">' . esc_html($text) . esc_html($after) . '</p>');
    }

    /** leeg="" in a shortcode (present and empty): show nothing when there is nothing */
    public static function hide_empty($atts)
    {
        return is_array($atts) && array_key_exists('leeg', $atts) && trim((string) $atts['leeg']) === '';
    }

    /**
     * The events whose name begins with $start (upper and lower case alike), in the shop's order (soonest first): what
     * the shop lists, on sale now or within its "Verkoop binnenkort" days. [] for an empty $start or on an error.
     */
    public static function events_named($start)
    {
        $start = trim((string) $start);
        $tenant = EventVOX_Settings::tenant();
        if ($start === '' || $tenant === '') {
            return [];
        }
        $answer = EventVOX_API::get('/public/shop/' . $tenant . '/events?limit=50');
        if (is_wp_error($answer)) {
            return [];
        }
        return array_values(array_filter($answer['data'] ?? [], function ($e) use ($start) {
            return mb_stripos(trim((string) ($e['name'] ?? '')), $start) === 0;
        }));
    }

    /**
     * The event for event="..." (an ID or link) or else event_naam="..." (the soonest whose name begins with it); '' when
     * neither gives one (then the whole shop). A name that finds nothing: a note for a site manager only.
     */
    public static function chosen_event(array $args, &$note = '')
    {
        $id = EventVOX_Settings::event_id($args['event'] ?? '');
        if ($id !== '') {
            return $id;
        }
        $name = trim((string) ($args['event_name'] ?? ''));
        if ($name === '') {
            return '';
        }
        $found = self::events_named($name);
        if (!$found && EventVOX_Settings::admin_notes()) {
            /* translators: %s: the start of the name */
            $note .= '<p class="eventvox-notice">' . esc_html(sprintf(__('EventVOX: geen evenement in de verkoop (of binnenkort) waarvan de naam begint met "%s". Bezoekers gaan naar de hele webshop.', 'eventvox'), $name)) . '</p>';
        }
        return $found ? strtolower((string) $found[0]['event_uuid']) : '';
    }

    /** For a site manager only: an event="..." that holds no event ID (it is ignored); '' when fine or for visitors */
    public static function event_note($value)
    {
        $value = trim((string) $value);
        if ($value === '' || !EventVOX_Settings::admin_notes()) {
            return '';
        }
        foreach (array_filter(array_map('trim', explode(',', $value))) as $part) {
            if (EventVOX_Settings::event_id($part) === '') {
                /* translators: %s: what was typed as event */
                return '<p class="eventvox-notice">' . esc_html(sprintf(__('EventVOX: event="%s" is geen evenement-ID en wordt genegeerd. Kopieer het ID (of de link naar de webshop) bij Delen op de eventpagina in EventVOX.', 'eventvox'), $part)) . '</p>';
            }
        }
        return '';
    }

    /** For a site manager only: why there is nothing (visitors see nothing) */
    public static function problem($error)
    {
        if (!EventVOX_Settings::admin_notes()) {
            return '';
        }
        $text = EventVOX_API::is_not_found($error)
            ? __('EventVOX: dit onderdeel staat uit bij je organisatie, of het organisatie-ID klopt niet.', 'eventvox')
            /* translators: %s: error message */
            : sprintf(__('EventVOX is niet bereikbaar: %s', 'eventvox'), $error->get_error_message());
        return '<p class="eventvox-notice">' . esc_html($text) . '</p>';
    }

    /** knop_uitlijning="...": links (standard), midden or rechts, as a class for the button's paragraph; '' for links */
    public static function button_align($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, ['midden', 'rechts'], true) ? ' eventvox-actions-' . $value : '';
    }

    /** The number of cards side by side to choose from in a block or widget */
    public static function column_choices()
    {
        return [
            ['value' => '', 'label' => __('Zoveel als past', 'eventvox')],
            ['value' => '1', 'label' => '1'],
            ['value' => '2', 'label' => '2'],
            ['value' => '3', 'label' => '3'],
            ['value' => '4', 'label' => '4'],
        ];
    }

    /** The positions of the button to choose from in a block or widget */
    public static function button_align_choices()
    {
        return [
            ['value' => 'links', 'label' => __('Links', 'eventvox')],
            ['value' => 'midden', 'label' => __('In het midden', 'eventvox')],
            ['value' => 'rechts', 'label' => __('Rechts', 'eventvox')],
        ];
    }

    public static function button($url, $label, $align = '')
    {
        return sprintf('<p class="eventvox-actions' . esc_attr($align) . '"><a class="eventvox-button wp-element-button" href="%s">%s</a></p>', esc_url($url), esc_html($label));
    }

    public static function wrap($kind, $content)
    {
        wp_enqueue_style('eventvox');
        // The buttons in the colour and corners of the site's style (Instellingen > EventVOX > Uiterlijk)
        $vars = EventVOX_Style::button_vars();
        return '<div class="eventvox eventvox-' . esc_attr($kind) . '"' . ($vars !== '' ? ' style="' . esc_attr($vars) . '"' : '') . '>' . $content . '</div>';
    }

    /** The views of the events list: lijst (image left), kaarten (a grid of cards), compact (one line each) */
    const EVENT_VIEWS = ['lijst', 'kaarten', 'compact', 'zijbalk', 'kalender'];

    /** The views to choose from in a block or widget */
    public static function event_view_choices()
    {
        return [
            ['value' => 'lijst', 'label' => __('Lijst (afbeelding links)', 'eventvox')],
            ['value' => 'kaarten', 'label' => __('Kaarten (afbeelding boven, met een knop)', 'eventvox')],
            ['value' => 'compact', 'label' => __('Compact (datum en naam op één regel)', 'eventvox')],
            ['value' => 'zijbalk', 'label' => __('Zijbalk (smal: datum en naam)', 'eventvox')],
            ['value' => 'kalender', 'label' => __('Kalender (per maand)', 'eventvox')],
        ];
    }

    /** weergave="...": one of EVENT_VIEWS, else lijst */
    public static function event_view($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, self::EVENT_VIEWS, true) ? $value : 'lijst';
    }

    /**
     * niet="...": per comma an event ID (or its shop link), or else the start of a name (upper and lower case alike)
     * @return array [ids, name starts]
     */
    public static function exclusions($value)
    {
        $ids = [];
        $names = [];
        foreach (array_filter(array_map('trim', explode(',', (string) $value)), 'strlen') as $part) {
            $id = EventVOX_Settings::event_id($part);
            if ($id !== '') {
                $ids[] = $id;
            } else {
                $names[] = $part;
            }
        }
        return [$ids, $names];
    }

    /** Lower case without accents, to compare what an editor typed with a name or a place */
    private static function plain($text)
    {
        return remove_accents(mb_strtolower(trim((string) $text)));
    }

    /**
     * plaats="Dorpshuis, Kerk" and zoek="concert": a fixed choice for this list. The place matches when it contains one
     * of the parts (per comma); zoek wants every word in the name or the place. Upper and lower case and accents alike.
     */
    private static function fixed_filter(array $args)
    {
        $places = array_values(array_filter(array_map([__CLASS__, 'plain'], explode(',', (string) ($args['place'] ?? ''))), 'strlen'));
        $words = array_values(array_filter(preg_split('/\s+/u', self::plain($args['search'] ?? '')) ?: [], 'strlen'));
        if (!$places && !$words) {
            return null;
        }
        return function ($event) use ($places, $words) {
            $place = self::plain($event['location'] ?? '');
            if ($places) {
                $hit = false;
                foreach ($places as $part) {
                    $hit = $hit || ($place !== '' && strpos($place, $part) !== false);
                }
                if (!$hit) {
                    return false;
                }
            }
            $hay = self::plain(($event['name'] ?? '') . ' ' . $place);
            foreach ($words as $word) {
                if (strpos($hay, $word) === false) {
                    return false;
                }
            }
            return true;
        };
    }

    /** Whether niet="..." leaves this event out */
    private static function excluded(array $event, array $ids, array $names)
    {
        if (in_array(strtolower((string) ($event['event_uuid'] ?? '')), $ids, true)) {
            return true;
        }
        $name = trim((string) ($event['name'] ?? ''));
        foreach ($names as $start) {
            if (mb_stripos($name, $start) === 0) {
                return true;
            }
        }
        return false;
    }

    public static function events(array $args = [])
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        // Only some events (event="<id>,<id>"): asked from a longer list, then the chosen ones
        $only = array_values(array_filter(array_map([EventVOX_Settings::class, 'event_id'], explode(',', (string) ($args['event'] ?? '')))));
        [$not_ids, $not_names] = self::exclusions($args['exclude'] ?? '');
        $view = self::event_view($args['view'] ?? '');
        $fixed = self::fixed_filter($args);
        // The calendar shows every coming event EventVOX gives (at most 50), a month at a time
        $calendar = $view === 'kalender';
        $limit = $calendar ? 50 : self::limit($args['limit'] ?? 5);
        // alle="ja": also the events without tickets on sale (an agenda; an older EventVOX ignores all=1 and gives only those on sale)
        $all = self::yes($args['all'] ?? '', false);
        // voorbij="ja": the events that are over (an archive, the last first), jaar="2026" only that year; not in a calendar
        $past = !$calendar && self::yes($args['past'] ?? '', false);
        $year = preg_match('/^(19|20)\d\d$/', trim((string) ($args['year'] ?? ''))) ? trim((string) $args['year']) : '';
        // uitverkocht="nee": the sold-out ones are left out afterwards, so ask more (not for an archive: nothing is on sale)
        $hide_soldout = !$past && self::yes($args['hide_soldout'] ?? '', false);
        $query = $past ? '&past=1' . ($year !== '' ? '&year=' . $year : '') : ($all ? '&all=1' : '');
        $answer = EventVOX_API::get('/public/shop/' . $tenant . '/events?limit=' . ($only || $not_ids || $not_names || $fixed || $hide_soldout ? 50 : $limit) . $query);
        if (is_wp_error($answer)) {
            return self::problem($answer);
        }
        if ($past && empty($answer['past'])) {
            // An older EventVOX ignores past=1 and gives the coming events: show nothing rather than those as the past
            return EventVOX_Settings::admin_notes() ? '<p class="eventvox-notice">'
                . esc_html__('EventVOX: deze versie van EventVOX geeft nog geen voorbije events. Na een update van EventVOX staan ze hier vanzelf.', 'eventvox') . '</p>' : '';
        }
        $events = $answer['data'] ?? [];
        // With uitverkocht="nee" the count is cut only after the sold-out ones are left out (below)
        $cut = $hide_soldout ? 50 : $limit;
        if ($only) {
            $events = array_slice(array_values(array_filter($events, function ($e) use ($only) {
                return in_array(strtolower((string) ($e['event_uuid'] ?? '')), $only, true);
            })), 0, $cut);
        } elseif (trim((string) ($args['event_name'] ?? '')) !== '') {
            // event_naam="Mini-Gestel": only the events whose name begins with it (this year's, and the next once on sale)
            $events = array_slice(self::events_named($args['event_name']), 0, $cut);
        }
        if ($not_ids || $not_names) {
            // niet="...": those left out, then as many as asked
            $events = array_slice(array_values(array_filter($events, function ($e) use ($not_ids, $not_names) {
                return !self::excluded($e, $not_ids, $not_names);
            })), 0, $cut);
        }
        if ($fixed) {
            // plaats="..." / zoek="...": only those, then as many as asked
            $events = array_slice(array_values(array_filter($events, $fixed)), 0, $cut);
        }
        $note = self::event_note($args['event'] ?? '');
        $page = EventVOX_Settings::page_link('shop_page');
        // Prices and labels only for what can still be bought (not in an archive)
        $state = $past ? [] : self::offer_state($tenant);
        // The labels, each on unless turned off (label_tickets="nee" ...), and the date tile of an event without an image
        $prices = self::prices($state, self::yes($args['label_left'] ?? '', true), self::yes($args['label_last'] ?? '', true));
        $with_day = !$past && self::yes($args['label_day'] ?? '', true);
        $with_tile = self::yes($args['date_tile'] ?? '', true);
        if ($hide_soldout) {
            $events = array_slice(array_values(array_filter($events, function ($e) use ($state) {
                return ($state[(string) ($e['event_uuid'] ?? '')]['status'] ?? '') !== 'sold_out';
            })), 0, $limit);
        }
        if (!$events) {
            return $note . self::nothing('events', $args, $past ? __('Er zijn nog geen voorbije events.', 'eventvox')
                : ($all ? __('Er staan op dit moment geen events op de agenda.', 'eventvox') : __('Er staan op dit moment geen events in de verkoop.', 'eventvox')));
        }
        $buy = trim((string) ($args['buy_text'] ?? '')) ?: __('Kopen', 'eventvox');
        $soldout = trim((string) ($args['soldout_text'] ?? '')) ?: __('Bekijken', 'eventvox');
        $no_tickets = trim((string) ($args['no_tickets_text'] ?? ''));
        // The page of each event on this site (Instellingen > EventVOX > Pagina per event), unless eventpagina="nee"
        // (a past event has no page here: that page shows only coming events)
        $with_page = !$past && self::yes($args['event_page'] ?? '', true);
        if ($calendar) {
            $seo = !array_key_exists('seo', $args) || self::yes($args['seo'], true) ? self::structured_data($events, $state, $tenant, $page) : '';
            $label = trim((string) ($args['button'] ?? '')) ?: __('Naar de webshop', 'eventvox');
            return $note . $seo . self::wrap('events', self::calendar($events, $args, $tenant, $page, $with_page)
                . self::button(self::shop_link($page, $tenant, '', $args, 'shop/'), $label, self::button_align($args['button_align'] ?? '')));
        }
        // filter="ja": a search field and a choice of place and month above the list (assets/filter.js)
        $with_filter = self::yes($args['filter'] ?? '', false) && $view !== 'zijbalk';
        $tz = new DateTimeZone(self::TIMEZONE);
        $places = [];
        $months = [];
        $items = '';
        foreach ($events as $event) {
            $uuid = (string) ($event['event_uuid'] ?? '');
            $link = self::shop_link($page, $tenant, $uuid, $args);
            // Not in the shop (alle="ja", or over): the name without a link (unless it has a page here), no price and no button
            $sale = !$past && self::on_sale($event);
            $detail = $with_page ? EventVOX_Event_Page::url($event) : null;
            $target = $detail ?: ($sale ? $link : '');
            $name = $target !== '' ? '<a class="eventvox-title" href="' . esc_url($target) . '">' . esc_html($event['name'] ?? '') . '</a>'
                : '<span class="eventvox-title">' . esc_html($event['name'] ?? '') . '</span>';
            $start = $event['startdatetime'] ?? null;
            // Vandaag / Morgen / Nu bezig, and for an event not in the shop (and without a page here) the description to fold open
            $day = $with_day ? self::day_badge($start, $event['enddatetime'] ?? null) : '';
            $more = $sale || $detail ? '' : self::more_info($event);
            // What the filter looks at: the name and the place, the place, and the month
            $data = '';
            if ($with_filter) {
                $place = trim((string) ($event['location'] ?? ''));
                $month = '';
                try {
                    $ts = $start ? (new DateTimeImmutable((string) $start, $tz))->getTimestamp() : null;
                } catch (Exception $e) {
                    $ts = null;
                }
                if ($ts) {
                    $month = wp_date('Y-m', $ts, $tz);
                    $months[$month] = wp_date('F Y', $ts, $tz);
                }
                if ($place !== '') {
                    $places[$place] = true;
                }
                $data = ' data-evx-text="' . esc_attr(trim(($event['name'] ?? '') . ' ' . $place)) . '" data-evx-place="' . esc_attr($place) . '" data-evx-month="' . esc_attr($month) . '"';
            }
            // zonder_tickets_tekst="Vrij toegankelijk": in the place of the price of an event not in the shop
            $free_text = $sale || $no_tickets === '' ? '' : '<span class="eventvox-meta eventvox-no-tickets">' . esc_html($no_tickets) . '</span>';
            $image = !empty($event['image_url']) && wp_parse_url($event['image_url'], PHP_URL_SCHEME) === 'https' ? $event['image_url'] : '';
            if ($view === 'compact') {
                // One line: the date, the name as link, and the price or Uitverkocht
                $items .= '<li class="eventvox-item"' . $data . '>'
                    . ($start ? '<span class="eventvox-date">' . esc_html(self::when($start, null, false)) . '</span>' : '')
                    . $name
                    . $day
                    . ($prices[$uuid] ?? '')
                    . $free_text
                    . '</li>';
                continue;
            }
            if ($view === 'zijbalk') {
                // Narrow (a sidebar): a small tile with the date, the name and the time; no price, image or button
                $items .= '<li class="eventvox-item">'
                    . ($start && $with_tile ? self::date_tile($start, 'eventvox-datetile-mini') : '')
                    . '<div class="eventvox-text">'
                    . $name
                    . ($start ? '<span class="eventvox-meta">' . esc_html(self::time_text($start, $event['enddatetime'] ?? null)) . '</span>' : '')
                    . $day
                    . '</div></li>';
                continue;
            }
            if ($view === 'kaarten') {
                // A card: the image on top (or a plain area with the date), the text, and a button to buy
                $items .= '<li class="eventvox-card"' . $data . '>'
                    . ($image !== '' ? self::card_image($target, '<img src="' . esc_url($image) . '" alt="" loading="lazy">')
                        // No image: a tile with the date, so the card does not look empty
                        : ($start && $with_tile ? self::card_image($target, self::date_tile($start, 'eventvox-datetile-card')) : ''))
                    . '<div class="eventvox-text">'
                    . $name
                    . ($start ? '<span class="eventvox-meta">' . esc_html(self::when($start, $event['enddatetime'] ?? null)) . '</span>' : '')
                    . $day
                    . (!empty($event['location']) ? '<span class="eventvox-meta">' . esc_html($event['location']) . '</span>' : '')
                    . ($prices[$uuid] ?? '')
                    . $free_text
                    . $more
                    . '</div>'
                    // Sold out: no Kopen, only a look (or an own text, e.g. Wachtlijst)
                    . ($sale ? self::button($link, ($state[$uuid]['status'] ?? '') === 'sold_out' ? $soldout : $buy) : '')
                    . '</li>';
                continue;
            }
            $items .= '<li class="eventvox-item"' . $data . '>'
                . ($image !== '' ? '<img class="eventvox-image" src="' . esc_url($image) . '" alt="" loading="lazy">'
                    : ($start && $with_tile ? self::date_tile($start, 'eventvox-image') : ''))
                . '<div class="eventvox-text">'
                . $name
                . ($start ? '<span class="eventvox-meta">' . esc_html(self::when($start, $event['enddatetime'] ?? null)) . '</span>' : '')
                . $day
                . (!empty($event['location']) ? '<span class="eventvox-meta">' . esc_html($event['location']) . '</span>' : '')
                . ($sale ? ($prices[$uuid] ?? '') : $free_text)
                . $more
                . '</div></li>';
        }
        $label = trim((string) ($args['button'] ?? '')) ?: __('Naar de webshop', 'eventvox');
        $list = ['lijst' => 'eventvox-list', 'kaarten' => 'eventvox-cards', 'compact' => 'eventvox-list eventvox-compact', 'zijbalk' => 'eventvox-list eventvox-sidebar'][$view];
        // kolommen="3": that many cards side by side on a wide screen (1-4; else as many as fit)
        $columns = (int) ($args['columns'] ?? 0);
        if ($view === 'kaarten' && $columns >= 1 && $columns <= 4) {
            $list .= ' eventvox-cards-' . $columns;
        }
        // For search engines (zoekmachines="nee": not), once per event on the page
        // (not for an archive: search engines want what is still to come)
        $seo = !$past && (!array_key_exists('seo', $args) || self::yes($args['seo'], true)) ? self::structured_data($events, $state, $tenant, $page) : '';
        $filter = $with_filter ? self::filter_bar($places, $months) : '';
        return $note . $seo . self::wrap('events' . ($past ? ' eventvox-past' : ''), $filter . '<ul class="' . $list . '">' . $items . '</ul>'
            . ($with_filter ? '<p class="eventvox-empty eventvox-filter-none" hidden>' . esc_html__('Geen events gevonden.', 'eventvox') . '</p>' : '')
            // An archive: no button to the shop under it
            . ($past ? '' : self::button(self::shop_link($page, $tenant, '', $args, 'shop/'), $label, self::button_align($args['button_align'] ?? ''))));
    }

    /** The query parameter of the month a calendar shows (?evx_maand=2027-02) */
    const CALENDAR_PARAM = 'evx_maand';

    /**
     * weergave="kalender": one month as a grid of weeks (Monday first), each event on its days (an event of more days
     * on each, at most 31), with links to the month before and after while there are events. The month: ?evx_maand=
     * when it lies between this month and the last with an event, else the first month with an event. On a narrow
     * screen only the days with an event, under each other (CSS).
     */
    private static function calendar(array $events, array $args, $tenant, $page, $with_page)
    {
        $tz = new DateTimeZone(self::TIMEZONE);
        $now = new DateTimeImmutable('now', $tz);
        $this_month = $now->modify('first day of this month')->setTime(0, 0);
        $by_day = [];
        $first_month = null;
        $last_month = $this_month;
        foreach ($events as $event) {
            try {
                $from = new DateTimeImmutable((string) ($event['startdatetime'] ?? ''), $tz);
                $to = !empty($event['enddatetime']) ? new DateTimeImmutable((string) $event['enddatetime'], $tz) : $from;
            } catch (Exception $e) {
                continue;
            }
            if (empty($event['startdatetime'])) {
                continue;
            }
            $day = $from->setTime(0, 0);
            // An end just after midnight (a party until 01:00) is not another day
            $end = $to > $from && $to->format('H:i') <= '06:00' && $to->format('Y-m-d') !== $from->format('Y-m-d') ? $to->modify('-1 day') : $to;
            for ($i = 0; $i < 31 && $day->format('Y-m-d') <= $end->format('Y-m-d'); $i++, $day = $day->modify('+1 day')) {
                $by_day[$day->format('Y-m-d')][] = ['event' => $event, 'start' => $i === 0 ? $from : null];
            }
            $month = max($this_month, $from->modify('first day of this month')->setTime(0, 0));
            $first_month = $first_month === null ? $month : min($first_month, $month);
            $last_month = max($last_month, $month);
        }
        // Two years ahead at most
        $last_month = min($last_month, $this_month->modify('+23 months'));
        $month = min($first_month ?: $this_month, $last_month);
        $asked = isset($_GET[self::CALENDAR_PARAM]) ? sanitize_text_field(wp_unslash($_GET[self::CALENDAR_PARAM])) : '';
        if (preg_match('/^\d{4}-\d{2}$/', $asked)) {
            try {
                $candidate = new DateTimeImmutable($asked . '-01 00:00:00', $tz);
                if ($candidate >= $this_month && $candidate <= $last_month) {
                    $month = $candidate;
                }
            } catch (Exception $e) {
                // The default month then
            }
        }
        // Every month from this one to the last with an event (at most 24), the chosen one visible; assets/calendar.js
        // switches between them without loading the page (the links work without it, by ?evx_maand=)
        wp_enqueue_script('eventvox-calendar', EVENTVOX_URL . 'assets/calendar.js', [], EVENTVOX_VERSION, true);
        $out = '';
        for ($shown = $this_month, $n = 0; $shown <= $last_month && $n < 24; $shown = $shown->modify('+1 month'), $n++) {
            $out .= self::calendar_month($shown, $shown == $month, $by_day, $this_month, $last_month, $now, $tz, $args, $tenant, $page, $with_page);
        }
        return '<div class="eventvox-calendar" id="eventvox-kalender">' . $out . '</div>';
    }

    /** One month of the calendar: the arrows and the title, the grid of weeks, and a line when it has no events */
    private static function calendar_month(DateTimeImmutable $month, $visible, array $by_day, DateTimeImmutable $this_month,
        DateTimeImmutable $last_month, DateTimeImmutable $now, DateTimeZone $tz, array $args, $tenant, $page, $with_page)
    {
        $link = function (DateTimeImmutable $to, $text, $class) {
            return '<a class="' . esc_attr($class) . '" rel="nofollow" data-evx-month="' . esc_attr($to->format('Y-m')) . '" href="'
                . esc_url(add_query_arg(self::CALENDAR_PARAM, $to->format('Y-m')) . '#eventvox-kalender') . '">' . esc_html($text) . '</a>';
        };
        $before = $month->modify('-1 month');
        $after = $month->modify('+1 month');
        $nav = '<div class="eventvox-cal-nav">'
            . ($before >= $this_month ? $link($before, '‹ ' . wp_date('F', $before->getTimestamp(), $tz), 'eventvox-cal-prev') : '<span class="eventvox-cal-prev"></span>')
            . '<h3 class="eventvox-cal-title">' . esc_html(wp_date('F Y', $month->getTimestamp(), $tz)) . '</h3>'
            . ($after <= $last_month ? $link($after, wp_date('F', $after->getTimestamp(), $tz) . ' ›', 'eventvox-cal-next') : '<span class="eventvox-cal-next"></span>')
            . '</div>';
        // The names of the days, Monday first (1 January 2024 was a Monday)
        $head = '';
        for ($i = 0; $i < 7; $i++) {
            $head .= '<div class="eventvox-cal-head" aria-hidden="true">' . esc_html(wp_date('D', (new DateTimeImmutable('2024-01-0' . ($i + 1) . ' 12:00', $tz))->getTimestamp(), $tz)) . '</div>';
        }
        $cells = '';
        $day = $month->modify('monday this week');
        $month_end = $month->modify('last day of this month');
        $today = $now->format('Y-m-d');
        $any = false;
        while ($day <= $month_end || $day->format('N') !== '1') {
            $key = $day->format('Y-m-d');
            $inside = $day->format('Y-m') === $month->format('Y-m');
            $list = '';
            foreach ($inside ? ($by_day[$key] ?? []) : [] as $entry) {
                $event = $entry['event'];
                $sale = self::on_sale($event);
                $detail = $with_page ? EventVOX_Event_Page::url($event) : null;
                $target = $detail ?: ($sale ? self::shop_link($page, $tenant, (string) ($event['event_uuid'] ?? ''), $args) : '');
                $time = $entry['start'] ? '<span class="eventvox-cal-time">' . esc_html(wp_date('H:i', $entry['start']->getTimestamp(), $tz)) . '</span> ' : '';
                $name = esc_html($event['name'] ?? '');
                $list .= '<li>' . $time . ($target !== '' ? '<a href="' . esc_url($target) . '">' . $name . '</a>' : '<span>' . $name . '</span>') . '</li>';
            }
            $any = $any || $list !== '';
            $class = 'eventvox-cal-day' . ($inside ? '' : ' eventvox-cal-other') . ($key === $today ? ' eventvox-cal-today' : '') . ($list !== '' ? ' eventvox-cal-busy' : '');
            $cells .= '<div class="' . $class . '">'
                . ($inside ? '<span class="eventvox-cal-num"><span class="eventvox-cal-wd">' . esc_html(wp_date('D', $day->getTimestamp(), $tz)) . ' </span>'
                    . esc_html(wp_date('j', $day->getTimestamp(), $tz)) . '<span class="eventvox-cal-mon"> ' . esc_html(wp_date('M', $day->getTimestamp(), $tz)) . '</span></span>' : '')
                . ($list !== '' ? '<ul>' . $list . '</ul>' : '')
                . '</div>';
            $day = $day->modify('+1 day');
        }
        return '<div class="eventvox-cal-month" data-month="' . esc_attr($month->format('Y-m')) . '"' . ($visible ? '' : ' hidden') . '>' . $nav
            . '<div class="eventvox-cal-grid">' . $head . $cells . '</div>'
            . ($any ? '' : '<p class="eventvox-empty eventvox-cal-none">' . esc_html__('Geen events in deze maand.', 'eventvox') . '</p>')
            . '</div>';
    }

    /**
     * filter="ja": above the list a search field, and a choice of place and of month when there is more than one
     * (assets/filter.js hides what does not match; without the script all events stay)
     */
    private static function filter_bar(array $places, array $months)
    {
        wp_enqueue_script('eventvox-filter', EVENTVOX_URL . 'assets/filter.js', [], EVENTVOX_VERSION, true);
        $select = function ($class, $label, $all, array $choices) {
            if (count($choices) < 2) {
                return '';
            }
            $out = '<select class="' . esc_attr($class) . '" aria-label="' . esc_attr($label) . '"><option value="">' . esc_html($all) . '</option>';
            foreach ($choices as $value => $text) {
                $out .= '<option value="' . esc_attr((string) $value) . '">' . esc_html((string) $text) . '</option>';
            }
            return $out . '</select>';
        };
        $place_choices = array_keys($places);
        natcasesort($place_choices);
        ksort($months);
        return '<div class="eventvox-filter" role="search">'
            . '<input type="search" class="eventvox-filter-text" placeholder="' . esc_attr__('Zoek een event', 'eventvox') . '" aria-label="' . esc_attr__('Zoek een event', 'eventvox') . '">'
            . $select('eventvox-filter-place', __('Plaats', 'eventvox'), __('Alle plaatsen', 'eventvox'), array_combine($place_choices, $place_choices) ?: [])
            . $select('eventvox-filter-month', __('Maand', 'eventvox'), __('Alle maanden', 'eventvox'), $months)
            . '</div>';
    }

    /**
     * The events to choose from in a block or widget (Alleen dit event): the ones on sale now, with their date, and
     * "Alle evenementen" first. Only what EventVOX shows without logging in; on an error only "Alle evenementen".
     * @return array[] [['value' => uuid or '', 'label' => text], ...]
     */
    public static function event_choices()
    {
        $choices = [['value' => '', 'label' => __('Alle evenementen', 'eventvox')]];
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return $choices;
        }
        $answer = EventVOX_API::get('/public/shop/' . $tenant . '/events?limit=50');
        if (is_wp_error($answer)) {
            return $choices;
        }
        foreach ($answer['data'] ?? [] as $event) {
            $start = $event['startdatetime'] ?? null;
            $choices[] = ['value' => (string) ($event['event_uuid'] ?? ''),
                'label' => (string) ($event['name'] ?? '') . ($start ? ' (' . self::when($start, null, false) . ')' : '')];
        }
        return $choices;
    }

    /** "€ 3,50", or Gratis */
    private static function price($cents)
    {
        $cents = (int) $cents;
        return $cents > 0 ? '€ ' . number_format_i18n($cents / 100, 2) : __('Gratis', 'eventvox');
    }

    /** Uitverkocht, Niet te koop, or "Nog 12" when 20 or fewer are left; '' otherwise */
    private static function left(array $item)
    {
        if (empty($item['can_buy'])) {
            $text = ($item['reason'] ?? '') === 'sold_out' ? __('Uitverkocht', 'eventvox') : __('Niet te koop', 'eventvox');
            // Verkoop binnenkort (EventVOX shows types whose sale starts soon): when it starts
            if (($item['reason'] ?? '') === 'not_on_sale' && !empty($item['sale_starts_at'])) {
                /* translators: %s: date and time the sale starts */
                $text = sprintf(__('Te koop vanaf %s', 'eventvox'), self::when($item['sale_starts_at']));
                return '<span class="eventvox-meta">' . esc_html($text) . '</span>';
            }
            return '<span class="eventvox-meta eventvox-soldout">' . esc_html($text) . '</span>';
        }
        if (isset($item['available']) && $item['available'] !== null && (int) $item['available'] <= 20) {
            /* translators: %d: number left */
            return '<span class="eventvox-meta eventvox-left">' . esc_html(sprintf(__('Nog %d', 'eventvox'), (int) $item['available'])) . '</span>';
        }
        return '';
    }

    /** Ticket types or products as a list: name, a line of text, what is left, and the price on the right */
    private static function offer_list(array $items)
    {
        $out = '';
        foreach ($items as $item) {
            $out .= '<li class="eventvox-item eventvox-offer-item"><div class="eventvox-text">'
                . '<span class="eventvox-title">' . esc_html($item['name'] ?? '') . '</span>'
                . (!empty($item['description']) ? '<span class="eventvox-meta">' . esc_html(wp_trim_words($item['description'], 20)) . '</span>' : '')
                . self::left($item)
                . '</div><span class="eventvox-price">' . esc_html(self::price($item['price_cents'] ?? 0)) . '</span></li>';
        }
        return '<ul class="eventvox-list eventvox-offer-list">' . $out . '</ul>';
    }

    /**
     * Per event of the offer what a visitor without an account can buy (GET /public/shop/{tenant}/offer):
     * status buy (with the lowest price, whether a free ticket is among them, and how many are left: null when one of
     * the types has no limit), soon (the sale starts later: soon = when) or sold_out. Events with only tickets for
     * members, or none at all, are not in it; [] when EventVOX does not answer (an older EventVOX).
     * @return array event uuid => ['status' => ..., 'min' => cents|null, 'free' => bool, 'left' => int|null, 'soon' => date]
     */
    public static function offer_state($tenant)
    {
        $answer = EventVOX_API::get('/public/shop/' . $tenant . '/offer', 60);
        if (is_wp_error($answer)) {
            return [];
        }
        $out = [];
        foreach ($answer['events'] ?? [] as $event) {
            $uuid = (string) ($event['event_uuid'] ?? '');
            $types = $event['ticket_types'] ?? [];
            $buyable = array_filter($types, function ($t) { return !empty($t['can_buy']); });
            if ($buyable) {
                $paid = array_filter(array_map(function ($t) { return (int) ($t['price_cents'] ?? 0); }, $buyable));
                $left = 0;
                foreach ($buyable as $t) {
                    if (!isset($t['available']) || $t['available'] === null) {
                        $left = null;
                        break;
                    }
                    $left += max(0, (int) $t['available']);
                }
                // When the sale closes: the last end of what can be bought (null when one of them has no end)
                $ends = array_map(function ($t) { return $t['sale_ends_at'] ?? null; }, $buyable);
                $out[$uuid] = ['status' => 'buy', 'min' => $paid ? min($paid) : 0, 'free' => count($paid) < count($buyable), 'left' => $left, 'soon' => null,
                    'ends' => in_array(null, $ends, true) || in_array('', $ends, true) ? null : max($ends)];
            } elseif ($soon = array_filter(array_column(array_filter($types, function ($t) { return ($t['reason'] ?? '') === 'not_on_sale'; }), 'sale_starts_at'))) {
                $out[$uuid] = ['status' => 'soon', 'min' => null, 'free' => false, 'left' => null, 'soon' => min($soon)];
            } elseif ($types && array_filter($types, function ($t) { return ($t['reason'] ?? '') === 'sold_out'; })) {
                $out[$uuid] = ['status' => 'sold_out', 'min' => null, 'free' => false, 'left' => 0, 'soon' => null];
            }
        }
        return $out;
    }

    /**
     * Per event a line "vanaf € 3,50" (the lowest price of what can still be bought), Te koop vanaf ... or Uitverkocht,
     * and "Nog 12 tickets" when 20 or fewer are left; nothing for an event that is not in $state
     * @return array event uuid => HTML
     */
    public static function prices(array $state, $with_left = true, $with_last = true)
    {
        $out = [];
        foreach ($state as $uuid => $s) {
            if ($s['status'] === 'buy') {
                if (!$s['min']) {
                    $text = __('Gratis', 'eventvox');
                } elseif ($s['free']) {
                    /* translators: %s: lowest price, e.g. € 3,50 */
                    $text = sprintf(__('gratis, of vanaf %s', 'eventvox'), self::price($s['min']));
                } else {
                    /* translators: %s: lowest price, e.g. € 3,50 */
                    $text = sprintf(__('vanaf %s', 'eventvox'), self::price($s['min']));
                }
                $html = '<span class="eventvox-meta eventvox-from">' . esc_html($text) . '</span>';
                if ($with_left && $s['left'] !== null && $s['left'] > 0 && $s['left'] <= 20) {
                    $html .= '<span class="eventvox-badge">' . esc_html($s['left'] === 1 ? __('Nog 1 ticket', 'eventvox')
                        /* translators: %d: tickets left */
                        : sprintf(__('Nog %d tickets', 'eventvox'), $s['left'])) . '</span>';
                }
                if ($with_last && self::last_chance($s['ends'] ?? null)) {
                    $html .= '<span class="eventvox-badge eventvox-badge-last">' . esc_html__('Laatste kans', 'eventvox') . '</span>';
                }
                $out[$uuid] = $html;
            } elseif ($s['status'] === 'soon') {
                /* translators: %s: date the sale starts */
                $out[$uuid] = '<span class="eventvox-meta">' . esc_html(sprintf(__('Te koop vanaf %s', 'eventvox'), self::when($s['soon'], null, false))) . '</span>';
            } else {
                $out[$uuid] = '<span class="eventvox-meta eventvox-soldout">' . esc_html__('Uitverkocht', 'eventvox') . '</span>';
            }
        }
        return $out;
    }

    /** The top of a card (escaped HTML): a link to the shop, or without a link for an event not in the shop */
    private static function card_image($link, $html)
    {
        return $link !== '' ? '<a class="eventvox-card-image" href="' . esc_url($link) . '" tabindex="-1" aria-hidden="true">' . $html . '</a>'
            : '<span class="eventvox-card-image" aria-hidden="true">' . $html . '</span>';
    }

    /** Whether the sale closes within 48 hours (and has not closed yet) */
    private static function last_chance($ends)
    {
        if (!$ends) {
            return false;
        }
        try {
            $tz = new DateTimeZone(self::TIMEZONE);
            $left = (new DateTimeImmutable((string) $ends, $tz))->getTimestamp() - time();
        } catch (Exception $e) {
            return false;
        }
        return $left > 0 && $left <= 48 * HOUR_IN_SECONDS;
    }

    /** For the sidebar: the day and the time ("za 6 feb, 20:00"), without the year */
    private static function time_text($start, $end)
    {
        try {
            $tz = new DateTimeZone(self::TIMEZONE);
            $from = new DateTimeImmutable((string) $start, $tz);
        } catch (Exception $e) {
            return '';
        }
        $text = wp_date('D j M', $from->getTimestamp(), $tz);
        return $from->format('H:i') === '00:00' ? $text : $text . ', ' . $from->format('H:i');
    }

    /**
     * A label for an event that is near: Nu bezig (started, not over), Vandaag or Morgen (by the date in the
     * Netherlands); '' otherwise. With a page cache it is as fresh as the cached page.
     */
    public static function day_badge($start, $end)
    {
        if (!$start) {
            return '';
        }
        try {
            $tz = new DateTimeZone(self::TIMEZONE);
            $now = new DateTimeImmutable('now', $tz);
            $from = new DateTimeImmutable((string) $start, $tz);
            $until = $end ? new DateTimeImmutable((string) $end, $tz) : null;
        } catch (Exception $e) {
            return '';
        }
        if ($from <= $now && $until && $until > $now) {
            $text = __('Nu bezig', 'eventvox');
        } elseif ($from->format('Y-m-d') === $now->format('Y-m-d')) {
            $text = __('Vandaag', 'eventvox');
        } elseif ($from->format('Y-m-d') === $now->modify('+1 day')->format('Y-m-d')) {
            $text = __('Morgen', 'eventvox');
        } else {
            return '';
        }
        return '<span class="eventvox-badge eventvox-badge-day">' . esc_html($text) . '</span>';
    }

    /**
     * For an event not in the shop (alle="ja"), which has no page to go to: its description to fold open under
     * "Meer informatie" (the HTML from EventVOX, filtered again with wp_kses_post; else the plain text). '' without one.
     */
    private static function more_info(array $event)
    {
        $html = trim((string) ($event['description_html'] ?? ''));
        $body = $html !== '' ? wp_kses_post($html) : '';
        if (trim(wp_strip_all_tags($body)) === '') {
            $text = trim((string) ($event['description'] ?? ''));
            if ($text === '') {
                return '';
            }
            $body = '<p>' . nl2br(esc_html($text)) . '</p>';
        }
        return '<details class="eventvox-more"><summary>' . esc_html__('Meer informatie', 'eventvox') . '</summary>'
            . '<div class="eventvox-more-text">' . $body . '</div></details>';
    }

    /** Whether an event is in the shop: on_sale from EventVOX (alle="ja"), else every event in the list is */
    public static function on_sale(array $event)
    {
        return !array_key_exists('on_sale', $event) || !empty($event['on_sale']);
    }

    /** A tile with the day and month (an event without an image): "19" above "feb", in the accent colour */
    public static function date_tile($start, $class)
    {
        try {
            $tz = new DateTimeZone(self::TIMEZONE);
            $ts = (new DateTimeImmutable((string) $start, $tz))->getTimestamp();
        } catch (Exception $e) {
            return '';
        }
        return '<span class="eventvox-datetile ' . esc_attr($class) . '" aria-hidden="true"><span class="eventvox-datetile-day">'
            . esc_html(wp_date('j', $ts, $tz)) . '</span><span class="eventvox-datetile-month">' . esc_html(wp_date('M', $ts, $tz)) . '</span></span>';
    }

    /**
     * The events for search engines (schema.org Event as JSON-LD): name, dates, place, image, the shop link, and the
     * offer (lowest price, in stock, sold out or from when). Each event once per page, also with more lists on it.
     */
    public static function structured_data(array $events, array $state, $tenant, $page)
    {
        static $done = [];
        $tz = new DateTimeZone(self::TIMEZONE);
        $iso = function ($value) use ($tz) {
            try {
                return $value ? (new DateTimeImmutable((string) $value, $tz))->format('c') : null;
            } catch (Exception $e) {
                return null;
            }
        };
        $shop = EventVOX_API::get('/public/shop/' . $tenant);
        $organizer = !is_wp_error($shop) && !empty($shop['name']) ? ['@type' => 'Organization', 'name' => (string) $shop['name'], 'url' => home_url('/')] : null;
        $graph = [];
        foreach ($events as $event) {
            $uuid = (string) ($event['event_uuid'] ?? '');
            $start = $iso($event['startdatetime'] ?? null);
            if ($uuid === '' || isset($done[$uuid]) || !$start || trim((string) ($event['name'] ?? '')) === '') {
                continue;
            }
            $done[$uuid] = true;
            // A plain link (without the style and the way back): to this site's shop page, else to EventVOX
            $url = $page ? add_query_arg('evx_event', rawurlencode($uuid), $page) : EventVOX_Settings::app_link('shop/buy', ['t' => $tenant, 'event' => $uuid]);
            $item = ['@type' => 'Event', 'name' => (string) $event['name'], 'startDate' => $start,
                'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode'];
            // Not in the shop (alle="ja"): no link to the shop and no offer; the page of the event here when there is one
            $sale = self::on_sale($event);
            $detail = EventVOX_Event_Page::url($event);
            if ($detail || $sale) {
                $item['url'] = $detail ?: $url;
            }
            $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) ($event['description'] ?? ''))));
            if ($text !== '') {
                $item['description'] = mb_strlen($text) > 300 ? rtrim(mb_substr($text, 0, 297)) . '…' : $text;
            }
            if ($end = $iso($event['enddatetime'] ?? null)) {
                $item['endDate'] = $end;
            }
            if (!empty($event['location'])) {
                $item['location'] = ['@type' => 'Place', 'name' => (string) $event['location'], 'address' => (string) $event['location']];
            }
            if (!empty($event['image_url']) && wp_parse_url($event['image_url'], PHP_URL_SCHEME) === 'https') {
                $item['image'] = [(string) $event['image_url']];
            }
            if ($organizer) {
                $item['organizer'] = $organizer;
            }
            $s = $sale ? ($state[$uuid] ?? null) : null;
            if ($s) {
                $offer = ['@type' => 'Offer', 'url' => $url, 'priceCurrency' => 'EUR'];
                if ($s['status'] === 'buy') {
                    // The lowest price: 0 when a free ticket is among them
                    $offer['price'] = number_format(($s['free'] ? 0 : (int) $s['min']) / 100, 2, '.', '');
                    $offer['availability'] = $s['left'] !== null && $s['left'] <= 20 ? 'https://schema.org/LimitedAvailability' : 'https://schema.org/InStock';
                } elseif ($s['status'] === 'soon') {
                    $offer['availability'] = 'https://schema.org/PreOrder';
                    if ($from = $iso($s['soon'])) {
                        $offer['validFrom'] = $from;
                    }
                } else {
                    $offer['availability'] = 'https://schema.org/SoldOut';
                }
                $item['offers'] = $offer;
            }
            $graph[] = $item;
        }
        if (!$graph) {
            return '';
        }
        // JSON_HEX_TAG: no "</script>" can end the block early
        return '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }

    /** What is on sale for visitors without an account (GET /public/shop/{tenant}/offer) */
    public static function offer(array $args = [])
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        // What is left changes with every order: a short cache
        $answer = EventVOX_API::get('/public/shop/' . $tenant . '/offer', 60);
        if (is_wp_error($answer)) {
            return self::problem($answer);
        }
        $only = EventVOX_Settings::event_id($args['event'] ?? '');
        $named = $only === '' && trim((string) ($args['event_name'] ?? '')) !== '';
        if ($named) {
            // event_naam: the soonest event whose name begins with it; none on sale: the empty text
            $only = self::chosen_event(['event_name' => $args['event_name']]) ?: 'none';
        }
        $events = array_values(array_filter($answer['events'] ?? [], function ($e) use ($only) {
            return $only === '' || strtolower((string) ($e['event_uuid'] ?? '')) === $only;
        }));
        $events = array_slice($events, 0, $only === '' ? self::limit($args['limit'] ?? 5) : 1);
        $with_products = !in_array(strtolower((string) ($args['products'] ?? 'ja')), ['nee', 'no', '0', 'false', ''], true);
        // A product of an event stands with that event, the general ones (event_uuid null) at the bottom
        $products_of = function ($uuid) use ($answer, $with_products) {
            return $with_products ? array_values(array_filter($answer['products'] ?? [], function ($p) use ($uuid) {
                return ($p['event_uuid'] ?? null) === $uuid;
            })) : [];
        };
        // On the page of an event: only its own products, not the general ones
        $products = empty($args['event_products_only']) ? $products_of(null) : [];
        if (!$events && !$products) {
            return self::nothing('offer', $args, __('Er is op dit moment niets te koop.', 'eventvox'));
        }
        $page = EventVOX_Settings::page_link('shop_page');
        $label = trim((string) ($args['button'] ?? '')) ?: __('Kopen', 'eventvox');
        $content = '';
        foreach ($events as $event) {
            $uuid = (string) ($event['event_uuid'] ?? '');
            $types = $event['ticket_types'] ?? [];
            $start = $event['startdatetime'] ?? null;
            $meta = array_filter([$start ? self::when($start, $event['enddatetime'] ?? null) : '', (string) ($event['location'] ?? '')]);
            $link = self::shop_link($page, $tenant, $uuid, $args);
            $buyable = array_filter($types, function ($t) { return !empty($t['can_buy']); });
            // heading: in its place an own heading (the page of the event already says its name and date)
            $content .= '<div class="eventvox-offer-event">'
                . (isset($args['heading']) ? '<p class="eventvox-offer-name"><span class="eventvox-title">' . esc_html((string) $args['heading']) . '</span></p>'
                    : '<p class="eventvox-offer-name"><span class="eventvox-title">' . esc_html($event['name'] ?? '') . '</span>'
                    . ($meta ? '<span class="eventvox-meta">' . esc_html(implode(' · ', $meta)) . '</span>' : '') . '</p>')
                . self::offer_list(array_merge($types, $products_of($uuid)))
                . ($buyable ? self::button($link, $label) : '')
                . '</div>';
        }
        if ($products) {
            $buyable = array_filter($products, function ($p) { return !empty($p['can_buy']); });
            $content .= '<div class="eventvox-offer-event eventvox-offer-products">'
                . '<p class="eventvox-offer-name"><span class="eventvox-title">' . esc_html__('Producten', 'eventvox') . '</span></p>'
                . self::offer_list($products)
                . ($buyable ? self::button(self::shop_link($page, $tenant, '', $args), $label) : '')
                . '</div>';
        }
        if (!empty($answer['members_only'])) {
            $content .= '<p class="eventvox-meta eventvox-members">' . esc_html__('Leden zien na inloggen nog meer tickets.', 'eventvox') . '</p>';
        }
        return self::wrap('offer', $content);
    }

    public static function pickups(array $args = [])
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        $answer = EventVOX_API::get('/public/pickups/' . $tenant, 120);
        if (is_wp_error($answer)) {
            return self::problem($answer);
        }
        $rounds = array_slice($answer['rounds'] ?? [], 0, self::limit($args['limit'] ?? 5));
        // Without a page of this site: the form on its own page (pickup-embed/, light; not the admin app's pickup-signup)
        $link = EventVOX_Settings::page_link('pickup_page') ?: self::styled(EventVOX_Settings::app_link('pickup-embed/', ['tenant' => $tenant]), $args);
        if (!$rounds) {
            return self::nothing('pickup', $args, __('Er zijn op dit moment geen ophaalrondes met plaats. Kijk later nog eens.', 'eventvox'));
        }
        $items = '';
        foreach ($rounds as $round) {
            $left = (int) ($round['places_left'] ?? 0);
            $items .= '<li class="eventvox-item"><div class="eventvox-text">'
                . '<span class="eventvox-title">' . esc_html(self::when($round['starts_at'] ?? '', $round['ends_at'] ?? null)) . '</span>'
                . (!empty($round['note']) ? '<span class="eventvox-meta">' . esc_html($round['note']) . '</span>' : '')
                /* translators: %d: number of places */
                . '<span class="eventvox-meta">' . esc_html(sprintf(_n('Nog %d plaats', 'Nog %d plaatsen', $left, 'eventvox'), $left)) . '</span>'
                . '</div></li>';
        }
        $label = trim((string) ($args['button'] ?? '')) ?: __('Aanmelden', 'eventvox');
        return self::wrap('pickup', '<ul class="eventvox-list">' . $items . '</ul>' . self::button($link, $label));
    }

    public static function volunteer(array $args = [])
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        $answer = EventVOX_API::get('/public/shop/' . $tenant);
        if (is_wp_error($answer)) {
            return self::problem($answer);
        }
        if (empty($answer['volunteer_signup'])) {
            // Signing up as a volunteer is off in EventVOX: no call to action that leads nowhere
            return EventVOX_Settings::admin_notes()
                ? '<p class="eventvox-notice">' . esc_html__('EventVOX: aanmelden als vrijwilliger staat uit (Webshop > Extra).', 'eventvox') . '</p>'
                : '';
        }
        $text = trim((string) ($args['text'] ?? '')) ?: (string) ($answer['volunteer_intro'] ?? '');
        if ($text === '') {
            /* translators: %s: organisation name */
            $text = sprintf(__('Help je mee bij %s? Meld je aan als vrijwilliger.', 'eventvox'), $answer['name'] ?? '');
        }
        $back = EventVOX_Embeds::page_url();
        $link = EventVOX_Settings::page_link('volunteer_page')
            ?: self::styled(EventVOX_Settings::app_link('shop/volunteer', ['t' => $tenant] + ($back !== '' ? ['terug' => $back] : [])), $args);
        $label = trim((string) ($args['button'] ?? '')) ?: __('Word vrijwilliger', 'eventvox');
        // intro="nee": only the button (e.g. under a text of the page itself)
        $intro = self::yes($args['intro'] ?? true, true) ? '<div class="eventvox-intro">' . wpautop(esc_html($text)) . '</div>' : '';
        return self::wrap('volunteer', $intro . self::button($link, $label));
    }

    /**
     * One button to the shop, or to one event: the markup of the core Buttons block, so the theme gives it its own
     * button style (colours, font, corners)
     */
    public static function knop(array $args = [])
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        $note = self::event_note($args['event'] ?? '');
        $uuid = self::chosen_event($args, $note);
        $link = self::shop_link(EventVOX_Settings::page_link('shop_page'), $tenant, $uuid, $args, $uuid !== '' ? 'shop/buy' : 'shop/');
        $label = trim((string) ($args['text'] ?? '')) ?: __('Kaarten kopen', 'eventvox');
        // Block themes load the core button styles only for blocks on the page
        foreach (['wp-block-buttons', 'wp-block-button'] as $handle) {
            if (wp_style_is($handle, 'registered')) {
                wp_enqueue_style($handle);
            }
        }
        return $note . sprintf('<div class="wp-block-buttons eventvox-knop"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div></div>',
            esc_url($link), esc_html($label));
    }

    /** A shortcode's "ja" / "nee", or a block's or widget's boolean */
    public static function yes($value, $default)
    {
        if (is_bool($value)) {
            return $value;
        }
        $value = strtolower(trim((string) $value));
        return $value === '' ? $default : in_array($value, ['ja', 'yes', 'true', '1', 'aan'], true);
    }

    /** EventVOX's sponsor packages, highest first (0: none chosen, last and without a name of its own) */
    private static function packages()
    {
        return ['4' => __('Platinum', 'eventvox'), '3' => __('Goud', 'eventvox'), '2' => __('Zilver', 'eventvox'), '1' => __('Brons', 'eventvox')];
    }

    /** "goud, platinum" (Dutch names, English or numbers) as package keys; nothing known: every package */
    private static function package_filter($value)
    {
        $names = ['platinum' => '4', 'goud' => '3', 'gold' => '3', 'zilver' => '2', 'silver' => '2', 'brons' => '1', 'bronze' => '1'];
        $keys = [];
        foreach (preg_split('/[\s,;]+/', strtolower((string) $value), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (isset($names[$word])) {
                $keys[$names[$word]] = true;
            } elseif (in_array($word, ['0', '1', '2', '3', '4'], true)) {
                $keys[$word] = true;
            }
        }
        return $keys;
    }

    private static function sponsor(array $sponsor, $names)
    {
        $name = (string) ($sponsor['name'] ?? '');
        $logo = (string) ($sponsor['logo_url'] ?? '');
        $site = trim((string) ($sponsor['website'] ?? ''));
        // Typed in EventVOX, often without https://
        if ($site !== '' && !preg_match('#^https?://#i', $site)) {
            $site = 'https://' . $site;
        }
        $site = $site !== '' ? esc_url($site, ['http', 'https']) : '';
        $content = $logo !== '' && wp_parse_url($logo, PHP_URL_SCHEME) === 'https'
            ? '<img class="eventvox-sponsor-logo" src="' . esc_url($logo) . '" alt="' . esc_attr($name) . '" loading="lazy">'
                . ($names ? '<span class="eventvox-sponsor-name">' . esc_html($name) . '</span>' : '')
            : '<span class="eventvox-sponsor-name">' . esc_html($name) . '</span>';
        return '<li>' . ($site !== ''
            ? '<a class="eventvox-sponsor" href="' . $site . '" target="_blank" rel="sponsored noopener">' . $content . '</a>'
            : '<div class="eventvox-sponsor">' . $content . '</div>') . '</li>';
    }

    public static function sponsors(array $args = [])
    {
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            return EventVOX_Embeds::setup_hint();
        }
        $year = (int) ($args['year'] ?? 0);
        $year = $year >= 2000 && $year <= 2100 ? $year : 0;
        $answer = EventVOX_API::get('/public/sponsors/' . $tenant . ($year ? '?year=' . $year : ''));
        if (is_wp_error($answer)) {
            return self::problem($answer);
        }
        $only = self::package_filter($args['packages'] ?? '');
        $sponsors = array_values(array_filter($answer, function ($sponsor) use ($only) {
            return is_array($sponsor) && ($sponsor['name'] ?? '') !== '' && (!$only || isset($only[(string) ($sponsor['package'] ?? '0')]));
        }));
        if (!$sponsors) {
            $note = EventVOX_Settings::admin_notes()
                /* translators: %d: year */
                ? ' ' . sprintf(__('(Beheerder: EventVOX toont de sponsoren die voor %d op actief staan, bij Sponsoring.)', 'eventvox'), $year ?: (int) wp_date('Y'))
                : '';
            return self::nothing('sponsors', $args, __('Er staan nog geen sponsoren op de lijst.', 'eventvox'), $note);
        }
        // Only those with a logo (alleen_logos="ja"): a row of logos without names in between
        if (self::yes($args['logos_only'] ?? false, false)) {
            $sponsors = array_values(array_filter($sponsors, function ($sponsor) {
                return wp_parse_url((string) ($sponsor['logo_url'] ?? ''), PHP_URL_SCHEME) === 'https';
            }));
        }
        // Highest package first, then by name
        usort($sponsors, function ($a, $b) {
            return ((int) ($b['package'] ?? 0) - (int) ($a['package'] ?? 0)) ?: strnatcasecmp((string) $a['name'], (string) $b['name']);
        });
        // At most aantal="12" (the highest packages first), e.g. a short selection on the home page; 0 or empty: all
        $max = (int) ($args['limit'] ?? 0);
        if ($max > 0) {
            $sponsors = array_slice($sponsors, 0, min(200, $max));
        }
        $names = self::yes($args['names'] ?? false, false);
        if (!self::yes($args['group'] ?? true, true)) {
            return self::wrap('sponsors', '<ul class="eventvox-sponsor-grid">' . implode('', array_map(function ($sponsor) use ($names) {
                return self::sponsor($sponsor, $names);
            }, $sponsors)) . '</ul>');
        }
        $groups = [];
        foreach ($sponsors as $sponsor) {
            $groups[(string) ($sponsor['package'] ?? '0')][] = $sponsor;
        }
        $packages = self::packages();
        $out = '';
        foreach ($groups as $key => $group) {
            // Without a package: no heading when it is the only group, else "Sponsoren" after the packages
            $heading = $packages[$key] ?? (count($groups) > 1 ? __('Sponsoren', 'eventvox') : '');
            $out .= ($heading !== '' ? '<h3 class="eventvox-sponsors-heading">' . esc_html($heading) . '</h3>' : '')
                . '<ul class="eventvox-sponsor-grid eventvox-sponsor-grid-' . esc_attr($key) . '">'
                . implode('', array_map(function ($sponsor) use ($names) {
                    return self::sponsor($sponsor, $names);
                }, $group)) . '</ul>';
        }
        return self::wrap('sponsors', $out);
    }
}
