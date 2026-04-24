<?php
/**
 * Gutenberg Block Registration
 * @package Nuoria_Service_Booking_Appointments
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nuoria_Service_Booking_Appointments_Gutenberg_Block {

    public function __construct() {
        add_action('init', array($this, 'register_block'), 20);
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_assets'), 10);
        add_filter('block_categories_all', array($this, 'register_block_category'), 10, 2);
    }

    /**
     * Register custom block category
     */
    public function register_block_category($categories, $editor_context) {
        // Ensure category doesn't already exist
        $category_exists = false;
        foreach ($categories as $category) {
            if (isset($category['slug']) && $category['slug'] === 'appointment-booking') {
                $category_exists = true;
                break;
            }
        }
        
        if (!$category_exists) {
            $categories[] = array(
                'slug' => 'appointment-booking',
                'title' => __('Appointment Booking', 'nuoria-service-booking-appointments'),
                'icon' => 'calendar-alt',
            );
        }
        
        return $categories;
    }

    /**
     * Register the Gutenberg block
     */
    public function register_block() {
        // Check if block editor is available
        if (!function_exists('register_block_type')) {
            return;
        }

        // Register block script - must load in header for block registration
        wp_register_script(
            'nuoria-service-booking-appointments-gutenberg-block',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/js/blocks/appointment-booking-block.js',
            array(
                'wp-blocks',
                'wp-element',
                'wp-block-editor',
                'wp-editor',
                'wp-components',
                'wp-i18n',
                'wp-server-side-render',
            ),
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION,
            false // Load in header - blocks must register early
        );

        // Register block styles for editor
        wp_register_style(
            'nuoria-service-booking-appointments-gutenberg-block-editor',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/css/blocks/editor.css',
            array('wp-edit-blocks'),
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION
        );

        // Register block styles for frontend
        wp_register_style(
            'nuoria-service-booking-appointments-gutenberg-block-frontend',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION
        );

        // Register the block - JavaScript handles registration, PHP provides server-side support
        register_block_type('nuoria-service-booking-appointments/booking-widget', array(
            'api_version' => 2,
            'editor_script' => 'nuoria-service-booking-appointments-gutenberg-block',
            'editor_style' => 'nuoria-service-booking-appointments-gutenberg-block-editor',
            'style' => 'nuoria-service-booking-appointments-gutenberg-block-frontend',
            'render_callback' => array($this, 'render_block'),
            'textdomain' => 'nuoria-service-booking-appointments',
            'attributes' => array(
                'showImages' => array(
                    'type' => 'boolean',
                    'default' => true,
                ),
                'primaryColor' => array(
                    'type' => 'string',
                    'default' => '#0073aa',
                ),
                'serviceId' => array(
                    'type' => 'string',
                    'default' => '',
                ),
                // Spacing attributes
                'align' => array(
                    'type' => 'string',
                ),
                'className' => array(
                    'type' => 'string',
                ),
            ),
            'supports' => array(
                'align' => array('wide', 'full', 'left', 'center', 'right'),
                'spacing' => array(
                    'margin' => true,
                    'padding' => true,
                    'blockGap' => true,
                ),
                'color' => array(
                    'background' => true,
                    'text' => false,
                    'gradients' => true,
                ),
                'typography' => array(
                    'fontSize' => true,
                    'lineHeight' => true,
                ),
                'customClassName' => true,
                'anchor' => true,
            ),
        ));
    }

    /**
     * Enqueue block editor assets
     */
    public function enqueue_block_editor_assets() {
        // Always register and enqueue the block script
        wp_register_script(
            'nuoria-service-booking-appointments-gutenberg-block',
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL . 'assets/js/blocks/appointment-booking-block.js',
            array(
                'wp-blocks',
                'wp-element',
                'wp-block-editor',
                'wp-editor',
                'wp-components',
                'wp-i18n',
                'wp-server-side-render',
            ),
            NUORIA_SERVICE_BOOKING_APPOINTMENTS_VERSION,
            false // Load in header - critical for block registration
        );
        
        // Enqueue the block script - must be enqueued for block to appear
        wp_enqueue_script('nuoria-service-booking-appointments-gutenberg-block');
        
        // Enqueue editor styles
        wp_enqueue_style('nuoria-service-booking-appointments-gutenberg-block-editor');
        
        // Localize script if needed
        wp_localize_script('nuoria-service-booking-appointments-gutenberg-block', 'NuoriaServiceBookingAppointmentsBlockData', array(
            'pluginUrl' => NUORIA_SERVICE_BOOKING_APPOINTMENTS_PLUGIN_URL,
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('nuoria_service_booking_appointments_frontend_nonce'),
        ));
    }

    /**
     * Render block on frontend and in editor
     */
    public function render_block($attributes, $content, $block) {
        $widget_type = isset($attributes['widgetType']) ? $attributes['widgetType'] : 'form';
        $primary_color = isset($attributes['primaryColor']) ? $attributes['primaryColor'] : '#0073aa';
        $service_id = isset($attributes['serviceId']) ? $attributes['serviceId'] : '';
        $show_images = isset($attributes['showImages']) ? $attributes['showImages'] : true;
        $calendar_view = isset($attributes['calendarView']) ? $attributes['calendarView'] : 'month';

        // Enqueue frontend assets for editor preview
        if (is_admin()) {
            wp_enqueue_style('nuoria-service-booking-appointments-frontend');
            wp_enqueue_script('jquery');
            wp_enqueue_script('nuoria-service-booking-appointments-booking-form');
            
            // Make sure localized data is available
            wp_localize_script('nuoria-service-booking-appointments-booking-form', 'NuoriaServiceBookingAppointmentsData', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('nuoria_service_booking_appointments_frontend_nonce'),
                'strings' => array(
                    'loading' => __('Loading...', 'nuoria-service-booking-appointments'),
                    'error' => __('An error occurred. Please try again.', 'nuoria-service-booking-appointments'),
                    'success' => __('Booking successful!', 'nuoria-service-booking-appointments'),
                ),
            ));
        }

        // Build wrapper classes
        $wrapper_classes = array('wp-block-nuoria-service-booking-appointments-booking-widget');
        
        if (!empty($attributes['align'])) {
            $wrapper_classes[] = 'align' . $attributes['align'];
        }
        
        if (!empty($attributes['className'])) {
            $wrapper_classes[] = $attributes['className'];
        }

        // Build inline styles from block supports
        $wrapper_styles = array();
        
        // Background color
        if (!empty($attributes['backgroundColor'])) {
            $wrapper_styles[] = sprintf('background-color: var(--wp--preset--color--%s)', esc_attr($attributes['backgroundColor']));
        } elseif (!empty($attributes['style']['color']['background'])) {
            $wrapper_styles[] = sprintf('background-color: %s', esc_attr($attributes['style']['color']['background']));
        }
        
        // Padding
        if (!empty($attributes['style']['spacing']['padding'])) {
            $padding = $attributes['style']['spacing']['padding'];
            if (is_array($padding)) {
                if (!empty($padding['top'])) $wrapper_styles[] = sprintf('padding-top: %s', esc_attr($padding['top']));
                if (!empty($padding['right'])) $wrapper_styles[] = sprintf('padding-right: %s', esc_attr($padding['right']));
                if (!empty($padding['bottom'])) $wrapper_styles[] = sprintf('padding-bottom: %s', esc_attr($padding['bottom']));
                if (!empty($padding['left'])) $wrapper_styles[] = sprintf('padding-left: %s', esc_attr($padding['left']));
            }
        }
        
        // Margin
        if (!empty($attributes['style']['spacing']['margin'])) {
            $margin = $attributes['style']['spacing']['margin'];
            if (is_array($margin)) {
                if (!empty($margin['top'])) $wrapper_styles[] = sprintf('margin-top: %s', esc_attr($margin['top']));
                if (!empty($margin['right'])) $wrapper_styles[] = sprintf('margin-right: %s', esc_attr($margin['right']));
                if (!empty($margin['bottom'])) $wrapper_styles[] = sprintf('margin-bottom: %s', esc_attr($margin['bottom']));
                if (!empty($margin['left'])) $wrapper_styles[] = sprintf('margin-left: %s', esc_attr($margin['left']));
            }
        }

        // Font size
        if (!empty($attributes['fontSize'])) {
            $wrapper_styles[] = sprintf('font-size: var(--wp--preset--font-size--%s)', esc_attr($attributes['fontSize']));
        } elseif (!empty($attributes['style']['typography']['fontSize'])) {
            $wrapper_styles[] = sprintf('font-size: %s', esc_attr($attributes['style']['typography']['fontSize']));
        }

        // Line height
        if (!empty($attributes['style']['typography']['lineHeight'])) {
            $wrapper_styles[] = sprintf('line-height: %s', esc_attr($attributes['style']['typography']['lineHeight']));
        }

        // Generate shortcode
        $shortcode = '[nuoria_service_booking_appointments_form';
        if (!empty($service_id)) {
            $shortcode .= ' service_id="' . esc_attr($service_id) . '"';
        }
        $shortcode .= ' show_images="' . ($show_images ? 'yes' : 'no') . '"';
        $shortcode .= ' primary_color="' . esc_attr($primary_color) . '"';
        $shortcode .= ']';

        // Build wrapper HTML
        $wrapper_attributes = array();
        $wrapper_attributes[] = sprintf('class="%s"', esc_attr(implode(' ', $wrapper_classes)));
        
        if (!empty($wrapper_styles)) {
            $wrapper_attributes[] = sprintf('style="%s"', esc_attr(implode('; ', $wrapper_styles)));
        }
        
        if (!empty($attributes['anchor'])) {
            $wrapper_attributes[] = sprintf('id="%s"', esc_attr($attributes['anchor']));
        }

        return sprintf(
            '<div %s>%s</div>',
            implode(' ', $wrapper_attributes),
            do_shortcode($shortcode)
        );
    }
}

new Nuoria_Service_Booking_Appointments_Gutenberg_Block();
