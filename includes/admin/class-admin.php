<?php
/**
 * Admin Class
 *
 * Handles all admin-specific functionality.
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
 * Admin Class
 */
class Nuoria_Service_Booking_Appointments_Admin {
    
    /**
     * Plugin version
     *
     * @var string
     */
    private $version;
    
    /**
     * Constructor
     *
     * @param string $version Plugin version
     */
    public function __construct($version) {
        $this->version = $version;
        
        // Initialize dashboard widget
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/admin/class-dashboard-widget.php';
        new Nuoria_Service_Booking_Appointments_Dashboard_Widget();
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            esc_html__('Appointments', 'nuoria-service-booking-appointments'),
            esc_html__('Appointments', 'nuoria-service-booking-appointments'),
            'manage_options',
            'nuoria-service-booking-appointments',
            array($this, 'render_bookings_page'),
            'dashicons-calendar-alt',
            30
        );
        
        // Bookings submenu
        add_submenu_page(
            'nuoria-service-booking-appointments',
            esc_html__('Bookings', 'nuoria-service-booking-appointments'),
            esc_html__('Bookings', 'nuoria-service-booking-appointments'),
            'manage_options',
            'nuoria-service-booking-appointments',
            array($this, 'render_bookings_page')
        );

        // Calendar submenu
        add_submenu_page(
            'nuoria-service-booking-appointments',
            esc_html__('Calendar', 'nuoria-service-booking-appointments'),
            esc_html__('Calendar', 'nuoria-service-booking-appointments'),
            'manage_options',
            'nuoria-service-booking-appointments-calendar',
            array($this, 'render_calendar_page')
        );
        
        // Services submenu
        add_submenu_page(
            'nuoria-service-booking-appointments',
            esc_html__('Services', 'nuoria-service-booking-appointments'),
            esc_html__('Services', 'nuoria-service-booking-appointments'),
            'manage_options',
            'nuoria-service-booking-appointments-services',
            array($this, 'render_services_page')
        );
        
        // Settings submenu
        add_submenu_page(
            'nuoria-service-booking-appointments',
            esc_html__('Settings', 'nuoria-service-booking-appointments'),
            esc_html__('Settings', 'nuoria-service-booking-appointments'),
            'manage_options',
            'nuoria-service-booking-appointments-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Render bookings page
     */
    public function render_bookings_page() {
        // Load list table class
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/admin/class-bookings-list-table.php';
        
        // Check if we're viewing, adding or editing a booking
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only action parameter for page routing
        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
        
        if ($action === 'view') {
            // Show booking view
            require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/booking-view.php';
        } elseif ($action === 'add' || $action === 'edit') {
            // Show add/edit form
            require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/booking-form.php';
        } else {
            // Show bookings list
            require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/bookings-list.php';
        }
    }

    /**
     * Render calendar page
     */
    public function render_calendar_page() {
        require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/calendar.php';
    }
    
    /**
     * Render services page
     */
    public function render_services_page() {
        // Load list table class
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/admin/class-services-list-table.php';
        
        // Check if we're adding or editing a service
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only action parameter for page routing
        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
        
        if ($action === 'add' || $action === 'edit') {
            // Show add/edit form
            require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/service-form.php';
        } else {
            // Show services list
            require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/services-list.php';
        }
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        // Load settings class
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/admin/class-settings.php';
        
        // Load settings page template
        require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/settings-page.php';
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Allow loading on dashboard for widget styles
        $is_dashboard = ($hook === 'index.php');
        $is_plugin_page = (strpos($hook, 'nuoria-service-booking-appointments') !== false || strpos($hook, 'nuoria-service-booking-appointments-') !== false);

        if (!$is_plugin_page && !$is_dashboard) {
            return;
        }
        
        // Enqueue generic admin styles
        wp_enqueue_style(
            'nuoria-service-booking-appointments-admin-styles',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            $this->version
        );

        // Enqueue WordPress color picker on settings page
        if ($hook === 'appointments_page_nuoria-service-booking-appointments-settings') {
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');

            // Enqueue Settings JS
            wp_enqueue_script(
                'nuoria-service-booking-appointments-settings-js',
                NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/js/admin/settings.js',
                array('jquery', 'wp-color-picker'),
                $this->version,
                true
            );
            
            wp_localize_script('nuoria-service-booking-appointments-settings-js', 'NuoriaServiceBookingAppointmentsSettings', array(
                'nonce' => wp_create_nonce('Nuoria_Service_Booking_Appointments_nonce'),
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'savingText' => __('Saving...', 'nuoria-service-booking-appointments'),
                'saveSettingsText' => __('Save Settings', 'nuoria-service-booking-appointments'),
                'holidayPlaceholder' => __('e.g., New Year', 'nuoria-service-booking-appointments'),
                'repeatYearlyText' => __('Repeat yearly', 'nuoria-service-booking-appointments'),
            ));
        }

        // Enqueue FullCalendar for Calendar page
        if ($hook === 'appointments_page_nuoria-service-booking-appointments-calendar') {
            // FullCalendar CSS
            wp_enqueue_style(
                'fullcalendar',
                NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/vendor/fullcalendar/main.min.css',
                array(),
                '5.11.3'
            );

            // FullCalendar JS
            wp_enqueue_script(
                'fullcalendar',
                NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/vendor/fullcalendar/main.min.js',
                array(),
                '5.11.3',
                true
            );

            // Admin Calendar JS
            wp_enqueue_script(
                'nuoria-service-booking-appointments-admin-calendar',
                NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/js/admin/calendar.js',
                array('jquery', 'fullcalendar'),
                $this->version,
                true
            );

            wp_localize_script('nuoria-service-booking-appointments-admin-calendar', 'NuoriaServiceBookingAppointmentsAdminCalendar', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('nuoria_service_booking_appointments_admin_calendar_nonce'),
            ));
        }
        
        // Enqueue React admin app
        $admin_asset_file = NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'build/admin.asset.php';
        
        if (file_exists($admin_asset_file)) {
            $admin_assets = include $admin_asset_file;
            
            wp_enqueue_script(
                'nuoria-service-booking-appointments-admin-app',
                NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'build/admin.js',
                $admin_assets['dependencies'],
                $admin_assets['version'],
                true
            );
            
            wp_enqueue_style(
                'nuoria-service-booking-appointments-admin-style',
                NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'build/admin.css',
                array('wp-components'),
                $admin_assets['version']
            );
            
            // Pass data to React
            wp_localize_script('nuoria-service-booking-appointments-admin-app', 'NuoriaServiceBookingAppointmentsData', array(
                'version' => $this->version,
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('Nuoria_Service_Booking_Appointments_nonce'),
                'restUrl' => rest_url('nuoria-service-booking-appointments/v1/'),
                'restNonce' => wp_create_nonce('wp_rest'),
            ));
        }
    }
    
    /**
     * AJAX handler to get bookings
     */
    public function ajax_get_bookings() {
        check_ajax_referer('Nuoria_Service_Booking_Appointments_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'nuoria-service-booking-appointments')));
            return;
        }
        
        $booking_manager = new Nuoria_Service_Booking_Appointments_Booking();
        $bookings = $booking_manager->get_all();
        
        wp_send_json_success($bookings);
    }
    
    /**
     * AJAX handler to get services
     */
    public function ajax_get_services() {
        check_ajax_referer('Nuoria_Service_Booking_Appointments_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'nuoria-service-booking-appointments')));
            return;
        }
        
        $service_manager = new Nuoria_Service_Booking_Appointments_Service();
        $services = $service_manager->get_all();
        
        wp_send_json_success($services);
    }
    
    /**
     * AJAX handler to get customers
     */
    public function ajax_get_customers() {
        check_ajax_referer('Nuoria_Service_Booking_Appointments_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'nuoria-service-booking-appointments')));
            return;
        }
        
        $customer_manager = new Nuoria_Service_Booking_Appointments_Customer();
        $customers = $customer_manager->get_all();
        
        wp_send_json_success($customers);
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
        
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Data is sanitized in sanitize_settings() method
        $settings = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : array();
        
        // Sanitize settings
        $sanitized_settings = $this->sanitize_settings($settings);
        
        // Update settings
        update_option('Nuoria_Service_Booking_Appointments_settings', $sanitized_settings);
        
        wp_send_json_success(array('message' => __('Settings saved successfully', 'nuoria-service-booking-appointments')));
    }
    
    /**
     * Sanitize settings array
     *
     * @param array $settings Settings array
     * @return array Sanitized settings
     */
    private function sanitize_settings($settings) {
        // This is a basic sanitization - expand as needed
        $sanitized = array();
        
        foreach ($settings as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitize_settings($value);
            } else {
                $sanitized[$key] = sanitize_text_field($value);
            }
        }
        
        return $sanitized;
    }
}
