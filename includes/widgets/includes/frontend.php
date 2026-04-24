<?php
/**
 * Beaver Builder Widget Frontend Template
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get widget settings
$Nuoria_Service_Booking_Appointments_widget_type = isset($settings->widget_type) ? $settings->widget_type : 'form';
$Nuoria_Service_Booking_Appointments_show_images = isset($settings->show_images) ? $settings->show_images : 'yes';
$Nuoria_Service_Booking_Appointments_primary_color = isset($settings->primary_color) ? $settings->primary_color : '0073aa';

// Ensure primary color has # prefix
if (!empty($Nuoria_Service_Booking_Appointments_primary_color) && $Nuoria_Service_Booking_Appointments_primary_color[0] !== '#') {
    $Nuoria_Service_Booking_Appointments_primary_color = '#' . $Nuoria_Service_Booking_Appointments_primary_color;
}

// Build shortcode attributes
$Nuoria_Service_Booking_Appointments_shortcode_atts = array(
    'primary_color' => $Nuoria_Service_Booking_Appointments_primary_color,
);

$Nuoria_Service_Booking_Appointments_shortcode_atts['show_images'] = $Nuoria_Service_Booking_Appointments_show_images;
$Nuoria_Service_Booking_Appointments_shortcode = '[nuoria_service_booking_appointments_form';

// Add attributes to shortcode
foreach ($Nuoria_Service_Booking_Appointments_shortcode_atts as $Nuoria_Service_Booking_Appointments_key => $Nuoria_Service_Booking_Appointments_value) {
    $Nuoria_Service_Booking_Appointments_shortcode .= ' ' . esc_attr($Nuoria_Service_Booking_Appointments_key) . '="' . esc_attr($Nuoria_Service_Booking_Appointments_value) . '"';
}

$Nuoria_Service_Booking_Appointments_shortcode .= ']';

// Output the shortcode
echo do_shortcode($Nuoria_Service_Booking_Appointments_shortcode);
