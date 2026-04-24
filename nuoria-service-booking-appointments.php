<?php
/*
 * Plugin Name: Nuoria – Service Booking & Appointments
 * Description: A powerful and easy-to-use appointment booking and scheduling calendar for WordPress. Manage appointments, reservations, and client bookings effortlessly with an intuitive interface.
 * Version: 1.6.1
 * Requires at least: 5.2
 * Requires PHP: 7.0
 * Author: Dhan
 * Author URI: https://nuoria.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: nuoria-service-booking-appointments
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:set WordPress.WP.I18n text_domain nuoria-service-booking-appointments

// Define plugin constants
define('NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION', '1.0.0');
define('NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class Nuoria_Service_Booking_Appointments {
    
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Check for database migrations on admin init
        add_action('admin_init', array($this, 'check_database_migration'));
        
        // Initialize admin
        if (is_admin()) {
            add_action('plugins_loaded', array($this, 'init_admin'));
        }
        
        // Initialize frontend - must run early for Gutenberg
        $this->init_frontend();
    }
    
    /**
     * Initialize admin functionality
     */
    public function init_admin() {
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/admin/class-admin.php';
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/admin/class-settings.php';
        
        $admin = new Nuoria_Service_Booking_Appointments_Admin(NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION);
        
        // Register admin hooks
        add_action('admin_menu', array($admin, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($admin, 'enqueue_admin_assets'));
    }
    
    /**
     * Initialize frontend functionality
     */
    public function init_frontend() {
        // Load shortcodes
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/class-shortcodes.php';
        
        // Load AJAX handler
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/class-ajax-handler.php';
        
        // Load email notifications
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/class-email-notifications.php';
        
        // Load widget loader for page builders
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/class-widget-loader.php';
    }

    /**
     * Check if database migration is needed
     * Runs on admin_init to catch updates that don't trigger activation hook
     */
    public function check_database_migration() {
        // Only check for admins
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Load database class
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/class-database.php';
        
        $database = new Nuoria_Service_Booking_Appointments_Database();
        
        // Check if required tables exist
        if (!$this->check_required_tables()) {
            // Tables don't exist, deactivate plugin
            add_action('admin_notices', array($this, 'show_missing_tables_notice'));
            
            // Deactivate the plugin
            deactivate_plugins(NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_BASENAME);
            
            // Prevent further execution
            return;
        }
        
        // Check if migration is needed
        if ($database->needs_migration()) {
            $current_version = $database->get_current_version();
            $target_version = $database->get_target_version();
            
            // Run migration
            $result = $database->migrate($current_version, $target_version);
            
            if ($result) {
                // Update plugin version
                update_option('Nuoria_Service_Booking_Appointments_version', NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION);
                
                // Show admin notice
                add_action('admin_notices', array($this, 'show_migration_success_notice'));
            } else {
                // Show error notice
                add_action('admin_notices', array($this, 'show_migration_error_notice'));
            }
        }
    }
    
    /**
     * Check if required database tables exist
     *
     * @return bool True if all required tables exist
     */
    private function check_required_tables() {
        global $wpdb;
        
        $required_tables = array(
            $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings',
            $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services',
        );
        
        foreach ($required_tables as $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checking table existence, caching not applicable
            $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
            
            if ($table_exists === null) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Load database class
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/class-database.php';
        
        // Get current version from database
        $current_version = get_option('Nuoria_Service_Booking_Appointments_version', '0.0.0');
        $current_db_version = get_option('Nuoria_Service_Booking_Appointments_db_version', '0.0.0');
        
        // Create database instance
        $database = new Nuoria_Service_Booking_Appointments_Database();
        
        // Add customer role
        $this->add_customer_role();
        
        // Always check if tables exist, create them if missing
        if (!$this->check_required_tables()) {
            // Tables don't exist, create them
            $database->create_tables();
            
            // Verify tables were created successfully
            if (!$this->check_required_tables()) {
                // Tables creation failed, show error and stop activation
                wp_die(
                    '<h1>' . esc_html__('Plugin Activation Failed', 'nuoria-service-booking-appointments') . '</h1>' .
                    '<p>' . esc_html__('Appointment Booking by Nuoria could not create the required database tables.', 'nuoria-service-booking-appointments') . '</p>' .
                    '<p>' . esc_html__('This usually happens when your WordPress database user does not have CREATE TABLE permissions.', 'nuoria-service-booking-appointments') . '</p>' .
                    '<p><strong>' . esc_html__('Please contact your hosting provider to grant the necessary database permissions.', 'nuoria-service-booking-appointments') . '</strong></p>' .
                    '<p><a href="' . esc_url(admin_url('plugins.php')) . '">' . esc_html__('Return to Plugins', 'nuoria-service-booking-appointments') . '</a></p>',
                    esc_html__('Plugin Activation Failed', 'nuoria-service-booking-appointments'),
                    array('back_link' => true)
                );
            }
        }
        
        // Check if this is a fresh install or an upgrade
        if ($current_version === '0.0.0') {
            // Fresh install - set default options
            add_option('Nuoria_Service_Booking_Appointments_version', NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION);
            
            // Set default settings
            $default_settings = array(
                'business_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                    'saturday' => array('enabled' => false, 'start' => '09:00', 'end' => '17:00'),
                    'sunday' => array('enabled' => false, 'start' => '09:00', 'end' => '17:00'),
                ),
                'time_slot_duration' => 30,
                'buffer_time' => 0,
                'appointments_per_slot' => 1,
                'timezone' => wp_timezone_string(),
                'date_format' => get_option('date_format'),
                'time_format' => get_option('time_format'),
                'email_enabled' => true,
                'sms_enabled' => false,
                'admin_email' => get_option('admin_email'),
                'reminder_intervals' => array(24, 1), // 24 hours and 1 hour before
                'email_from_name' => get_bloginfo('name'),
                'email_from_email' => get_option('admin_email'),
                'holidays' => array(),
            );
            
            add_option('Nuoria_Service_Booking_Appointments_settings', $default_settings);
        } else {
            // Upgrade - check if migration is needed
            if (version_compare($current_version, NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION, '<')) {
                // Update version
                update_option('Nuoria_Service_Booking_Appointments_version', NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION);
            }
        }
        
        // Always run migrations if needed (after tables exist)
        if ($database->needs_migration()) {
            $current_db_version = $database->get_current_version();
            $target_version = $database->get_target_version();
            $database->migrate($current_db_version, $target_version);
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Clear any scheduled cron jobs
        wp_clear_scheduled_hook('Nuoria_Service_Booking_Appointments_send_reminders');
        wp_clear_scheduled_hook('Nuoria_Service_Booking_Appointments_cleanup_old_bookings');
    }
    
    /**
     * Show migration success notice
     */
    public function show_migration_success_notice() {
        ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e('Appointment Booking database updated successfully!', 'nuoria-service-booking-appointments'); ?></p>
        </div>
        <?php
    }
    
    /**
     * Show migration error notice
     */
    public function show_migration_error_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php esc_html_e('Appointment Booking database migration failed. Please try deactivating and reactivating the plugin.', 'nuoria-service-booking-appointments'); ?></p>
        </div>
        <?php
    }
    
    /**
     * Show missing tables notice
     */
    public function show_missing_tables_notice() {
        ?>
        <div class="notice notice-error">
            <p><strong><?php esc_html_e('Appointment Booking by Nuoria has been deactivated.', 'nuoria-service-booking-appointments'); ?></strong></p>
            <p><?php esc_html_e('Required database tables are missing. This usually happens when the plugin activation failed.', 'nuoria-service-booking-appointments'); ?></p>
            <p>
                <?php esc_html_e('To fix this issue:', 'nuoria-service-booking-appointments'); ?>
            </p>
            <ol>
                <li><?php esc_html_e('Make sure your WordPress database user has CREATE TABLE permissions', 'nuoria-service-booking-appointments'); ?></li>
                <li><?php esc_html_e('Try activating the plugin again from the Plugins page', 'nuoria-service-booking-appointments'); ?></li>
                <li><?php esc_html_e('If the problem persists, contact your hosting provider', 'nuoria-service-booking-appointments'); ?></li>
            </ol>
        </div>
        <?php
        
        // Unset the "Plugin activated" message if present
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reading GET parameter to suppress default message, not processing form data
        if (isset($_GET['activate'])) {
            unset($_GET['activate']);
        }
    }
    
    /**
     * Add customer role
     */
    private function add_customer_role() {
        // Check if role already exists
        if (!get_role('nuoria_customer')) {
            add_role(
                'nuoria_customer',
                __('Customer', 'nuoria-service-booking-appointments'),
                array(
                    'read' => true,
                    'view_bookings' => true,
                )
            );
        }
    }

}

// Initialize the plugin
function Nuoria_Service_Booking_Appointments_init() {
    return Nuoria_Service_Booking_Appointments::get_instance();
}

// Start the plugin
Nuoria_Service_Booking_Appointments_init();
