<?php
/**
 * Settings Class
 *
 * Handles plugin settings functionality.
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:set WordPress.WP.I18n text_domain nuoria-service-booking-appointments

/**
 * Settings Class
 */
class Nuoria_Service_Booking_Appointments_Settings {
    
    /**
     * Settings option name
     *
     * @var string
     */
    private $option_name = 'Nuoria_Service_Booking_Appointments_settings';
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_nuoria_service_booking_appointments_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_nuoria_service_booking_appointments_get_settings', array($this, 'ajax_get_settings'));
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting(
            'Nuoria_Service_Booking_Appointments_settings_group',
            $this->option_name,
            array($this, 'sanitize_settings')
        );
    }
    
    /**
     * Get all settings
     *
     * @return array Settings array
     */
    public function get_settings() {
        $defaults = $this->get_default_settings();
        $settings = get_option($this->option_name, array());
        
        return wp_parse_args($settings, $defaults);
    }
    
    /**
     * Get default settings
     *
     * @return array Default settings
     */
    private function get_default_settings() {
        return array(
            // General Settings
            'business_name' => get_bloginfo('name'),
            'business_phone' => '',
            'business_address' => '',
            'show_booking_steps' => true,
            'step_indicator_color' => '#0073aa',
            'step_indicator_inactive_color' => '#cccccc',
            'step_indicator_completed_color' => '#46b450',
            'button_color' => '#0073aa',
            'button_text_color' => '#ffffff',
            'background_color' => '#ffffff',
            'text_color' => '#333333',
            'font_size_base' => 16,
            'font_size_heading' => 24,
            'time_slot_duration' => 30,
            'buffer_time' => 0,
            'appointments_per_slot' => 1,
            'business_hours' => array(
                'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                'saturday' => array('enabled' => false, 'start' => '09:00', 'end' => '17:00'),
                'sunday' => array('enabled' => false, 'start' => '09:00', 'end' => '17:00'),
            ),
            
            // Email Settings
            'email_enabled' => true,
            'email_from_name' => get_bloginfo('name'),
            'email_from_email' => get_option('admin_email'),
            'admin_email' => get_option('admin_email'),
            'email_notifications' => array(
                'booking_confirmed' => true,
                'booking_cancelled' => true,
                'booking_rescheduled' => true,
                'booking_reminder' => true,
            ),
            'reminder_intervals' => array(24, 1), // Hours before appointment
            
            // Holidays
            'holidays' => array(),

            // Security Settings
            'enable_honeypot' => true,
            'enable_rate_limit' => true,
            'rate_limit_max_requests' => 3,
            'rate_limit_time_window' => 3600,
        );
    }
    
    /**
     * AJAX handler to get settings
     */
    public function ajax_get_settings() {
        check_ajax_referer('Nuoria_Service_Booking_Appointments_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'nuoria-service-booking-appointments')));
            return;
        }
        
        $settings = $this->get_settings();
        wp_send_json_success($settings);
    }
    
    /**
     * AJAX handler to save settings
     */
    public function ajax_save_settings() {
        check_ajax_referer('Nuoria_Service_Booking_Appointments_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'nuoria-service-booking-appointments')));
            return;
        }
        
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Input is a JSON string, filtered via recursive_sanitize immediately after decoding.
        $settings_json = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '';
        
        // Decode and validate JSON
        $incoming_settings = json_decode($settings_json, true);
        
        // Ensure we have an array
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($incoming_settings)) {
            // If data was sent but is invalid, return error
            if (!empty($settings_json)) {
                wp_send_json_error(array('message' => __('Invalid settings format.', 'nuoria-service-booking-appointments')));
                return;
            }
            $incoming_settings = array();
        } else {
             // Recursively sanitize the incoming array to ensure safety before processing
            $incoming_settings = $this->recursive_sanitize($incoming_settings);
        }
        
        // Get existing settings and merge with incoming settings
        // Use recursive merge for nested arrays like business_hours
        $existing_settings = $this->get_settings();
        $settings = $this->array_merge_recursive_distinct($existing_settings, $incoming_settings);
        
        // Sanitize and save settings
        $sanitized_settings = $this->sanitize_settings($settings);
        update_option($this->option_name, $sanitized_settings);
        
        wp_send_json_success(array(
            'message' => __('Settings saved successfully', 'nuoria-service-booking-appointments'),
            'settings' => $sanitized_settings
        ));
    }

    /**
     * Recursively sanitize input array
     *
     * @param array $array Array to sanitize
     * @return array Sanitized array
     */
    private function recursive_sanitize($array) {
        if (!is_array($array)) {
            // Use sanitize_text_field for strings, but be careful with textareas if any
            // Since this is raw input validation, sanitize_text_field is safest default
            return sanitize_text_field($array);
        }
        
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->recursive_sanitize($value);
            } else {
                $array[$key] = sanitize_text_field($value);
            }
        }
        
        return $array;
    }
    
    /**
     * Recursively merge arrays, replacing values from first array with second
     *
     * @param array $array1 First array
     * @param array $array2 Second array (takes precedence)
     * @return array Merged array
     */
    private function array_merge_recursive_distinct($array1, $array2) {
        $merged = $array1;
        
        foreach ($array2 as $key => $value) {
            if (is_array($value) && isset($merged[$key]) && is_array($merged[$key])) {
                // For business_hours, holidays, etc., replace the entire array only if it's not empty
                if ($key === 'business_hours') {
                    // Only replace if we have valid business hours data
                    if (!empty($value) && is_array($value)) {
                        $merged[$key] = $value;
                    }
                    // Otherwise keep existing business_hours
                } elseif ($key === 'holidays' || $key === 'email_notifications' || $key === 'reminder_intervals') {
                    $merged[$key] = $value;
                } else {
                    $merged[$key] = $this->array_merge_recursive_distinct($merged[$key], $value);
                }
            } else {
                $merged[$key] = $value;
            }
        }
        
        return $merged;
    }
    
    /**
     * Sanitize settings array
     *
     * @param array $settings Settings array
     * @return array Sanitized settings
     */
    public function sanitize_settings($settings) {
        $sanitized = array();
        
        // General Settings
        if (isset($settings['business_name'])) {
            $sanitized['business_name'] = sanitize_text_field($settings['business_name']);
        }
        
        if (isset($settings['business_phone'])) {
            $sanitized['business_phone'] = sanitize_text_field($settings['business_phone']);
        }
        
        if (isset($settings['business_address'])) {
            $sanitized['business_address'] = sanitize_textarea_field($settings['business_address']);
        }

        if (isset($settings['show_booking_steps'])) {
            $sanitized['show_booking_steps'] = (bool) $settings['show_booking_steps'];
        }

        if (isset($settings['step_indicator_color'])) {
            $sanitized['step_indicator_color'] = sanitize_hex_color($settings['step_indicator_color']);
        }

        if (isset($settings['step_indicator_inactive_color'])) {
            $sanitized['step_indicator_inactive_color'] = sanitize_hex_color($settings['step_indicator_inactive_color']);
        }

        if (isset($settings['step_indicator_completed_color'])) {
            $sanitized['step_indicator_completed_color'] = sanitize_hex_color($settings['step_indicator_completed_color']);
        }

        if (isset($settings['button_color'])) {
            $sanitized['button_color'] = sanitize_hex_color($settings['button_color']);
        }

        if (isset($settings['button_text_color'])) {
            $sanitized['button_text_color'] = sanitize_hex_color($settings['button_text_color']);
        }

        if (isset($settings['background_color'])) {
            $sanitized['background_color'] = sanitize_hex_color($settings['background_color']);
        }

        if (isset($settings['text_color'])) {
            $sanitized['text_color'] = sanitize_hex_color($settings['text_color']);
        }

        if (isset($settings['font_size_base'])) {
            $sanitized['font_size_base'] = absint($settings['font_size_base']);
        }

        if (isset($settings['font_size_heading'])) {
            $sanitized['font_size_heading'] = absint($settings['font_size_heading']);
        }
        
        if (isset($settings['time_slot_duration'])) {
            $sanitized['time_slot_duration'] = absint($settings['time_slot_duration']);
        }
        
        if (isset($settings['buffer_time'])) {
            $sanitized['buffer_time'] = absint($settings['buffer_time']);
        }
        
        if (isset($settings['appointments_per_slot'])) {
            $sanitized['appointments_per_slot'] = absint($settings['appointments_per_slot']);
            // Ensure minimum value of 1
            if ($sanitized['appointments_per_slot'] < 1) {
                $sanitized['appointments_per_slot'] = 1;
            }
        }
        
        if (isset($settings['business_hours']) && is_array($settings['business_hours'])) {
            $sanitized['business_hours'] = array();
            $days = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
            
            foreach ($days as $day) {
                if (isset($settings['business_hours'][$day])) {
                    $hours = $settings['business_hours'][$day];
                    $sanitized['business_hours'][$day] = array(
                        'enabled' => !empty($hours['enabled']),
                        'start' => isset($hours['start']) ? sanitize_text_field($hours['start']) : '09:00',
                        'end' => isset($hours['end']) ? sanitize_text_field($hours['end']) : '17:00',
                    );
                }
            }
        }
        
        // Email Settings
        if (isset($settings['email_enabled'])) {
            $sanitized['email_enabled'] = (bool) $settings['email_enabled'];
        }
        
        if (isset($settings['email_from_name'])) {
            $sanitized['email_from_name'] = sanitize_text_field($settings['email_from_name']);
        }
        
        if (isset($settings['email_from_email'])) {
            $sanitized['email_from_email'] = sanitize_email($settings['email_from_email']);
        }
        
        if (isset($settings['admin_email'])) {
            $sanitized['admin_email'] = sanitize_email($settings['admin_email']);
        }
        
        if (isset($settings['email_notifications']) && is_array($settings['email_notifications'])) {
            $sanitized['email_notifications'] = array();
            $notification_keys = array('booking_confirmed', 'booking_cancelled', 'booking_rescheduled', 'booking_reminder');
            
            foreach ($notification_keys as $key) {
                if (isset($settings['email_notifications'][$key])) {
                    $sanitized['email_notifications'][$key] = (bool) $settings['email_notifications'][$key];
                }
            }
        }
        
        if (isset($settings['reminder_intervals']) && is_array($settings['reminder_intervals'])) {
            $sanitized['reminder_intervals'] = array_map('absint', $settings['reminder_intervals']);
        }
        
        // Holidays
        if (isset($settings['holidays']) && is_array($settings['holidays'])) {
            $sanitized['holidays'] = array();
            foreach ($settings['holidays'] as $holiday) {
                if (!empty($holiday['name']) && !empty($holiday['date'])) {
                    // Validate date format
                    $date_parts = explode('-', $holiday['date']);
                    if (count($date_parts) === 3 && checkdate((int) $date_parts[1], (int) $date_parts[2], (int) $date_parts[0])) {
                        $sanitized['holidays'][] = array(
                            'name' => sanitize_text_field($holiday['name']),
                            'date' => sanitize_text_field($holiday['date']),
                            'recurring' => !empty($holiday['recurring']),
                        );
                    }
                }
            }
        }

        // Security Settings
        if (isset($settings['enable_honeypot'])) {
            $sanitized['enable_honeypot'] = (bool) $settings['enable_honeypot'];
        }

        if (isset($settings['enable_rate_limit'])) {
            $sanitized['enable_rate_limit'] = (bool) $settings['enable_rate_limit'];
        }

        if (isset($settings['rate_limit_max_requests'])) {
            $sanitized['rate_limit_max_requests'] = absint($settings['rate_limit_max_requests']);
            if ($sanitized['rate_limit_max_requests'] < 1) {
                $sanitized['rate_limit_max_requests'] = 1;
            }
        }

        if (isset($settings['rate_limit_time_window'])) {
            $sanitized['rate_limit_time_window'] = absint($settings['rate_limit_time_window']);
            if ($sanitized['rate_limit_time_window'] < 1) {
                $sanitized['rate_limit_time_window'] = 60;
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Get a specific setting value
     *
     * @param string $key Setting key
     * @param mixed $default Default value
     * @return mixed Setting value
     */
    public function get($key, $default = null) {
        $settings = $this->get_settings();
        return isset($settings[$key]) ? $settings[$key] : $default;
    }
}

// Initialize settings
new Nuoria_Service_Booking_Appointments_Settings();
