<?php
/**
 * The public EventVOX API (no login), called from this server, not from the visitor's browser. Answers are kept a few
 * minutes in a transient, so a busy page does not ask EventVOX for every visitor; a failure is kept one minute. When
 * EventVOX cannot be reached the last good answer of the past week is used, so the site keeps showing the events.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_API
{
    const PREFIX = 'eventvox_api_';

    /**
     * GET a path of the API, e.g. /public/pickups/{tenant}. Returns the decoded JSON array or a WP_Error (code
     * eventvox_http with the status in its data, or the transport error).
     */
    public static function get($path, $ttl = 300)
    {
        $url = untrailingslashit(EventVOX_Settings::get('api_url')) . $path;
        $key = self::PREFIX . md5($url);
        $cached = get_transient($key);
        if (is_array($cached)) {
            return isset($cached['error']) ? self::fallback($key, new WP_Error('eventvox_http', $cached['error'], ['status' => $cached['status']])) : $cached['body'];
        }

        $response = wp_remote_get($url, [
            'timeout' => 8,
            'headers' => ['Accept' => 'application/json'],
            'user-agent' => 'EventVOX-WordPress/' . EVENTVOX_VERSION . '; ' . home_url('/'),
        ]);
        if (is_wp_error($response)) {
            set_transient($key, ['error' => $response->get_error_message(), 'status' => 0], MINUTE_IN_SECONDS);
            self::problem($response->get_error_message());
            return self::fallback($key, $response);
        }
        $status = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($status !== 200 || !is_array($body)) {
            $message = is_array($body) && isset($body['error']) ? (string) $body['error'] : sprintf('HTTP %d', $status);
            set_transient($key, ['error' => $message, 'status' => $status], MINUTE_IN_SECONDS);
            $error = new WP_Error('eventvox_http', $message, ['status' => $status]);
            if (!self::is_answer($error)) {
                self::problem($message);
            }
            return self::fallback($key, $error);
        }
        set_transient($key, ['body' => $body], $ttl);
        // The last good answer, for when EventVOX cannot be reached (fallback); a week at most
        set_transient(self::PREFIX . 'last_' . md5($url), $body, WEEK_IN_SECONDS);
        if (get_option(self::PROBLEM)) {
            delete_option(self::PROBLEM);
        }
        return $body;
    }

    /** Where the last time EventVOX could not be reached is kept (for Sitegezondheid); gone after the next good answer */
    const PROBLEM = 'eventvox_api_problem';

    /** Whether the last answer was an older copy, because EventVOX could not be reached */
    public static $stale = false;

    /**
     * An error that is an answer of EventVOX itself (400, 403, 404: not there, not allowed) and not a failure to reach
     * it: then the old copy is no good (an event that is gone must not come back)
     */
    private static function is_answer(WP_Error $error)
    {
        $status = (int) (($error->get_error_data() ?: [])['status'] ?? 0);
        return $status >= 400 && $status < 500 && $status !== 408 && $status !== 429;
    }

    /** EventVOX did not answer (timeout, no connection, 5xx): the last good answer of the past week if there is one */
    private static function fallback($key, WP_Error $error)
    {
        if (self::is_answer($error)) {
            return $error;
        }
        $last = get_transient(self::PREFIX . 'last_' . substr($key, strlen(self::PREFIX)));
        if (!is_array($last)) {
            return $error;
        }
        self::$stale = true;
        return $last;
    }

    /** The first failure is kept (Sitegezondheid tells since when); written once, not on every failure */
    private static function problem($message)
    {
        if (get_option(self::PROBLEM)) {
            return;
        }
        update_option(self::PROBLEM, ['at' => time(), 'error' => substr((string) $message, 0, 200)], true);
    }

    public static function is_not_found($error)
    {
        return is_wp_error($error) && (int) (($error->get_error_data() ?: [])['status'] ?? 0) === 404;
    }

    /** Forget every cached answer (after changing the settings, and on uninstall) */
    public static function flush()
    {
        global $wpdb;
        $like = $wpdb->esc_like('_transient_' . self::PREFIX) . '%';
        $timeouts = $wpdb->esc_like('_transient_timeout_' . self::PREFIX) . '%';
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $timeouts));
        delete_option(self::PROBLEM);
        // With an object cache the transients are not in the options table: they run out by themselves within minutes
    }
}
