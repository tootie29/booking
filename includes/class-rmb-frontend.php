<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Frontend {

    public static function init() : void {
        add_shortcode( 'rm_booking_form', [ __CLASS__, 'render_form' ] );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
    }

    public static function enqueue_assets() : void {
        if ( ! self::should_enqueue_assets() ) {
            return;
        }

        self::enqueue_dependencies();
    }

    public static function render_form() : string {
        self::enqueue_dependencies();
        ob_start();
        include RM_BOOKING_PATH . 'templates/booking-form.php';
        return (string) ob_get_clean();
    }

    private static function should_enqueue_assets() : bool {
        if ( is_admin() ) {
            return false;
        }

        $post = get_post();
        $should_enqueue = false;

        if ( $post && ( is_singular( $post->post_type ) || is_front_page() ) ) {
            $should_enqueue = self::content_has_shortcode( $post, 'rm_booking_form' );
        }

        /**
         * Allow forcing the booking assets on arbitrary templates (Elementor, custom loops, etc).
         */
        return (bool) apply_filters( 'rmb_booking_should_enqueue_assets', $should_enqueue, $post );
    }

    private static function content_has_shortcode( \WP_Post $post, string $shortcode ) : bool {
        if ( has_shortcode( $post->post_content ?? '', $shortcode ) ) {
            return true;
        }

        // Elementor stores builder content in meta, so search there too.
        $elementor_data = get_post_meta( $post->ID, '_elementor_data', true );
        if ( $elementor_data && false !== strpos( $elementor_data, $shortcode ) ) {
            return true;
        }

        return false;
    }

    private static function enqueue_dependencies() : void {
        if ( ! wp_script_is( 'rm-booking-form', 'enqueued' ) ) {
            wp_enqueue_style( 'rm-booking-form', RM_BOOKING_URL . 'assets/css/booking-form.css', [], RM_BOOKING_VERSION );
            wp_enqueue_script( 'rm-booking-form', RM_BOOKING_URL . 'assets/js/booking-form.js', [ 'wp-element' ], RM_BOOKING_VERSION, true );
        }

        wp_localize_script(
            'rm-booking-form',
            'RMBookingData',
            [
                'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
                'nonce'        => wp_create_nonce( 'rm_booking_submit' ),
                'subscriptions'=> self::build_subscription_payload(),
                'customizations' => get_customizations(),
                'suburbs'      => get_service_suburbs(),
                'turnaround'   => __( 'Typical turnaround: 1–3 days (excluding weekends)', 'rm-booking' ),
                'supportEmail' => get_option( 'admin_email' ),
                'strings'      => [
                    'success' => __( 'Thank you! Your booking has been received.', 'rm-booking' ),
                    'error'   => __( 'Something went wrong. Please try again.', 'rm-booking' ),
                ],
            ]
        );
    }

    private static function build_subscription_payload() : array {
        $subscriptions = get_subscription_types();
        $packages      = get_packages();

        return array_map( function( $subscription ) use ( $packages ) {
            $subscription['packages'] = array_values( array_filter( $packages, function( $package ) use ( $subscription ) {
                return (int) $package['subscription'] === (int) $subscription['id'];
            } ) );
            return $subscription;
        }, $subscriptions );
    }
}
