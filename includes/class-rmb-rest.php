<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class REST {

    public static function init() : void {
        add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
    }

    public static function register_routes() : void {
        register_rest_route(
            'rm-booking/v1',
            '/events',
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ __CLASS__, 'get_events' ],
                'permission_callback' => function () {
                    return current_user_can( 'edit_posts' );
                },
                'args'                => [
                    'start' => [
                        'required' => false,
                        'type'     => 'string',
                    ],
                    'end'   => [
                        'required' => false,
                        'type'     => 'string',
                    ],
                ],
            ]
        );
    }

    public static function get_events( \WP_REST_Request $request ) : \WP_REST_Response {
        $range_start = null;
        $range_end   = null;

        try {
            if ( $request->get_param( 'start' ) ) {
                $range_start = new \DateTimeImmutable( $request->get_param( 'start' ) );
            }
            if ( $request->get_param( 'end' ) ) {
                $range_end = new \DateTimeImmutable( $request->get_param( 'end' ) );
            }
        } catch ( \Exception $e ) {
            // Ignore invalid range params; fall back to defaults.
            $range_start = null;
            $range_end   = null;
        }

        $query = new \WP_Query(
            [
                'post_type'      => 'rmb_booking',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'no_found_rows'  => true,
            ]
        );

        $events = [];

        foreach ( $query->posts as $post ) {
            $pickup_date = get_post_meta( $post->ID, 'rmb_booking_pickup_date', true );
            $pickup_time = get_post_meta( $post->ID, 'rmb_booking_pickup_time', true );
            
            if ( empty( $pickup_date ) ) {
                continue;
            }

            try {
                $booking_start = new \DateTimeImmutable( $pickup_date . ( $pickup_time ? 'T' . $pickup_time : '' ), wp_timezone() );
            } catch ( \Exception $e ) {
                continue;
            }

            $billing_type = get_post_meta( $post->ID, 'rmb_booking_billing_type', true );
            $occurrence   = $booking_start;

            while ( $occurrence ) {
                if ( $range_start && $occurrence < $range_start ) {
                    if ( 'weekly' !== $billing_type ) {
                        // One-off booking before range; skip entirely.
                        break;
                    }
                    $occurrence = $occurrence->modify( '+7 days' );
                    continue;
                }

                if ( $range_end && $occurrence > $range_end ) {
                    break;
                }

                $events[] = [
                    'id'    => $post->ID,
                    'title' => $post->post_title,
                    'start' => $occurrence->format( \DateTime::ATOM ),
                    'url'   => get_edit_post_link( $post->ID, '' ),
                    'extendedProps' => [
                        'customer' => trim(
                            get_post_meta( $post->ID, 'rmb_booking_first_name', true ) . ' ' .
                            get_post_meta( $post->ID, 'rmb_booking_last_name', true )
                        ),
                        'email'  => get_post_meta( $post->ID, 'rmb_booking_email', true ),
                        'status' => get_post_meta( $post->ID, 'rmb_booking_status', true ),
                    ],
                ];

                if ( 'weekly' !== $billing_type ) {
                    break;
                }

                $occurrence = $occurrence->modify( '+7 days' );
            }
        }

        return new \WP_REST_Response( $events );
    }
}

