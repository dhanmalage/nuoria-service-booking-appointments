<?php
/**
 * Booking Widget Settings Tab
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
    <h2><?php esc_html_e('Widget Display Settings', 'nuoria-service-booking-appointments'); ?></h2>
    
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="show_booking_steps"><?php esc_html_e('Show Booking Steps', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <label>
                    <input type="checkbox" 
                           id="show_booking_steps" 
                           name="show_booking_steps" 
                           value="1" 
                           <?php checked(!isset($nuoria_service_booking_appointments_settings['show_booking_steps']) || $nuoria_service_booking_appointments_settings['show_booking_steps'], true); ?> />
                    <?php esc_html_e('Display the step progress indicator at the top of the booking widget.', 'nuoria-service-booking-appointments'); ?>
                </label>
            </td>
        </tr>
    </table>
</div>

<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Color Customization', 'nuoria-service-booking-appointments'); ?></h2>
    <p class="description"><?php esc_html_e('Customize the look and feel of your booking widget to match your brand.', 'nuoria-service-booking-appointments'); ?></p>
    
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="step_indicator_color"><?php esc_html_e('Step Indicator - Active', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="step_indicator_color" 
                       name="step_indicator_color" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['step_indicator_color']) ? $nuoria_service_booking_appointments_settings['step_indicator_color'] : '#0073aa'); ?>" 
                       class="nuoria-service-booking-appointments-color-picker" 
                       data-default-color="#0073aa" />
                <p class="description">
                    <?php esc_html_e('Circle color for the active/current step.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="step_indicator_inactive_color"><?php esc_html_e('Step Indicator - Inactive', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="step_indicator_inactive_color" 
                       name="step_indicator_inactive_color" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['step_indicator_inactive_color']) ? $nuoria_service_booking_appointments_settings['step_indicator_inactive_color'] : '#cccccc'); ?>" 
                       class="nuoria-service-booking-appointments-color-picker" 
                       data-default-color="#cccccc" />
                <p class="description">
                    <?php esc_html_e('Circle color for inactive/upcoming steps.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="step_indicator_completed_color"><?php esc_html_e('Step Indicator - Completed', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="step_indicator_completed_color" 
                       name="step_indicator_completed_color" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['step_indicator_completed_color']) ? $nuoria_service_booking_appointments_settings['step_indicator_completed_color'] : '#46b450'); ?>" 
                       class="nuoria-service-booking-appointments-color-picker" 
                       data-default-color="#46b450" />
                <p class="description">
                    <?php esc_html_e('Circle color for completed steps.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="button_color"><?php esc_html_e('Button Color', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="button_color" 
                       name="button_color" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['button_color']) ? $nuoria_service_booking_appointments_settings['button_color'] : '#0073aa'); ?>" 
                       class="nuoria-service-booking-appointments-color-picker" 
                       data-default-color="#0073aa" />
                <p class="description">
                    <?php esc_html_e('Background color for all buttons (Next, Previous, Book Appointment).', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="button_text_color"><?php esc_html_e('Button Text Color', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="button_text_color" 
                       name="button_text_color" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['button_text_color']) ? $nuoria_service_booking_appointments_settings['button_text_color'] : '#ffffff'); ?>" 
                       class="nuoria-service-booking-appointments-color-picker" 
                       data-default-color="#ffffff" />
                <p class="description">
                    <?php esc_html_e('Text color for all buttons.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="background_color"><?php esc_html_e('Background Color', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="background_color" 
                       name="background_color" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['background_color']) ? $nuoria_service_booking_appointments_settings['background_color'] : '#ffffff'); ?>" 
                       class="nuoria-service-booking-appointments-color-picker" 
                       data-default-color="#ffffff" />
                <p class="description">
                    <?php esc_html_e('Background color of the widget container.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="text_color"><?php esc_html_e('Text Color', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="text" 
                       id="text_color" 
                       name="text_color" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['text_color']) ? $nuoria_service_booking_appointments_settings['text_color'] : '#333333'); ?>" 
                       class="nuoria-service-booking-appointments-color-picker" 
                       data-default-color="#333333" />
                <p class="description">
                    <?php esc_html_e('Main text color.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
    </table>
</div>

<div class="nuoria-service-booking-appointments-settings-section">
    <h2><?php esc_html_e('Typography Settings', 'nuoria-service-booking-appointments'); ?></h2>
    
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="font_size_base"><?php esc_html_e('Base Font Size', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="number" 
                       id="font_size_base" 
                       name="font_size_base" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['font_size_base']) ? $nuoria_service_booking_appointments_settings['font_size_base'] : 16); ?>" 
                       min="10" 
                       max="30" 
                       step="1" 
                       class="small-text" /> px
                <p class="description">
                    <?php esc_html_e('Default font size for the booking form text.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="font_size_heading"><?php esc_html_e('Heading Font Size', 'nuoria-service-booking-appointments'); ?></label>
            </th>
            <td>
                <input type="number" 
                       id="font_size_heading" 
                       name="font_size_heading" 
                       value="<?php echo esc_attr(isset($nuoria_service_booking_appointments_settings['font_size_heading']) ? $nuoria_service_booking_appointments_settings['font_size_heading'] : 24); ?>" 
                       min="14" 
                       max="40" 
                       step="1" 
                       class="small-text" /> px
                <p class="description">
                    <?php esc_html_e('Font size for section headings.', 'nuoria-service-booking-appointments'); ?>
                </p>
            </td>
        </tr>
    </table>
</div>


