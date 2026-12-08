<?php
/**
 * Plugin Name: Upcoming Events
 * Description: Events post type, Event Details block, and configurable rolling-date Query Loop.
 * Version: 1.1.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Text Domain: upcoming-events
 */
if (!defined('ABSPATH')) { exit; }

function ue_register_event_type() {
    register_post_type('ue_event', [
        'labels' => [ 'name' => 'Events', 'singular_name' => 'Event', 'add_new_item' => 'Add New Event', 'edit_item' => 'Edit Event' ],
        'public' => true, 'show_in_rest' => true, 'has_archive' => false,
        'rewrite' => ['slug' => 'events'], 'menu_icon' => 'dashicons-calendar-alt',
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields'],
    ]);
    foreach (['ue_event_date', 'ue_event_time', 'ue_event_location'] as $key) {
        register_post_meta('ue_event', $key, [
            'single' => true, 'type' => 'string', 'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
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
register_activation_hook(__FILE__, function () { ue_register_event_type(); flush_rewrite_rules(); });
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');

add_action('add_meta_boxes_ue_event', function () {
    add_meta_box('ue_details', 'Event Details', function ($post) {
        wp_nonce_field('ue_save_event', 'ue_event_nonce');
        foreach ([ 'ue_event_date' => ['Date', 'date'], 'ue_event_time' => ['Time', 'time'], 'ue_event_location' => ['Location', 'text'] ] as $key => $field) {
            printf('<p><label for="%1$s"><strong>%2$s</strong></label><br><input style="width:100%%" id="%1$s" name="%1$s" type="%3$s" value="%4$s"></p>', esc_attr($key), esc_html($field[0]), esc_attr($field[1]), esc_attr(get_post_meta($post->ID, $key, true)));
        }
    }, 'ue_event', 'normal', 'high');
});
add_action('save_post_ue_event', function ($post_id) {
    if (!isset($_POST['ue_event_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ue_event_nonce'])), 'ue_save_event')) return;
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) return;
    foreach (['ue_event_date', 'ue_event_time', 'ue_event_location'] as $key) {
        if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) continue;
        $value = sanitize_text_field(wp_unslash($_POST[$key]));
        if ($key === 'ue_event_date' && $value !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone());
            if (!$date || $date->format('Y-m-d') !== $value) continue;
        }
        if ($key === 'ue_event_time' && $value !== '' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $value)) continue;
        if ($value === '') delete_post_meta($post_id, $key);
        else update_post_meta($post_id, $key, $value);
    }
});

function ue_render_event_details($attributes, $content, $block) {
    $id = isset($block->context['postId']) ? absint($block->context['postId']) : 0;
    if (!$id || get_post_type($id) !== 'ue_event') return '';
    $date = get_post_meta($id, 'ue_event_date', true);
    $time = get_post_meta($id, 'ue_event_time', true);
    $location = get_post_meta($id, 'ue_event_location', true);
    $pieces = [];
    if (($attributes['showDate'] ?? true) && $date) {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
        if ($d && $d->format('Y-m-d') === $date) $pieces[] = '<span class="ue-date"><time datetime="' . esc_attr($date) . '">' . esc_html(wp_date(get_option('date_format'), $d->getTimestamp())) . '</time></span>';
    }
    if (($attributes['showTime'] ?? true) && $time) {
        $t = DateTimeImmutable::createFromFormat('!H:i', $time, wp_timezone());
        $pieces[] = '<span class="ue-time">' . esc_html($t ? wp_date(get_option('time_format'), $t->getTimestamp()) : $time) . '</span>';
    }
    if (($attributes['showLocation'] ?? true) && $location) $pieces[] = '<span class="ue-location">' . esc_html($location) . '</span>';
    return $pieces ? '<div class="wp-block-upcoming-events-details ue-event-details">' . implode('<span class="ue-separator" aria-hidden="true"> · </span>', $pieces) . '</div>' : '';
}

add_action('enqueue_block_editor_assets', function () {
    wp_enqueue_script('ue-editor', plugins_url('editor.js', __FILE__), [ 'wp-blocks', 'wp-dom-ready', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-hooks', 'wp-server-side-render' ], '1.1.0', true);
});

function ue_offset_date($offset, $unit) {
    $offset = max(-36500, min(36500, (int) $offset));
    if (!in_array($unit, ['days', 'months', 'years'], true)) $unit = 'days';
    $today = new DateTimeImmutable('today', wp_timezone());
    if (!$offset) return $today->format('Y-m-d');
    return $today->modify(sprintf('%+d %s', $offset, $unit))->format('Y-m-d');
}
add_filter('query_loop_block_query_vars', function ($query, $block) {
    error_log('UPCOMING EVENTS FILTER EXECUTED');
    error_log(print_r($block->parsed_block['attrs']['query'] ?? [], true));
    
    if (($block->parsed_block['attrs']['namespace'] ?? '') !== 'upcoming-events/upcoming') return $query;
    $settings = $block->parsed_block['attrs']['query'] ?? [];
    $start = ue_offset_date($settings['ueStartOffset'] ?? 0, $settings['ueStartUnit'] ?? 'days');
    $end = ue_offset_date($settings['ueEndOffset'] ?? 2, $settings['ueEndUnit'] ?? 'years');
    $query['post_type'] = 'ue_event';
    $query['post_status'] = 'publish';
    $query['meta_query'] = [[ 'key' => 'ue_event_date', 'value' => [$start, $end], 'compare' => 'BETWEEN', 'type' => 'DATE' ]];
    $query['meta_key'] = 'ue_event_date';
    $query['orderby'] = 'meta_value';
    $query['order'] = 'ASC';
    if ($start > $end) $query['post__in'] = [0];
    return $query;
}, 10, 2);
