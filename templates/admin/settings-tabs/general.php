<?php
/**
 * General Settings Tab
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
    <h2><?php esc_html_e('Shortcodes', 'nuoria-service-booking-appointments'); ?></h2>
    <p><?php esc_html_e('Copy and paste these shortcodes into any page or post to display the booking widget.', 'nuoria-service-booking-appointments'); ?></p>
    
    <table class="form-table">
        <tr>
            <th scope="row"><label><?php esc_html_e('Booking Form', 'nuoria-service-booking-appointments'); ?></label></th>
            <td>
                <code>[nuoria_service_booking_appointments_form]</code>
                <p class="description"><?php esc_html_e('Displays the step-by-step booking wizard.', 'nuoria-service-booking-appointments'); ?></p>
            </td>
        </tr>
    </table>
    
    <div class="nuoria-service-booking-appointments-settings-notice" style="margin-top: 15px; padding: 10px; background-color: #f0f0f1; border-left: 4px solid #72aee6;">
        <p style="margin: 0;">
            <strong><?php esc_html_e('Tip:', 'nuoria-service-booking-appointments'); ?></strong> 
            <?php esc_html_e('If you are using Gutenberg, Elementor, or Beaver Builder, you can use our dedicated widgets directly within the page builder instead of using shortcodes.', 'nuoria-service-booking-appointments'); ?>
        </p>
    </div>
</div>



<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Date & Time Settings', 'nuoria-service-booking-appointments'); ?></h2>
    
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="time_slot_duration"><?php esc_html_e('Time Slot Duration', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <select id="time_slot_duration" name="time_slot_duration">
                    <option value="15" <?php selected($nuoria_service_booking_appointments_settings['time_slot_duration'], 15); ?>>15 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                    <option value="30" <?php selected($nuoria_service_booking_appointments_settings['time_slot_duration'], 30); ?>>30 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                    <option value="45" <?php selected($nuoria_service_booking_appointments_settings['time_slot_duration'], 45); ?>>45 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                    <option value="60" <?php selected($nuoria_service_booking_appointments_settings['time_slot_duration'], 60); ?>>60 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                </select>
                <p class="description">
                    <?php esc_html_e('Default duration for appointment time slots.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="buffer_time"><?php esc_html_e('Buffer Time', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <select id="buffer_time" name="buffer_time">
                    <option value="0" <?php selected($nuoria_service_booking_appointments_settings['buffer_time'], 0); ?>>0 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                    <option value="5" <?php selected($nuoria_service_booking_appointments_settings['buffer_time'], 5); ?>>5 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                    <option value="10" <?php selected($nuoria_service_booking_appointments_settings['buffer_time'], 10); ?>>10 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                    <option value="15" <?php selected($nuoria_service_booking_appointments_settings['buffer_time'], 15); ?>>15 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                    <option value="30" <?php selected($nuoria_service_booking_appointments_settings['buffer_time'], 30); ?>>30 <?php esc_html_e('minutes', 'nuoria-service-booking-appointments'); ?></option>
                </select>
                <p class="description">
                    <?php esc_html_e('Time buffer between appointments for preparation or cleanup.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="appointments_per_slot"><?php esc_html_e('Appointments Per Time Slot', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="number" 
                       id="appointments_per_slot" 
                       name="appointments_per_slot" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['appointments_per_slot']) ? $nuoria_service_booking_appointments_settings['appointments_per_slot'] : 1); ?>" 
                       min="1" 
                       max="100" 
                       step="1" 
                       class="small-text" />
                <p class="description">
                    <?php esc_html_e('Maximum number of appointments allowed per time slot. Set to 1 for exclusive bookings, or higher to allow multiple concurrent appointments.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
    </table>
</div>

<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Business Hours', 'nuoria-service-booking-appointments'); ?></h2>
    
    <table class="nuoria-service-booking-appointments-business-hours-table">
        <thead>
            <tr>
                <th><?php esc_html_e('Day', 'nuoria-service-booking-appointments'); ?></th>
                <th><?php esc_html_e('Enabled', 'nuoria-service-booking-appointments'); ?></th>
                <th><?php esc_html_e('Start Time', 'nuoria-service-booking-appointments'); ?></th>
                <th><?php esc_html_e('End Time', 'nuoria-service-booking-appointments'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variable
            $nuoria_service_booking_appointments_days = array(
                'monday' => __('Monday', 'nuoria-service-booking-appointments'),
                'tuesday' => __('Tuesday', 'nuoria-service-booking-appointments'),
                'wednesday' => __('Wednesday', 'nuoria-service-booking-appointments'),
                'thursday' => __('Thursday', 'nuoria-service-booking-appointments'),
                'friday' => __('Friday', 'nuoria-service-booking-appointments'),
                'saturday' => __('Saturday', 'nuoria-service-booking-appointments'),
                'sunday' => __('Sunday', 'nuoria-service-booking-appointments'),
            );
            
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables in foreach loop
            foreach ($nuoria_service_booking_appointments_days as $nuoria_service_booking_appointments_day_key => $nuoria_service_booking_appointments_day_label) {
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variable
                $nuoria_service_booking_appointments_day_settings = isset($nuoria_service_booking_appointments_settings['business_hours'][$nuoria_service_booking_appointments_day_key]) ? $nuoria_service_booking_appointments_settings['business_hours'][$nuoria_service_booking_appointments_day_key] : array(
                    'enabled' => false,
                    'start' => '09:00',
                    'end' => '17:00'
                );
                ?>
                <tr class="nuoria-service-booking-appointments-business-hours-row" data-day="<?php echo esc_attr($nuoria_service_booking_appointments_day_key); ?>">
                    <td><strong><?php echo esc_html($nuoria_service_booking_appointments_day_label); ?></strong></td>
                    <td>
                        <input type="checkbox" 
                               class="day-enabled"
                               <?php checked($nuoria_service_booking_appointments_day_settings['enabled'], true); ?> />
                    </td>
                    <td>
                        <input type="time" 
                               class="day-start"
                               value="<?php echo esc_attr($nuoria_service_booking_appointments_day_settings['start']); ?>" />
                    </td>
                    <td>
                        <input type="time" 
                               class="day-end"
                               value="<?php echo esc_attr($nuoria_service_booking_appointments_day_settings['end']); ?>" />
                    </td>
                </tr>
                <?php
            }
            ?>
        </tbody>
    </table>
    <p class="description">
        <?php esc_html_e('Set your business operating hours for each day of the week.', 'nuoria-service-booking-appointments'); ?>
    </p>
</div>
