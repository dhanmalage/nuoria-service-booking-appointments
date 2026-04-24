<?php
/**
 * Database Manager Class
 *
 * Handles database table creation, migrations, and schema management.
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Database Manager Class
 */
class Nuoria_Service_Booking_Appointments_Database {
    
    /**
     * Database version
     *
     * @var string
     */
    private $db_version = '1.2.0';
    
    /**
     * Constructor
     */
    public function __construct() {
        // Constructor logic if needed
    }
    
    /**
     * Create all plugin database tables
     *
     * @return void
     */
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $this->get_charset_collate();
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Create bookings table
        $bookings_table = $this->get_table_name('bookings');
        $bookings_sql = "CREATE TABLE $bookings_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            customer_id BIGINT(20) UNSIGNED DEFAULT NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_email VARCHAR(255) NOT NULL,
            customer_phone VARCHAR(20) DEFAULT NULL,
            service_id BIGINT(20) UNSIGNED NOT NULL,
            booking_date DATE NOT NULL,
            booking_time TIME NOT NULL,
            end_time TIME NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            notes TEXT DEFAULT NULL,
            recurring_group_id BIGINT(20) UNSIGNED DEFAULT NULL,
            is_recurring TINYINT(1) DEFAULT 0,
            recurring_pattern VARCHAR(20) DEFAULT NULL,
            recurring_end_date DATE DEFAULT NULL,
            recurring_occurrences INT(11) DEFAULT NULL,
            google_calendar_event_id VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY customer_id (customer_id),
            KEY service_id (service_id),
            KEY booking_date (booking_date),
            KEY status (status),
            KEY customer_email (customer_email),
            KEY recurring_group_id (recurring_group_id),
            KEY is_recurring (is_recurring)
        ) $charset_collate;";
        
        dbDelta($bookings_sql);
        
        // Create services table
        $services_table = $this->get_table_name('services');
        $services_sql = "CREATE TABLE $services_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            description TEXT DEFAULT NULL,
            duration INT(11) NOT NULL,
            price DECIMAL(10,2) DEFAULT 0.00,
            category VARCHAR(100) DEFAULT NULL,
            color VARCHAR(7) DEFAULT '#3498db',
            buffer_before INT(11) DEFAULT 0,
            buffer_after INT(11) DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            sort_order INT(11) DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY is_active (is_active)
        ) $charset_collate;";
        
        dbDelta($services_sql);
        
        // Create holidays table
        $holidays_table = $this->get_table_name('holidays');
        $holidays_sql = "CREATE TABLE $holidays_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            date DATE NOT NULL,
            name VARCHAR(255) DEFAULT NULL,
            is_recurring TINYINT(1) DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY date (date)
        ) $charset_collate;";
        
        dbDelta($holidays_sql);
        
        // Create notifications table
        $notifications_table = $this->get_table_name('notifications');
        $notifications_sql = "CREATE TABLE $notifications_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_id BIGINT(20) UNSIGNED NOT NULL,
            type VARCHAR(50) NOT NULL,
            channel VARCHAR(20) NOT NULL,
            recipient VARCHAR(255) NOT NULL,
            subject VARCHAR(500) DEFAULT NULL,
            message TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            sent_at DATETIME DEFAULT NULL,
            error_message TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY booking_id (booking_id),
            KEY status (status)
        ) $charset_collate;";
        
        dbDelta($notifications_sql);
        
        // Update database version
        update_option('Nuoria_Service_Booking_Appointments_db_version', $this->db_version);
    }
    
    /**
     * Get table name with WordPress prefix
     *
     * @param string $table Table name without prefix
     * @return string Full table name with prefix
     */
    public function get_table_name($table) {
        global $wpdb;
        return $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_' . $table;
    }
    
    /**
     * Get charset collate for database tables
     *
     * @return string Charset collate string
     */
    private function get_charset_collate() {
        global $wpdb;
        return $wpdb->get_charset_collate();
    }
    
    /**
     * Migrate database from one version to another
     *
     * @param string $from_version Current version
     * @param string $to_version Target version
     * @return bool Success status
     */
    public function migrate($from_version, $to_version) {
        global $wpdb;
        
        try {
            // Get all available migrations
            $migrations = $this->get_available_migrations();
            
            // Filter migrations that need to be run
            $migrations_to_run = array();
            foreach ($migrations as $version => $migration) {
                if (version_compare($from_version, $version, '<') && version_compare($version, $to_version, '<=')) {
                    $migrations_to_run[$version] = $migration;
                }
            }
            
            // Sort migrations by version
            uksort($migrations_to_run, 'version_compare');
            
            // Run each migration
            foreach ($migrations_to_run as $version => $migration) {
                
                // Execute migration
                $result = call_user_func($migration['up']);
                
                if ($result === false) {
                    return false;
                }
                
                // Update database version after successful migration
                update_option('Nuoria_Service_Booking_Appointments_db_version', $version);
            }
            
            // If no specific migrations, ensure tables exist
            if (empty($migrations_to_run)) {
                $this->create_tables();
            }
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get available migrations
     *
     * @return array Array of migrations with version as key
     */
    private function get_available_migrations() {
        $migrations = array();
        
        // Migration to 1.0.0 - Initial schema
        $migrations['1.0.0'] = array(
            'up' => array($this, 'migrate_to_1_0_0'),
            'down' => array($this, 'rollback_from_1_0_0'),
        );
        
        // Migration to 1.1.0 - Add Google Calendar integration
        $migrations['1.1.0'] = array(
            'up' => array($this, 'migrate_to_1_1_0'),
            'down' => array($this, 'rollback_from_1_1_0'),
        );
        
        // Migration to 1.2.0 - Add user_id column for WordPress user integration
        $migrations['1.2.0'] = array(
            'up' => array($this, 'migrate_to_1_2_0'),
            'down' => array($this, 'rollback_from_1_2_0'),
        );
        
        return $migrations;
    }
    
    /**
     * Migration to version 1.0.0
     *
     * @return bool Success status
     */
    private function migrate_to_1_0_0() {
        // Create all tables for version 1.0.0
        $this->create_tables();
        return true;
    }
    
    /**
     * Rollback from version 1.0.0
     *
     * @return bool Success status
     */
    private function rollback_from_1_0_0() {
        // Drop all tables
        $this->drop_tables();
        return true;
    }
    
    /**
     * Migration to version 1.1.0 - Add Google Calendar integration
     *
     * @return bool Success status
     */
    private function migrate_to_1_1_0() {
        global $wpdb;
        
        $bookings_table = $this->get_table_name('bookings');
        
        // Check if column already exists
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $column_exists = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = %s 
                AND TABLE_NAME = %s 
                AND COLUMN_NAME = 'google_calendar_event_id'",
                DB_NAME,
                $bookings_table
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        
        if (empty($column_exists)) {
            // Add google_calendar_event_id column to bookings table
            // Table name is safe as it comes from get_table_name() which uses wpdb->prefix
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from controlled source
                sprintf(
                    "ALTER TABLE %s 
                    ADD COLUMN google_calendar_event_id VARCHAR(255) DEFAULT NULL 
                    AFTER recurring_occurrences",
                    esc_sql($bookings_table)
                )
            );
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        
        return true;
    }
    
    /**
     * Rollback from version 1.1.0
     *
     * @return bool Success status
     */
    private function rollback_from_1_1_0() {
        global $wpdb;
        
        $bookings_table = $this->get_table_name('bookings');
        
        // Remove google_calendar_event_id column from bookings table
        // Table name is safe as it comes from get_table_name() which uses wpdb->prefix
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $wpdb->query(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from controlled source
            sprintf(
                "ALTER TABLE %s 
                DROP COLUMN IF EXISTS google_calendar_event_id",
                esc_sql($bookings_table)
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        return true;
    }
    
    /**
     * Migration to version 1.2.0 - Add customer_id column for WordPress user integration
     *
     * @return bool Success status
     */
    private function migrate_to_1_2_0() {
        global $wpdb;
        
        $bookings_table = $this->get_table_name('bookings');
        
        // Check if customer_id column already exists
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $column_exists = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = %s 
                AND TABLE_NAME = %s 
                AND COLUMN_NAME = 'customer_id'",
                DB_NAME,
                $bookings_table
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        
        if (empty($column_exists)) {
            // Add customer_id column to bookings table
            // Table name is safe as it comes from get_table_name() which uses wpdb->prefix
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from controlled source
                sprintf(
                    "ALTER TABLE %s 
                    ADD COLUMN customer_id BIGINT(20) UNSIGNED DEFAULT NULL AFTER id,
                    ADD KEY customer_id (customer_id)",
                    esc_sql($bookings_table)
                )
            );
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        
        return true;
    }
    
    /**
     * Rollback from version 1.2.0
     *
     * @return bool Success status
     */
    private function rollback_from_1_2_0() {
        global $wpdb;
        
        $bookings_table = $this->get_table_name('bookings');
        
        // Remove customer_id column from bookings table
        // Table name is safe as it comes from get_table_name() which uses wpdb->prefix
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $wpdb->query(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from controlled source
            sprintf(
                "ALTER TABLE %s 
                DROP COLUMN IF EXISTS customer_id",
                esc_sql($bookings_table)
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        return true;
    }
    
    /**
     * Rollback to a specific version
     *
     * @param string $from_version Current version
     * @param string $to_version Target version to rollback to
     * @return bool Success status
     */
    public function rollback($from_version, $to_version) {
        global $wpdb;
        
        // Log rollback start using WordPress debug logging
        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log("Appointment Booking Nuoria: Starting rollback from {$from_version} to {$to_version}");
        }
        
        try {
            // Get all available migrations
            $migrations = $this->get_available_migrations();
            
            // Filter migrations that need to be rolled back
            $migrations_to_rollback = array();
            foreach ($migrations as $version => $migration) {
                if (version_compare($version, $to_version, '>') && version_compare($version, $from_version, '<=')) {
                    $migrations_to_rollback[$version] = $migration;
                }
            }
            
            // Sort migrations by version in reverse order
            uksort($migrations_to_rollback, function($a, $b) {
                return version_compare($b, $a);
            });
            
            // Run each rollback
            foreach ($migrations_to_rollback as $version => $migration) {
                if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log("Appointment Booking Nuoria: Rolling back version {$version}");
                }
                
                // Execute rollback
                $result = call_user_func($migration['down']);
                
                if ($result === false) {
                    if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                        error_log("Appointment Booking Nuoria: Rollback of version {$version} failed");
                    }
                    return false;
                }
            }
            
            // Update database version after successful rollback
            update_option('Nuoria_Service_Booking_Appointments_db_version', $to_version);
            
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log("Appointment Booking Nuoria: Rollback completed successfully");
            }
            return true;
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log("Appointment Booking Nuoria: Rollback error - " . $e->getMessage());
            }
            return false;
        }
    }
    
    /**
     * Check if database needs migration
     *
     * @return bool True if migration is needed
     */
    public function needs_migration() {
        $current_db_version = get_option('Nuoria_Service_Booking_Appointments_db_version', '0.0.0');
        return version_compare($current_db_version, $this->db_version, '<');
    }
    
    /**
     * Get current database version
     *
     * @return string Current database version
     */
    public function get_current_version() {
        return get_option('Nuoria_Service_Booking_Appointments_db_version', '0.0.0');
    }
    
    /**
     * Get target database version
     *
     * @return string Target database version
     */
    public function get_target_version() {
        return $this->db_version;
    }
    
    /**
     * Drop all plugin tables (used on uninstall)
     *
     * @return void
     */
    public function drop_tables() {
        global $wpdb;
        
        $tables = array(
            $this->get_table_name('bookings'),
            $this->get_table_name('services'),
            $this->get_table_name('customers'),
            $this->get_table_name('holidays'),
            $this->get_table_name('notifications')
        );
        
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        foreach ($tables as $table) {
            // Table name is safe as it comes from get_table_name() which uses wpdb->prefix
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from controlled source
            $wpdb->query(
                sprintf(
                    'DROP TABLE IF EXISTS %s',
                    esc_sql($table)
                )
            );
        }
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        // Delete options
        delete_option('Nuoria_Service_Booking_Appointments_db_version');
    }
}