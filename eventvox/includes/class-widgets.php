<?php
/**
 * Classic widgets (Weergave > Widgets, also in the block widget editor under "Verouderde widget"): Aanbod, Komende events,
 * Pick-Up rondes, Vrijwilliger worden, Sponsoren and Aftellen. Each shows a title and the list of EventVOX_Lists.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Widgets
{
    public static function init()
    {
        add_action('widgets_init', function () {
            register_widget('EventVOX_Widget_Offer');
            register_widget('EventVOX_Widget_Events');
            register_widget('EventVOX_Widget_Pickups');
            register_widget('EventVOX_Widget_Volunteer');
            register_widget('EventVOX_Widget_Sponsors');
            register_widget('EventVOX_Widget_Countdown');
        });
    }
}

abstract class EventVOX_Widget extends WP_Widget
{
    /** [field => [label, default, type]]; type number, text, textarea or event (a choice of the events on sale) */
    abstract protected function fields();

    abstract protected function content(array $instance);

    public function widget($args, $instance)
    {
        $instance = $this->with_defaults($instance);
        $content = $this->content($instance);
        if ($content === '') {
            return;
        }
        echo $args['before_widget'];
        $title = apply_filters('widget_title', $instance['title'], $instance, $this->id_base);
        if ($title !== '') {
            echo $args['before_title'] . esc_html($title) . $args['after_title'];
        }
        echo $content; // Escaped in EventVOX_Lists
        echo $args['after_widget'];
    }

    public function form($instance)
    {
        $instance = $this->with_defaults($instance);
        foreach ($this->fields() as $key => [$label, $default, $type]) {
            $id = $this->get_field_id($key);
            $name = $this->get_field_name($key);
            if ($type === 'check') {
                // A checkbox: the label after it, as WordPress does
                echo '<p><input class="checkbox" type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="1"' . checked($instance[$key] === '1', true, false) . '> '
                    . '<label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></p>';
                continue;
            }
            echo '<p><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
            if ($type === 'event') {
                $choices = EventVOX_Lists::event_choices();
                if ($instance[$key] !== '' && !in_array($instance[$key], array_column($choices, 'value'), true)) {
                    $choices[] = ['value' => $instance[$key], 'label' => __('Eerder gekozen evenement (nu niet te koop)', 'eventvox')];
                }
                echo ' <select class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
                foreach ($choices as $choice) {
                    echo '<option value="' . esc_attr($choice['value']) . '"' . selected($instance[$key], $choice['value'], false) . '>' . esc_html($choice['label']) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'view') {
                echo ' <select class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
                foreach (EventVOX_Lists::event_view_choices() as $choice) {
                    echo '<option value="' . esc_attr($choice['value']) . '"' . selected($instance[$key], $choice['value'], false) . '>' . esc_html($choice['label']) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'columns') {
                echo ' <select class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
                foreach (EventVOX_Lists::column_choices() as $choice) {
                    echo '<option value="' . esc_attr($choice['value']) . '"' . selected((string) $instance[$key], $choice['value'], false) . '>' . esc_html($choice['label']) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'align') {
                echo ' <select class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
                foreach (EventVOX_Lists::button_align_choices() as $choice) {
                    echo '<option value="' . esc_attr($choice['value']) . '"' . selected($instance[$key], $choice['value'], false) . '>' . esc_html($choice['label']) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'textarea') {
                echo '<textarea class="widefat" rows="4" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">' . esc_textarea($instance[$key]) . '</textarea>';
            } elseif ($type === 'number') {
                echo ' <input class="tiny-text" type="number" min="1" max="20" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($instance[$key]) . '">';
            } else {
                echo '<input class="widefat" type="text" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($instance[$key]) . '">';
            }
            echo '</p>';
        }
        if (EventVOX_Settings::tenant() === '') {
            echo '<p class="description"><a href="' . esc_url(admin_url('options-general.php?page=eventvox')) . '">' . esc_html__('Vul eerst het organisatie-ID in.', 'eventvox') . '</a></p>';
        }
        return '';
    }

    public function update($new, $old)
    {
        $out = [];
        foreach ($this->fields() as $key => [, $default, $type]) {
            if ($type === 'check') {
                // Not ticked: not sent at all
                $out[$key] = !empty($new[$key]) ? '1' : '';
                continue;
            }
            $value = $new[$key] ?? $default;
            if ($type === 'event') {
                $value = sanitize_text_field($value);
                $out[$key] = EventVOX_Settings::is_uuid($value) ? strtolower($value) : '';
                continue;
            }
            if ($type === 'columns') {
                $value = (int) $value;
                $out[$key] = $value >= 1 && $value <= 4 ? (string) $value : '';
                continue;
            }
            if ($type === 'align') {
                $value = sanitize_text_field($value);
                $out[$key] = in_array($value, ['midden', 'rechts'], true) ? $value : 'links';
                continue;
            }
            if ($type === 'view') {
                $out[$key] = EventVOX_Lists::event_view(sanitize_text_field($value));
                continue;
            }
            $out[$key] = $type === 'number' ? max(1, min(20, (int) $value)) : ($type === 'textarea' ? sanitize_textarea_field($value) : sanitize_text_field($value));
        }
        return $out;
    }

    private function with_defaults($instance)
    {
        $out = [];
        foreach ($this->fields() as $key => [, $default]) {
            $out[$key] = isset($instance[$key]) ? $instance[$key] : $default;
        }
        return $out;
    }
}

class EventVOX_Widget_Events extends EventVOX_Widget
{
    public function __construct()
    {
        parent::__construct('eventvox_events', __('EventVOX: Komende events', 'eventvox'),
            ['description' => __('De komende events uit je EventVOX-webshop.', 'eventvox'), 'show_instance_in_rest' => true]);
    }

    protected function fields()
    {
        return [
            'title' => [__('Titel', 'eventvox'), __('Komende events', 'eventvox'), 'text'],
            'event' => [__('Alleen dit evenement', 'eventvox'), '', 'event'],
            'all' => [__('Ook events zonder tickets (als agenda)', 'eventvox'), '', 'check'],
            'no_tickets_text' => [__('Tekst bij een event zonder tickets (bijv. Vrij toegankelijk)', 'eventvox'), '', 'text'],
            'hide_soldout' => [__('Uitverkochte events niet tonen', 'eventvox'), '', 'check'],
            // Turned off by ticking, so a widget saved before keeps them
            'no_label_left' => [__('Geen label Nog 12 tickets', 'eventvox'), '', 'check'],
            'no_label_last' => [__('Geen label Laatste kans', 'eventvox'), '', 'check'],
            'no_label_day' => [__('Geen label Nu bezig / Vandaag / Morgen', 'eventvox'), '', 'check'],
            'no_date_tile' => [__('Geen datumvlak bij een event zonder afbeelding', 'eventvox'), '', 'check'],
            'no_event_page' => [__('Rechtstreeks naar de webshop, niet naar de pagina van het event', 'eventvox'), '', 'check'],
            'exclude' => [__('Niet tonen: evenementen waarvan de naam begint met (of hun ID), met komma\'s', 'eventvox'), '', 'text'],
            'view' => [__('Weergave', 'eventvox'), 'lijst', 'view'],
            'buy_text' => [__('Kaarten: tekst van de knop (leeg: Kopen)', 'eventvox'), '', 'text'],
            'soldout_text' => [__('Kaarten: tekst als het uitverkocht is (leeg: Bekijken)', 'eventvox'), '', 'text'],
            'columns' => [__('Kaarten naast elkaar', 'eventvox'), '', 'columns'],
            'button_align' => [__('Plaats van de knop naar de webshop', 'eventvox'), 'links', 'align'],
            'limit' => [__('Aantal events', 'eventvox'), 5, 'number'],
            'button' => [__('Tekst van de knop', 'eventvox'), __('Naar de webshop', 'eventvox'), 'text'],
            'empty' => [__('Tekst als er niets te koop is (leeg: standaard)', 'eventvox'), '', 'text'],
        ];
    }

    protected function content(array $instance)
    {
        return EventVOX_Lists::events([
            'label_left' => empty($instance['no_label_left']),
            'label_last' => empty($instance['no_label_last']),
            'label_day' => empty($instance['no_label_day']),
            'date_tile' => empty($instance['no_date_tile']),
            'event_page' => empty($instance['no_event_page']),
        ] + $instance);
    }
}

class EventVOX_Widget_Offer extends EventVOX_Widget
{
    public function __construct()
    {
        parent::__construct('eventvox_offer', __('EventVOX: Aanbod', 'eventvox'),
            ['description' => __('Wat er nog te koop is: tickets met prijs en beschikbaarheid, met een knop om te kopen.', 'eventvox'), 'show_instance_in_rest' => true]);
    }

    protected function fields()
    {
        return [
            'title' => [__('Titel', 'eventvox'), __('Tickets', 'eventvox'), 'text'],
            'event' => [__('Evenement', 'eventvox'), '', 'event'],
            'limit' => [__('Aantal events', 'eventvox'), 3, 'number'],
            'button' => [__('Tekst van de knop', 'eventvox'), __('Kopen', 'eventvox'), 'text'],
        ];
    }

    protected function content(array $instance)
    {
        // A sidebar: the tickets only
        return EventVOX_Lists::offer(['event' => $instance['event'], 'limit' => $instance['limit'], 'button' => $instance['button'], 'products' => 'nee']);
    }
}

class EventVOX_Widget_Pickups extends EventVOX_Widget
{
    public function __construct()
    {
        parent::__construct('eventvox_pickups', __('EventVOX: Pick-Up rondes', 'eventvox'),
            ['description' => __('De Pick-Up rondes die nog plaats hebben, met een aanmeldknop.', 'eventvox'), 'show_instance_in_rest' => true]);
    }

    protected function fields()
    {
        return [
            'title' => [__('Titel', 'eventvox'), __('Pick-Up', 'eventvox'), 'text'],
            'limit' => [__('Aantal rondes', 'eventvox'), 5, 'number'],
            'button' => [__('Tekst van de knop', 'eventvox'), __('Aanmelden', 'eventvox'), 'text'],
        ];
    }

    protected function content(array $instance)
    {
        return EventVOX_Lists::pickups($instance);
    }
}

class EventVOX_Widget_Volunteer extends EventVOX_Widget
{
    public function __construct()
    {
        parent::__construct('eventvox_volunteer', __('EventVOX: Vrijwilliger worden', 'eventvox'),
            ['description' => __('Een oproep om vrijwilliger te worden, met een aanmeldknop.', 'eventvox'), 'show_instance_in_rest' => true]);
    }

    protected function fields()
    {
        return [
            'title' => [__('Titel', 'eventvox'), __('Vrijwilliger worden', 'eventvox'), 'text'],
            'text' => [__('Tekst (leeg: de tekst uit EventVOX)', 'eventvox'), '', 'textarea'],
            'button' => [__('Tekst van de knop', 'eventvox'), __('Word vrijwilliger', 'eventvox'), 'text'],
        ];
    }

    protected function content(array $instance)
    {
        return EventVOX_Lists::volunteer($instance);
    }
}

class EventVOX_Widget_Sponsors extends EventVOX_Widget
{
    public function __construct()
    {
        parent::__construct('eventvox_sponsors', __('EventVOX: Sponsoren', 'eventvox'),
            ['description' => __('De logo\'s van je sponsoren van dit jaar, met een link naar hun site.', 'eventvox'), 'show_instance_in_rest' => true]);
    }

    protected function fields()
    {
        return [
            'title' => [__('Titel', 'eventvox'), __('Onze sponsoren', 'eventvox'), 'text'],
            'packages' => [__('Alleen deze pakketten (bijv. goud, platinum; leeg: alle)', 'eventvox'), '', 'text'],
        ];
    }

    protected function content(array $instance)
    {
        // A sidebar: one grid of logos, highest package first, without headings
        return EventVOX_Lists::sponsors(['packages' => $instance['packages'], 'group' => false]);
    }
}

class EventVOX_Widget_Countdown extends EventVOX_Widget
{
    public function __construct()
    {
        parent::__construct('eventvox_countdown', __('EventVOX: Aftellen', 'eventvox'),
            ['description' => __('Aftellen tot een event of tot de start van de kaartverkoop.', 'eventvox'), 'show_instance_in_rest' => true]);
    }

    protected function fields()
    {
        return [
            'title' => [__('Titel', 'eventvox'), '', 'text'],
            'event' => [__('Evenement (leeg: het eerstvolgende)', 'eventvox'), '', 'event'],
            'sale' => [__('Aftellen tot de kaartverkoop (niet tot het event)', 'eventvox'), '', 'check'],
            'no_seconds' => [__('Zonder seconden', 'eventvox'), '', 'check'],
            'button' => [__('Tekst van de knop', 'eventvox'), __('Kaarten kopen', 'eventvox'), 'text'],
            'done_text' => [__('Tekst als het zover is (leeg: standaard)', 'eventvox'), '', 'text'],
        ];
    }

    protected function content(array $instance)
    {
        return EventVOX_Countdown::render(['event' => $instance['event'], 'until' => !empty($instance['sale']) ? 'verkoop' : 'start',
            'seconds' => empty($instance['no_seconds']), 'button' => $instance['button'], 'done_text' => $instance['done_text']]);
    }
}
