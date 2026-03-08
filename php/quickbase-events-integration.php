<?php
/**
 * Quickbase → WordPress Events Integration
 *
 * Provides helper functions and shortcodes for displaying
 * Quickbase event data stored in ACF fields on WordPress posts.
 *
 * Usage:
 *   - Copy into your child theme's functions.php
 *     OR add as a lightweight custom plugin.
 *
 * Requires:
 *   - Advanced Custom Fields (ACF) plugin
 *   - ACF field group matching the field keys below
 *
 * @author  Alan Lytle <alytle@thearcoregon.org>
 * @license MIT
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// Field key constants — update these to match your ACF field names
// ---------------------------------------------------------------------------
define( 'ARC_QB_EVENT_ID',               'qb_event_id' );
define( 'ARC_QB_EVENT_TITLE',            'event_title' );
define( 'ARC_QB_EVENT_START_TIME',       'event_start_time' );
define( 'ARC_QB_EVENT_END_TIME',         'event_end_time' );
define( 'ARC_QB_EVENT_TRAINERS',         'event_trainers' );
define( 'ARC_QB_EVENT_COST',             'event_cost' );
define( 'ARC_QB_EVENT_REGISTRATION_URL', 'event_registration_url' );
define( 'ARC_QB_EVENT_DESCRIPTION_HTML', 'event_description_html' );

// ---------------------------------------------------------------------------
// Helper functions
// ---------------------------------------------------------------------------

/**
 * Retrieve a single ACF field value for the current or specified post.
 *
 * @param string   $field_key  ACF field name/key.
 * @param int|null $post_id    Post ID (defaults to current post).
 * @return mixed               Field value, or empty string if not found.
 */
function arc_td_get_field_value( $field_key, $post_id = null ) {
    if ( ! function_exists( 'get_field' ) ) {
        return '';
    }
    $post_id = $post_id ?? get_the_ID();
    return get_field( $field_key, $post_id ) ?? '';
}

/**
 * Format a stored date/time string for display.
 *
 * @param string $datetime_value  Raw value from ACF (expects Y-m-d H:i:s or similar).
 * @param string $format          PHP date() format string.
 * @return string                 Formatted date/time, or empty string on failure.
 */
function arc_td_format_datetime( $datetime_value, $format = 'F j, Y \a\t g:i a' ) {
    if ( empty( $datetime_value ) ) {
        return '';
    }
    $timestamp = strtotime( $datetime_value );
    return $timestamp ? date_i18n( $format, $timestamp ) : '';
}

/**
 * Return a formatted cost string.
 * Outputs "Free" when cost is zero/empty, otherwise prefixes with "$".
 *
 * @param string|int|float $cost_value  Raw cost value from ACF.
 * @return string
 */
function arc_td_format_cost( $cost_value ) {
    if ( empty( $cost_value ) || (float) $cost_value === 0.0 ) {
        return 'Free';
    }
    return '$' . number_format( (float) $cost_value, 2 );
}

// ---------------------------------------------------------------------------
// Shortcodes
// ---------------------------------------------------------------------------

/**
 * [arc_training_cost] shortcode
 * Outputs the formatted event cost for the current post.
 *
 * Example: [arc_training_cost]
 */
function arc_td_sc_cost( $atts ) {
    $cost = arc_td_get_field_value( ARC_QB_EVENT_COST );
    return esc_html( arc_td_format_cost( $cost ) );
}
add_shortcode( 'arc_training_cost', 'arc_td_sc_cost' );

/**
 * [arc_training_date] shortcode
 * Outputs the formatted event start date/time.
 *
 * Attributes:
 *   format  — PHP date() format (default: 'F j, Y \a\t g:i a')
 *
 * Example: [arc_training_date format="M d, Y"]
 */
function arc_td_sc_date( $atts ) {
    $atts = shortcode_atts( [ 'format' => 'F j, Y \a\t g:i a' ], $atts );
    $start = arc_td_get_field_value( ARC_QB_EVENT_START_TIME );
    return esc_html( arc_td_format_datetime( $start, $atts['format'] ) );
}
add_shortcode( 'arc_training_date', 'arc_td_sc_date' );

/**
 * [arc_training_description] shortcode
 * Outputs the HTML event description stored from Quickbase.
 * NOTE: content is NOT escaped so Quickbase HTML renders correctly.
 * Ensure your sync process sanitizes this field before storing it.
 *
 * Example: [arc_training_description]
 */
function arc_td_sc_description( $atts ) {
    $html = arc_td_get_field_value( ARC_QB_EVENT_DESCRIPTION_HTML );
    // wp_kses_post strips disallowed tags while preserving safe HTML.
    return wp_kses_post( $html );
}
add_shortcode( 'arc_training_description', 'arc_td_sc_description' );

/**
 * [arc_training_registration_button] shortcode
 * Outputs a registration link button.
 *
 * Attributes:
 *   label  — Button label text (default: 'Register Now')
 *
 * Example: [arc_training_registration_button label="Sign Up"]
 */
function arc_td_sc_registration_button( $atts ) {
    $atts = shortcode_atts( [ 'label' => 'Register Now' ], $atts );
    $url  = arc_td_get_field_value( ARC_QB_EVENT_REGISTRATION_URL );
    if ( empty( $url ) ) {
        return '';
    }
    $url   = esc_url( $url );
    $label = esc_html( $atts['label'] );
    return "<a href=\"{$url}\" class=\"arc-registration-button\" target=\"_blank\" rel=\"noopener noreferrer\">{$label}</a>";
}
add_shortcode( 'arc_training_registration_button', 'arc_td_sc_registration_button' );
