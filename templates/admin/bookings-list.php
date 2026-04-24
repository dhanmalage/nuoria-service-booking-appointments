<?php
/**
 * Bookings List Template
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables, not globals

// Handle bulk actions
if (isset($_POST['action']) && $_POST['action'] !== '-1') {
    check_admin_referer('bulk-bookings');
    
    $action = isset($_POST['action']) ? sanitize_text_field(wp_unslash($_POST['action'])) : '';
    $booking_ids = isset($_POST['booking']) ? array_map('intval', wp_unslash($_POST['booking'])) : array();
    
    if (!empty($booking_ids)) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings';
        
        switch ($action) {
            case 'approve':
                foreach ($booking_ids as $id) {
                    // Get old status before update
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $old_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM `" . esc_sql($table_name) . "` WHERE id = %d", $id));
                    
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for bulk action
                    $wpdb->update(
                        $table_name, 
                        array('status' => 'approved', 'updated_at' => current_time('mysql')), 
                        array('id' => $id)
                    );
                    
                    // Trigger email notification
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
                    do_action('nuoria_service_booking_appointments_booking_status_changed', $id, $old_status, 'approved');
                }
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Bookings approved successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
                break;
                
            case 'cancel':
                foreach ($booking_ids as $id) {
                    // Get old status before update
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $old_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM `" . esc_sql($table_name) . "` WHERE id = %d", $id));
                    
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for bulk action
                    $wpdb->update(
                        $table_name, 
                        array('status' => 'cancelled', 'updated_at' => current_time('mysql')), 
                        array('id' => $id)
                    );
                    
                    // Trigger email notification
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
                    do_action('nuoria_service_booking_appointments_booking_status_changed', $id, $old_status, 'cancelled');
                }
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Bookings cancelled successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
                break;
                
            case 'complete':
                foreach ($booking_ids as $id) {
                    // Get old status before update
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $old_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM `" . esc_sql($table_name) . "` WHERE id = %d", $id));
                    
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for bulk action
                    $wpdb->update(
                        $table_name, 
                        array('status' => 'completed', 'updated_at' => current_time('mysql')), 
                        array('id' => $id)
                    );
                    
                    // Trigger email notification
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
                    do_action('nuoria_service_booking_appointments_booking_status_changed', $id, $old_status, 'completed');
                }
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Bookings marked as completed.', 'nuoria-service-booking-appointments') . '</p></div>';
                break;
                
            case 'delete':
                foreach ($booking_ids as $id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table delete for bulk action
                    $wpdb->delete($table_name, array('id' => $id));
                }
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Bookings deleted successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
                break;
        }
    }
}

// Handle single actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
    $booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings';
    
    switch ($action) {
        case 'approve':
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'approve_booking_' . $booking_id)) {
                // Get old status before update
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $old_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM `" . esc_sql($table_name) . "` WHERE id = %d", $booking_id));
                
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for single action
                $wpdb->update(
                    $table_name, 
                    array('status' => 'approved', 'updated_at' => current_time('mysql')), 
                    array('id' => $booking_id)
                );
                
                // Trigger email notification
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
                do_action('nuoria_service_booking_appointments_booking_status_changed', $booking_id, $old_status, 'approved');
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Booking approved successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
            break;
            
        case 'cancel':
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'cancel_booking_' . $booking_id)) {
                // Get old status before update
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $old_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM `" . esc_sql($table_name) . "` WHERE id = %d", $booking_id));
                
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for single action
                $wpdb->update(
                    $table_name, 
                    array('status' => 'cancelled', 'updated_at' => current_time('mysql')), 
                    array('id' => $booking_id)
                );
                
                // Trigger email notification
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
                do_action('nuoria_service_booking_appointments_booking_status_changed', $booking_id, $old_status, 'cancelled');
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Booking cancelled successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
            break;
            
        case 'complete':
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'complete_booking_' . $booking_id)) {
                // Get old status before update
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $old_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM `" . esc_sql($table_name) . "` WHERE id = %d", $booking_id));
                
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for single action
                $wpdb->update(
                    $table_name, 
                    array('status' => 'completed', 'updated_at' => current_time('mysql')), 
                    array('id' => $booking_id)
                );
                
                // Trigger email notification
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
                do_action('nuoria_service_booking_appointments_booking_status_changed', $booking_id, $old_status, 'completed');
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Booking marked as completed.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
            break;
            
        case 'delete':
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'delete_booking_' . $booking_id)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table delete for single action
                $wpdb->delete($table_name, array('id' => $booking_id));
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Booking deleted successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
            break;
    }
}

// Create list table instance
$bookings_table = new Nuoria_Service_Booking_Appointments_Bookings_List_Table();
$bookings_table->prepare_items();

// Quick check for debugging - remove after confirming it works
if (current_user_can('manage_options') && isset($_GET['check_data'])) {
    global $wpdb;
    $table = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Debug query for admin only
    $count = $wpdb->get_var("SELECT COUNT(*) FROM `" . esc_sql($table) . "`");
    echo '<div class="notice notice-info"><p>Records in database: ' . esc_html($count) . ' | Items in list: ' . esc_html(count($bookings_table->items)) . '</p></div>';
}

$add_new_url = add_query_arg(array(
    'page'   => 'nuoria-service-booking-appointments',
    'action' => 'add'
), admin_url('admin.php'));
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php echo esc_html__('Bookings', 'nuoria-service-booking-appointments'); ?></h1>
    <a href="<?php echo esc_url($add_new_url); ?>" class="page-title-action"><?php echo esc_html__('Add New', 'nuoria-service-booking-appointments'); ?></a>
    <hr class="wp-header-end">
    
    <?php $bookings_table->views(); ?>
    
    <form method="post">
        <?php
        $bookings_table->display();
        ?>
    </form>
</div>


