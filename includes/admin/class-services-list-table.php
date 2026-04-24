<?php
/**
 * Services List Table Class
 *
 * Extends WP_List_Table to display services in WordPress admin style.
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
 * Services List Table Class
 */
class Nuoria_Service_Booking_Appointments_Services_List_Table extends WP_List_Table {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(array(
            'singular' => 'service',
            'plural'   => 'services',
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
            'cb'          => '<input type="checkbox" />',
            'name'        => __('Service Name', 'nuoria-service-booking-appointments'),
            'duration'    => __('Duration', 'nuoria-service-booking-appointments'),
            'price'       => __('Price', 'nuoria-service-booking-appointments'),
            'category'    => __('Category', 'nuoria-service-booking-appointments'),
            'status'      => __('Status', 'nuoria-service-booking-appointments'),
        );
    }
    
    /**
     * Get sortable columns
     *
     * @return array
     */
    protected function get_sortable_columns() {
        return array(
            'name'     => array('name', false),
            'duration' => array('duration', false),
            'price'    => array('price', false),
            'category' => array('category', false),
        );
    }
    
    /**
     * Get bulk actions
     *
     * @return array
     */
    protected function get_bulk_actions() {
        return array(
            'activate'   => __('Activate', 'nuoria-service-booking-appointments'),
            'deactivate' => __('Deactivate', 'nuoria-service-booking-appointments'),
            'delete'     => __('Delete', 'nuoria-service-booking-appointments'),
        );
    }
    
    /**
     * Render checkbox column
     *
     * @param array $item
     * @return string
     */
    protected function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="service[]" value="%s" />',
            esc_attr($item['id'])
        );
    }
    
    /**
     * Render name column with row actions
     *
     * @param array $item
     * @return string
     */
    protected function column_name($item) {
        $edit_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments-services',
            'action' => 'edit',
            'id'     => $item['id']
        ), admin_url('admin.php'));
        
        $delete_url = add_query_arg(array(
            'page'   => 'nuoria-service-booking-appointments-services',
            'action' => 'delete',
            'id'     => $item['id'],
            '_wpnonce' => wp_create_nonce('delete_service_' . $item['id'])
        ), admin_url('admin.php'));
        
        $actions = array(
            'edit'   => sprintf('<a href="%s">%s</a>', esc_url($edit_url), esc_html__('Edit', 'nuoria-service-booking-appointments')),
            'delete' => sprintf('<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', 
                esc_url($delete_url), 
                esc_js(__('Are you sure you want to delete this service?', 'nuoria-service-booking-appointments')),
                esc_html__('Delete', 'nuoria-service-booking-appointments')
            ),
        );
        
        if ($item['is_active']) {
            $deactivate_url = add_query_arg(array(
                'page'   => 'nuoria-service-booking-appointments-services',
                'action' => 'deactivate',
                'id'     => $item['id'],
                '_wpnonce' => wp_create_nonce('deactivate_service_' . $item['id'])
            ), admin_url('admin.php'));
            
            $actions['deactivate'] = sprintf('<a href="%s">%s</a>', esc_url($deactivate_url), esc_html__('Deactivate', 'nuoria-service-booking-appointments'));
        } else {
            $activate_url = add_query_arg(array(
                'page'   => 'nuoria-service-booking-appointments-services',
                'action' => 'activate',
                'id'     => $item['id'],
                '_wpnonce' => wp_create_nonce('activate_service_' . $item['id'])
            ), admin_url('admin.php'));
            
            $actions['activate'] = sprintf('<a href="%s">%s</a>', esc_url($activate_url), esc_html__('Activate', 'nuoria-service-booking-appointments'));
        }
        
        return sprintf(
            '<strong><a href="%s">%s</a></strong>%s',
            esc_url($edit_url),
            esc_html($item['name']),
            $this->row_actions($actions)
        );
    }
    
    /**
     * Render duration column
     *
     * @param array $item
     * @return string
     */
    protected function column_duration($item) {
        /* translators: %d: duration in minutes */
        return sprintf(esc_html__('%d minutes', 'nuoria-service-booking-appointments'), $item['duration']);
    }
    
    /**
     * Render price column
     *
     * @param array $item
     * @return string
     */
    protected function column_price($item) {
        $currency_symbol = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '$';
        return esc_html($currency_symbol . number_format($item['price'], 2));
    }
    
    /**
     * Render category column
     *
     * @param array $item
     * @return string
     */
    protected function column_category($item) {
        return !empty($item['category']) ? esc_html($item['category']) : '—';
    }
    
    /**
     * Render status column
     *
     * @param array $item
     * @return string
     */
    protected function column_status($item) {
        if ($item['is_active']) {
            return '<span class="nuoria-service-booking-appointments-status-badge nuoria-service-booking-appointments-status-active">' . esc_html__('Active', 'nuoria-service-booking-appointments') . '</span>';
        } else {
            return '<span class="nuoria-service-booking-appointments-status-badge nuoria-service-booking-appointments-status-inactive">' . esc_html__('Inactive', 'nuoria-service-booking-appointments') . '</span>';
        }
    }
    
    /**
     * Prepare items for display
     */
    public function prepare_items() {
        global $wpdb;
        
        $per_page = 20;
        $current_page = $this->get_pagenum();
        
        // Get table name
        $table_name = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services';
        
        // Handle sorting
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sorting parameters, properly sanitized and validated
        $orderby = !empty($_GET['orderby']) ? sanitize_sql_orderby(sanitize_text_field(wp_unslash($_GET['orderby']))) : 'sort_order';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sorting parameter, validated to ASC/DESC only
        $order_input = !empty($_GET['order']) ? strtoupper(sanitize_text_field(wp_unslash($_GET['order']))) : 'DESC';
        $order = ($order_input === 'ASC') ? 'ASC' : 'DESC';
        
        // Fallback if sanitize_sql_orderby returns false (invalid column)
        if ($orderby === false) {
            $orderby = 'sort_order';
        }
        
        // Get total items
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table query
        $total_items = $wpdb->get_var("SELECT COUNT(id) FROM `" . esc_sql($table_name) . "`");
        
        // Get items for current page
        $offset = ($current_page - 1) * $per_page;
        
        // Build query with validated orderby and order
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table query, $orderby validated by sanitize_sql_orderby, $order validated to ASC/DESC only
        $this->items = $wpdb->get_results(
            $wpdb->prepare(
                // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT * FROM `" . esc_sql($table_name) . "` ORDER BY $orderby $order LIMIT %d OFFSET %d",
                // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $per_page,
                $offset
            ),
            ARRAY_A
        );
        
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
}
