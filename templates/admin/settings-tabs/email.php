<?php
/**
 * Email Settings Tab
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Email Configuration', 'nuoria-service-booking-appointments'); ?></h2>
    
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="email_from_name"><?php esc_html_e('From Name', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="email_from_name" 
                       name="email_from_name" 
                       value="<?php echo esc_attr($nuoria_service_booking_appointments_settings['email_from_name']); ?>" 
                       class="regular-text" 
                       required />
                <p class="description">
                    <?php esc_html_e('The name that will appear in the "From" field of booking emails.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="email_from_email"><?php esc_html_e('From Email Address', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="email" 
                       id="email_from_email" 
                       name="email_from_email" 
                       value="<?php echo esc_attr($nuoria_service_booking_appointments_settings['email_from_email']); ?>" 
                       class="regular-text" 
                       required />
                <p class="description">
                    <?php esc_html_e('The email address that will appear in the "From" field of booking emails.', 'nuoria-service-booking-appointments'); ?>
                    <br>
                    <strong><?php esc_html_e('Important:', 'nuoria-service-booking-appointments'); ?></strong>
                    <?php esc_html_e('Use an email address from your domain to avoid emails being marked as spam.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
    </table>
</div>
