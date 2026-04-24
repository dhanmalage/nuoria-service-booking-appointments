<?php
/**
 * Booking View Template
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables, not globals

global $wpdb;
$bookings_table = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings';
$services_table = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services';

// Verify nonce for viewing booking
if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'view_booking')) {
    wp_die(esc_html__('Security check failed.', 'nuoria-service-booking-appointments'));
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$booking_id) {
    echo '<div class="notice notice-error"><p>' . esc_html__('Invalid booking ID.', 'nuoria-service-booking-appointments') . '</p></div>';
    return;
}

// Get booking data
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table query
$booking = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT b.*, 
                s.name as service_name, 
                s.duration as service_duration,
                s.price as service_price
         FROM `" . esc_sql($bookings_table) . "` b
         LEFT JOIN `" . esc_sql($services_table) . "` s ON b.service_id = s.id
         WHERE b.id = %d",
        $booking_id
    ),
    ARRAY_A
);

if (!$booking) {
    echo '<div class="notice notice-error"><p>' . esc_html__('Booking not found.', 'nuoria-service-booking-appointments') . '</p></div>';
    return;
}

// Get customer user data if exists
$customer_user = null;
if (!empty($booking['customer_id'])) {
    $customer_user = get_userdata($booking['customer_id']);
}

$back_url = add_query_arg(array('page' => 'nuoria-service-booking-appointments'), admin_url('admin.php'));
$edit_url = add_query_arg(array(
    'page'   => 'nuoria-service-booking-appointments',
    'action' => 'edit',
    'id'     => $booking_id,
    '_wpnonce' => wp_create_nonce('edit_booking_' . $booking_id)
), admin_url('admin.php'));

// Status badge colors
$status_colors = array(
    'pending'   => '#fff3cd',
    'approved'  => '#d1ecf1',
    'completed' => '#d4edda',
    'cancelled' => '#f8d7da',
);

$status_text_colors = array(
    'pending'   => '#856404',
    'approved'  => '#0c5460',
    'completed' => '#155724',
    'cancelled' => '#721c24',
);

$status_labels = array(
    'pending'   => esc_html__('Pending', 'nuoria-service-booking-appointments'),
    'approved'  => esc_html__('Approved', 'nuoria-service-booking-appointments'),
    'completed' => esc_html__('Completed', 'nuoria-service-booking-appointments'),
    'cancelled' => esc_html__('Cancelled', 'nuoria-service-booking-appointments'),
);
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php echo esc_html__('View Booking', 'nuoria-service-booking-appointments'); ?></h1>
    <a href="<?php echo esc_url($edit_url); ?>" class="page-title-action"><?php echo esc_html__('Edit', 'nuoria-service-booking-appointments'); ?></a>
    <a href="<?php echo esc_url($back_url); ?>" class="page-title-action"><?php echo esc_html__('Back to List', 'nuoria-service-booking-appointments'); ?></a>
    <hr class="wp-header-end">
    
    <div id="poststuff">
        <div id="post-body" class="metabox-holder columns-2">
            <div id="post-body-content">
                <!-- Main Booking Details -->
                <div class="postbox">
                    <div class="postbox-header">
                        <h2><?php echo esc_html__('Booking Details', 'nuoria-service-booking-appointments'); ?></h2>
                    </div>
                    <div class="inside">
                        <table class="form-table">
                            <tr>
                                <th><?php echo esc_html__('Booking ID', 'nuoria-service-booking-appointments'); ?></th>
                                <td><strong>#<?php echo esc_html($booking['id']); ?></strong></td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Status', 'nuoria-service-booking-appointments'); ?></th>
                                <td>
                                    <span style="display: inline-block; padding: 5px 12px; border-radius: 3px; font-weight: 600; background-color: <?php echo esc_attr($status_colors[$booking['status']]); ?>; color: <?php echo esc_attr($status_text_colors[$booking['status']]); ?>;">
                                        <?php echo esc_html($status_labels[$booking['status']]); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Service', 'nuoria-service-booking-appointments'); ?></th>
                                <td><strong><?php echo esc_html($booking['service_name']); ?></strong></td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Date', 'nuoria-service-booking-appointments'); ?></th>
                                <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($booking['booking_date']))); ?></td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Time', 'nuoria-service-booking-appointments'); ?></th>
                                <td>
                                    <?php echo esc_html(date_i18n(get_option('time_format'), strtotime($booking['booking_time']))); ?>
                                    - 
                                    <?php echo esc_html(date_i18n(get_option('time_format'), strtotime($booking['end_time']))); ?>
                                    <span class="description">(<?php echo esc_html($booking['service_duration']); ?> <?php echo esc_html__('minutes', 'nuoria-service-booking-appointments'); ?>)</span>
                                </td>
                            </tr>
                            <?php if (!empty($booking['service_price']) && $booking['service_price'] > 0) : ?>
                            <tr>
                                <th><?php echo esc_html__('Price', 'nuoria-service-booking-appointments'); ?></th>
                                <td>
                                    <?php 
                                    $currency_symbol = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '$';
                                    echo esc_html($currency_symbol . number_format($booking['service_price'], 2)); 
                                    ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th><?php echo esc_html__('Notes', 'nuoria-service-booking-appointments'); ?></th>
                                <td>
                                    <?php
                                    $notes = isset($booking['notes']) ? trim((string) $booking['notes']) : '';
                                    if ($notes !== '') {
                                        echo nl2br(esc_html($notes));
                                    } else {
                                        echo '<em>' . esc_html__('None provided', 'nuoria-service-booking-appointments') . '</em>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Customer Information -->
                <div class="postbox">
                    <div class="postbox-header">
                        <h2><?php echo esc_html__('Customer Information', 'nuoria-service-booking-appointments'); ?></h2>
                    </div>
                    <div class="inside">
                        <table class="form-table">
                            <tr>
                                <th><?php echo esc_html__('Name', 'nuoria-service-booking-appointments'); ?></th>
                                <td><?php echo esc_html($booking['customer_name']); ?></td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Email', 'nuoria-service-booking-appointments'); ?></th>
                                <td><a href="mailto:<?php echo esc_attr($booking['customer_email']); ?>"><?php echo esc_html($booking['customer_email']); ?></a></td>
                            </tr>
                            <?php if (!empty($booking['customer_phone'])) : ?>
                            <tr>
                                <th><?php echo esc_html__('Phone', 'nuoria-service-booking-appointments'); ?></th>
                                <td><a href="tel:<?php echo esc_attr($booking['customer_phone']); ?>"><?php echo esc_html($booking['customer_phone']); ?></a></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($customer_user) : ?>
                            <tr>
                                <th><?php echo esc_html__('WordPress User', 'nuoria-service-booking-appointments'); ?></th>
                                <td>
                                    <a href="<?php echo esc_url(get_edit_user_link($customer_user->ID)); ?>">
                                        <?php echo esc_html($customer_user->user_login); ?>
                                    </a>
                                    <span class="description">(<?php echo esc_html(ucfirst(implode(', ', $customer_user->roles))); ?>)</span>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div id="postbox-container-1" class="postbox-container">
                <!-- Timestamps -->
                <div class="postbox">
                    <div class="postbox-header">
                        <h2><?php echo esc_html__('Timestamps', 'nuoria-service-booking-appointments'); ?></h2>
                    </div>
                    <div class="inside">
                        <p>
                            <strong><?php echo esc_html__('Created:', 'nuoria-service-booking-appointments'); ?></strong><br>
                            <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($booking['created_at']))); ?>
                        </p>
                        <p>
                            <strong><?php echo esc_html__('Last Updated:', 'nuoria-service-booking-appointments'); ?></strong><br>
                            <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($booking['updated_at']))); ?>
                        </p>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="postbox">
                    <div class="postbox-header">
                        <h2><?php echo esc_html__('Actions', 'nuoria-service-booking-appointments'); ?></h2>
                    </div>
                    <div class="inside">
                        <div class="submitbox">
                            <div id="major-publishing-actions">
                                <div id="delete-action">
                                    <?php
                                    $delete_url = add_query_arg(array(
                                        'page'   => 'nuoria-service-booking-appointments',
                                        'action' => 'delete',
                                        'id'     => $booking_id,
                                        '_wpnonce' => wp_create_nonce('delete_booking_' . $booking_id)
                                    ), admin_url('admin.php'));
                                    ?>
                                    <a class="submitdelete deletion" href="<?php echo esc_url($delete_url); ?>" onclick="return confirm('<?php echo esc_js(__('Are you sure you want to delete this booking?', 'nuoria-service-booking-appointments')); ?>');">
                                        <?php echo esc_html__('Delete Booking', 'nuoria-service-booking-appointments'); ?>
                                    </a>
                                </div>
                                <div id="publishing-action">
                                    <a href="<?php echo esc_url($edit_url); ?>" class="button button-primary button-large">
                                        <?php echo esc_html__('Edit Booking', 'nuoria-service-booking-appointments'); ?>
                                    </a>
                                </div>
                                <div class="clear"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


