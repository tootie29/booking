<?php
/**
 * Plugin Name: RM Booking Application
 * Description: Provides a comprehensive laundry pickup booking workflow with subscription management, customizations, and automated notifications.
 * Version: 0.1.0
 * Author: RM Dev
 * Text Domain: rm-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'RM_BOOKING_VERSION', '0.1.0' );
define( 'RM_BOOKING_FILE', __FILE__ );
define( 'RM_BOOKING_PATH', plugin_dir_path( __FILE__ ) );
define( 'RM_BOOKING_URL', plugin_dir_url( __FILE__ ) );

require_once RM_BOOKING_PATH . 'includes/helpers.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-plugin.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-post-types.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-admin.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-rest.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-frontend.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-emailer.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-booking-handler.php';
require_once RM_BOOKING_PATH . 'includes/class-rmb-cron.php';

RMB\Booking\Plugin::init();

register_activation_hook( __FILE__, [ 'RMB\\Booking\\Plugin', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'RMB\\Booking\\Plugin', 'deactivate' ] );
