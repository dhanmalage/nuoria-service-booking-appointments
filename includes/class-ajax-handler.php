<?php
/**
 * AJAX Handler for Frontend
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nuoria_Service_Booking_Appointments_Ajax_Handler {

    public function __construct() {
        // Public AJAX actions
        add_action('wp_ajax_nuoria_service_booking_appointments_get_services', array($this, 'get_services'));
        add_action('wp_ajax_nopriv_nuoria_service_booking_appointments_get_services', array($this, 'get_services'));

        add_action('wp_ajax_nuoria_service_booking_appointments_get_time_slots', array($this, 'get_time_slots'));
        add_action('wp_ajax_nopriv_nuoria_service_booking_appointments_get_time_slots', array($this, 'get_time_slots'));

        add_action('wp_ajax_nuoria_service_booking_appointments_submit_booking', array($this, 'submit_booking'));
        add_action('wp_ajax_nopriv_nuoria_service_booking_appointments_submit_booking', array($this, 'submit_booking'));



        add_action('wp_ajax_nuoria_service_booking_appointments_get_holidays', array($this, 'get_holidays'));
        add_action('wp_ajax_nopriv_nuoria_service_booking_appointments_get_holidays', array($this, 'get_holidays'));

        add_action('wp_ajax_nuoria_service_booking_appointments_get_admin_calendar_bookings', array($this, 'get_admin_calendar_bookings'));
    }

    /**
     * Verify nonce
     */
    private function verify_nonce() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'nuoria_service_booking_appointments_frontend_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'nuoria-service-booking-appointments')));
        }
    }

    /**
     * Get services
     */
    public function get_services() {
        $this->verify_nonce();

        global $wpdb;
        $table_name = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services');

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $services = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM ' . $table_name . ' WHERE is_active = %d ORDER BY sort_order ASC, name ASC', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is concatenated from $wpdb->prefix and a fixed suffix
                1
            )
        );

        if ($services) {
            $formatted_services = array();
            foreach ($services as $service) {
                $formatted_services[] = array(
                    'id' => $service->id,
                    'name' => $service->name,
                    'description' => $service->description,
                    'duration' => $service->duration,
                    'price' => $service->price,
                );
            }
            wp_send_json_success($formatted_services);
        } else {
            wp_send_json_error(array('message' => __('No services available', 'nuoria-service-booking-appointments')));
        }
    }

    /**
     * Get available time slots
     */
    public function get_time_slots() {
        $this->verify_nonce();

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_nonce()
        $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_nonce()
        $date = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';

        if (!$service_id || !$date) {
            wp_send_json_error(array('message' => __('Invalid parameters', 'nuoria-service-booking-appointments')));
        }

        // Get business hours and generate time slots
        $slots = $this->generate_time_slots($service_id, $date);

        if (!empty($slots)) {
            wp_send_json_success($slots);
        } else {
            wp_send_json_error(array('message' => __('No available time slots', 'nuoria-service-booking-appointments')));
        }
    }

    /**
     * Generate time slots for a date
     */
    private function generate_time_slots($service_id, $date) {
        $settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
        
        // Check if date is a holiday
        if ($this->is_holiday($date, $settings)) {
            return array();
        }
        
        $day_of_week = strtolower(gmdate('l', strtotime($date)));

        // Check if business is open on this day
        if (!isset($settings['business_hours'][$day_of_week]) || 
            !$settings['business_hours'][$day_of_week]['enabled']) {
            return array();
        }

        $start_time = $settings['business_hours'][$day_of_week]['start'];
        $end_time = $settings['business_hours'][$day_of_week]['end'];
        $slot_duration = isset($settings['time_slot_duration']) ? $settings['time_slot_duration'] : 30;

        $slots = array();
        $current_time = strtotime($date . ' ' . $start_time);
        $end_timestamp = strtotime($date . ' ' . $end_time);

        while ($current_time < $end_timestamp) {
            $time_str = gmdate('H:i:s', $current_time);
            
            // Check if slot is available
            if ($this->is_slot_available($service_id, $date, $time_str)) {
                $slots[] = array(
                    'time' => $time_str,
                    'formatted' => gmdate('g:i A', $current_time),
                );
            }

            $current_time = strtotime('+' . $slot_duration . ' minutes', $current_time);
        }

        return $slots;
    }

    /**
     * Check if a date is a holiday
     *
     * @param string $date Date in Y-m-d format
     * @param array $settings Settings array
     * @return bool True if date is a holiday
     */
    private function is_holiday($date, $settings = null) {
        if ($settings === null) {
            $settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
        }
        
        if (empty($settings['holidays']) || !is_array($settings['holidays'])) {
            return false;
        }
        
        $date_obj = new DateTime($date);
        $date_year = (int) $date_obj->format('Y');
        $date_month = (int) $date_obj->format('m');
        $date_day = (int) $date_obj->format('d');
        
        foreach ($settings['holidays'] as $holiday) {
            if (empty($holiday['date'])) {
                continue;
            }
            
            $holiday_date = new DateTime($holiday['date']);
            $holiday_year = (int) $holiday_date->format('Y');
            $holiday_month = (int) $holiday_date->format('m');
            $holiday_day = (int) $holiday_date->format('d');
            
            // Check if exact date matches
            if ($date === $holiday['date']) {
                return true;
            }
            
            // Check if recurring holiday matches (same month and day, different year)
            if (!empty($holiday['recurring']) && 
                $date_month === $holiday_month && 
                $date_day === $holiday_day) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if time slot is available
     * 
     * Note: This checks total bookings across ALL services for the time slot,
     * not per service, based on the 'appointments_per_slot' setting.
     */
    private function is_slot_available($service_id, $date, $time) {
        global $wpdb;
        $bookings_table = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings');
        $services_table = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services');
        
        // Get settings
        $settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
        $appointments_per_slot = isset($settings['appointments_per_slot']) ? absint($settings['appointments_per_slot']) : 1;
        $buffer_time = isset($settings['buffer_time']) ? absint($settings['buffer_time']) : 0;

        // Get duration of the requested service
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $service_duration = $wpdb->get_var(
            $wpdb->prepare("SELECT duration FROM {$services_table} WHERE id = %d", $service_id)
        );
        // phpcs:enable
        
        if (!$service_duration) {
            return false;
        }

        // Calculate proposed time range
        $start_timestamp = strtotime("$date $time");
        $duration_minutes = (int)$service_duration + $buffer_time;
        $end_timestamp = $start_timestamp + ($duration_minutes * 60);
        
        $proposed_start = gmdate('H:i:s', $start_timestamp);
        $proposed_end = gmdate('H:i:s', $end_timestamp);

        // Count OVERLAPPING bookings
        // Overlap logic: (StartA < EndB) AND (EndA > StartB)
        // Existing booking: [booking_time, end_time]
        // New booking: [proposed_start, proposed_end]
        
        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $count = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM ' . $bookings_table . " 
                WHERE booking_date = %s 
                AND status NOT IN ('cancelled', 'rejected')
                AND (
                    (booking_time < %s AND end_time > %s)
                )",
                $date,
                $proposed_end,
                $proposed_start
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        return $count < $appointments_per_slot;
    }

    /**
     * Submit booking
     */
    public function submit_booking() {
        $this->verify_nonce();

        // Get settings
        $settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());

        // Security: Honeypot Check
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified above using verify_nonce()
        if (isset($settings['enable_honeypot']) && $settings['enable_honeypot']) {
            if (!empty($_POST['nuoria_service_booking_appointments_website_url'])) {
                // Spam detected - return generic error
                wp_send_json_error(array('message' => __('Error processing request.', 'nuoria-service-booking-appointments')));
            }
        }
        // phpcs:enable

        // Security: Rate Limiting
        if (isset($settings['enable_rate_limit']) && $settings['enable_rate_limit']) {
            $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
            if ($ip) {
                $max_requests = isset($settings['rate_limit_max_requests']) ? (int) $settings['rate_limit_max_requests'] : 3;
                $time_window = isset($settings['rate_limit_time_window']) ? (int) $settings['rate_limit_time_window'] : 3600;
                
                $transient_key = 'nuoria_service_booking_appointments_limit_' . md5($ip);
                $current_count = get_transient($transient_key);

                if ($current_count !== false && $current_count >= $max_requests) {
                     wp_send_json_error(array('message' => __('Too many requests. Please try again later.', 'nuoria-service-booking-appointments')));
                }

                if ($current_count === false) {
                    set_transient($transient_key, 1, $time_window);
                } else {
                    set_transient($transient_key, $current_count + 1, $time_window);
                }
            }
        }

        // Validate and sanitize input
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_nonce()
        $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
        $booking_date = isset($_POST['booking_date']) ? sanitize_text_field(wp_unslash($_POST['booking_date'])) : '';
        $booking_time = isset($_POST['booking_time']) ? sanitize_text_field(wp_unslash($_POST['booking_time'])) : '';
        $customer_name = isset($_POST['customer_name']) ? sanitize_text_field(wp_unslash($_POST['customer_name'])) : '';
        $customer_email = isset($_POST['customer_email']) ? sanitize_email(wp_unslash($_POST['customer_email'])) : '';
        $customer_phone = isset($_POST['customer_phone']) ? sanitize_text_field(wp_unslash($_POST['customer_phone'])) : '';
        $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        // Validate required fields
        if (!$service_id || !$booking_date || !$booking_time || !$customer_name || !$customer_email) {
            wp_send_json_error(array('message' => __('Please fill in all required fields', 'nuoria-service-booking-appointments')));
        }

        // Validate email format
        if (!is_email($customer_email)) {
             wp_send_json_error(array('message' => __('Invalid email address', 'nuoria-service-booking-appointments')));
        }

        // Validate date format (Y-m-d)
        $date_obj = DateTime::createFromFormat('Y-m-d', $booking_date);
        if (!$date_obj || $date_obj->format('Y-m-d') !== $booking_date) {
            wp_send_json_error(array('message' => __('Invalid date format', 'nuoria-service-booking-appointments')));
        }

        // Validate time format (H:i:s)
        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $booking_time)) {
             wp_send_json_error(array('message' => __('Invalid time format', 'nuoria-service-booking-appointments')));
        }

        // Validate service exists and is active
        global $wpdb;
        $services_table = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services');
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $service_exists = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM ' . $services_table . ' WHERE id = %d AND is_active = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $service_id,
                1
            )
        );

        if (!$service_exists) {
            wp_send_json_error(array('message' => __('Invalid or inactive service', 'nuoria-service-booking-appointments')));
        }

        // Get or create WordPress user for this booking
        $customer_id = 0;
        $user = get_user_by('email', $customer_email);

        if ($user) {
            $customer_id = $user->ID;
            // Update phone meta to keep data fresh
            if (!empty($customer_phone)) {
                update_user_meta($customer_id, 'billing_phone', $customer_phone);
            }
            // Keep display name aligned if it was empty before
            if (empty($user->display_name) && !empty($customer_name)) {
                wp_update_user(array(
                    'ID' => $customer_id,
                    'display_name' => $customer_name,
                    'first_name' => $customer_name,
                ));
            }
        } else {
            $username_seed = strtolower(preg_replace('/\s+/', '', $customer_name));
            $username = sanitize_user($username_seed . wp_rand(100, 999), true);
            if (empty($username)) {
                $username = sanitize_user('nuoria_service_booking_appointments_user_' . wp_rand(1000, 9999), true);
            }

            $password = wp_generate_password(12, true);
            $customer_id = wp_create_user($username, $password, $customer_email);

            if (is_wp_error($customer_id)) {
                wp_send_json_error(array('message' => __('Error creating customer user.', 'nuoria-service-booking-appointments')));
            }

            $new_user = new WP_User($customer_id);
            $new_user->set_role('nuoria_customer');

            wp_update_user(array(
                'ID' => $customer_id,
                'display_name' => $customer_name,
                'first_name' => $customer_name,
            ));

            if (!empty($customer_phone)) {
                update_user_meta($customer_id, 'billing_phone', $customer_phone);
            }
        }

        // Check if date is a holiday
        $settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
        if ($this->is_holiday($booking_date, $settings)) {
            wp_send_json_error(array('message' => __('Booking is not available on holidays', 'nuoria-service-booking-appointments')));
        }

        // Check if slot is still available
        if (!$this->is_slot_available($service_id, $booking_date, $booking_time)) {
            wp_send_json_error(array('message' => __('This time slot is no longer available', 'nuoria-service-booking-appointments')));
        }

        // Get service duration for end time calculation
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $service_duration = $wpdb->get_var(
            $wpdb->prepare("SELECT duration FROM {$services_table} WHERE id = %d", $service_id)
        );
        // phpcs:enable
        
        $buffer_time = isset($settings['buffer_time']) ? absint($settings['buffer_time']) : 0;
        $start_timestamp = strtotime("$booking_date $booking_time");
        $duration_minutes = (int)$service_duration + $buffer_time;
        $end_timestamp = $start_timestamp + ($duration_minutes * 60);
        $end_time = gmdate('H:i:s', $end_timestamp);

        // Insert booking
        global $wpdb;
        $table_name = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings');

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->insert(
            $table_name,
            array(
                'service_id' => $service_id,
                'customer_id' => $customer_id,
                'customer_name' => $customer_name,
                'customer_email' => $customer_email,
                'customer_phone' => $customer_phone,
                'booking_date' => $booking_date,
                'booking_time' => $booking_time,
                'end_time' => $end_time,
                'notes' => $notes,
                'status' => 'pending',
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if ($result) {
            // Send confirmation email
            $this->send_booking_confirmation($wpdb->insert_id);

            wp_send_json_success(array(
                'message' => __('Booking submitted successfully! You will receive a confirmation email shortly.', 'nuoria-service-booking-appointments'),
                'booking_id' => $wpdb->insert_id,
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to create booking. Please try again.', 'nuoria-service-booking-appointments')));
        }
    }

    /**
     * Send booking confirmation email
     */
    private function send_booking_confirmation($booking_id) {
        // Trigger email notification action
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- nuoria_service_booking_appointments_ is our plugin prefix
        do_action('nuoria_service_booking_appointments_booking_created', $booking_id);
    }



    /**
     * Get admin calendar bookings (full details)
     */
    public function get_admin_calendar_bookings() {
        // Check user permissions first
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'nuoria-service-booking-appointments')));
        }

        // Verify nonce - check both $_POST and $_REQUEST
        $nonce = '';
        if (isset($_POST['nonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_POST['nonce']));
        } elseif (isset($_REQUEST['nonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
        }

        if (empty($nonce) || !wp_verify_nonce($nonce, 'nuoria_service_booking_appointments_admin_calendar_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'nuoria-service-booking-appointments')));
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified above
        $start = isset($_POST['start']) ? sanitize_text_field(wp_unslash($_POST['start'])) : '';
        $end = isset($_POST['end']) ? sanitize_text_field(wp_unslash($_POST['end'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        global $wpdb;
        $table_name = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings');

        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $bookings = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM ' . $table_name . " 
                WHERE booking_date BETWEEN %s AND %s 
                AND status NOT IN ('cancelled', 'rejected')
                ORDER BY booking_date, booking_time",
                $start,
                $end
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        $events = array();
        foreach ($bookings as $booking) {
            $events[] = array(
                'id' => $booking->id,
                'title' => $booking->customer_name . ' - ' . $this->get_service_name($booking->service_id),
                'start' => $booking->booking_date . 'T' . $booking->booking_time,
                'extendedProps' => array(
                    'service_name' => $this->get_service_name($booking->service_id),
                    'customer_name' => $booking->customer_name,
                    'status' => $booking->status,
                    'date' => gmdate('F j, Y', strtotime($booking->booking_date)),
                    'time' => gmdate('g:i A', strtotime($booking->booking_time)),
                    'view_url' => add_query_arg(
                        array(
                            'page' => 'nuoria-service-booking-appointments',
                            'action' => 'view',
                            'id' => $booking->id,
                            '_wpnonce' => wp_create_nonce('view_booking'),
                        ),
                        admin_url('admin.php')
                    ),
                ),
            );
        }

        wp_send_json_success($events);
    }

    /**
     * Get service name by ID
     */
    private function get_service_name($service_id) {
        global $wpdb;
        $table_name = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services');

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $service = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT name FROM ' . $table_name . ' WHERE id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is concatenated from $wpdb->prefix and a fixed suffix
                $service_id
            )
        );

        return $service ? $service : __('Unknown Service', 'nuoria-service-booking-appointments');
    }

    /**
     * Get holidays for date picker
     */
    public function get_holidays() {
        $this->verify_nonce();

        $settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
        $holidays = isset($settings['holidays']) && is_array($settings['holidays']) ? $settings['holidays'] : array();
        
        // Format holidays for date picker (flatpickr format)
        $disabled_dates = array();
        $current_year = (int) gmdate('Y');
        $years_to_check = array($current_year - 1, $current_year, $current_year + 1, $current_year + 2);
        
        foreach ($holidays as $holiday) {
            if (empty($holiday['date'])) {
                continue;
            }
            
            $holiday_date = new DateTime($holiday['date']);
            $holiday_month = (int) $holiday_date->format('m');
            $holiday_day = (int) $holiday_date->format('d');
            
            if (!empty($holiday['recurring'])) {
                // Add recurring holiday for multiple years
                foreach ($years_to_check as $year) {
                    $date_str = sprintf('%04d-%02d-%02d', $year, $holiday_month, $holiday_day);
                    if (checkdate($holiday_month, $holiday_day, $year)) {
                        $disabled_dates[] = $date_str;
                    }
                }
            } else {
                // Add specific date holiday
                $disabled_dates[] = $holiday['date'];
            }
        }
        
        wp_send_json_success(array('holidays' => array_unique($disabled_dates)));
    }
}

new Nuoria_Service_Booking_Appointments_Ajax_Handler();
