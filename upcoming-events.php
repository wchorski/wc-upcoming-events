<?php
/**
 * Plugin Name: Upcoming Events
 * Author: William Chorski (MOEITS)
 * Description: Events post type, Event Details block, and configurable rolling-date Query Loop.
 * Version: 0.3.2
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Text Domain: upcoming-events
 */
if (!defined('ABSPATH')) { exit; }

function ue_register_event_type() {
    register_post_type('ue_event', [
        'labels' => [ 'name' => 'Events', 'singular_name' => 'Event', 'add_new_item' => 'Add New Event', 'edit_item' => 'Edit Event' ],
        'public' => true, 'show_in_rest' => true, 'has_archive' => false,
        'rewrite' => ['slug' => 'events'], 
        'menu_icon' => 'dashicons-calendar-alt',
        'menu_position' => 20.5,
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields'],
    ]);
    foreach (['ue_event_date', 'ue_event_time', 'ue_event_location'] as $key) {
        register_post_meta('ue_event', $key, [
            'single' => true, 'type' => 'string', 'show_in_rest' => true,
            // 'sanitize_callback' => 'sanitize_text_field',
            'sanitize_callback' => function ($value, $meta_key) {
                $value = sanitize_text_field($value);
                if ($meta_key === 'ue_event_date' && $value !== '') {
                    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone());
                    if (!$d || $d->format('Y-m-d') !== $value) return '';
                }
                if ($meta_key === 'ue_event_time' && $value !== '' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $value)) return '';
                return $value;
            },
            'auth_callback' => function ($allowed, $meta_key, $post_id) { return current_user_can('edit_post', $post_id); },
        ]);
    }
    register_block_type('upcoming-events/details', [
        'api_version' => 2,
        'title' => 'Event Details', 'category' => 'widgets', 'icon' => 'calendar-alt',
        'description' => 'Display event date, time and location in a Query Loop or single event.',
        'attributes' => [
            'showDate' => ['type' => 'boolean', 'default' => true],
            'showTime' => ['type' => 'boolean', 'default' => true],
            'showLocation' => ['type' => 'boolean', 'default' => true],
        ],
        'uses_context' => ['postId', 'postType'],
        'render_callback' => 'ue_render_event_details',
    ]);
}
add_action('init', 'ue_register_event_type');
add_action('init', function () {
    if (!function_exists('register_block_template')) return; // WP < 6.7

    register_block_template('upcoming-events//single-ue_event', [
        'title'       => 'Single Event',
        'description' => 'Displays one event with its date, time and location.',
        'content'     => file_get_contents(__DIR__ . '/templates/single-ue_event.html'),
    ]);
});
register_activation_hook(__FILE__, function () { ue_register_event_type(); flush_rewrite_rules(); });
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');

// add_action('add_meta_boxes_ue_event', function () {
//     add_meta_box('ue_details', 'Event Details', function ($post) {
//         wp_nonce_field('ue_save_event', 'ue_event_nonce');
//         foreach ([ 'ue_event_date' => ['Date', 'date'], 'ue_event_time' => ['Time', 'time'], 'ue_event_location' => ['Location', 'text'] ] as $key => $field) {
//             printf('<p><label for="%1$s"><strong>%2$s</strong></label><br><input style="width:100%%" id="%1$s" name="%1$s" type="%3$s" value="%4$s"></p>', esc_attr($key), esc_html($field[0]), esc_attr($field[1]), esc_attr(get_post_meta($post->ID, $key, true)));
//         }
//     }, 'ue_event', 'normal', 'high');
// });
// add_action('save_post_ue_event', function ($post_id) {
//     if (!isset($_POST['ue_event_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ue_event_nonce'])), 'ue_save_event')) return;
//     if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) return;
//     foreach (['ue_event_date', 'ue_event_time', 'ue_event_location'] as $key) {
//         if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) continue;
//         $value = sanitize_text_field(wp_unslash($_POST[$key]));
//         if ($key === 'ue_event_date' && $value !== '') {
//             $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone());
//             if (!$date || $date->format('Y-m-d') !== $value) continue;
//         }
//         if ($key === 'ue_event_time' && $value !== '' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $value)) continue;
//         if ($value === '') delete_post_meta($post_id, $key);
//         else update_post_meta($post_id, $key, $value);
//     }
// });

function ue_render_event_details($attributes, $content, $block) {
    $id = !empty($block->context['postId']) ? absint($block->context['postId']) : (int) get_the_ID();
    if (!$id || get_post_type($id) !== 'ue_event') return '';

    $date     = get_post_meta($id, 'ue_event_date', true);
    $time     = get_post_meta($id, 'ue_event_time', true);
    $location = get_post_meta($id, 'ue_event_location', true);

    // Row 1: calendar icon + date/time
    $icon  = '';
    $lines = [];

    if (($attributes['showDate'] ?? true) && $date) {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
        if ($d && $d->format('Y-m-d') === $date) {
            $ts      = $d->getTimestamp();
            $lines[] = '<div class="ue-date"><time datetime="' . esc_attr($date) . '">' . esc_html(wp_date(get_option('date_format'), $ts)) . '</time></div>';
            $icon    = '<div class="ue-cal-icon" aria-hidden="true">'
                     . '<span class="ue-cal-month">' . esc_html(wp_date('M', $ts)) . '</span>'
                     . '<span class="ue-cal-day">' . esc_html(wp_date('j', $ts)) . '</span>'
                     . '</div>';
        }
    }
    if (($attributes['showTime'] ?? true) && $time) {
        $t       = DateTimeImmutable::createFromFormat('!H:i', $time, wp_timezone());
        $lines[] = '<div class="ue-time">' . esc_html($t ? wp_date(get_option('time_format'), $t->getTimestamp()) : $time) . '</div>';
    }

    $rows = '';
    if ($lines) {
        $rows .= '<div class="ue-row">'
               . '<div class="ue-icon-col">' . $icon . '</div>'
               . '<div class="ue-text-col">' . implode('', $lines) . '</div>'
               . '</div>';
    }

    // Row 2: pin + location
    if (($attributes['showLocation'] ?? true) && $location) {
        $pin = '<svg class="ue-pin" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
             . '<path fill="currentColor" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z"/>'
             . '</svg>';
        $rows .= '<div class="ue-row">'
               . '<div class="ue-icon-col">' . $pin . '</div>'
               . '<div class="ue-text-col"><address class="ue-location">' . esc_html($location) . '</address></div>'
               . '</div>';
    }

    if (!$rows) return '';

    return '<div class="wp-block-upcoming-events-details ue-event-details">' . $rows . '</div>';
}

add_action('enqueue_block_editor_assets', function () {
    wp_enqueue_script('ue-editor', plugins_url('editor.js', __FILE__), [ 'wp-blocks', 'wp-dom-ready', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-hooks', 'wp-server-side-render', 'wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-data', 'wp-core-data' ], '1.1.0', true);
});
add_action('enqueue_block_assets', function () {
    wp_enqueue_style('ue-style', plugins_url('styles.css', __FILE__), [], '1.1.0');
});

function ue_offset_date($offset, $unit) {
    $offset = max(-36500, min(36500, (int) $offset));
    if (!in_array($unit, ['days', 'months', 'years'], true)) $unit = 'days';
    $today = new DateTimeImmutable('today', wp_timezone());
    if (!$offset) return $today->format('Y-m-d');
    return $today->modify(sprintf('%+d %s', $offset, $unit))->format('Y-m-d');
}

add_filter('query_loop_block_query_vars', function ($query, $block) {
    $settings = $block->context['query'] ?? [];

    // Variation's custom keys are the marker; `namespace` isn't in context.
    if (!isset($settings['ueStartOffset']) && !isset($settings['ueEndOffset'])) {
        return $query;
    }

    $start = ue_offset_date($settings['ueStartOffset'] ?? 0, $settings['ueStartUnit'] ?? 'days');
    $end   = ue_offset_date($settings['ueEndOffset'] ?? 2, $settings['ueEndUnit'] ?? 'years');

    $order = strtolower($settings['order'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

    $query['post_type']   = 'ue_event';
    $query['post_status'] = 'publish';
    unset($query['meta_key']);
    $query['meta_query']  = [
        'relation' => 'AND',
        'ue_date'  => [
            'key'     => 'ue_event_date',
            'value'   => [$start, $end],
            'compare' => 'BETWEEN',
            'type'    => 'DATE',
        ],
        // Includes events with no time set, while still allowing sort by time.
        [
            'relation' => 'OR',
            'ue_time'  => ['key' => 'ue_event_time', 'compare' => 'EXISTS', 'type' => 'TIME'],
            [ 'key' => 'ue_event_time', 'compare' => 'NOT EXISTS' ],
        ],
    ];
    $query['orderby'] = ['ue_date' => $order, 'ue_time' => $order];
    if ($start > $end) $query['post__in'] = [0];

    return $query;
}, 10, 2);
// for non-block themes just inject this just above content of any single.php template
// add_filter('the_content', function ($content) {
//     if (!is_singular('ue_event') || !in_the_loop() || !is_main_query()) {
//         return $content;
//     }
//     return do_blocks('<!-- wp:upcoming-events/details /-->') . $content;
// });
add_filter('the_content', function ($content) {
    if (!is_singular('ue_event') || get_queried_object_id() !== get_the_ID()) {
        return $content;
    }
    return do_blocks('<!-- wp:upcoming-events/details /-->') . $content;
}, 20);