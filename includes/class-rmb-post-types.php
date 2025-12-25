<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Custom_Post_Types {

    public static function init() : void {
        add_action( 'init', [ __CLASS__, 'register_post_types' ] );
        add_action( 'init', [ __CLASS__, 'register_meta' ] );
    }

    public static function register_post_types() : void {
        register_post_type(
            'rmb_subscription',
            [
                'labels' => [
                    'name'          => __( 'Subscription Types', 'rm-booking' ),
                    'singular_name' => __( 'Subscription Type', 'rm-booking' ),
                ],
                'public'       => false,
                'show_ui'      => true,
                'show_in_menu' => true,
                'menu_position'=> 25,
                'menu_icon'    => 'dashicons-update',
                'supports'     => [ 'title', 'editor', 'excerpt' ],
                'show_in_rest' => true,
            ]
        );

        register_post_type(
            'rmb_package',
            [
                'labels' => [
                    'name'          => __( 'Packages', 'rm-booking' ),
                    'singular_name' => __( 'Package', 'rm-booking' ),
                ],
                'public'       => false,
                'show_ui'      => true,
                'show_in_menu' => true,
                'menu_position'=> 26,
                'menu_icon'    => 'dashicons-archive',
                'supports'     => [ 'title' ],
                'show_in_rest' => true,
            ]
        );

        register_post_type(
            'rmb_customization',
            [
                'labels' => [
                    'name'          => __( 'Customizations', 'rm-booking' ),
                    'singular_name' => __( 'Customization', 'rm-booking' ),
                ],
                'public'       => false,
                'show_ui'      => true,
                'show_in_menu' => true,
                'menu_position'=> 27,
                'menu_icon'    => 'dashicons-art',
                'supports'     => [ 'title', 'excerpt' ],
                'show_in_rest' => true,
            ]
        );

        register_post_type(
            'rmb_booking',
            [
                'labels' => [
                    'name'          => __( 'Bookings', 'rm-booking' ),
                    'singular_name' => __( 'Booking', 'rm-booking' ),
                ],
                'public'       => false,
                'show_ui'      => true,
                'show_in_menu' => true,
                'menu_position'=> 28,
                'menu_icon'    => 'dashicons-forms',
                'supports'     => [ 'title' ],
                'capability_type' => 'post',
                'map_meta_cap'    => true,
                'show_in_rest'    => false,
            ]
        );
    }

    public static function register_meta() : void {
        register_post_meta(
            'rmb_subscription',
            'rmb_subscription_frequency',
            [
                'type'         => 'string',
                'single'       => true,
                'default'      => 'weekly',
                'show_in_rest' => true,
                'sanitize_callback' => function ( $value ) {
                    $allowed = [ 'weekly', 'one_off' ];
                    return in_array( $value, $allowed, true ) ? $value : 'weekly';
                },
            ]
        );

        register_post_meta(
            'rmb_subscription',
            'rmb_subscription_billing_cycle',
            [
                'type'         => 'string',
                'single'       => true,
                'default'      => 'one_time',
                'show_in_rest' => true,
                'sanitize_callback' => function ( $value ) {
                    $allowed = [ 'weekly', 'monthly', 'yearly', 'one_time' ];
                    return in_array( $value, $allowed, true ) ? $value : 'one_time';
                },
            ]
        );

        $package_string_fields = [
            'rmb_package_weight_label'   => '',
            'rmb_package_billing_type'   => 'weekly',
            'rmb_package_description'    => '',
        ];

        foreach ( $package_string_fields as $key => $default ) {
            register_post_meta(
                'rmb_package',
                $key,
                [
                    'type'         => 'string',
                    'single'       => true,
                    'default'      => $default,
                    'show_in_rest' => true,
                ]
            );
        }

        $package_numeric_fields = [
            'rmb_package_subscription_id' => 0,
            'rmb_package_weight_kg'       => 0,
            'rmb_package_price_total'     => 0,
            'rmb_package_price_per_kg'    => 0,
        ];

        foreach ( $package_numeric_fields as $key => $default ) {
            register_post_meta(
                'rmb_package',
                $key,
                [
                    'type'         => 'number',
                    'single'       => true,
                    'default'      => $default,
                    'show_in_rest' => true,
                ]
            );
        }

        register_post_meta(
            'rmb_customization',
            'rmb_customization_price',
            [
                'type'         => 'number',
                'single'       => true,
                'default'      => 0,
                'show_in_rest' => true,
            ]
        );

        register_post_meta(
            'rmb_customization',
            'rmb_customization_unit',
            [
                'type'         => 'string',
                'single'       => true,
                'default'      => 'per_kg',
                'show_in_rest' => true,
            ]
        );

        $booking_string_fields = [
            'rmb_booking_first_name' => '',
            'rmb_booking_last_name'  => '',
            'rmb_booking_email'      => '',
            'rmb_booking_phone'      => '',
            'rmb_booking_street'     => '',
            'rmb_booking_suburb'     => '',
            'rmb_booking_state'      => '',
            'rmb_booking_country'    => '',
            'rmb_booking_pickup_time'=> '',
            'rmb_booking_status'     => 'pending',
            'rmb_booking_notes'      => '',
            'rmb_booking_turnaround' => '',
            'rmb_booking_weight_label' => '',
            'rmb_booking_billing_type' => '',
            'rmb_booking_billing_cycle'=> 'one_time',
        ];

        foreach ( $booking_string_fields as $key => $default ) {
            register_post_meta(
                'rmb_booking',
                $key,
                [
                    'type'         => 'string',
                    'single'       => true,
                    'default'      => $default,
                    'show_in_rest' => false,
                ]
            );
        }

        $booking_numeric_fields = [
            'rmb_booking_package_id'      => 0,
            'rmb_booking_subscription_id' => 0,
            'rmb_booking_weight_kg'       => 0,
            'rmb_booking_zone_fee'        => 0,
            'rmb_booking_base_price'      => 0,
            'rmb_booking_custom_price'    => 0,
            'rmb_booking_total_price'     => 0,
            'rmb_booking_photo_id'        => 0,
        ];

        foreach ( $booking_numeric_fields as $key => $default ) {
            register_post_meta(
                'rmb_booking',
                $key,
                [
                    'type'         => 'number',
                    'single'       => true,
                    'default'      => $default,
                    'show_in_rest' => false,
                ]
            );
        }

        register_post_meta(
            'rmb_booking',
            'rmb_booking_pickup_date',
            [
                'type'         => 'string',
                'single'       => true,
                'default'      => '',
                'show_in_rest' => false,
            ]
        );

        register_post_meta(
            'rmb_booking',
            'rmb_booking_customizations',
            [
                'type'         => 'array',
                'single'       => true,
                'default'      => [],
                'show_in_rest' => false,
            ]
        );

        register_post_meta(
            'rmb_booking',
            'rmb_booking_next_invoice_date',
            [
                'type'         => 'string',
                'single'       => true,
                'default'      => '',
                'show_in_rest' => false,
            ]
        );

        register_post_meta(
            'rmb_booking',
            'rmb_booking_last_invoice_sent',
            [
                'type'         => 'string',
                'single'       => true,
                'default'      => '',
                'show_in_rest' => false,
            ]
        );
    }
}
