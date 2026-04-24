<?php
/**
 * Divi Builder Widget
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- nuoria_service_booking_appointments_ is the plugin prefix (Appointment Booking Nuoria)
class Nuoria_Service_Booking_Appointments_Divi_Widget extends ET_Builder_Module {

    public $slug = 'nuoria_service_booking_appointments_appointment_booking';
    public $vb_support = 'off';

    protected $module_credits = array(
        'module_uri' => 'https://nuoria.com',
        'author' => 'Nuoria',
        'author_uri' => 'https://nuoria.com',
    );

    public function init() {
        $this->name = esc_html__('Appointment Booking', 'nuoria-service-booking-appointments');
        $this->icon_path = NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'assets/images/block-icon.svg';
    }

    public function get_fields() {
        return array(
            'show_images' => array(
                'label' => esc_html__('Show Service Images', 'nuoria-service-booking-appointments'),
                'type' => 'yes_no_button',
                'option_category' => 'configuration',
                'options' => array(
                    'on' => esc_html__('Yes', 'nuoria-service-booking-appointments'),
                    'off' => esc_html__('No', 'nuoria-service-booking-appointments'),
                ),
                'default' => 'on',
                'toggle_slug' => 'main_content',
            ),
            'primary_color' => array(
                'label' => esc_html__('Primary Color', 'nuoria-service-booking-appointments'),
                'type' => 'color-alpha',
                'custom_color' => true,
                'default' => '#0073aa',
                'toggle_slug' => 'colors',
                'tab_slug' => 'advanced',
            ),
        );
    }

    public function get_advanced_fields_config() {
        return array(
            'fonts' => false,
            'text' => false,
            'borders' => array(
                'default' => array(
                    'css' => array(
                        'main' => array(
                            'border_radii' => '%%order_class%% .nuoria-service-booking-appointments-booking-widget',
                            'border_styles' => '%%order_class%% .nuoria-service-booking-appointments-booking-widget',
                        ),
                    ),
                ),
            ),
            'box_shadow' => array(
                'default' => array(
                    'css' => array(
                        'main' => '%%order_class%% .nuoria-service-booking-appointments-booking-widget',
                    ),
                ),
            ),
            'margin_padding' => array(
                'css' => array(
                    'important' => 'all',
                ),
            ),
        );
    }

    public function render($attrs, $content, $render_slug) {
        $show_images = isset($this->props['show_images']) ? $this->props['show_images'] : 'on';
        $primary_color = isset($this->props['primary_color']) ? $this->props['primary_color'] : '#0073aa';

        // Convert 'on'/'off' to 'yes'/'no' for shortcode
        $show_images = ($show_images === 'on') ? 'yes' : 'no';

        // Ensure assets are enqueued (fixes Visual Builder preview)
        if (class_exists('Nuoria_Service_Booking_Appointments_Shortcodes')) {
            Nuoria_Service_Booking_Appointments_Shortcodes::enqueue_assets();
        }

        return '<div class="nuoria-service-booking-appointments-divi-widget-wrapper">' . do_shortcode('[nuoria_service_booking_appointments_form show_images="' . esc_attr($show_images) . '" primary_color="' . esc_attr($primary_color) . '"]') . '</div>';
    }
}

new Nuoria_Service_Booking_Appointments_Divi_Widget();
