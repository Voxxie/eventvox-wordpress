<?php
/**
 * Hulpmiddelen > Sitegezondheid: a test whether this site reaches EventVOX and the organisation is found. It asks
 * EventVOX right then (not from the cache), and tells when EventVOX could last not be reached (the site then shows the
 * last known events, EventVOX_API::fallback).
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Health
{
    public static function init()
    {
        add_filter('site_status_tests', function ($tests) {
            $tests['direct']['eventvox'] = ['label' => __('Koppeling met EventVOX', 'eventvox'), 'test' => [__CLASS__, 'test']];
            return $tests;
        });
    }

    public static function test()
    {
        $settings = '<p><a href="' . esc_url(admin_url('options-general.php?page=eventvox')) . '">' . esc_html__('Naar de instellingen van EventVOX', 'eventvox') . '</a></p>';
        $result = [
            'label' => __('De site is gekoppeld aan EventVOX', 'eventvox'),
            'status' => 'good',
            'badge' => ['label' => 'EventVOX', 'color' => 'blue'],
            'description' => '',
            'actions' => $settings,
            'test' => 'eventvox',
        ];
        $tenant = EventVOX_Settings::tenant();
        if ($tenant === '') {
            $result['status'] = 'recommended';
            $result['label'] = __('EventVOX is nog niet ingesteld', 'eventvox');
            $result['description'] = '<p>' . esc_html__('Vul bij Instellingen > EventVOX de organisatie in, dan tonen de shortcodes en blokken je events.', 'eventvox') . '</p>';
            return $result;
        }
        $url = untrailingslashit(EventVOX_Settings::get('api_url')) . '/public/shop/' . $tenant . '/events?limit=1';
        $started = microtime(true);
        $response = wp_remote_get($url, ['timeout' => 8, 'headers' => ['Accept' => 'application/json'],
            'user-agent' => 'EventVOX-WordPress/' . EVENTVOX_VERSION . '; ' . home_url('/')]);
        $ms = (int) round((microtime(true) - $started) * 1000);
        $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
        $body = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
        if ($status === 200 && is_array($body)) {
            /* translators: %d: milliseconds */
            $result['description'] = '<p>' . esc_html(sprintf(__('EventVOX antwoordde in %d ms en de organisatie is gevonden.', 'eventvox'), $ms)) . '</p>';
            return $result;
        }
        $result['status'] = 'critical';
        if ($status === 404) {
            $result['label'] = __('EventVOX kent de ingestelde organisatie niet', 'eventvox');
            $result['description'] = '<p>' . esc_html__('Kijk bij Instellingen > EventVOX of de organisatie goed is ingevuld (kopieer hem uit EventVOX).', 'eventvox') . '</p>';
            return $result;
        }
        $error = is_wp_error($response) ? $response->get_error_message() : sprintf('HTTP %d', $status);
        $result['label'] = __('De site kan EventVOX niet bereiken', 'eventvox');
        /* translators: %s: the error */
        $result['description'] = '<p>' . esc_html(sprintf(__('Fout: %s.', 'eventvox'), $error)) . '</p><p>'
            . esc_html__('Bezoekers zien zolang de events die de site de afgelopen week het laatst van EventVOX kreeg (als die er zijn). Blijft dit zo, vraag je hostingpartij dan of de server verbinding mag maken met EventVOX.', 'eventvox') . '</p>';
        $problem = get_option(EventVOX_API::PROBLEM);
        if (is_array($problem) && !empty($problem['at'])) {
            /* translators: %s: date and time */
            $result['description'] .= '<p>' . esc_html(sprintf(__('Gemerkt sinds: %s.', 'eventvox'), wp_date('j F Y H:i', (int) $problem['at']))) . '</p>';
        }
        return $result;
    }
}
