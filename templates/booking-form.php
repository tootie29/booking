<?php
/** @var array $data */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$subscriptions = $data['subscriptions'] ?? [];
$customizations = $data['customizations'] ?? [];
$suburbs = $data['suburbs'] ?? [];
?>
<div data-rm-booking-root></div>
<noscript>
    <p><?php esc_html_e( 'JavaScript is required to submit the booking form. Please enable JavaScript in your browser.', 'rm-booking' ); ?></p>
</noscript>
