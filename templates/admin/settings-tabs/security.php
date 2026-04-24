<?php
/**
 * Security Settings Tab Template
 *
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get settings
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$nuoria_service_booking_appointments_settings_class = new nuoria_service_booking_appointments_Settings();
$nuoria_service_booking_appointments_settings = $nuoria_service_booking_appointments_settings_class->get_settings();

$honeypot_enabled = isset($nuoria_service_booking_appointments_settings['enable_honeypot']) ? $nuoria_service_booking_appointments_settings['enable_honeypot'] : true;
$rate_limit_enabled = isset($nuoria_service_booking_appointments_settings['enable_rate_limit']) ? $nuoria_service_booking_appointments_settings['enable_rate_limit'] : true;
$rate_limit_max = isset($nuoria_service_booking_appointments_settings['rate_limit_max_requests']) ? $nuoria_service_booking_appointments_settings['rate_limit_max_requests'] : 3;
$rate_limit_window = isset($nuoria_service_booking_appointments_settings['rate_limit_time_window']) ? $nuoria_service_booking_appointments_settings['rate_limit_time_window'] : 3600;
// phpcs:enable
?>

<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Spam Protection', 'nuoria-service-booking-appointments'); ?></h2>
    
    <table class="form-table" role="presentation">
        <tbody>
            <tr>
                <th scope="row">
                    <?php esc_html_e('Honeypot Protection', 'nuoria-service-booking-appointments'); ?>
                </th>
                <td>
                    <fieldset>
                        <label for="enable_honeypot">
                            <input name="enable_honeypot" type="checkbox" id="enable_honeypot" value="1" <?php checked($honeypot_enabled, true); ?>>
                            <?php esc_html_e('Enable Honeypot Anti-Spam', 'nuoria-service-booking-appointments'); ?>
                        </label>
                        <p class="description">
                            <?php esc_html_e('Adds an invisible field to the booking form. If filled by bots, the submission is rejected.', 'nuoria-service-booking-appointments'); ?>
                        </p>
                    </fieldset>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Rate Limiting', 'nuoria-service-booking-appointments'); ?></h2>
    
    <table class="form-table" role="presentation">
        <tbody>
            <tr>
                <th scope="row">
                    <?php esc_html_e('Rate Limiting', 'nuoria-service-booking-appointments'); ?>
                </th>
                <td>
                    <fieldset>
                        <label for="enable_rate_limit">
                            <input name="enable_rate_limit" type="checkbox" id="enable_rate_limit" value="1" <?php checked($rate_limit_enabled, true); ?>>
                            <?php esc_html_e('Enable Rate Limiting', 'nuoria-service-booking-appointments'); ?>
                        </label>
                        <p class="description">
                            <?php esc_html_e('Limit the number of booking attempts from the same IP address.', 'nuoria-service-booking-appointments'); ?>
                        </p>
                    </fieldset>
                </td>
            </tr>
            
            <tr class="rate-limit-settings" style="<?php echo esc_attr($rate_limit_enabled ? '' : 'display:none;'); ?>">
                <th scope="row">
                    <label for="rate_limit_max_requests"><?php esc_html_e('Max Requests', 'nuoria-service-booking-appointments'); ?></label>
                </th>
                <td>
                    <input name="rate_limit_max_requests" type="number" id="rate_limit_max_requests" value="<?php echo esc_attr($rate_limit_max); ?>" class="small-text" min="1">
                    <p class="description">
                        <?php esc_html_e('Maximum number of submissions allowed.', 'nuoria-service-booking-appointments'); ?>
                    </p>
                </td>
            </tr>
            
            <tr class="rate-limit-settings" style="<?php echo esc_attr($rate_limit_enabled ? '' : 'display:none;'); ?>">
                <th scope="row">
                    <label for="rate_limit_time_window"><?php esc_html_e('Time Window', 'nuoria-service-booking-appointments'); ?></label>
                </th>
                <td>
                    <select name="rate_limit_time_window" id="rate_limit_time_window">
                        <option value="60" <?php selected($rate_limit_window, 60); ?>><?php esc_html_e('1 Minute', 'nuoria-service-booking-appointments'); ?></option>
                        <option value="300" <?php selected($rate_limit_window, 300); ?>><?php esc_html_e('5 Minutes', 'nuoria-service-booking-appointments'); ?></option>
                        <option value="900" <?php selected($rate_limit_window, 900); ?>><?php esc_html_e('15 Minutes', 'nuoria-service-booking-appointments'); ?></option>
                        <option value="1800" <?php selected($rate_limit_window, 1800); ?>><?php esc_html_e('30 Minutes', 'nuoria-service-booking-appointments'); ?></option>
                        <option value="3600" <?php selected($rate_limit_window, 3600); ?>><?php esc_html_e('1 Hour', 'nuoria-service-booking-appointments'); ?></option>
                        <option value="86400" <?php selected($rate_limit_window, 86400); ?>><?php esc_html_e('24 Hours', 'nuoria-service-booking-appointments'); ?></option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Time period for the maximum requests limit.', 'nuoria-service-booking-appointments'); ?>
                    </p>
                </td>
            </tr>
        </tbody>
    </table>
</div>


