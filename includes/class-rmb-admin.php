<?php
namespace RMB\Booking;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Admin {

    public static function init() : void {
        add_action( 'add_meta_boxes', [ __CLASS__, 'register_meta_boxes' ] );
        add_action( 'save_post_rmb_subscription', [ __CLASS__, 'save_subscription_meta' ] );
        add_action( 'save_post_rmb_package', [ __CLASS__, 'save_package_meta' ] );
        add_action( 'save_post_rmb_customization', [ __CLASS__, 'save_customization_meta' ] );
        add_filter( 'manage_rmb_booking_posts_columns', [ __CLASS__, 'booking_columns' ] );
        add_action( 'manage_rmb_booking_posts_custom_column', [ __CLASS__, 'render_booking_columns' ], 10, 2 );
        add_filter( 'post_row_actions', [ __CLASS__, 'remove_quick_edit' ], 10, 2 );
        add_action( 'admin_menu', [ __CLASS__, 'register_calendar_page' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_calendar_assets' ] );
    }

    public static function register_meta_boxes() : void {
        add_meta_box(
            'rmb_subscription_details',
            __( 'Subscription Details', 'rm-booking' ),
            [ __CLASS__, 'render_subscription_meta' ],
            'rmb_subscription',
            'side'
        );

        add_meta_box(
            'rmb_package_details',
            __( 'Package Details', 'rm-booking' ),
            [ __CLASS__, 'render_package_meta' ],
            'rmb_package',
            'normal',
            'default'
        );

        add_meta_box(
            'rmb_customization_details',
            __( 'Customization Details', 'rm-booking' ),
            [ __CLASS__, 'render_customization_meta' ],
            'rmb_customization',
            'normal',
            'default'
        );

        add_meta_box(
            'rmb_booking_meta',
            __( 'Booking Details', 'rm-booking' ),
            [ __CLASS__, 'render_booking_meta' ],
            'rmb_booking',
            'normal',
            'default'
        );
    }

    public static function render_subscription_meta( \WP_Post $post ) : void {
        wp_nonce_field( 'rmb_subscription_meta', 'rmb_subscription_meta_nonce' );
        $frequency = get_meta( $post->ID, 'rmb_subscription_frequency', 'weekly' );
        $billing_cycle = get_meta( $post->ID, 'rmb_subscription_billing_cycle', 'one_time' );
        ?>
        <p>
            <label for="rmb_subscription_frequency"><strong><?php esc_html_e( 'Frequency', 'rm-booking' ); ?></strong></label>
            <select id="rmb_subscription_frequency" name="rmb_subscription_frequency" class="widefat">
                <option value="weekly" <?php selected( $frequency, 'weekly' ); ?>><?php esc_html_e( 'Weekly Subscription', 'rm-booking' ); ?></option>
                <option value="one_off" <?php selected( $frequency, 'one_off' ); ?>><?php esc_html_e( 'One-Off Service', 'rm-booking' ); ?></option>
            </select>
        </p>
        <p>
            <label for="rmb_subscription_billing_cycle"><strong><?php esc_html_e( 'Billing Cycle', 'rm-booking' ); ?></strong></label>
            <select id="rmb_subscription_billing_cycle" name="rmb_subscription_billing_cycle" class="widefat">
                <option value="one_time" <?php selected( $billing_cycle, 'one_time' ); ?>><?php esc_html_e( 'One-Time', 'rm-booking' ); ?></option>
                <option value="weekly" <?php selected( $billing_cycle, 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'rm-booking' ); ?></option>
                <option value="monthly" <?php selected( $billing_cycle, 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'rm-booking' ); ?></option>
                <option value="yearly" <?php selected( $billing_cycle, 'yearly' ); ?>><?php esc_html_e( 'Yearly', 'rm-booking' ); ?></option>
            </select>
        </p>
        <?php
    }

    public static function save_subscription_meta( int $post_id ) : void {
        if ( ! self::should_save( $post_id, 'rmb_subscription_meta_nonce', 'rmb_subscription_meta' ) ) {
            return;
        }

        $frequency = isset( $_POST['rmb_subscription_frequency'] ) ? sanitize_key( wp_unslash( $_POST['rmb_subscription_frequency'] ) ) : 'weekly';
        $billing_cycle = isset( $_POST['rmb_subscription_billing_cycle'] ) ? sanitize_key( wp_unslash( $_POST['rmb_subscription_billing_cycle'] ) ) : 'one_time';
        update_post_meta( $post_id, 'rmb_subscription_frequency', $frequency );
        update_post_meta( $post_id, 'rmb_subscription_billing_cycle', $billing_cycle );
    }

    public static function render_package_meta( \WP_Post $post ) : void {
        wp_nonce_field( 'rmb_package_meta', 'rmb_package_meta_nonce' );
        $subscription_id = (int) get_meta( $post->ID, 'rmb_package_subscription_id', 0 );
        $weight_label    = get_meta( $post->ID, 'rmb_package_weight_label', '' );
        $weight_kg       = get_meta( $post->ID, 'rmb_package_weight_kg', '' );
        $price_total     = get_meta( $post->ID, 'rmb_package_price_total', '' );
        $price_per_kg    = get_meta( $post->ID, 'rmb_package_price_per_kg', '' );
        $billing_type    = get_meta( $post->ID, 'rmb_package_billing_type', 'weekly' );
        $description     = get_meta( $post->ID, 'rmb_package_description', '' );

        $subscriptions = get_subscription_types();
        ?>
        <p>
            <label for="rmb_package_subscription_id"><strong><?php esc_html_e( 'Subscription Type', 'rm-booking' ); ?></strong></label>
            <select id="rmb_package_subscription_id" name="rmb_package_subscription_id" class="widefat">
                <option value=""><?php esc_html_e( 'Select subscription', 'rm-booking' ); ?></option>
                <?php foreach ( $subscriptions as $subscription ) : ?>
                    <option value="<?php echo esc_attr( $subscription['id'] ); ?>" <?php selected( $subscription_id, $subscription['id'] ); ?>>
                        <?php echo esc_html( $subscription['title'] ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="rmb_package_weight_label"><strong><?php esc_html_e( 'Weight Label', 'rm-booking' ); ?></strong></label>
            <input type="text" class="widefat" id="rmb_package_weight_label" name="rmb_package_weight_label" value="<?php echo esc_attr( $weight_label ); ?>" />
        </p>
        <div style="display:flex;gap:10px;">
            <p style="flex:1;">
                <label for="rmb_package_weight_kg"><strong><?php esc_html_e( 'Weight (kg)', 'rm-booking' ); ?></strong></label>
                <input type="number" step="0.1" min="0" class="widefat" id="rmb_package_weight_kg" name="rmb_package_weight_kg" value="<?php echo esc_attr( $weight_kg ); ?>" />
            </p>
            <p style="flex:1;">
                <label for="rmb_package_price_per_kg"><strong><?php esc_html_e( 'Price per KG', 'rm-booking' ); ?></strong></label>
                <input type="number" step="0.01" min="0" class="widefat" id="rmb_package_price_per_kg" name="rmb_package_price_per_kg" value="<?php echo esc_attr( $price_per_kg ); ?>" />
            </p>
        </div>
        <div style="display:flex;gap:10px;">
            <p style="flex:1;">
                <label for="rmb_package_price_total"><strong><?php esc_html_e( 'Package Price', 'rm-booking' ); ?></strong></label>
                <input type="number" step="0.01" min="0" class="widefat" id="rmb_package_price_total" name="rmb_package_price_total" value="<?php echo esc_attr( $price_total ); ?>" />
            </p>
            <p style="flex:1;">
                <label for="rmb_package_billing_type"><strong><?php esc_html_e( 'Billing Type', 'rm-booking' ); ?></strong></label>
                <select id="rmb_package_billing_type" name="rmb_package_billing_type" class="widefat">
                    <option value="weekly" <?php selected( $billing_type, 'weekly' ); ?>><?php esc_html_e( 'Per Week', 'rm-booking' ); ?></option>
                    <option value="one_off" <?php selected( $billing_type, 'one_off' ); ?>><?php esc_html_e( 'One-Off', 'rm-booking' ); ?></option>
                </select>
            </p>
        </div>
        <p>
            <label for="rmb_package_description"><strong><?php esc_html_e( 'Package Notes', 'rm-booking' ); ?></strong></label>
            <textarea id="rmb_package_description" name="rmb_package_description" rows="3" class="widefat"><?php echo esc_textarea( $description ); ?></textarea>
        </p>
        <?php
    }

    public static function save_package_meta( int $post_id ) : void {
        if ( ! self::should_save( $post_id, 'rmb_package_meta_nonce', 'rmb_package_meta' ) ) {
            return;
        }

        $fields = [
            'rmb_package_subscription_id' => 'absint',
            'rmb_package_weight_label'    => 'sanitize_text_field',
            'rmb_package_weight_kg'       => 'floatval',
            'rmb_package_price_total'     => 'floatval',
            'rmb_package_price_per_kg'    => 'floatval',
            'rmb_package_billing_type'    => 'sanitize_text_field',
            'rmb_package_description'     => 'sanitize_textarea_field',
        ];

        foreach ( $fields as $field => $callback ) {
            $value = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
            if ( 'absint' === $callback ) {
                $value = absint( $value );
            } elseif ( 'floatval' === $callback ) {
                $value = floatval( $value );
            } elseif ( 'sanitize_textarea_field' === $callback ) {
                $value = sanitize_textarea_field( $value );
            } else {
                $value = sanitize_text_field( $value );
            }

            update_post_meta( $post_id, $field, $value );
        }
    }

    public static function render_customization_meta( \WP_Post $post ) : void {
        wp_nonce_field( 'rmb_customization_meta', 'rmb_customization_meta_nonce' );
        $price = get_meta( $post->ID, 'rmb_customization_price', '' );
        $unit  = get_meta( $post->ID, 'rmb_customization_unit', 'per_kg' );
        ?>
        <p>
            <label for="rmb_customization_price"><strong><?php esc_html_e( 'Price', 'rm-booking' ); ?></strong></label>
            <input type="number" step="0.01" min="0" class="widefat" id="rmb_customization_price" name="rmb_customization_price" value="<?php echo esc_attr( $price ); ?>" />
        </p>
        <p>
            <label for="rmb_customization_unit"><strong><?php esc_html_e( 'Unit', 'rm-booking' ); ?></strong></label>
            <select id="rmb_customization_unit" name="rmb_customization_unit" class="widefat">
                <option value="per_kg" <?php selected( $unit, 'per_kg' ); ?>><?php esc_html_e( 'Per KG', 'rm-booking' ); ?></option>
                <option value="flat" <?php selected( $unit, 'flat' ); ?>><?php esc_html_e( 'Flat Fee', 'rm-booking' ); ?></option>
            </select>
        </p>
        <?php
    }

    public static function save_customization_meta( int $post_id ) : void {
        if ( ! self::should_save( $post_id, 'rmb_customization_meta_nonce', 'rmb_customization_meta' ) ) {
            return;
        }

        $price = isset( $_POST['rmb_customization_price'] ) ? floatval( wp_unslash( $_POST['rmb_customization_price'] ) ) : 0;
        $unit  = isset( $_POST['rmb_customization_unit'] ) ? sanitize_text_field( wp_unslash( $_POST['rmb_customization_unit'] ) ) : 'per_kg';

        update_post_meta( $post_id, 'rmb_customization_price', $price );
        update_post_meta( $post_id, 'rmb_customization_unit', $unit );
    }

    public static function render_booking_meta( \WP_Post $post ) : void {
        $meta_keys = [
            'rmb_booking_first_name' => __( 'First Name', 'rm-booking' ),
            'rmb_booking_last_name'  => __( 'Last Name', 'rm-booking' ),
            'rmb_booking_email'      => __( 'Email', 'rm-booking' ),
            'rmb_booking_phone'      => __( 'Phone', 'rm-booking' ),
            'rmb_booking_street'     => __( 'Street', 'rm-booking' ),
            'rmb_booking_suburb'     => __( 'Suburb', 'rm-booking' ),
            'rmb_booking_state'      => __( 'State', 'rm-booking' ),
            'rmb_booking_country'    => __( 'Country', 'rm-booking' ),
            'rmb_booking_pickup_date'=> __( 'Pickup Date', 'rm-booking' ),
            'rmb_booking_pickup_time'=> __( 'Pickup Time', 'rm-booking' ),
            'rmb_booking_notes'      => __( 'Notes', 'rm-booking' ),
        ];
        $customizations = (array) get_post_meta( $post->ID, 'rmb_booking_customizations', true );
        $package_id = (int) get_post_meta( $post->ID, 'rmb_booking_package_id', true );
        $package    = $package_id ? get_post( $package_id ) : null;
        $photo_id   = (int) get_post_meta( $post->ID, 'rmb_booking_photo_id', true );
        ?>
        <table class="widefat striped">
            <tbody>
            <?php foreach ( $meta_keys as $key => $label ) : ?>
                <tr>
                    <th style="width:180px;"><?php echo esc_html( $label ); ?></th>
                    <td><?php echo esc_html( get_post_meta( $post->ID, $key, true ) ); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <th><?php esc_html_e( 'Package', 'rm-booking' ); ?></th>
                <td><?php echo esc_html( $package ? $package->post_title : __( 'Not set', 'rm-booking' ) ); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Customizations', 'rm-booking' ); ?></th>
                <td>
                    <?php
                    if ( empty( $customizations ) ) {
                        esc_html_e( 'None selected', 'rm-booking' );
                    } else {
                        $names = array_map( function( $id ) {
                            $post = get_post( (int) $id );
                            return $post ? $post->post_title : '';
                        }, $customizations );
                        echo esc_html( implode( ', ', array_filter( $names ) ) );
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Totals', 'rm-booking' ); ?></th>
                <td>
                    <?php esc_html_e( 'Zone Fee', 'rm-booking' ); ?>: <?php echo esc_html( format_price( (float) get_post_meta( $post->ID, 'rmb_booking_zone_fee', true ) ) ); ?><br />
                    <?php esc_html_e( 'Base', 'rm-booking' ); ?>: <?php echo esc_html( format_price( (float) get_post_meta( $post->ID, 'rmb_booking_base_price', true ) ) ); ?><br />
                    <?php esc_html_e( 'Customizations', 'rm-booking' ); ?>: <?php echo esc_html( format_price( (float) get_post_meta( $post->ID, 'rmb_booking_custom_price', true ) ) ); ?><br />
                    <strong><?php esc_html_e( 'Grand Total', 'rm-booking' ); ?>: <?php echo esc_html( format_price( (float) get_post_meta( $post->ID, 'rmb_booking_total_price', true ) ) ); ?></strong>
                </td>
            </tr>
            <?php if ( $photo_id ) : ?>
                <tr>
                    <th><?php esc_html_e( 'Pickup Photo', 'rm-booking' ); ?></th>
                    <td><?php echo wp_get_attachment_image( $photo_id, 'medium' ); ?></td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php
    }

    public static function booking_columns( array $columns ) : array {
        $columns['pickup_date'] = __( 'Pickup Date', 'rm-booking' );
        $columns['customer']    = __( 'Customer', 'rm-booking' );
        $columns['total']       = __( 'Total', 'rm-booking' );
        return $columns;
    }

    public static function render_booking_columns( string $column, int $post_id ) : void {
        switch ( $column ) {
            case 'pickup_date':
                echo esc_html( get_post_meta( $post_id, 'rmb_booking_pickup_date', true ) . ' ' . get_post_meta( $post_id, 'rmb_booking_pickup_time', true ) );
                break;
            case 'customer':
                $name = trim( get_post_meta( $post_id, 'rmb_booking_first_name', true ) . ' ' . get_post_meta( $post_id, 'rmb_booking_last_name', true ) );
                echo esc_html( $name );
                echo '<br />' . esc_html( get_post_meta( $post_id, 'rmb_booking_email', true ) );
                break;
            case 'total':
                echo esc_html( format_price( (float) get_post_meta( $post_id, 'rmb_booking_total_price', true ) ) );
                break;
        }
    }

    public static function remove_quick_edit( array $actions, \WP_Post $post ) : array {
        if ( 'rmb_booking' === $post->post_type ) {
            unset( $actions['inline hide-if-no-js'] );
        }

        return $actions;
    }

    public static function register_calendar_page() : void {
        add_submenu_page(
            'edit.php?post_type=rmb_booking',
            __( 'Booking Calendar', 'rm-booking' ),
            __( 'Booking Calendar', 'rm-booking' ),
            'manage_options',
            'rmb-booking-calendar',
            [ __CLASS__, 'render_calendar_page' ]
        );
    }

    public static function enqueue_calendar_assets( string $hook ) : void {
        if ( 'rmb_booking_page_rmb-booking-calendar' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'fullcalendar',
            'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css',
            [],
            '6.1.11'
        );

        wp_enqueue_script(
            'fullcalendar',
            'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js',
            [],
            '6.1.11',
            true
        );

        wp_enqueue_script(
            'rmb-booking-calendar',
            RM_BOOKING_URL . 'assets/js/admin-calendar.js',
            [ 'fullcalendar' ],
            RM_BOOKING_VERSION,
            true
        );

        wp_localize_script(
            'rmb-booking-calendar',
            'RMBookingCalendarData',
            [
                'eventsEndpoint' => rest_url( 'rm-booking/v1/events' ),
                'nonce'          => wp_create_nonce( 'wp_rest' ),
                'strings'        => [
                    'title' => __( 'Booking Calendar', 'rm-booking' ),
                ],
            ]
        );
    }

    public static function render_calendar_page() : void {
        echo '<div class="wrap"><h1>' . esc_html__( 'Booking Calendar', 'rm-booking' ) . '</h1>';
        echo '<div id="rmb-booking-calendar"></div></div>';
    }

    private static function should_save( int $post_id, string $nonce_name, string $nonce_action ) : bool {
        if ( ! isset( $_POST[ $nonce_name ] ) ) {
            return false;
        }

        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce_name ] ) ), $nonce_action ) ) {
            return false;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return false;
        }

        return current_user_can( 'edit_post', $post_id );
    }
}
