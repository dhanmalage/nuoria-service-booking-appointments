<?php
/**
 * Settings Page Template
 *
 * @package Nuoria_Service_Booking_Appointments
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get current settings
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variable
$nuoria_service_booking_appointments_settings_class = new nuoria_service_booking_appointments_Settings();
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variable
$nuoria_service_booking_appointments_settings = $nuoria_service_booking_appointments_settings_class->get_settings();

// Get current tab
// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Read-only tab parameter for UI display, template variable
$nuoria_service_booking_appointments_current_tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'general';
?>

<div class="wrap">
    <h1><?php echo esc_html__('Appointment Booking Settings', 'nuoria-service-booking-appointments'); ?></h1>
    
    <?php settings_errors('Nuoria_Service_Booking_Appointments_settings'); ?>
    
    <nav class="nav-tab-wrapper">
        <a href="?page=nuoria-service-booking-appointments-settings&tab=general" class="nav-tab <?php echo esc_attr($nuoria_service_booking_appointments_current_tab === 'general' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('General Settings', 'nuoria-service-booking-appointments'); ?>
        </a>
        <a href="?page=nuoria-service-booking-appointments-settings&tab=booking_widget" class="nav-tab <?php echo esc_attr($nuoria_service_booking_appointments_current_tab === 'booking_widget' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Booking Widget', 'nuoria-service-booking-appointments'); ?>
        </a>
        <a href="?page=nuoria-service-booking-appointments-settings&tab=holidays" class="nav-tab <?php echo esc_attr($nuoria_service_booking_appointments_current_tab === 'holidays' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Holidays', 'nuoria-service-booking-appointments'); ?>
        </a>
        <a href="?page=nuoria-service-booking-appointments-settings&tab=email" class="nav-tab <?php echo esc_attr($nuoria_service_booking_appointments_current_tab === 'email' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Email Settings', 'nuoria-service-booking-appointments'); ?>
        </a>
        <a href="?page=nuoria-service-booking-appointments-settings&tab=security" class="nav-tab <?php echo esc_attr($nuoria_service_booking_appointments_current_tab === 'security' ? 'nav-tab-active' : ''); ?>">
            <?php esc_html_e('Security', 'nuoria-service-booking-appointments'); ?>
        </a>
    </nav>
    
    <form method="post" action="" id="nuoria-service-booking-appointments-settings-form">
        <?php wp_nonce_field('nuoria_service_booking_appointments_save_settings', 'nuoria_service_booking_appointments_settings_nonce'); ?>
        
        <div class="tab-content">
            <?php
            switch ($nuoria_service_booking_appointments_current_tab) {
                case 'email':
                    require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/settings-tabs/email.php';
                    break;

                case 'security':
                    require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/settings-tabs/security.php';
                    break;
                    
                case 'holidays':
                    require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/settings-tabs/holidays.php';
                    break;
                    
                case 'booking_widget':
                    require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/settings-tabs/booking-widget.php';
                    break;
                    
                case 'general':
                default:
                    require NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'templates/admin/settings-tabs/general.php';
                    break;
            }
            ?>
        </div>
        
        <?php submit_button(__('Save Settings', 'nuoria-service-booking-appointments')); ?>
    </form>
</div>



