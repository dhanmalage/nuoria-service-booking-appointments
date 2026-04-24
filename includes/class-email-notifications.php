<?php
/**
 * Email Notifications Class
 *
 * Handles all email notifications for bookings
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Email Notifications Class
 */
class Nuoria_Service_Booking_Appointments_Email_Notifications {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Hook into booking creation
        add_action('nuoria_service_booking_appointments_booking_created', array($this, 'send_new_booking_emails'), 10, 1);
        
        // Hook into booking status changes
        add_action('nuoria_service_booking_appointments_booking_status_changed', array($this, 'send_status_change_email'), 10, 3);
    }
    
    /**
     * Send emails when a new booking is created
     *
     * @param int $booking_id Booking ID
     */
    public function send_new_booking_emails($booking_id) {
        $booking = $this->get_booking_data($booking_id);
        
        if (!$booking) {
            return;
        }
        
        // Send email to customer
        $this->send_customer_new_booking_email($booking);
        
        // Send email to admin
        $this->send_admin_new_booking_email($booking);
    }
    
    /**
     * Send email when booking status changes
     *
     * @param int    $booking_id  Booking ID
     * @param string $old_status  Old status
     * @param string $new_status  New status
     */
    public function send_status_change_email($booking_id, $old_status, $new_status) {
        $booking = $this->get_booking_data($booking_id);
        
        if (!$booking) {
            return;
        }
        
        // Send appropriate email based on new status
        switch ($new_status) {
            case 'approved':
                $this->send_booking_approved_email($booking);
                break;
            case 'cancelled':
                $this->send_booking_cancelled_email($booking);
                break;
            case 'completed':
                $this->send_booking_completed_email($booking);
                break;
        }
    }
    
    /**
     * Get booking data
     *
     * @param int $booking_id Booking ID
     * @return array|false Booking data or false
     */
    private function get_booking_data($booking_id) {
        global $wpdb;
        
        $bookings_table = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_bookings';
        $services_table = $wpdb->prefix . 'Nuoria_Service_Booking_Appointments_services';
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table query
        $booking = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT b.*, s.name as service_name, s.duration, s.price
                 FROM `" . esc_sql($bookings_table) . "` b
                 LEFT JOIN `" . esc_sql($services_table) . "` s ON b.service_id = s.id
                 WHERE b.id = %d",
                $booking_id
            ),
            ARRAY_A
        );
        
        return $booking;
    }
    
    /**
     * Send new booking email to customer
     *
     * @param array $booking Booking data
     */
    private function send_customer_new_booking_email($booking) {
        $to = $booking['customer_email'];
        /* translators: %s: site name */
        $subject = sprintf(__('Booking Confirmation - %s', 'nuoria-service-booking-appointments'), get_bloginfo('name'));
        
        $message = $this->get_email_header();
        $message .= '<h2>' . __('Booking Confirmation', 'nuoria-service-booking-appointments') . '</h2>';
        /* translators: %s: customer name */
        $message .= '<p>' . sprintf(__('Dear %s,', 'nuoria-service-booking-appointments'), esc_html($booking['customer_name'])) . '</p>';
        $message .= '<p>' . __('Thank you for your booking. Here are your booking details:', 'nuoria-service-booking-appointments') . '</p>';
        
        $message .= $this->get_booking_details_table($booking);
        
        $message .= '<p>' . __('We will review your booking and send you a confirmation shortly.', 'nuoria-service-booking-appointments') . '</p>';
        $message .= $this->get_email_footer();
        
        $this->send_email($to, $subject, $message);
    }
    
    /**
     * Send new booking notification to admin
     *
     * @param array $booking Booking data
     */
    private function send_admin_new_booking_email($booking) {
        $settings = get_option('Nuoria_Service_Booking_Appointments_settings', array());
        $admin_email = isset($settings['admin_email']) ? $settings['admin_email'] : get_option('admin_email');
        
        $to = $admin_email;
        /* translators: %s: site name */
        $subject = sprintf(__('New Booking Received - %s', 'nuoria-service-booking-appointments'), get_bloginfo('name'));
        
        $message = $this->get_email_header();
        $message .= '<h2>' . __('New Booking Received', 'nuoria-service-booking-appointments') . '</h2>';
        $message .= '<p>' . __('A new booking has been submitted on your website.', 'nuoria-service-booking-appointments') . '</p>';
        
        $message .= $this->get_booking_details_table($booking);
        
        // Add link to view booking in admin
        $view_url = admin_url('admin.php?page=nuoria-service-booking-appointments&action=view&id=' . $booking['id'] . '&_wpnonce=' . wp_create_nonce('view_booking'));
        $message .= '<p><a href="' . esc_url($view_url) . '" style="background-color: #0073aa; color: #ffffff; padding: 10px 20px; text-decoration: none; border-radius: 3px; display: inline-block;">' . __('View Booking', 'nuoria-service-booking-appointments') . '</a></p>';
        
        $message .= $this->get_email_footer();
        
        $this->send_email($to, $subject, $message);
    }
    
    /**
     * Send booking approved email to customer
     *
     * @param array $booking Booking data
     */
    private function send_booking_approved_email($booking) {
        $to = $booking['customer_email'];
        /* translators: %s: site name */
        $subject = sprintf(__('Booking Approved - %s', 'nuoria-service-booking-appointments'), get_bloginfo('name'));
        
        $message = $this->get_email_header();
        $message .= '<h2>' . __('Booking Approved', 'nuoria-service-booking-appointments') . '</h2>';
        /* translators: %s: customer name */
        $message .= '<p>' . sprintf(__('Dear %s,', 'nuoria-service-booking-appointments'), esc_html($booking['customer_name'])) . '</p>';
        $message .= '<p>' . __('Great news! Your booking has been approved.', 'nuoria-service-booking-appointments') . '</p>';
        
        $message .= $this->get_booking_details_table($booking);
        
        $message .= '<p>' . __('We look forward to seeing you!', 'nuoria-service-booking-appointments') . '</p>';
        $message .= $this->get_email_footer();
        
        $this->send_email($to, $subject, $message);
    }
    
    /**
     * Send booking cancelled email to customer
     *
     * @param array $booking Booking data
     */
    private function send_booking_cancelled_email($booking) {
        $to = $booking['customer_email'];
        /* translators: %s: site name */
        $subject = sprintf(__('Booking Cancelled - %s', 'nuoria-service-booking-appointments'), get_bloginfo('name'));
        
        $message = $this->get_email_header();
        $message .= '<h2>' . __('Booking Cancelled', 'nuoria-service-booking-appointments') . '</h2>';
        /* translators: %s: customer name */
        $message .= '<p>' . sprintf(__('Dear %s,', 'nuoria-service-booking-appointments'), esc_html($booking['customer_name'])) . '</p>';
        $message .= '<p>' . __('Your booking has been cancelled.', 'nuoria-service-booking-appointments') . '</p>';
        
        $message .= $this->get_booking_details_table($booking);
        
        $message .= '<p>' . __('If you have any questions, please contact us.', 'nuoria-service-booking-appointments') . '</p>';
        $message .= $this->get_email_footer();
        
        $this->send_email($to, $subject, $message);
    }
    
    /**
     * Send booking completed email to customer
     *
     * @param array $booking Booking data
     */
    private function send_booking_completed_email($booking) {
        $to = $booking['customer_email'];
        /* translators: %s: site name */
        $subject = sprintf(__('Thank You - %s', 'nuoria-service-booking-appointments'), get_bloginfo('name'));
        
        $message = $this->get_email_header();
        $message .= '<h2>' . __('Thank You!', 'nuoria-service-booking-appointments') . '</h2>';
        /* translators: %s: customer name */
        $message .= '<p>' . sprintf(__('Dear %s,', 'nuoria-service-booking-appointments'), esc_html($booking['customer_name'])) . '</p>';
        $message .= '<p>' . __('Thank you for choosing our services. Your appointment has been completed.', 'nuoria-service-booking-appointments') . '</p>';
        
        $message .= $this->get_booking_details_table($booking);
        
        $message .= '<p>' . __('We hope to see you again soon!', 'nuoria-service-booking-appointments') . '</p>';
        $message .= $this->get_email_footer();
        
        $this->send_email($to, $subject, $message);
    }
    
    /**
     * Get booking details HTML table
     *
     * @param array $booking Booking data
     * @return string HTML table
     */
    private function get_booking_details_table($booking) {
        $date = date_i18n(get_option('date_format'), strtotime($booking['booking_date']));
        $time = date_i18n(get_option('time_format'), strtotime($booking['booking_time']));
        
        $status_labels = array(
            'pending'   => __('Pending', 'nuoria-service-booking-appointments'),
            'approved'  => __('Approved', 'nuoria-service-booking-appointments'),
            'completed' => __('Completed', 'nuoria-service-booking-appointments'),
            'cancelled' => __('Cancelled', 'nuoria-service-booking-appointments'),
        );
        
        $status_label = isset($status_labels[$booking['status']]) ? $status_labels[$booking['status']] : $booking['status'];
        
        $html = '<table style="width: 100%; border-collapse: collapse; margin: 20px 0; background-color: #f9f9f9;">';
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">' . __('Service', 'nuoria-service-booking-appointments') . '</td><td style="padding: 10px; border: 1px solid #ddd;">' . esc_html($booking['service_name']) . '</td></tr>';
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">' . __('Date', 'nuoria-service-booking-appointments') . '</td><td style="padding: 10px; border: 1px solid #ddd;">' . esc_html($date) . '</td></tr>';
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">' . __('Time', 'nuoria-service-booking-appointments') . '</td><td style="padding: 10px; border: 1px solid #ddd;">' . esc_html($time) . '</td></tr>';
        /* translators: %d: duration in minutes */
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">' . __('Duration', 'nuoria-service-booking-appointments') . '</td><td style="padding: 10px; border: 1px solid #ddd;">' . sprintf(__('%d minutes', 'nuoria-service-booking-appointments'), $booking['duration']) . '</td></tr>';
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">' . __('Status', 'nuoria-service-booking-appointments') . '</td><td style="padding: 10px; border: 1px solid #ddd;">' . esc_html($status_label) . '</td></tr>';
        
        if (!empty($booking['notes'])) {
            $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">' . __('Notes', 'nuoria-service-booking-appointments') . '</td><td style="padding: 10px; border: 1px solid #ddd;">' . esc_html($booking['notes']) . '</td></tr>';
        }
        
        $html .= '</table>';
        
        return $html;
    }
    
    /**
     * Get email header
     *
     * @return string HTML header
     */
    private function get_email_header() {
        $site_name = get_bloginfo('name');
        
        $html = '<!DOCTYPE html>';
        $html .= '<html><head><meta charset="UTF-8"></head>';
        $html .= '<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">';
        $html .= '<div style="background-color: #0073aa; color: #ffffff; padding: 20px; text-align: center; margin-bottom: 20px;">';
        $html .= '<h1 style="margin: 0;">' . esc_html($site_name) . '</h1>';
        $html .= '</div>';
        $html .= '<div style="padding: 20px; background-color: #ffffff;">';
        
        return $html;
    }
    
    /**
     * Get email footer
     *
     * @return string HTML footer
     */
    private function get_email_footer() {
        $site_name = get_bloginfo('name');
        $site_url = home_url();
        
        $html = '</div>';
        $html .= '<div style="background-color: #f1f1f1; padding: 20px; text-align: center; margin-top: 20px; font-size: 12px; color: #666;">';
        /* translators: %s: site name with link */
        $html .= '<p>' . sprintf(__('This email was sent from %s', 'nuoria-service-booking-appointments'), '<a href="' . esc_url($site_url) . '">' . esc_html($site_name) . '</a>') . '</p>';
        $html .= '</div>';
        $html .= '</body></html>';
        
        return $html;
    }
    
    /**
     * Send email
     *
     * @param string $to      Recipient email
     * @param string $subject Email subject
     * @param string $message Email message
     * @return bool Whether email was sent successfully
     */
    private function send_email($to, $subject, $message) {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );
        
        return wp_mail($to, $subject, $message, $headers);
    }
}

// Initialize the email notifications
new Nuoria_Service_Booking_Appointments_Email_Notifications();
