<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Fetch post meta with a default fallback.
 */
function get_meta( int $post_id, string $key, $default = '' ) {
    $value = get_post_meta( $post_id, $key, true );

    if ( '' === $value || null === $value ) {
        return $default;
    }

    return $value;
}

/**
 * Return all subscription types with their metadata.
 */
function get_subscription_types( array $extra_args = [] ) : array {
    $args = wp_parse_args(
        $extra_args,
        [
            'post_type'      => 'rmb_subscription',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ]
    );

    $query = new \WP_Query( $args );
    $subscriptions = [];

    foreach ( $query->posts as $post ) {
        $raw_description = $post->post_excerpt ?: $post->post_content;
        $subscriptions[] = [
            'id'          => $post->ID,
            'title'       => $post->post_title,
            'description' => apply_filters( 'the_content', $raw_description ),
            'frequency'   => get_meta( $post->ID, 'rmb_subscription_frequency', 'weekly' ),
            'billing_cycle'=> get_meta( $post->ID, 'rmb_subscription_billing_cycle', 'one_time' ),
        ];
    }

    return $subscriptions;
}

/**
 * Return packages optionally filtered by subscription.
 */
function get_packages( array $extra_args = [] ) : array {
    $args = wp_parse_args(
        $extra_args,
        [
            'post_type'      => 'rmb_package',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ]
    );

    $query = new \WP_Query( $args );
    $packages = [];

    foreach ( $query->posts as $post ) {
        $packages[] = normalize_package( $post->ID );
    }

    return $packages;
}

/**
 * Normalize package metadata.
 */
function normalize_package( int $post_id ) : array {
    $weight_label = get_meta( $post_id, 'rmb_package_weight_label', '' );
    $weight_kg    = (float) get_meta( $post_id, 'rmb_package_weight_kg', 0 );

    if ( $weight_kg <= 0 && preg_match( '/([0-9]+(?:\\.[0-9]+)?)/', $weight_label, $matches ) ) {
        $weight_kg = (float) $matches[1];
    }

    return [
        'id'            => $post_id,
        'title'         => get_the_title( $post_id ),
        'subscription'  => absint( get_meta( $post_id, 'rmb_package_subscription_id', 0 ) ),
        'weight_label'  => $weight_label,
        'weight_kg'     => $weight_kg,
        'price_total'   => (float) get_meta( $post_id, 'rmb_package_price_total', 0 ),
        'price_per_kg'  => (float) get_meta( $post_id, 'rmb_package_price_per_kg', 0 ),
        'billing_type'  => get_meta( $post_id, 'rmb_package_billing_type', 'weekly' ),
        'description'   => get_meta( $post_id, 'rmb_package_description', '' ),
    ];
}

/**
 * Return available customizations.
 */
function get_customizations() : array {
    $query = new \WP_Query(
        [
            'post_type'      => 'rmb_customization',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ]
    );

    $items = [];

    foreach ( $query->posts as $post ) {
        $items[] = [
            'id'          => $post->ID,
            'title'       => $post->post_title,
            'description' => $post->post_excerpt ?: $post->post_content,
            'price'       => (float) get_meta( $post->ID, 'rmb_customization_price', 0 ),
            'unit'        => get_meta( $post->ID, 'rmb_customization_unit', 'per_kg' ),
        ];
    }

    return $items;
}

/**
 * List of supported suburbs from Laundry Pickup.
 */
function get_service_suburbs() : array {
    return [
        'Allambie Heights', 'Artarmon', 'Avalon', 'Balgowlah', 'Balgowlah Heights',
        'Bayview', 'Beacon Hill', 'Belrose', 'Bilgola', 'Brookvale', 'Cammeray',
        'Castle Cove', 'Castlecrag', 'Chatswood', 'Chatswood West', 'Church Point',
        'Clontarf', 'Collaroy', 'Cremorne', 'Cremorne Point', 'Cromer', 'Crows Nest',
        'Curl Curl', 'Davidson', 'Dee Why', 'Duffys Forest', 'East Killara',
        'East Lindfield', 'Elanora Heights', 'Fairlight', 'Forestville',
        'Frenchs Forest', 'Freshwater', 'Gordon', 'Ingleside', 'Killara',
        'Killarney Heights', 'Kirribilli', 'Kurraba Point', 'Lavender Bay',
        'Lindfield', 'Manly', 'Manly Vale', 'McMahons Point', 'Middle Cove',
        'Milsons Point', 'Mona Vale', 'Mosman', 'Naremburn', 'Narrabeen',
        'Narraweena', 'Neutral Bay', 'Newport', 'North Balgowlah', 'North Curl Curl',
        'North Manly', 'North Narrabeen', 'North Sydney', 'North Willoughby',
        'Northbridge', 'Oxford Falls', 'Palm Beach', 'Pymble', 'Queenscliff',
        'Roseville', 'Roseville Chase', 'Seaforth', 'St Ives', 'St Ives Chase',
        'St Leonards', 'Terrey Hills', 'Warriewood', 'Waverton', 'Wheeler Heights',
        'Willoughby', 'Willoughby East', 'Wollstonecraft',
    ];
}

function format_price( float $amount ) : string {
    return '$' . number_format_i18n( $amount, 2 );
}

function sanitize_checkbox_array( $items ) : array {
    if ( ! is_array( $items ) ) {
        return [];
    }

    return array_map( 'absint', $items );
}
