<?php
/**
 * Services List Template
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
    check_admin_referer('bulk-services');
    
    $action = isset($_POST['action']) ? sanitize_text_field(wp_unslash($_POST['action'])) : '';
    $service_ids = isset($_POST['service']) ? array_map('intval', wp_unslash($_POST['service'])) : array();
    
    if (!empty($service_ids)) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services';
        
        switch ($action) {
            case 'activate':
                foreach ($service_ids as $id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for bulk action
                    $wpdb->update($table_name, array('is_active' => 1), array('id' => $id));
                }
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Services activated successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
                break;
                
            case 'deactivate':
                foreach ($service_ids as $id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for bulk action
                    $wpdb->update($table_name, array('is_active' => 0), array('id' => $id));
                }
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Services deactivated successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
                break;
                
            case 'delete':
                foreach ($service_ids as $id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table delete for bulk action
                    $wpdb->delete($table_name, array('id' => $id));
                }
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Services deleted successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
                break;
        }
    }
}

// Handle single actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
    $service_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services';
    
    switch ($action) {
        case 'activate':
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'activate_service_' . $service_id)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for single action
                $wpdb->update($table_name, array('is_active' => 1), array('id' => $service_id));
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Service activated successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
            break;
            
        case 'deactivate':
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'deactivate_service_' . $service_id)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for single action
                $wpdb->update($table_name, array('is_active' => 0), array('id' => $service_id));
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Service deactivated successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
            break;
            
        case 'delete':
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'delete_service_' . $service_id)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table delete for single action
                $wpdb->delete($table_name, array('id' => $service_id));
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Service deleted successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
            break;
    }
}

// Create list table instance
$services_table = new Nuoria_Service_Booking_Appointments_Services_List_Table();
$services_table->prepare_items();

$add_new_url = add_query_arg(array(
    'page'   => 'nuoria-service-booking-appointments-services',
    'action' => 'add'
), admin_url('admin.php'));
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php echo esc_html__('Services', 'nuoria-service-booking-appointments'); ?></h1>
    <a href="<?php echo esc_url($add_new_url); ?>" class="page-title-action"><?php echo esc_html__('Add New', 'nuoria-service-booking-appointments'); ?></a>
    <hr class="wp-header-end">
    
    <form method="post">
        <?php
        $services_table->display();
        ?>
    </form>
</div>


