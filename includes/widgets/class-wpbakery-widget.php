<?php
/**
 * WPBakery Page Builder Widget
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nuoria_Service_Booking_Appointments_WPBakery_Widget {

    public function __construct() {
        add_action('vc_before_init', array($this, 'register_widget'));
    }

    public function register_widget() {
        vc_map(array(
            'name' => __('Appointment Booking', 'nuoria-service-booking-appointments'),
            'base' => 'nuoria_service_booking_appointments',
            'icon' => 'icon-wpb-appointment-booking',
            'category' => __('Content', 'nuoria-service-booking-appointments'),
            'description' => __('Add appointment booking form', 'nuoria-service-booking-appointments'),
            'params' => array(
                array(
                    'type' => 'checkbox',
                    'heading' => __('Show Service Images', 'nuoria-service-booking-appointments'),
                    'param_name' => 'show_images',
                    'value' => array(__('Yes', 'nuoria-service-booking-appointments') => 'yes'),
                    'std' => 'yes',
                ),
                array(
                    'type' => 'colorpicker',
                    'heading' => __('Primary Color', 'nuoria-service-booking-appointments'),
                    'param_name' => 'primary_color',
                    'value' => '#0073aa',
                    'description' => __('Choose primary color for the widget', 'nuoria-service-booking-appointments'),
                ),
            ),
        ));
    }

    public static function render($atts) {
        $atts = shortcode_atts(array(
            'show_images' => 'yes',
            'primary_color' => '#0073aa',
        ), $atts);

        return do_shortcode('[nuoria_service_booking_appointments_form show_images="' . esc_attr($atts['show_images']) . '" primary_color="' . esc_attr($atts['primary_color']) . '"]');
    }
}

// Register shortcode for WPBakery
add_shortcode('nuoria_service_booking_appointments', array('Nuoria_Service_Booking_Appointments_WPBakery_Widget', 'render'));
