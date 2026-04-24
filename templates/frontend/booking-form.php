<?php
/**
 * Booking Form Template
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<?php
// Get settings
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables, not globals
$nuoria_service_booking_appointments_settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
$show_steps = isset($nuoria_service_booking_appointments_settings['show_booking_steps']) ? $nuoria_service_booking_appointments_settings['show_booking_steps'] : true;
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="nuoria-service-booking-appointments-booking-widget" data-primary-color="<?php echo esc_attr($atts['primary_color']); ?>">
    <div class="nuoria-service-booking-appointments-messages"></div>

    <!-- Step Indicators -->
    <?php if ($show_steps) : ?>
    <div class="nuoria-service-booking-appointments-step-indicators">
        <div class="nuoria-service-booking-appointments-step-indicator active" data-step="1">
            <span class="step-number">1</span>
            <span class="step-label"><?php esc_html_e('Select Service', 'nuoria-service-booking-appointments'); ?></span>
        </div>
        <div class="nuoria-service-booking-appointments-step-indicator" data-step="2">
            <span class="step-number">2</span>
            <span class="step-label"><?php esc_html_e('Choose Date & Time', 'nuoria-service-booking-appointments'); ?></span>
        </div>
        <div class="nuoria-service-booking-appointments-step-indicator" data-step="3">
            <span class="step-number">3</span>
            <span class="step-label"><?php esc_html_e('Your Details', 'nuoria-service-booking-appointments'); ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Steps Container -->
    <div class="nuoria-service-booking-appointments-steps">
        <!-- Step 1: Service Selection -->
        <div class="nuoria-service-booking-appointments-step active" data-step="1">
            <h3><?php esc_html_e('Select a Service', 'nuoria-service-booking-appointments'); ?></h3>
            <div class="nuoria-service-booking-appointments-services-list">
                <div class="nuoria-service-booking-appointments-loading"><?php esc_html_e('Loading services...', 'nuoria-service-booking-appointments'); ?></div>
            </div>
            <div class="nuoria-service-booking-appointments-navigation">
                <button type="button" class="nuoria-service-booking-appointments-btn nuoria-service-booking-appointments-btn-secondary nuoria-service-booking-appointments-btn-prev" disabled>
                    <?php esc_html_e('Previous', 'nuoria-service-booking-appointments'); ?>
                </button>
                <button type="button" class="nuoria-service-booking-appointments-btn nuoria-service-booking-appointments-btn-primary nuoria-service-booking-appointments-btn-next" disabled>
                    <?php esc_html_e('Next', 'nuoria-service-booking-appointments'); ?>
                </button>
            </div>
        </div>

        <!-- Step 2: Date & Time Selection -->
        <div class="nuoria-service-booking-appointments-step" data-step="2">
            <h3><?php esc_html_e('Choose Date & Time', 'nuoria-service-booking-appointments'); ?></h3>
            <div class="nuoria-service-booking-appointments-datetime-selection">
                <div class="nuoria-service-booking-appointments-date-section">
                    <h4 class="nuoria-service-booking-appointments-section-title"><?php esc_html_e('Select Date', 'nuoria-service-booking-appointments'); ?></h4>
                    <input type="text" class="nuoria-service-booking-appointments-date-picker" placeholder="<?php esc_attr_e('Choose a date', 'nuoria-service-booking-appointments'); ?>" readonly>
                </div>
                <div class="nuoria-service-booking-appointments-time-section">
                    <h4 class="nuoria-service-booking-appointments-section-title"><?php esc_html_e('Select Time', 'nuoria-service-booking-appointments'); ?></h4>
                    <div class="nuoria-service-booking-appointments-time-slots">
                        <p><?php esc_html_e('Please select a date first', 'nuoria-service-booking-appointments'); ?></p>
                    </div>
                </div>
            </div>
            <div class="nuoria-service-booking-appointments-navigation">
                <button type="button" class="nuoria-service-booking-appointments-btn nuoria-service-booking-appointments-btn-secondary nuoria-service-booking-appointments-btn-prev">
                    <?php esc_html_e('Previous', 'nuoria-service-booking-appointments'); ?>
                </button>
                <button type="button" class="nuoria-service-booking-appointments-btn nuoria-service-booking-appointments-btn-primary nuoria-service-booking-appointments-btn-next" disabled>
                    <?php esc_html_e('Next', 'nuoria-service-booking-appointments'); ?>
                </button>
            </div>
        </div>

        <!-- Step 3: Customer Details -->
        <div class="nuoria-service-booking-appointments-step" data-step="3">
            <h3><?php esc_html_e('Your Details', 'nuoria-service-booking-appointments'); ?></h3>
            <form class="nuoria-service-booking-appointments-booking-form">
                <div class="nuoria-service-booking-appointments-form-group">
                    <label class="nuoria-service-booking-appointments-form-label" for="customer_name">
                        <?php esc_html_e('Full Name', 'nuoria-service-booking-appointments'); ?> <span class="required">*</span>
                    </label>
                    <input type="text" id="customer_name" name="customer_name" class="nuoria-service-booking-appointments-form-control" required>
                </div>

                <div class="nuoria-service-booking-appointments-form-group">
                    <label class="nuoria-service-booking-appointments-form-label" for="customer_email">
                        <?php esc_html_e('Email Address', 'nuoria-service-booking-appointments'); ?> <span class="required">*</span>
                    </label>
                    <input type="email" id="customer_email" name="customer_email" class="nuoria-service-booking-appointments-form-control" required>
                </div>

                <div class="nuoria-service-booking-appointments-form-group">
                    <label class="nuoria-service-booking-appointments-form-label" for="customer_phone">
                        <?php esc_html_e('Phone Number', 'nuoria-service-booking-appointments'); ?>
                    </label>
                    <input type="tel" id="customer_phone" name="customer_phone" class="nuoria-service-booking-appointments-form-control">
                </div>

                <div class="nuoria-service-booking-appointments-form-group">
                    <label class="nuoria-service-booking-appointments-form-label" for="notes">
                        <?php esc_html_e('Additional Notes', 'nuoria-service-booking-appointments'); ?>
                    </label>
                    <textarea id="notes" name="notes" class="nuoria-service-booking-appointments-form-control" rows="4"></textarea>
                </div>

                <!-- Honeypot field - Hidden from users but visible to bots -->
                <div class="nuoria-service-booking-appointments-form-group nuoria-service-booking-appointments-hp-field" style="position: absolute; left: -9000px; overflow: hidden; height: 0;">
                    <label class="nuoria-service-booking-appointments-form-label" for="website_url"><?php esc_html_e('Website', 'nuoria-service-booking-appointments'); ?></label>
                    <input type="text" id="website_url" name="nuoria_service_booking_appointments_website_url" class="nuoria-service-booking-appointments-form-control" tabindex="-1" autocomplete="off">
                </div>

                <div class="nuoria-service-booking-appointments-navigation">
                    <button type="button" class="nuoria-service-booking-appointments-btn nuoria-service-booking-appointments-btn-secondary nuoria-service-booking-appointments-btn-prev">
                        <?php esc_html_e('Previous', 'nuoria-service-booking-appointments'); ?>
                    </button>
                    <button type="submit" class="nuoria-service-booking-appointments-btn nuoria-service-booking-appointments-btn-primary">
                        <?php esc_html_e('Book Appointment', 'nuoria-service-booking-appointments'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
