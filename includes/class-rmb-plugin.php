<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Plugin {

    public static function init() : void {
        Custom_Post_Types::init();
        Admin::init();
        REST::init();
        Frontend::init();
        Booking_Handler::init();
        Cron::init();
    }

    public static function activate() : void {
        Custom_Post_Types::register_post_types();
        flush_rewrite_rules();
        Cron::schedule_event();
    }

    public static function deactivate() : void {
        Cron::clear_event();
        flush_rewrite_rules();
    }
}
