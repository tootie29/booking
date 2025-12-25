<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Emailer {

    public static function send_admin_booking_notification( int $booking_id ) : void {
        $admin_email = get_option( 'admin_email' );
        $subject = sprintf( __( 'New Laundry Booking #%d', 'rm-booking' ), $booking_id );
        wp_mail( $admin_email, $subject, self::build_booking_body( $booking_id ), self::get_headers() );
    }

    public static function send_customer_booking_notification( int $booking_id ) : void {
        $email = get_post_meta( $booking_id, 'rmb_booking_email', true );
        if ( ! $email ) {
            return;
        }

        $subject = __( 'Your Laundry Pickup Confirmation', 'rm-booking' );
        wp_mail( $email, $subject, self::build_booking_body( $booking_id, true ), self::get_headers() );
    }

    public static function send_customer_reminder( int $booking_id ) : void {
        $email = get_post_meta( $booking_id, 'rmb_booking_email', true );
        if ( ! $email ) {
            return;
        }

        $subject = __( 'Reminder: Laundry Pickup Tomorrow', 'rm-booking' );
        $body    = __( "Hi there,\n\nThis is a reminder that we will pick up your laundry tomorrow. Please have it ready at the selected pickup spot.\n\nThank you!", 'rm-booking' );
        wp_mail( $email, $subject, self::wrap_template( nl2br( esc_html( $body ) ) ), self::get_headers() );
    }

    public static function send_customer_recurring_invoice( int $booking_id ) : void {
        $email = get_post_meta( $booking_id, 'rmb_booking_email', true );
        if ( ! $email ) {
            return;
        }

        $cycle = get_post_meta( $booking_id, 'rmb_booking_billing_cycle', true );
        $amount = (float) get_post_meta( $booking_id, 'rmb_booking_total_price', true );

        $subject = sprintf(
            __( 'Your %s Laundry Subscription Invoice', 'rm-booking' ),
            ucfirst( $cycle )
        );

        $body_lines = [
            __( 'Hi,', 'rm-booking' ),
            '',
            __( 'This is your scheduled invoice for the laundry subscription you have with us.', 'rm-booking' ),
            sprintf( __( 'Amount Due: %s', 'rm-booking' ), format_price( $amount ) ),
            sprintf( __( 'Billing Cycle: %s', 'rm-booking' ), ucfirst( $cycle ) ),
            '',
            __( 'We will arrange your pickup as agreed. If you need to pause or change this subscription, please reply to this email.', 'rm-booking' ),
            '',
            __( 'Thank you for choosing our service!', 'rm-booking' ),
        ];

        wp_mail( $email, $subject, self::wrap_template( implode( '<br>', array_map( 'esc_html', $body_lines ) ) ), self::get_headers() );
    }

    private static function build_booking_body( int $booking_id, bool $is_customer = false ) : string {
        $rows = [];
        $fields = [
            __( 'Customer', 'rm-booking' ) => trim( get_post_meta( $booking_id, 'rmb_booking_first_name', true ) . ' ' . get_post_meta( $booking_id, 'rmb_booking_last_name', true ) ),
            __( 'Email', 'rm-booking' )    => get_post_meta( $booking_id, 'rmb_booking_email', true ),
            __( 'Phone', 'rm-booking' )    => get_post_meta( $booking_id, 'rmb_booking_phone', true ),
            __( 'Address', 'rm-booking' )  => get_post_meta( $booking_id, 'rmb_booking_street', true ) . ', ' . get_post_meta( $booking_id, 'rmb_booking_suburb', true ),
            __( 'Pickup Date', 'rm-booking' ) => get_post_meta( $booking_id, 'rmb_booking_pickup_date', true ),
            __( 'Pickup Time', 'rm-booking' ) => get_post_meta( $booking_id, 'rmb_booking_pickup_time', true ),
            __( 'Package', 'rm-booking' ) => get_the_title( (int) get_post_meta( $booking_id, 'rmb_booking_package_id', true ) ),
            __( 'Customizations', 'rm-booking' ) => implode( ', ', array_map( 'get_the_title', (array) get_post_meta( $booking_id, 'rmb_booking_customizations', true ) ) ),
            __( 'Notes', 'rm-booking' )   => get_post_meta( $booking_id, 'rmb_booking_notes', true ),
        ];

        foreach ( $fields as $label => $value ) {
            if ( ! empty( $value ) ) {
                $rows[] = sprintf(
                    '<tr><td style="padding:6px 12px;border:1px solid #eee;font-weight:600;">%s</td><td style="padding:6px 12px;border:1px solid #eee;">%s</td></tr>',
                    esc_html( $label ),
                    esc_html( $value )
                );
            }
        }

        $rows[] = sprintf(
            '<tr><td style="padding:6px 12px;border:1px solid #eee;font-weight:600;">%s</td><td style="padding:6px 12px;border:1px solid #eee;">%s</td></tr>',
            esc_html__( 'Total', 'rm-booking' ),
            esc_html( format_price( (float) get_post_meta( $booking_id, 'rmb_booking_total_price', true ) ) )
        );

        $intro = $is_customer
            ? __( 'Thanks for booking your laundry pickup with us! Here are your details:', 'rm-booking' )
            : __( 'A new booking has been submitted with the following details:', 'rm-booking' );

        $table = '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin-top:20px;font-family:\'Helvetica Neue\',Arial,sans-serif;font-size:14px;">' . implode( '', $rows ) . '</table>';

        return self::wrap_template(
            '<p style="margin:0 0 15px;">' . esc_html( $intro ) . '</p>' . $table
        );
    }

    private static function wrap_template( string $content ) : string {
        $logo = esc_url( 'https://conciergedrycleaners.com.au/wp-content/uploads/2025/10/laundry-basket-svgrepo-com.png' );

        return '
            <div style="background:#f4f6fb;padding:30px 15px;font-family:\'Helvetica Neue\',Arial,sans-serif;">
                <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 10px 40px rgba(12,26,66,0.08);">
                    <div style="padding:30px 30px 15px;text-align:center;background:#0c1a2a;">
                        <img src="' . $logo . '" alt="' . esc_attr__( 'Laundry Pickup', 'rm-booking' ) . '" style="height:48px;margin-bottom:15px;" />
                        <h1 style="color:#fff;margin:0;font-size:22px;">' . esc_html__( 'Laundry Pickup Confirmation', 'rm-booking' ) . '</h1>
                    </div>
                    <div style="padding:30px;color:#2a3146;line-height:1.6;font-size:15px;">
                        ' . $content . '
                        <p style="margin-top:25px;font-size:13px;color:#6e7790;">' . esc_html__( 'If you have any questions, simply reply to this email and our team will be happy to assist.', 'rm-booking' ) . '</p>
                    </div>
                    <div style="padding:18px 30px;background:#0c1a2a;color:#fff;font-size:12px;text-align:center;">
                        ' . esc_html__( 'Concierge Dry Cleaners • Northern Beaches, Sydney', 'rm-booking' ) . '
                    </div>
                </div>
            </div>
        ';
    }

    private static function get_headers() : array {
        return [
            'Content-Type: text/html; charset=UTF-8',
        ];
    }
}
