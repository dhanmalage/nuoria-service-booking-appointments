<?php
/**
 * Dashboard Widget Class
 *
 * Displays a dashboard widget with upcoming appointments.
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dashboard Widget Class
 */
class Nuoria_Service_Booking_Appointments_Dashboard_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));
    }
    
    /**
     * Add dashboard widget
     */
    public function add_dashboard_widget() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        wp_add_dashboard_widget(
            'nuoria_service_booking_appointments_dashboard_widget',
            __('Appointments Overview', 'nuoria-service-booking-appointments'),
            array($this, 'render_dashboard_widget')
        );
    }
    
    /**
     * Render dashboard widget
     */
    public function render_dashboard_widget() {
        global $wpdb;
        $bookings_table = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings');
        $services_table = esc_sql($wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services');
        
        // Get stats
        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $stats = $wpdb->get_results(
            "SELECT status, COUNT(*) as count FROM {$bookings_table} GROUP BY status"
        );
        // phpcs:enable
        
        $pending = 0;
        $approved = 0;
        $today_count = 0;
        
        foreach ($stats as $stat) {
            if ($stat->status === 'pending') {
                $pending = $stat->count;
            } elseif ($stat->status === 'approved') {
                $approved = $stat->count;
            }
        }
        
        // Get today's appointments
        $today = current_time('Y-m-d');
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $today_bookings = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT b.*, s.name as service_name 
                 FROM {$bookings_table} b 
                 LEFT JOIN {$services_table} s ON b.service_id = s.id 
                 WHERE b.booking_date = %s 
                 AND b.status IN ('pending', 'approved')
                 ORDER BY b.booking_time ASC",
                $today
            )
        );
        // phpcs:enable
        
        $today_count = count($today_bookings);
        
        // Get upcoming appointments (next 5)
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $upcoming_bookings = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT b.*, s.name as service_name 
                 FROM {$bookings_table} b 
                 LEFT JOIN {$services_table} s ON b.service_id = s.id 
                 WHERE b.booking_date > %s 
                 AND b.status IN ('pending', 'approved')
                 ORDER BY b.booking_date ASC, b.booking_time ASC 
                 LIMIT 5",
                $today
            )
        );
        // phpcs:enable
        
        ?>
        <div class="nuoria-service-booking-appointments-dashboard-widget">
            <div class="nuoria-service-booking-appointments-stats-grid">
                <div class="nuoria-service-booking-appointments-stat-box pending">
                    <span class="nuoria-service-booking-appointments-stat-number"><?php echo esc_html($pending); ?></span>
                    <span class="nuoria-service-booking-appointments-stat-label"><?php esc_html_e('Pending', 'nuoria-service-booking-appointments'); ?></span>
                </div>
                <div class="nuoria-service-booking-appointments-stat-box approved">
                    <span class="nuoria-service-booking-appointments-stat-number"><?php echo esc_html($approved); ?></span>
                    <span class="nuoria-service-booking-appointments-stat-label"><?php esc_html_e('Approved', 'nuoria-service-booking-appointments'); ?></span>
                </div>
                <div class="nuoria-service-booking-appointments-stat-box today">
                    <span class="nuoria-service-booking-appointments-stat-number"><?php echo esc_html($today_count); ?></span>
                    <span class="nuoria-service-booking-appointments-stat-label"><?php esc_html_e('Today', 'nuoria-service-booking-appointments'); ?></span>
                </div>
            </div>
            
            <h3><?php esc_html_e('Today\'s Schedule', 'nuoria-service-booking-appointments'); ?></h3>
            <?php if (empty($today_bookings)) : ?>
                <p class="nuoria-service-booking-appointments-no-bookings"><?php esc_html_e('No appointments scheduled for today.', 'nuoria-service-booking-appointments'); ?></p>
            <?php else : ?>
                <ul class="nuoria-service-booking-appointments-booking-list">
                    <?php foreach ($today_bookings as $booking) : ?>
                        <li>
                            <span class="booking-time"><?php echo esc_html(gmdate('g:i A', strtotime($booking->booking_time))); ?></span>
                            <span class="booking-info">
                                <strong><?php echo esc_html($booking->customer_name); ?></strong> - <?php echo esc_html($booking->service_name); ?>
                                <span class="booking-status status-<?php echo esc_attr($booking->status); ?>"><?php echo esc_html(ucfirst($booking->status)); ?></span>
                            </span>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=nuoria-service-booking-appointments&action=edit&id=' . $booking->id)); ?>" class="edit-link"><?php esc_html_e('Edit', 'nuoria-service-booking-appointments'); ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <h3><?php esc_html_e('Upcoming', 'nuoria-service-booking-appointments'); ?></h3>
            <?php if (empty($upcoming_bookings)) : ?>
                <p class="nuoria-service-booking-appointments-no-bookings"><?php esc_html_e('No upcoming appointments.', 'nuoria-service-booking-appointments'); ?></p>
            <?php else : ?>
                <ul class="nuoria-service-booking-appointments-booking-list">
                    <?php foreach ($upcoming_bookings as $booking) : ?>
                        <li>
                            <span class="booking-date"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($booking->booking_date))); ?></span>
                            <span class="booking-info">
                                <strong><?php echo esc_html($booking->customer_name); ?></strong> - <?php echo esc_html($booking->service_name); ?>
                            </span>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=nuoria-service-booking-appointments&action=edit&id=' . $booking->id)); ?>" class="edit-link"><?php esc_html_e('Edit', 'nuoria-service-booking-appointments'); ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <div class="nuoria-service-booking-appointments-footer-links">
                <a href="<?php echo esc_url(admin_url('admin.php?page=nuoria-service-booking-appointments')); ?>" class="button button-primary"><?php esc_html_e('View All Bookings', 'nuoria-service-booking-appointments'); ?></a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=nuoria-service-booking-appointments-calendar')); ?>" class="button"><?php esc_html_e('View Calendar', 'nuoria-service-booking-appointments'); ?></a>
            </div>
            

        </div>
        <?php
    }
}
