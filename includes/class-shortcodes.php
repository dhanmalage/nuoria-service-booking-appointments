<?php
/**
 * Shortcodes Handler
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nuoria_Service_Booking_Appointments_Shortcodes {

    public function __construct() {
        add_shortcode('nuoria_service_booking_appointments_form', array($this, 'render_booking_form'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
    }

    /**
     * Enqueue frontend assets
     */
    public static function enqueue_assets() {
        // CSS
        wp_enqueue_style(
            'nuoria-service-booking-appointments-frontend',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION
        );

        // Flatpickr for date picker (bundled locally)
        wp_enqueue_style(
            'flatpickr',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/vendor/flatpickr/flatpickr.min.css',
            array(),
            '4.6.13'
        );

        wp_enqueue_script(
            'flatpickr',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/vendor/flatpickr/flatpickr.min.js',
            array('jquery'),
            '4.6.13',
            true
        );

        // Main JS files
        wp_enqueue_script(
            'nuoria-service-booking-appointments-booking-form',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/js/frontend/booking-form.js',
            array('jquery', 'flatpickr'),
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION,
            true
        );

        // Localize script
        wp_localize_script('nuoria-service-booking-appointments-booking-form', 'NuoriaServiceBookingAppointmentsData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('nuoria_service_booking_appointments_frontend_nonce'),
            'strings' => array(
                'loading' => __('Loading...', 'nuoria-service-booking-appointments'),
                'error' => __('An error occurred. Please try again.', 'nuoria-service-booking-appointments'),
                'success' => __('Booking successful!', 'nuoria-service-booking-appointments'),
            ),
        ));

        // Apply custom colors
        $nuoria_service_booking_appointments_settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
        
        $step_indicator_color = isset($nuoria_service_booking_appointments_settings['step_indicator_color']) ? sanitize_hex_color($nuoria_service_booking_appointments_settings['step_indicator_color']) : '';
        if (empty($step_indicator_color)) { $step_indicator_color = '#0073aa'; }

        $step_indicator_inactive_color = isset($nuoria_service_booking_appointments_settings['step_indicator_inactive_color']) ? sanitize_hex_color($nuoria_service_booking_appointments_settings['step_indicator_inactive_color']) : '';
        if (empty($step_indicator_inactive_color)) { $step_indicator_inactive_color = '#cccccc'; }

        $step_indicator_completed_color = isset($nuoria_service_booking_appointments_settings['step_indicator_completed_color']) ? sanitize_hex_color($nuoria_service_booking_appointments_settings['step_indicator_completed_color']) : '';
        if (empty($step_indicator_completed_color)) { $step_indicator_completed_color = '#46b450'; }

        $button_color = isset($nuoria_service_booking_appointments_settings['button_color']) ? sanitize_hex_color($nuoria_service_booking_appointments_settings['button_color']) : '';
        if (empty($button_color)) { $button_color = '#0073aa'; }

        $button_text_color = isset($nuoria_service_booking_appointments_settings['button_text_color']) ? sanitize_hex_color($nuoria_service_booking_appointments_settings['button_text_color']) : '';
        if (empty($button_text_color)) { $button_text_color = '#ffffff'; }
        
        $background_color = isset($nuoria_service_booking_appointments_settings['background_color']) ? sanitize_hex_color($nuoria_service_booking_appointments_settings['background_color']) : '';
        if (empty($background_color)) { $background_color = '#ffffff'; }

        $text_color = isset($nuoria_service_booking_appointments_settings['text_color']) ? sanitize_hex_color($nuoria_service_booking_appointments_settings['text_color']) : '';
        if (empty($text_color)) { $text_color = '#333333'; }

        $font_size_base = isset($nuoria_service_booking_appointments_settings['font_size_base']) ? absint($nuoria_service_booking_appointments_settings['font_size_base']) : 16;
        $font_size_heading = isset($nuoria_service_booking_appointments_settings['font_size_heading']) ? absint($nuoria_service_booking_appointments_settings['font_size_heading']) : 24;
        
        $custom_css = "
            :root {
                --nuoria-service-booking-appointments-step-indicator-color: " . $step_indicator_color . ";
                --nuoria-service-booking-appointments-step-indicator-inactive-color: " . $step_indicator_inactive_color . ";
                --nuoria-service-booking-appointments-step-indicator-completed-color: " . $step_indicator_completed_color . ";
                --nuoria-service-booking-appointments-button-color: " . $button_color . ";
                --nuoria-service-booking-appointments-button-text-color: " . $button_text_color . ";
                --nuoria-service-booking-appointments-background-color: " . $background_color . ";
                --nuoria-service-booking-appointments-text-color: " . $text_color . ";
                --nuoria-service-booking-appointments-font-size-base: " . $font_size_base . "px;
                --nuoria-service-booking-appointments-font-size-heading: " . $font_size_heading . "px;
            }
            .nuoria-service-booking-appointments-booking-widget {
                background-color: var(--nuoria-service-booking-appointments-background-color);
                color: var(--nuoria-service-booking-appointments-text-color);
                font-size: var(--nuoria-service-booking-appointments-font-size-base);
            }
            .nuoria-service-booking-appointments-booking-widget h3, .nuoria-service-booking-appointments-booking-widget h4 {
                font-size: var(--nuoria-service-booking-appointments-font-size-heading);
            }
            .nuoria-service-booking-appointments-btn-primary,
            .nuoria-service-booking-appointments-btn-secondary {
                background-color: var(--nuoria-service-booking-appointments-button-color) !important;
                border-color: var(--nuoria-service-booking-appointments-button-color) !important;
                color: var(--nuoria-service-booking-appointments-button-text-color) !important;
            }
            .nuoria-service-booking-appointments-step-indicator .step-number {
                background-color: var(--nuoria-service-booking-appointments-step-indicator-inactive-color) !important;
                border-color: var(--nuoria-service-booking-appointments-step-indicator-inactive-color) !important;
            }
            .nuoria-service-booking-appointments-step-indicator.active .step-number {
                background-color: var(--nuoria-service-booking-appointments-step-indicator-color) !important;
                border-color: var(--nuoria-service-booking-appointments-step-indicator-color) !important;
            }
            .nuoria-service-booking-appointments-step-indicator.completed .step-number {
                background-color: var(--nuoria-service-booking-appointments-step-indicator-completed-color) !important;
                border-color: var(--nuoria-service-booking-appointments-step-indicator-completed-color) !important;
            }
        ";
        
        wp_add_inline_style('nuoria-service-booking-appointments-frontend', $custom_css);
    }

    /**
     * Render booking form shortcode
     */
    public function render_booking_form($atts) {
        $atts = shortcode_atts(array(
            'service_id' => '',
            'show_images' => 'yes',
            'primary_color' => '#0073aa',
        ), $atts);

        ob_start();
        include NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/frontend/booking-form.php';
        return ob_get_clean();
    }


}

new Nuoria_Service_Booking_Appointments_Shortcodes();
