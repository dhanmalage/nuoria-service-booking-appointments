<?php
/**
 * Service Add/Edit Form Template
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
$table_name = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services';

$service_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_edit = $service_id > 0;

// Get service data if editing
$service = null;
if ($is_edit) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table query
    $service = $wpdb->get_row($wpdb->prepare("SELECT * FROM `" . esc_sql($table_name) . "` WHERE id = %d", $service_id), ARRAY_A);
    
    if (!$service) {
        echo '<div class="notice notice-error"><p>' . esc_html__('Service not found.', 'nuoria-service-booking-appointments') . '</p></div>';
        return;
    }
}

// Handle form submission
if (isset($_POST['submit_service'])) {
    check_admin_referer('save_service');
    
    $data = array(
        'name'          => isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '',
        'description'   => isset($_POST['description']) ? wp_kses_post(wp_unslash($_POST['description'])) : '',
        'duration'      => isset($_POST['duration']) ? intval($_POST['duration']) : 30,
        'price'         => isset($_POST['price']) ? floatval($_POST['price']) : 0,
        'category'      => isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '',
        'color'         => isset($_POST['color']) ? sanitize_hex_color(wp_unslash($_POST['color'])) : '#3498db',
        'buffer_before' => isset($_POST['buffer_before']) ? intval($_POST['buffer_before']) : 0,
        'buffer_after'  => isset($_POST['buffer_after']) ? intval($_POST['buffer_after']) : 0,
        'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        'updated_at'    => current_time('mysql'),
    );
    
    if ($is_edit) {
        // Update existing service
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table update
        $wpdb->update($table_name, $data, array('id' => $service_id));
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Service updated successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
        
        // Refresh service data
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table query
        $service = $wpdb->get_row($wpdb->prepare("SELECT * FROM `" . esc_sql($table_name) . "` WHERE id = %d", $service_id), ARRAY_A);
    } else {
        // Insert new service
        $data['created_at'] = current_time('mysql');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin table insert
        $wpdb->insert($table_name, $data);
        
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Service created successfully.', 'nuoria-service-booking-appointments') . '</p></div>';
        
        // Redirect to edit page
        $new_id = $wpdb->insert_id;
        $edit_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments-services',
            'action' => 'edit',
            'id'     => $new_id
        ), admin_url('admin.php'));
        
        wp_enqueue_script('jquery');
        wp_add_inline_script('jquery', 'window.location.href = "' . esc_url($edit_url) . '";');
    }
}

// Set default values
$defaults = array(
    'name'          => '',
    'description'   => '',
    'duration'      => 30,
    'price'         => 0.00,
    'category'      => '',
    'color'         => '#3498db',
    'buffer_before' => 0,
    'buffer_after'  => 0,
    'is_active'     => 1,
);

$service = $service ? $service : $defaults;

$back_url = add_query_arg(array('page' => 'nuoria-service-booking-appointments-services'), admin_url('admin.php'));
?>

<div class="wrap">
    <h1><?php echo $is_edit ? esc_html__('Edit Service', 'nuoria-service-booking-appointments') : esc_html__('Add New Service', 'nuoria-service-booking-appointments'); ?></h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('save_service'); ?>
        
        <table class="form-table" role="presentation">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="name"><?php echo esc_html__('Service Name', 'nuoria-service-booking-appointments'); ?> <span class="description">(required)</span></label>
                    </th>
                    <td>
                        <input type="text" name="name" id="name" class="regular-text" value="<?php echo esc_attr($service['name']); ?>" required>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="description"><?php echo esc_html__('Description', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <?php
                        wp_editor($service['description'], 'description', array(
                            'textarea_name' => 'description',
                            'textarea_rows' => 5,
                            'media_buttons' => false,
                            'teeny'         => true,
                        ));
                        ?>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="duration"><?php echo esc_html__('Duration (minutes)', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="duration" id="duration" class="small-text" value="<?php echo esc_attr($service['duration']); ?>" min="1" step="1" required>
                        <p class="description"><?php echo esc_html__('How long does this service take?', 'nuoria-service-booking-appointments'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="price"><?php echo esc_html__('Price', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="price" id="price" class="small-text" value="<?php echo esc_attr($service['price']); ?>" min="0" step="0.01">
                        <p class="description"><?php echo esc_html__('Service price (leave 0 for free)', 'nuoria-service-booking-appointments'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="category"><?php echo esc_html__('Category', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <input type="text" name="category" id="category" class="regular-text" value="<?php echo esc_attr($service['category']); ?>">
                        <p class="description"><?php echo esc_html__('Optional category for organizing services', 'nuoria-service-booking-appointments'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="color"><?php echo esc_html__('Color', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <input type="color" name="color" id="color" value="<?php echo esc_attr($service['color']); ?>">
                        <p class="description"><?php echo esc_html__('Color for calendar display', 'nuoria-service-booking-appointments'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="buffer_before"><?php echo esc_html__('Buffer Before (minutes)', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="buffer_before" id="buffer_before" class="small-text" value="<?php echo esc_attr($service['buffer_before']); ?>" min="0" step="1">
                        <p class="description"><?php echo esc_html__('Time to block before the appointment', 'nuoria-service-booking-appointments'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="buffer_after"><?php echo esc_html__('Buffer After (minutes)', 'nuoria-service-booking-appointments'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="buffer_after" id="buffer_after" class="small-text" value="<?php echo esc_attr($service['buffer_after']); ?>" min="0" step="1">
                        <p class="description"><?php echo esc_html__('Time to block after the appointment', 'nuoria-service-booking-appointments'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <?php echo esc_html__('Status', 'nuoria-service-booking-appointments'); ?>
                    </th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" name="is_active" value="1" <?php checked($service['is_active'], 1); ?>>
                                <?php echo esc_html__('Active', 'nuoria-service-booking-appointments'); ?>
                            </label>
                            <p class="description"><?php echo esc_html__('Only active services can be booked', 'nuoria-service-booking-appointments'); ?></p>
                        </fieldset>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <p class="submit">
            <input type="submit" name="submit_service" id="submit" class="button button-primary" value="<?php echo $is_edit ? esc_attr__('Update Service', 'nuoria-service-booking-appointments') : esc_attr__('Add Service', 'nuoria-service-booking-appointments'); ?>">
            <a href="<?php echo esc_url($back_url); ?>" class="button"><?php echo esc_html__('Cancel', 'nuoria-service-booking-appointments'); ?></a>
        </p>
    </form>
</div>
