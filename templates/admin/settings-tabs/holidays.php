<?php
/**
 * Holidays Settings Tab
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get holidays from settings
$Nuoria_Service_Booking_Appointments_holidays = isset($nuoria_service_booking_appointments_settings['holidays']) && is_array($nuoria_service_booking_appointments_settings['holidays']) ? $nuoria_service_booking_appointments_settings['holidays'] : array();
?>

<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Holiday Management', 'nuoria-service-booking-appointments'); ?></h2>
    
    <p class="description">
        <?php esc_html_e('Define holidays when booking will not be available. Holidays override business hours and prevent bookings on those dates.', 'nuoria-service-booking-appointments'); ?>
    </p>
    
    <table class="wp-list-table widefat fixed striped table-view-list">
        <thead>
            <tr>
                <th scope="col" class="manage-column column-name"><?php esc_html_e('Holiday Name', 'nuoria-service-booking-appointments'); ?></th>
                <th scope="col" class="manage-column column-date"><?php esc_html_e('Date', 'nuoria-service-booking-appointments'); ?></th>
                <th scope="col" class="manage-column column-recurring"><?php esc_html_e('Recurring', 'nuoria-service-booking-appointments'); ?></th>
                <th scope="col" class="manage-column column-actions" style="width: 80px; text-align: center;"><?php esc_html_e('Actions', 'nuoria-service-booking-appointments'); ?></th>
            </tr>
        </thead>
        <tbody id="nuoria-service-booking-appointments-holidays-list">
            <?php if (!empty($Nuoria_Service_Booking_Appointments_holidays)) : ?>
                <?php // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variables ?>
                <?php foreach ($Nuoria_Service_Booking_Appointments_holidays as $index => $holiday) : ?>
                    <tr class="nuoria-service-booking-appointments-holiday-item">
                        <td>
                            <input type="text" 
                                   class="holiday-name regular-text" 
                                   style="width: 100%;"
                                   value="<?php echo esc_attr($holiday['name']); ?>" 
                                   placeholder="<?php esc_attr_e('e.g., Christmas Day', 'nuoria-service-booking-appointments'); ?>" />
                        </td>
                        <td>
                            <input type="date" 
                                   class="holiday-date" 
                                   value="<?php echo esc_attr($holiday['date']); ?>" 
                                   required />
                        </td>
                        <td>
                            <label>
                                <input type="checkbox" 
                                       class="holiday-recurring" 
                                       value="1" 
                                       <?php checked(!empty($holiday['recurring']), true); ?> />
                                <?php esc_html_e('Repeat yearly', 'nuoria-service-booking-appointments'); ?>
                            </label>
                        </td>
                        <td style="text-align: center;">
                            <button type="button" class="button button-small nuoria-service-booking-appointments-remove-holiday" aria-label="<?php esc_attr_e('Remove holiday', 'nuoria-service-booking-appointments'); ?>">
                                <span class="dashicons dashicons-trash" style="margin-top: 3px;"></span>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div id="nuoria-service-booking-appointments-no-holidays-message" style="<?php echo esc_attr((empty($Nuoria_Service_Booking_Appointments_holidays) ? '' : 'display: none;') . ' padding: 20px; text-align: center; color: #666; background: #fff; border: 1px solid #e5e5e5; border-top: none;'); ?>">
        <?php esc_html_e('No holidays defined.', 'nuoria-service-booking-appointments'); ?>
    </div>
    
    <p style="margin-top: 15px;">
        <button type="button" class="button button-secondary" id="nuoria-service-booking-appointments-add-holiday">
            <span class="dashicons dashicons-plus-alt2" style="vertical-align: text-bottom;"></span>
            <?php esc_html_e('Add Holiday', 'nuoria-service-booking-appointments'); ?>
        </button>
    </p>
</div>

