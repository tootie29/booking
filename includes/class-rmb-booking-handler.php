<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Booking_Handler {

    public static function init() : void {
        add_action( 'wp_ajax_rm_booking_submit', [ __CLASS__, 'handle_submit' ] );
        add_action( 'wp_ajax_nopriv_rm_booking_submit', [ __CLASS__, 'handle_submit' ] );
    }

    public static function handle_submit() : void {
        check_ajax_referer( 'rm_booking_submit', 'nonce' );

        $required = [ 'subscription_id', 'first_name', 'last_name', 'email', 'street', 'suburb', 'state', 'country', 'pickup_date', 'pickup_time' ];

        foreach ( $required as $field ) {
            if ( empty( $_POST[ $field ] ) ) {
                wp_send_json_error( [ 'message' => __( 'Required fields are missing.', 'rm-booking' ) ], 400 );
            }
        }

        $subscription_id = absint( $_POST['subscription_id'] );
        $package_id      = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;
        $billing_cycle   = get_post_meta( $subscription_id, 'rmb_subscription_billing_cycle', true ) ?: 'one_time';
        $subscription_requires_package = self::subscription_has_packages( $subscription_id );
        $package         = $package_id ? normalize_package( $package_id ) : null;

        if ( $subscription_requires_package ) {
            if ( ! $package_id || empty( $package['id'] ) || (int) $package['subscription'] !== $subscription_id ) {
                wp_send_json_error( [ 'message' => __( 'Invalid package selected.', 'rm-booking' ) ], 400 );
            }
        } else {
            $package = self::build_subscription_placeholder( $subscription_id );
            $package_id = 0;
        }

        $customizations = sanitize_checkbox_array( $_POST['customizations'] ?? [] );

        $weight_kg   = (float) $package['weight_kg'];
        if ( $weight_kg <= 0 ) {
            $weight_kg = 1;
        }
        $base_price  = (float) $package['price_total'];
        $custom_cost = self::calculate_customization_total( $customizations, $weight_kg );
        $zone_fee    = apply_filters( 'rmb_zone_fee', 0, sanitize_text_field( wp_unslash( $_POST['suburb'] ) ) );
        $total       = $base_price + $custom_cost + (float) $zone_fee;

        $post_title = sprintf(
            '%1$s %2$s - %3$s',
            sanitize_text_field( wp_unslash( $_POST['first_name'] ) ),
            sanitize_text_field( wp_unslash( $_POST['last_name'] ) ),
            sanitize_text_field( wp_unslash( $_POST['pickup_date'] ) )
        );

        $booking_id = wp_insert_post(
            [
                'post_type'   => 'rmb_booking',
                'post_status' => 'publish',
                'post_title'  => $post_title,
            ]
        );

        if ( is_wp_error( $booking_id ) ) {
            wp_send_json_error( [ 'message' => __( 'Unable to save booking.', 'rm-booking' ) ], 500 );
        }

        $meta_map = [
            'rmb_booking_subscription_id' => $subscription_id,
            'rmb_booking_package_id'      => $package_id,
            'rmb_booking_customizations'  => $customizations,
            'rmb_booking_first_name'      => sanitize_text_field( wp_unslash( $_POST['first_name'] ) ),
            'rmb_booking_last_name'       => sanitize_text_field( wp_unslash( $_POST['last_name'] ) ),
            'rmb_booking_email'           => sanitize_email( wp_unslash( $_POST['email'] ) ),
            'rmb_booking_phone'           => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
            'rmb_booking_street'          => sanitize_text_field( wp_unslash( $_POST['street'] ) ),
            'rmb_booking_suburb'          => sanitize_text_field( wp_unslash( $_POST['suburb'] ) ),
            'rmb_booking_state'           => sanitize_text_field( wp_unslash( $_POST['state'] ) ),
            'rmb_booking_country'         => sanitize_text_field( wp_unslash( $_POST['country'] ) ),
            'rmb_booking_pickup_date'     => sanitize_text_field( wp_unslash( $_POST['pickup_date'] ) ),
            'rmb_booking_pickup_time'     => sanitize_text_field( wp_unslash( $_POST['pickup_time'] ) ),
            'rmb_booking_notes'           => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
            'rmb_booking_weight_label'    => $package['weight_label'],
            'rmb_booking_weight_kg'       => $weight_kg,
            'rmb_booking_billing_type'    => $package['billing_type'],
            'rmb_booking_billing_cycle'   => $billing_cycle,
            'rmb_booking_zone_fee'        => $zone_fee,
            'rmb_booking_base_price'      => $base_price,
            'rmb_booking_custom_price'    => $custom_cost,
            'rmb_booking_total_price'     => $total,
        ];

        foreach ( $meta_map as $key => $value ) {
            update_post_meta( $booking_id, $key, $value );
        }

        if ( ! empty( $_POST['turnaround'] ) ) {
            update_post_meta( $booking_id, 'rmb_booking_turnaround', sanitize_text_field( wp_unslash( $_POST['turnaround'] ) ) );
        }

        if ( ! empty( $_FILES['photo'] ) && ! empty( $_FILES['photo']['name'] ) ) {
            $photo_id = self::handle_photo_upload( $_FILES['photo'] );
            if ( $photo_id ) {
                update_post_meta( $booking_id, 'rmb_booking_photo_id', $photo_id );
            }
        }

        if ( self::is_recurring_cycle( $billing_cycle ) ) {
            $next_invoice = self::calculate_next_invoice_date( sanitize_text_field( wp_unslash( $_POST['pickup_date'] ) ), $billing_cycle );
            update_post_meta( $booking_id, 'rmb_booking_next_invoice_date', $next_invoice );
        }

        Emailer::send_admin_booking_notification( $booking_id );
        Emailer::send_customer_booking_notification( $booking_id );

        wp_send_json_success( [ 'booking_id' => $booking_id ] );
    }

    private static function calculate_customization_total( array $customizations, float $weight_kg ) : float {
        if ( empty( $customizations ) ) {
            return 0.0;
        }

        $total = 0.0;
        foreach ( $customizations as $customization_id ) {
            $price = (float) get_post_meta( $customization_id, 'rmb_customization_price', true );
            $unit  = get_post_meta( $customization_id, 'rmb_customization_unit', true );
            if ( 'flat' === $unit ) {
                $total += $price;
            } else {
                $total += $price * $weight_kg;
            }
        }

        return $total;
    }

    private static function handle_photo_upload( array $file ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $result = wp_handle_upload( $file, [ 'test_form' => false ] );

        if ( isset( $result['error'] ) ) {
            return false;
        }

        $filetype = wp_check_filetype( $result['file'], null );

        $attachment = [
            'post_mime_type' => $filetype['type'],
            'post_title'     => sanitize_file_name( $result['file'] ),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $attach_id = wp_insert_attachment( $attachment, $result['file'] );

        if ( is_wp_error( $attach_id ) ) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attach_data = wp_generate_attachment_metadata( $attach_id, $result['file'] );
        wp_update_attachment_metadata( $attach_id, $attach_data );

        return $attach_id;
    }

    private static function subscription_has_packages( int $subscription_id ) : bool {
        if ( ! $subscription_id ) {
            return false;
        }

        $query = new \WP_Query(
            [
                'post_type'      => 'rmb_package',
                'posts_per_page' => 1,
                'post_status'    => 'publish',
                'fields'         => 'ids',
                'meta_query'     => [
                    [
                        'key'   => 'rmb_package_subscription_id',
                        'value' => $subscription_id,
                    ],
                ],
            ]
        );

        return ! empty( $query->posts );
    }

    private static function build_subscription_placeholder( int $subscription_id ) : array {
        $subscription = get_post( $subscription_id );

        return [
            'id'           => 0,
            'title'        => $subscription ? $subscription->post_title : __( 'Custom Package', 'rm-booking' ),
            'subscription' => $subscription_id,
            'weight_label' => '',
            'weight_kg'    => 1,
            'price_total'  => 0,
            'price_per_kg' => 0,
            'billing_type' => get_meta( $subscription_id, 'rmb_subscription_frequency', 'one_off' ),
            'description'  => '',
        ];
    }

    private static function is_recurring_cycle( string $cycle ) : bool {
        return in_array( $cycle, [ 'weekly', 'monthly', 'yearly' ], true );
    }

    public static function calculate_next_invoice_date( string $start_date, string $cycle ) : string {
        try {
            $timezone = wp_timezone();
            $date = new \DateTime( $start_date ?: 'now', $timezone );
        } catch ( \Exception $e ) {
            $date = new \DateTime( 'now', wp_timezone() );
        }

        switch ( $cycle ) {
            case 'monthly':
                $date->modify( '+30 days' );
                break;
            case 'yearly':
                $date->modify( '+365 days' );
                break;
            default:
                $date->modify( '+7 days' );
                break;
        }

        return $date->format( 'Y-m-d' );
    }
}
