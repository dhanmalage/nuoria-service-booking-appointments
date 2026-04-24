<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Nuoria_Service_Booking_Appointments
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Access global database
global $wpdb;

/**
 * Uninstall Cleanup Logic
 * 
 * NOTE: Per user requirements, we are explicitly PRESREVING:
 * 1. Custom Database Tables (bookings, services)
 * 2. Main Plugin Settings (Nuoria_Service_Booking_Appointments_settings)
 * 3. Version Options
 * 
 * We only clean up temporary data (transients) and scheduled events.
 */

// 1. Clear scheduled cron jobs
// This is redundant if deactivation worked, but good practice for robust uninstall.
wp_clear_scheduled_hook('Nuoria_Service_Booking_Appointments_send_reminders');
wp_clear_scheduled_hook('Nuoria_Service_Booking_Appointments_cleanup_old_bookings');

// 2. Clean up Rate Limiting Transients
// These are temporary counters for the spam protection feature.
// Since keys include dynamic IPs (nuoria_service_booking_appointments_limit_IP_HASH), we perform a SQL pattern match delete.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
        $wpdb->esc_like('_transient_nuoria_service_booking_appointments_limit_') . '%',
        $wpdb->esc_like('_transient_timeout_nuoria_service_booking_appointments_limit_') . '%'
    )
);

// 3. Clear any cached dashboard widget transients if they exist in future (none currently implemented but good placeholder)
// delete_transient('nuoria_service_booking_appointments_dashboard_stats');
