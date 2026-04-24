<?php
/**
 * Admin Calendar View Template
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Calendar', 'nuoria-service-booking-appointments'); ?></h1>
    <hr class="wp-header-end">

    <div id="nuoria-service-booking-appointments-admin-calendar-container" style="margin-top: 20px; background: #fff; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
        <div id="nuoria-service-booking-appointments-admin-calendar"></div>
    </div>
</div>
