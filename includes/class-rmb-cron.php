<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Cron {

    public const HOOK = 'rmb_daily_booking_reminder';

    public static function init() : void {
        add_action( self::HOOK, [ __CLASS__, 'send_reminders' ] );
        add_action( self::HOOK, [ __CLASS__, 'process_recurring_invoices' ] );
    }

    public static function schedule_event() : void {
        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
        }
    }

    public static function clear_event() : void {
        $timestamp = wp_next_scheduled( self::HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::HOOK );
        }
    }

    public static function send_reminders() : void {
        $timezone = wp_timezone();
        $date     = new \DateTime( 'tomorrow', $timezone );
        $tomorrow = $date->format( 'Y-m-d' );

        $query = new \WP_Query(
            [
                'post_type'      => 'rmb_booking',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => [
                    [
                        'key'   => 'rmb_booking_pickup_date',
                        'value' => $tomorrow,
                        'compare' => '=',
                    ],
                    [
                        'key'     => 'rmb_booking_reminded',
                        'compare' => 'NOT EXISTS',
                    ],
                ],
            ]
        );

        if ( empty( $query->posts ) ) {
            return;
        }

        foreach ( $query->posts as $booking ) {
            Emailer::send_customer_reminder( $booking->ID );
            update_post_meta( $booking->ID, 'rmb_booking_reminded', 1 );
        }
    }

    public static function process_recurring_invoices() : void {
        $timezone = wp_timezone();
        $date     = new \DateTimeImmutable( 'now', $timezone );
        $today    = $date->format( 'Y-m-d' );

        $query = new \WP_Query(
            [
                'post_type'      => 'rmb_booking',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => [
                    [
                        'key'     => 'rmb_booking_next_invoice_date',
                        'value'   => $today,
                        'compare' => '<=',
                    ],
                ],
            ]
        );

        if ( empty( $query->posts ) ) {
            return;
        }

        foreach ( $query->posts as $booking ) {
            $cycle = get_post_meta( $booking->ID, 'rmb_booking_billing_cycle', true );
            if ( ! in_array( $cycle, [ 'weekly', 'monthly', 'yearly' ], true ) ) {
                continue;
            }

            Emailer::send_customer_recurring_invoice( $booking->ID );

            $next_date = Booking_Handler::calculate_next_invoice_date(
                get_post_meta( $booking->ID, 'rmb_booking_next_invoice_date', true ) ?: $today,
                $cycle
            );

            update_post_meta( $booking->ID, 'rmb_booking_next_invoice_date', $next_date );
            update_post_meta( $booking->ID, 'rmb_booking_last_invoice_sent', $today );
        }
    }
}
