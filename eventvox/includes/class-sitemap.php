<?php
/**
 * The pages of the events (EventVOX_Event_Page) in the sitemap of WordPress (wp-sitemap.xml), so search engines find
 * them. Loaded only when WordPress has sitemaps (5.5+) and a page for the events is chosen.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Sitemap extends WP_Sitemaps_Provider
{
    public function __construct()
    {
        $this->name = 'eventvox';
        $this->object_type = 'eventvox';
    }

    public function get_url_list($page_num, $object_subtype = '')
    {
        $urls = [];
        foreach (EventVOX_Event_Page::events() as $event) {
            $url = EventVOX_Event_Page::url($event);
            if ($url) {
                $urls[] = ['loc' => $url];
            }
        }
        return $urls;
    }

    public function get_max_num_pages($object_subtype = '')
    {
        return 1;
    }
}
