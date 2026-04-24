<?php
/**
 * Beaver Builder Widget
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- nuoria_service_booking_appointments_ is the plugin prefix (Appointment Booking Nuoria)
class Nuoria_Service_Booking_Appointments_Beaver_Builder_Widget extends FLBuilderModule {

    public function __construct() {
        parent::__construct(array(
            'name' => __('Appointment Booking', 'nuoria-service-booking-appointments'),
            'description' => __('Add appointment booking form or calendar', 'nuoria-service-booking-appointments'),
            'category' => __('Content', 'nuoria-service-booking-appointments'),
            'icon' => 'calendar.svg',
            'dir' => NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/widgets/',
            'url' => NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'includes/widgets/',
            'partial_refresh' => false,
            'slug' => 'nuoria-service-booking-appointments-appointment-booking',
        ));
    }

    /**
     * Render the module on the frontend
     */
    public function render() {
        // This method is called if frontend.php doesn't exist
        // Since we have frontend.php, this is a fallback
        $settings = $this->settings;
        include $this->dir . 'includes/frontend.php';
    }
}

// Only register if FLBuilder is available
if (class_exists('FLBuilder')) {
    FLBuilder::register_module('Nuoria_Service_Booking_Appointments_Beaver_Builder_Widget', array(
    'general' => array(
        'title' => __('General', 'nuoria-service-booking-appointments'),
        'sections' => array(
            'general' => array(
                'title' => __('Settings', 'nuoria-service-booking-appointments'),
                'fields' => array(
                    'widget_type' => array(
                        'type' => 'select',
                        'label' => __('Widget Type', 'nuoria-service-booking-appointments'),
                        'default' => 'form',
                        'options' => array(
                            'form' => __('Booking Form', 'nuoria-service-booking-appointments'),
                        ),
                    ),
                    'show_images' => array(
                        'type' => 'select',
                        'label' => __('Show Service Images', 'nuoria-service-booking-appointments'),
                        'default' => 'yes',
                        'options' => array(
                            'yes' => __('Yes', 'nuoria-service-booking-appointments'),
                            'no' => __('No', 'nuoria-service-booking-appointments'),
                        ),
                    ),
                ),
            ),
        ),
    ),
    'style' => array(
        'title' => __('Style', 'nuoria-service-booking-appointments'),
        'sections' => array(
            'colors' => array(
                'title' => __('Colors', 'nuoria-service-booking-appointments'),
                'fields' => array(
                    'primary_color' => array(
                        'type' => 'color',
                        'label' => __('Primary Color', 'nuoria-service-booking-appointments'),
                        'default' => '0073aa',
                        'show_reset' => true,
                    ),
                ),
            ),
        ),
    ),
    ));
}
