<?php
/**
 * Block patterns (block editor > + > Patronen > EventVOX): ready-made layouts of the EventVOX blocks with a heading
 * and a line of text, to insert and then change. Only core blocks and this plugin's blocks, so they work in any theme.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EventVOX_Patterns
{
    const CATEGORY = 'eventvox';

    public static function init()
    {
        add_action('init', [__CLASS__, 'register'], 20);
    }

    /** A heading, an optional line of text and blocks, as block markup */
    private static function section($heading, $text, $blocks)
    {
        return '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">' . esc_html($heading) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n"
            . ($text !== '' ? '<!-- wp:paragraph -->' . "\n" . '<p>' . esc_html($text) . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n" : '')
            . $blocks;
    }

    /** An EventVOX block with its settings (the block's attributes) */
    private static function block($name, array $attributes = [])
    {
        return '<!-- wp:eventvox/' . $name . ($attributes ? ' ' . wp_json_encode($attributes) : '') . ' /-->' . "\n\n";
    }

    /** name => [title, description, content] */
    public static function patterns()
    {
        return [
            'agenda' => [__('EventVOX: agenda met zoeken', 'eventvox'),
                __('Alle komende events als kaarten, ook zonder tickets, met zoeken en een keuze van plaats en maand.', 'eventvox'),
                self::section(__('Agenda', 'eventvox'), __('Zoek een event of kies een plaats of maand.', 'eventvox'),
                    self::block('events', ['view' => 'kaarten', 'all' => true, 'filter' => true, 'columns' => '3']))],
            'kalender' => [__('EventVOX: kalender', 'eventvox'),
                __('De komende events per maand in een kalender.', 'eventvox'),
                self::section(__('Kalender', 'eventvox'), '', self::block('events', ['view' => 'kalender', 'all' => true]))],
            'voorpagina' => [__('EventVOX: voorpagina', 'eventvox'),
                __('Aftellen tot het volgende event en daaronder de eerstvolgende drie als kaarten.', 'eventvox'),
                self::section(__('Binnenkort', 'eventvox'), '', self::block('aftellen'))
                . self::section(__('Komende events', 'eventvox'), '', self::block('events', ['view' => 'kaarten', 'limit' => 3, 'columns' => '3', 'button_align' => 'midden']))],
            'terugblik' => [__('EventVOX: terugblik', 'eventvox'),
                __('De events die voorbij zijn, de laatste eerst.', 'eventvox'),
                self::section(__('Terugblik', 'eventvox'), __('Dit hebben we eerder georganiseerd.', 'eventvox'),
                    self::block('events', ['view' => 'kaarten', 'past' => true, 'limit' => 12, 'columns' => '3']))],
            'sponsoren' => [__('EventVOX: sponsoren', 'eventvox'),
                __('De logo\'s van de sponsoren van dit jaar, per pakket.', 'eventvox'),
                self::section(__('Met dank aan onze sponsoren', 'eventvox'), '', self::block('sponsoren'))],
            'meedoen' => [__('EventVOX: vrijwilliger worden', 'eventvox'),
                __('Een oproep om vrijwilliger te worden, met de knop om je aan te melden.', 'eventvox'),
                self::section(__('Doe mee', 'eventvox'), '', self::block('vrijwilliger-worden'))],
        ];
    }

    public static function register()
    {
        if (!function_exists('register_block_pattern') || !function_exists('register_block_pattern_category')) {
            return;
        }
        register_block_pattern_category(self::CATEGORY, ['label' => 'EventVOX']);
        foreach (self::patterns() as $name => [$title, $description, $content]) {
            register_block_pattern('eventvox/' . $name, [
                'title' => $title,
                'description' => $description,
                'categories' => [self::CATEGORY],
                'keywords' => ['eventvox'],
                'content' => $content,
            ]);
        }
    }
}
