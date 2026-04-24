<?php
/**
 * Elementor Widget
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}
/**
 * Elementor Widget
 */
class Nuoria_Service_Booking_Appointments_Elementor_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'nuoria_service_booking_appointments';
    }

    public function get_title() {
        return __('Appointment Booking', 'nuoria-service-booking-appointments');
    }

    public function get_icon() {
        return 'eicon-calendar';
    }

    public function get_categories() {
        return ['general'];
    }

    public function get_keywords() {
        return ['appointment', 'booking', 'calendar', 'schedule'];
    }

    protected function register_controls() {
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Settings', 'nuoria-service-booking-appointments'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_service_images',
            [
                'label' => __('Show Service Images', 'nuoria-service-booking-appointments'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'nuoria-service-booking-appointments'),
                'label_off' => __('No', 'nuoria-service-booking-appointments'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        // Style Section
        $this->start_controls_section(
            'style_section',
            [
                'label' => __('Style', 'nuoria-service-booking-appointments'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'primary_color',
            [
                'label' => __('Primary Color', 'nuoria-service-booking-appointments'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#0073aa',
            ]
        );

        $this->add_control(
            'border_radius',
            [
                'label' => __('Border Radius', 'nuoria-service-booking-appointments'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 8,
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        
        // Pass settings to shortcode
        $show_images = isset($settings['show_service_images']) ? $settings['show_service_images'] : 'yes';
        $primary_color = isset($settings['primary_color']) ? $settings['primary_color'] : '#0073aa';
        
        echo do_shortcode('[nuoria_service_booking_appointments_form show_images="' . esc_attr($show_images) . '" primary_color="' . esc_attr($primary_color) . '"]');
    }
}
