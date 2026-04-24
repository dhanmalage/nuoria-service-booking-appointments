<?php
/**
 * Booking Add/Edit Form Template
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

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_edit = $booking_id > 0;

// Get booking data if editing
$booking = null;
if ($is_edit) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query for edit form
    $booking = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT b.*, 
                    s.name as service_name, 
                    s.duration as service_duration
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
}

// Handle form submission
if (isset($_POST['submit_booking'])) {
    check_admin_referer('save_booking');
    
    $customer_name = isset($_POST['customer_name']) ? sanitize_text_field(wp_unslash($_POST['customer_name'])) : '';
    $customer_email = isset($_POST['customer_email']) ? sanitize_email(wp_unslash($_POST['customer_email'])) : '';
    $customer_phone = isset($_POST['customer_phone']) ? sanitize_text_field(wp_unslash($_POST['customer_phone'])) : '';
    
    // Get or create WordPress user
    $customer_id = 0;
    $user = get_user_by('email', $customer_email);
    
    if ($user) {
        // User exists, link booking to existing user
        $customer_id = $user->ID;
        
        // Update user meta with phone number
        update_user_meta($customer_id, 'billing_phone', $customer_phone);
        
        // Check user's current role
        $user_roles = (array) $user->roles;
        
        if (in_array('customer', $user_roles)) {
            // User already has customer role
            /* translators: %s: username */
            $message = sprintf(esc_html__('Booking linked to existing customer: %s', 'nuoria-service-booking-appointments'), '<strong>' . esc_html($user->user_login) . '</strong>');
            echo '<div class="notice notice-info is-dismissible"><p>' . wp_kses_post($message) . '</p></div>';
        } else {
            // User has a different role (admin, editor, etc.)
            // Don't change their role, just link the booking
            $role_names = array_map(function($role) {
                return ucfirst($role);
            }, $user_roles);
            
            $message = sprintf(
                /* translators: 1: username, 2: user role */
                esc_html__('Booking linked to existing user: %1$s (Role: %2$s)', 'nuoria-service-booking-appointments'), 
                '<strong>' . esc_html($user->user_login) . '</strong>',
                '<strong>' . esc_html(implode(', ', $role_names)) . '</strong>'
            );
            echo '<div class="notice notice-info is-dismissible"><p>' . wp_kses_post($message) . '</p></div>';
        }
    } else {
        // User doesn't exist, create new WordPress user with customer role
        $username = sanitize_user(strtolower(str_replace(' ', '', $customer_name)) . wp_rand(100, 999));
        $password = wp_generate_password(12, true);
        
        $customer_id = wp_create_user($username, $password, $customer_email);
        
        if (!is_wp_error($customer_id)) {
            // Set user role to customer
            $user = new WP_User($customer_id);
            $user->set_role('customer');
            
            // Update user display name
            wp_update_user(array(
                'ID' => $customer_id,
                'display_name' => $customer_name,
                'first_name' => $customer_name,
            ));
            
            // Add phone number to user meta
            update_user_meta($customer_id, 'billing_phone', $customer_phone);
            
            // Show success message for new user
            /* translators: %s: username */
            $message = sprintf(esc_html__('New customer user created with username: %s', 'nuoria-service-booking-appointments'), '<strong>' . esc_html($username) . '</strong>');
            echo '<div class="notice notice-info is-dismissible"><p>' . wp_kses_post($message) . '</p></div>';
            
            // Send new user notification (optional)
            // wp_new_user_notification($customer_id, null, 'user');
        } else {
            // Show error and stop processing
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Error creating customer user: ', 'nuoria-service-booking-appointments') . esc_html($customer_id->get_error_message()) . '</p></div>';
            $customer_id = 0; // Reset to 0 so booking won't be created with invalid user
        }
    }
    
    // Only proceed if we have a valid customer_id
    if ($customer_id === 0) {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Cannot create booking without a valid customer user.', 'nuoria-service-booking-appointments') . '</p></div>';
        return;
    }
    
    // Get service duration for end time calculation
    $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query for service duration
    $service = $wpdb->get_row(
        $wpdb->prepare("SELECT duration FROM `" . esc_sql($services_table) . "` WHERE id = %d", $service_id),
        ARRAY_A
    );
    
    if (!$service) {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Invalid service selected.', 'nuoria-service-booking-appointments') . '</p></div>';
        return;
    }
    
    $booking_time = isset($_POST['booking_time']) ? sanitize_text_field(wp_unslash($_POST['booking_time'])) : '';
    $end_time = gmdate('H:i:s', strtotime($booking_time) + ($service['duration'] * 60));
    
    $booking_data = array(
        'customer_id'    => $customer_id,
        'customer_name'  => $customer_name,
        'customer_email' => $customer_email,
        'customer_phone' => $customer_phone,
        'service_id'     => $service_id,
        'booking_date'   => isset($_POST['booking_date']) ? sanitize_text_field(wp_unslash($_POST['booking_date'])) : '',
        'booking_time'   => $booking_time,
        'end_time'       => $end_time,
        'status'         => isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'pending',
        'notes'          => isset($_POST['notes']) ? wp_kses_post(wp_unslash($_POST['notes'])) : '',
        'updated_at'     => current_time('mysql'),
    );
    
    if ($is_edit) {
        // Get old status before update
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $old_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM `" . esc_sql($bookings_table) . "` WHERE id = %d", $booking_id));
        
        // Update existing booking
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table update for booking
        $wpdb->update($bookings_table, $booking_data, array('id' => $booking_id));
        
        // Trigger email if status changed
        $new_status = $booking_data['status'];
        if ($old_status !== $new_status) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
            do_action('nuoria_service_booking_appointments_booking_status_changed', $booking_id, $old_status, $new_status);
        }
        
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Booking updated successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
        
        // Refresh booking data
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query to refresh data
        $booking = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT b.*, 
                        s.name as service_name, 
                        s.duration as service_duration
                 FROM `" . esc_sql($bookings_table) . "` b
                 LEFT JOIN `" . esc_sql($services_table) . "` s ON b.service_id = s.id
                 WHERE b.id = %d",
                $booking_id
            ),
            ARRAY_A
        );
    } else {
        // Insert new booking
        $booking_data['created_at'] = current_time('mysql');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table insert for new booking
        $result = $wpdb->insert($bookings_table, $booking_data);
        
        if ($result === false) {
            $error_message = $wpdb->last_error;
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Error creating booking: ', 'nuoria-service-booking-appointments') . esc_html($error_message) . '</p></div>';
            
            // Check if it's a missing column error
            if (strpos($error_message, "Unknown column 'customer_id'") !== false) {
                echo '<div class="notice notice-warning"><p><strong>' . esc_html__('Database Update Required', 'nuoria-service-booking-appointments') . '</strong></p>';
                echo '<p>' . esc_html__('The bookings table needs to be updated. Please deactivate and reactivate the plugin to run database migrations.', 'nuoria-service-booking-appointments') . '</p></div>';
            }
        } else {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Booking created successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
            
            // Redirect to edit page
            $new_id = $wpdb->insert_id;
            $edit_url = add_query_arg(array(
                'page'   => 'nuoria-service-booking-appointments',
                'action' => 'edit',
                'id'     => $new_id
            ), admin_url('admin.php'));
            
            wp_enqueue_script('jquery');
            wp_add_inline_script('jquery', 'window.location.href = "' . esc_url($edit_url) . '";');
        }
    }
}

// Get all services for dropdown
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query for services dropdown
$services = $wpdb->get_results($wpdb->prepare("SELECT id, name, duration FROM `" . esc_sql($services_table) . "` WHERE is_active = %d ORDER BY name ASC", 1), ARRAY_A);

// Check for SQL errors
if ($wpdb->last_error) {
    echo '<div class="notice notice-error"><p><strong>Database Error:</strong> ' . esc_html($wpdb->last_error) . '</p></div>';
}

// Check if services exist
if (empty($services)) {
    echo '<div class="notice notice-warning"><p>' . esc_html__('No active services found. Please add services first.', 'nuoria-service-booking-appointments') . ' <a href="' . esc_url(admin_url('admin.php?page=nuoria-service-booking-appointments-services')) . '">' . esc_html__('Add Services', 'nuoria-service-booking-appointments') . '</a></p></div>';
}

// Set default values
$defaults = array(
    'customer_id'       => 0,
    'customer_name'     => '',
    'customer_email'    => '',
    'customer_phone'    => '',
    'service_id'        => '',
    'booking_date'      => current_time('Y-m-d'),
    'booking_time'      => '09:00',
    'status'            => 'pending',
    'notes'             => '',
);

$booking = $booking ? $booking : $defaults;

$back_url = add_query_arg(array('page' => 'nuoria-service-booking-appointments'), admin_url('admin.php'));
?>

<div class="wrap">
    <h1><?php echo $is_edit ? esc_html__('Edit Booking', 'nuoria-service-booking-appointments') : esc_html__('Add New Booking', 'nuoria-service-booking-appointments'); ?></h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('save_booking'); ?>
        
        <h2><?php echo esc_html__('Customer Information', 'nuoria-service-booking-appointments'); ?></h2>
        <table class="form-table" role="presentation">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="customer_name"><?php echo esc_html__('Customer Name', 'nuoria-service-booking-appointments'); ?> <span class="description">(required)</span></label>
                    </th>
                    <td>
                        <input type="text" name="customer_name" id="customer_name" class="regular-text" value="<?php echo esc_attr($booking['customer_name']); ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="customer_email"><?php echo esc_html__('Email', 'nuoria-service-booking-appointments'); ?> <span class="description">(required)</span></label>
                    </th>
                    <td>
                        <input type="email" name="customer_email" id="customer_email" class="regular-text" value="<?php echo esc_attr($booking['customer_email']); ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="customer_phone"><?php echo esc_html__('Phone', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <input type="tel" name="customer_phone" id="customer_phone" class="regular-text" value="<?php echo esc_attr($booking['customer_phone']); ?>">
                    </td>
                </tr>
            </tbody>
        </table>
        
        <h2><?php echo esc_html__('Booking Details', 'nuoria-service-booking-appointments'); ?></h2>
        <table class="form-table" role="presentation">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="service_id"><?php echo esc_html__('Service', 'nuoria-service-booking-appointments'); ?> <span class="description">(required)</span></label>
                    </th>
                    <td>
                        <select name="service_id" id="service_id" class="regular-text" required>
                            <option value=""><?php echo esc_html__('Select a service', 'nuoria-service-booking-appointments'); ?></option>
                            <?php foreach ($services as $service) : ?>
                                <option value="<?php echo esc_attr($service['id']); ?>" <?php selected($booking['service_id'], $service['id']); ?>>
                                    <?php echo esc_html($service['name']); ?> (<?php echo esc_html($service['duration']); ?> min)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="booking_date"><?php echo esc_html__('Date', 'nuoria-service-booking-appointments'); ?> <span class="description">(required)</span></label>
                    </th>
                    <td>
                        <input type="date" name="booking_date" id="booking_date" value="<?php echo esc_attr($booking['booking_date']); ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="booking_time"><?php echo esc_html__('Time', 'nuoria-service-booking-appointments'); ?> <span class="description">(required)</span></label>
                    </th>
                    <td>
                        <input type="time" name="booking_time" id="booking_time" value="<?php echo esc_attr($booking['booking_time']); ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="status"><?php echo esc_html__('Status', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <select name="status" id="status" class="regular-text">
                            <option value="pending" <?php selected($booking['status'], 'pending'); ?>><?php echo esc_html__('Pending', 'nuoria-service-booking-appointments'); ?></option>
                            <option value="approved" <?php selected($booking['status'], 'approved'); ?>><?php echo esc_html__('Approved', 'nuoria-service-booking-appointments'); ?></option>
                            <option value="completed" <?php selected($booking['status'], 'completed'); ?>><?php echo esc_html__('Completed', 'nuoria-service-booking-appointments'); ?></option>
                            <option value="cancelled" <?php selected($booking['status'], 'cancelled'); ?>><?php echo esc_html__('Cancelled', 'nuoria-service-booking-appointments'); ?></option>
                        </select>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="notes"><?php echo esc_html__('Customer Notes', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <textarea name="notes" id="notes" rows="5" class="large-text"><?php echo esc_textarea($booking['notes']); ?></textarea>
                        <p class="description"><?php echo esc_html__('Notes submitted on the frontend booking form (visible to staff only).', 'nuoria-service-booking-appointments'); ?></p>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <p class="submit">
            <input type="submit" name="submit_booking" id="submit" class="button button-primary" value="<?php echo $is_edit ? esc_attr__('Update Booking', 'nuoria-service-booking-appointments') : esc_attr__('Create Booking', 'nuoria-service-booking-appointments'); ?>">
            <a href="<?php echo esc_url($back_url); ?>" class="button"><?php echo esc_html__('Cancel', 'nuoria-service-booking-appointments'); ?></a>
        </p>
    </form>
</div>
