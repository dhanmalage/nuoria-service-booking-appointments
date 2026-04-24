<?php
/**
 * Widget Loader - Loads page builder widgets
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nuoria_Service_Booking_Appointments_Widget_Loader {

    public function __construct() {
        // Load Gutenberg block immediately
        if (function_exists('register_block_type')) {
            require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/blocks/class-gutenberg-block.php';
        }
        
        // Load other widgets on plugins_loaded
        add_action('plugins_loaded', array($this, 'load_widgets'));
    }

    /**
     * Load page builder widgets
     */
    public function load_widgets() {

        // Elementor
        if (did_action('elementor/loaded')) {
            add_action('elementor/widgets/register', array($this, 'register_elementor_widget'));
        }

        // WPBakery
        if (defined('WPB_VC_VERSION')) {
            require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/widgets/class-wpbakery-widget.php';
            new Nuoria_Service_Booking_Appointments_WPBakery_Widget();
        }

        // Beaver Builder - needs to be registered early
        if (class_exists('FLBuilder')) {
            // Register immediately if FLBuilder is already loaded, otherwise on init
            if (did_action('fl_builder_loaded')) {
                $this->register_beaver_builder_widget();
            } else {
                add_action('fl_builder_loaded', array($this, 'register_beaver_builder_widget'));
                add_action('init', array($this, 'register_beaver_builder_widget'), 20);
            }
        }

        // Divi
        add_action('et_builder_ready', array($this, 'register_divi_widget'));
    }

    /**
     * Register Elementor widget
     */
    public function register_elementor_widget($widgets_manager) {
        require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/widgets/class-elementor-widget.php';
        $widgets_manager->register(new Nuoria_Service_Booking_Appointments_Elementor_Widget());
    }

    /**
     * Register Beaver Builder widget
     */
    public function register_beaver_builder_widget() {
        if (class_exists('FLBuilder')) {
            require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/widgets/class-beaver-builder-widget.php';
        }
    }

    /**
     * Register Divi widget
     */
    public function register_divi_widget() {
        if (class_exists('ET_Builder_Module')) {
            require_once NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_DIR . 'includes/widgets/class-divi-widget.php';
        }
    }
}

new Nuoria_Service_Booking_Appointments_Widget_Loader();
