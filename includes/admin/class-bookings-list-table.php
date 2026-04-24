<?php
/**
 * Bookings List Table Class
 *
 * Extends WP_List_Table to display bookings in WordPress admin style.
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:set WordPress.WP.I18n text_domain nuoria-service-booking-appointments

// Load WP_List_Table if not loaded
if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Bookings List Table Class
 */
class Nuoria_Service_Booking_Appointments_Bookings_List_Table extends WP_List_Table {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(array(
            'singular' => 'booking',
            'plural'   => 'bookings',
            'ajax'     => false
        ));
    }
    
    /**
     * Get table columns
     *
     * @return array
     */
    public function get_columns() {
        return array(
            'cb'            => '<input type="checkbox" />',
            'customer'      => __('Customer', 'nuoria-service-booking-appointments'),
            'service'       => __('Service', 'nuoria-service-booking-appointments'),
            'date_time'     => __('Date & Time', 'nuoria-service-booking-appointments'),
            'duration'      => __('Duration', 'nuoria-service-booking-appointments'),
            'status'        => __('Status', 'nuoria-service-booking-appointments'),
            'created'       => __('Created', 'nuoria-service-booking-appointments'),
            'actions'       => __('Actions', 'nuoria-service-booking-appointments'),
        );
    }
    
    /**
     * Get sortable columns
     *
     * @return array
     */
    protected function get_sortable_columns() {
        return array(
            'customer'  => array('customer_name', false),
            'service'   => array('service_name', false),
            'date_time' => array('booking_date', true),
            'status'    => array('status', false),
            'created'   => array('created_at', false),
        );
    }
    
    /**
     * Get bulk actions
     *
     * @return array
     */
    protected function get_bulk_actions() {
        return array(
            'approve'   => __('Approve', 'nuoria-service-booking-appointments'),
            'cancel'    => __('Cancel', 'nuoria-service-booking-appointments'),
            'complete'  => __('Mark as Completed', 'nuoria-service-booking-appointments'),
            'delete'    => __('Delete', 'nuoria-service-booking-appointments'),
        );
    }
    
    /**
     * Get status filter options
     *
     * @return array
     */
    protected function get_views() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings';
        
        $status_links = array();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameter, properly sanitized
        $current_status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : 'all';
        
        // Get counts for each status
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table queries for list table status counts
        $all_count = $wpdb->get_var("SELECT COUNT(*) FROM `" . esc_sql($table_name) . "`");
        $pending_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `" . esc_sql($table_name) . "` WHERE status = %s", 'pending'));
        $approved_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `" . esc_sql($table_name) . "` WHERE status = %s", 'approved'));
        $completed_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `" . esc_sql($table_name) . "` WHERE status = %s", 'completed'));
        $cancelled_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `" . esc_sql($table_name) . "` WHERE status = %s", 'cancelled'));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        
        $base_url = admin_url('admin.php?page=nuoria-service-booking-appointments');
        
        $status_links['all'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url($base_url),
            $current_status === 'all' ? 'current' : '',
            esc_html__('All', 'nuoria-service-booking-appointments'),
            $all_count
        );
        
        $status_links['pending'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url(add_query_arg('status', 'pending', $base_url)),
            $current_status === 'pending' ? 'current' : '',
            esc_html__('Pending', 'nuoria-service-booking-appointments'),
            $pending_count
        );
        
        $status_links['approved'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url(add_query_arg('status', 'approved', $base_url)),
            $current_status === 'approved' ? 'current' : '',
            esc_html__('Approved', 'nuoria-service-booking-appointments'),
            $approved_count
        );
        
        $status_links['completed'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url(add_query_arg('status', 'completed', $base_url)),
            $current_status === 'completed' ? 'current' : '',
            esc_html__('Completed', 'nuoria-service-booking-appointments'),
            $completed_count
        );
        
        $status_links['cancelled'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url(add_query_arg('status', 'cancelled', $base_url)),
            $current_status === 'cancelled' ? 'current' : '',
            esc_html__('Cancelled', 'nuoria-service-booking-appointments'),
            $cancelled_count
        );
        
        return $status_links;
    }
    
    /**
     * Render checkbox column
     *
     * @param array $item
     * @return string
     */
    protected function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="booking[]" value="%s" />',
            esc_attr($item['id'])
        );
    }
    
    /**
     * Render customer column with row actions
     *
     * @param array $item
     * @return string
     */
    protected function column_customer($item) {
        $view_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments',
            'action' => 'view',
            'id'     => $item['id'],
            '_wpnonce' => wp_create_nonce('view_booking')
        ), admin_url('admin.php'));
        
        $edit_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments',
            'action' => 'edit',
            'id'     => $item['id']
        ), admin_url('admin.php'));
        
        $delete_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments',
            'action' => 'delete',
            'id'     => $item['id'],
            '_wpnonce' => wp_create_nonce('delete_booking_' . $item['id'])
        ), admin_url('admin.php'));
        
        $actions = array(
            'edit'   => sprintf('<a href="%s">%s</a>', esc_url($edit_url), esc_html__('Edit', 'nuoria-service-booking-appointments')),
            'delete' => sprintf('<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', 
                esc_url($delete_url), 
                esc_js(__('Are you sure you want to delete this booking?', 'nuoria-service-booking-appointments')),
                esc_html__('Delete', 'nuoria-service-booking-appointments')
            ),
        );
        
        // Add status-specific actions
        if ($item['status'] === 'pending') {
            $approve_url = add_query_arg(array(
                'page'   => 'nuoria-service-booking-appointments',
                'action' => 'approve',
                'id'     => $item['id'],
                '_wpnonce' => wp_create_nonce('approve_booking_' . $item['id'])
            ), admin_url('admin.php'));
            
            $actions['approve'] = sprintf('<a href="%s">%s</a>', esc_url($approve_url), esc_html__('Approve', 'nuoria-service-booking-appointments'));
        }
        
        if ($item['status'] === 'approved') {
            $complete_url = add_query_arg(array(
                'page'   => 'nuoria-service-booking-appointments',
                'action' => 'complete',
                'id'     => $item['id'],
                '_wpnonce' => wp_create_nonce('complete_booking_' . $item['id'])
            ), admin_url('admin.php'));
            
            $actions['complete'] = sprintf('<a href="%s">%s</a>', esc_url($complete_url), esc_html__('Mark as Completed', 'nuoria-service-booking-appointments'));
        }
        
        $customer_name = esc_html($item['customer_name']);
        $customer_email = esc_html($item['customer_email']);
        
        // Add link to WordPress user if exists
        $user_link = '';
        if (!empty($item['customer_id'])) {
            $user_edit_url = get_edit_user_link($item['customer_id']);
            $user_link = sprintf(' | <a href="%s">%s</a>', esc_url($user_edit_url), __('View User', 'nuoria-service-booking-appointments'));
        }
        
        return sprintf(
            '<strong><a href="%s">%s</a></strong><br><small>%s%s</small>%s',
            esc_url($view_url),
            $customer_name,
            $customer_email,
            $user_link,
            $this->row_actions($actions)
        );
    }
    
    /**
     * Render service column
     *
     * @param array $item
     * @return string
     */
    protected function column_service($item) {
        return esc_html($item['service_name']);
    }
    
    /**
     * Render date and time column
     *
     * @param array $item
     * @return string
     */
    protected function column_date_time($item) {
        $date = date_i18n(get_option('date_format'), strtotime($item['booking_date']));
        $time = date_i18n(get_option('time_format'), strtotime($item['booking_time']));
        
        return sprintf('%s<br><small>%s</small>', esc_html($date), esc_html($time));
    }
    
    /**
     * Render duration column
     *
     * @param array $item
     * @return string
     */
    protected function column_duration($item) {
        /* translators: %d: duration in minutes */
        return sprintf(esc_html__('%d min', 'nuoria-service-booking-appointments'), $item['duration']);
    }
    
    /**
     * Render status column
     *
     * @param array $item
     * @return string
     */
    protected function column_status($item) {
        $status_labels = array(
            'pending'   => __('Pending', 'nuoria-service-booking-appointments'),
            'approved'  => __('Approved', 'nuoria-service-booking-appointments'),
            'completed' => __('Completed', 'nuoria-service-booking-appointments'),
            'cancelled' => __('Cancelled', 'nuoria-service-booking-appointments'),
        );
        
        $status = $item['status'];
        $label = isset($status_labels[$status]) ? $status_labels[$status] : $status;
        
        return sprintf('<span class="nuoria-service-booking-appointments-status-badge nuoria-service-booking-appointments-status-%s">%s</span>', esc_attr($status), esc_html($label));
    }
    
    /**
     * Render created column
     *
     * @param array $item
     * @return string
     */
    protected function column_created($item) {
        return esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item['created_at'])));
    }
    
    /**
     * Render actions column
     *
     * @param array $item
     * @return string
     */
    protected function column_actions($item) {
        $view_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments',
            'action' => 'view',
            'id'     => $item['id'],
            '_wpnonce' => wp_create_nonce('view_booking')
        ), admin_url('admin.php'));
        
        $edit_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments',
            'action' => 'edit',
            'id'     => $item['id']
        ), admin_url('admin.php'));
        
        $delete_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments',
            'action' => 'delete',
            'id'     => $item['id'],
            '_wpnonce' => wp_create_nonce('delete_booking_' . $item['id'])
        ), admin_url('admin.php'));
        
        $buttons = array();
        
        // View button
        $buttons[] = sprintf(
            '<a href="%s" class="button button-small" title="%s"><span class="dashicons dashicons-visibility" style="margin-top: 3px;"></span></a>',
            esc_url($view_url),
            esc_attr__('View', 'nuoria-service-booking-appointments')
        );
        
        // Edit button
        $buttons[] = sprintf(
            '<a href="%s" class="button button-small" title="%s"><span class="dashicons dashicons-edit" style="margin-top: 3px;"></span></a>',
            esc_url($edit_url),
            esc_attr__('Edit', 'nuoria-service-booking-appointments')
        );
        
        // Delete button
        $buttons[] = sprintf(
            '<a href="%s" class="button button-small" title="%s" onclick="return confirm(\'%s\');"><span class="dashicons dashicons-trash" style="margin-top: 3px; color: #b32d2e;"></span></a>',
            esc_url($delete_url),
            esc_attr__('Delete', 'nuoria-service-booking-appointments'),
            esc_js(__('Are you sure you want to delete this booking?', 'nuoria-service-booking-appointments'))
        );
        
        return '<div style="white-space: nowrap;">' . implode(' ', $buttons) . '</div>';
    }
    
    /**
     * Prepare items for display
     */
    public function prepare_items() {
        global $wpdb;
        
        $per_page = 20;
        $current_page = $this->get_pagenum();
        
        // Get table names
        $bookings_table = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings';
        $services_table = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services';
        
        // Handle sorting - map column names to actual database columns
        $orderby_map = array(
            'customer_name' => 'customer_name',
            'service_name'  => 'service_name',
            'booking_date'  => 'b.booking_date',
            'status'        => 'b.status',
            'created_at'    => 'b.created_at',
        );
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sorting parameters, properly sanitized and validated
        $orderby_raw = !empty($_GET['orderby']) ? sanitize_text_field(wp_unslash($_GET['orderby'])) : 'booking_date';
        $orderby = isset($orderby_map[$orderby_raw]) ? $orderby_map[$orderby_raw] : 'b.booking_date';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sorting parameter, validated to ASC/DESC only
        $order_input = !empty($_GET['order']) ? strtoupper(sanitize_text_field(wp_unslash($_GET['order']))) : 'DESC';
        $order = ($order_input === 'ASC') ? 'ASC' : 'DESC';
        
        // Handle status filter
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameter, properly sanitized
        $status_filter = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
        
        // Get total items
        if (!empty($status_filter) && $status_filter !== 'all') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table query
            $total_items = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(b.id) FROM `" . esc_sql($bookings_table) . "` b WHERE b.status = %s",
                    $status_filter
                )
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table query
            $total_items = $wpdb->get_var("SELECT COUNT(b.id) FROM `" . esc_sql($bookings_table) . "` b");
        }
        
        // Get items for current page
        $offset = ($current_page - 1) * $per_page;
        
        // Build query based on status filter
        if (!empty($status_filter) && $status_filter !== 'all') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table query, $orderby validated via whitelist, $order validated to ASC/DESC only
            $this->items = $wpdb->get_results(
                $wpdb->prepare(
                    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    "SELECT b.*, 
                            s.name as service_name, 
                            s.duration
                     FROM `" . esc_sql($bookings_table) . "` b
                     LEFT JOIN `" . esc_sql($services_table) . "` s ON b.service_id = s.id
                     WHERE b.status = %s
                     ORDER BY $orderby $order
                     LIMIT %d OFFSET %d",
                    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $status_filter,
                    $per_page,
                    $offset
                ),
                ARRAY_A
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table query, $orderby validated via whitelist, $order validated to ASC/DESC only
            $this->items = $wpdb->get_results(
                $wpdb->prepare(
                    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    "SELECT b.*, 
                            s.name as service_name, 
                            s.duration
                     FROM `" . esc_sql($bookings_table) . "` b
                     LEFT JOIN `" . esc_sql($services_table) . "` s ON b.service_id = s.id
                     ORDER BY $orderby $order
                     LIMIT %d OFFSET %d",
                    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $per_page,
                    $offset
                ),
                ARRAY_A
            );
        }
        
        // Check for SQL errors
        if ($wpdb->last_error && current_user_can('manage_options')) {
            echo '<div class="notice notice-error"><p><strong>SQL Error:</strong> ' . esc_html($wpdb->last_error) . '</p></div>';
        }
        
        // Ensure items is always an array
        if (!is_array($this->items)) {
            $this->items = array();
        }
        
        // Set pagination
        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ));
        
        // Set columns
        $columns = $this->get_columns();
        $hidden = array();
        $sortable = $this->get_sortable_columns();
        
        $this->_column_headers = array($columns, $hidden, $sortable);
    }
    
    /**
     * Message to display when no items found
     */
    public function no_items() {
        esc_html_e('No bookings found.', 'nuoria-service-booking-appointments');
    }
}
