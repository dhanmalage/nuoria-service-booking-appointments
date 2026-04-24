/**
 * Gutenberg Block: Appointment Booking
 * @package Nuoria_Service_Booking_Appointments
 */

(function () {
    'use strict';

    // Get WordPress APIs
    const wp = window.wp;

    // Wait for WordPress APIs to be available
    if (typeof wp === 'undefined' || !wp.blocks || !wp.element || !wp.components) {
        console.error('Appointment Booking Block: WordPress APIs not available', {
            wp: typeof wp,
            blocks: wp && wp.blocks,
            element: wp && wp.element,
            components: wp && wp.components
        });
        return;
    }

    const { registerBlockType } = wp.blocks;
    const { InspectorControls } = wp.blockEditor || wp.editor;
    const { PanelBody, SelectControl, ToggleControl, ColorPicker, TextControl } = wp.components;
    const { Fragment } = wp.element;
    const { __ } = wp.i18n;

    // Register the block
    try {
        const blockResult = registerBlockType('nuoria-service-booking-appointments/booking-widget', {
            title: __('Appointment Booking', 'nuoria-service-booking-appointments'),
            description: __('Add an appointment booking form to your page', 'nuoria-service-booking-appointments'),
            icon: 'calendar-alt',
            category: 'appointment-booking',
            keywords: [
                __('appointment', 'nuoria-service-booking-appointments'),
                __('booking', 'nuoria-service-booking-appointments'),
                __('calendar', 'nuoria-service-booking-appointments'),
                __('schedule', 'nuoria-service-booking-appointments'),
            ],
            attributes: {
                widgetType: {
                    type: 'string',
                    default: 'form',
                },
                showImages: {
                    type: 'boolean',
                    default: true,
                },
                primaryColor: {
                    type: 'string',
                    default: '#0073aa',
                },
                serviceId: {
                    type: 'string',
                    default: '',
                },
                calendarView: {
                    type: 'string',
                    default: 'month',
                },
            },

            edit: function (props) {
                const { attributes, setAttributes } = props;
                const { widgetType, showImages, primaryColor, serviceId } = attributes;

                // Get block props for proper selection
                const blockProps = wp.blockEditor && wp.blockEditor.useBlockProps
                    ? wp.blockEditor.useBlockProps({
                        className: 'wp-block-nuoria-service-booking-appointments-booking-widget'
                    })
                    : { className: 'wp-block-nuoria-service-booking-appointments-booking-widget' };

                return wp.element.createElement(Fragment, null,
                    // Inspector Controls (Sidebar)
                    wp.element.createElement(InspectorControls, {},
                        wp.element.createElement(PanelBody, {
                            title: __('Widget Settings', 'nuoria-service-booking-appointments'),
                            initialOpen: true
                        },
                            wp.element.createElement(SelectControl, {
                                label: __('Widget Type', 'nuoria-service-booking-appointments'),
                                value: widgetType,
                                options: [
                                    { label: __('Booking Form', 'nuoria-service-booking-appointments'), value: 'form' }
                                ],
                                onChange: function (value) {
                                    setAttributes({ widgetType: value });
                                }
                            }),
                            widgetType === 'form' && wp.element.createElement(ToggleControl, {
                                label: __('Show Service Images', 'nuoria-service-booking-appointments'),
                                checked: showImages,
                                onChange: function (value) {
                                    setAttributes({ showImages: value });
                                }
                            }),
                            widgetType === 'form' && wp.element.createElement(TextControl, {
                                label: __('Pre-select Service ID (optional)', 'nuoria-service-booking-appointments'),
                                value: serviceId,
                                onChange: function (value) {
                                    setAttributes({ serviceId: value });
                                },
                                help: __('Leave empty to show all services', 'nuoria-service-booking-appointments')
                            })
                        ),
                        wp.element.createElement(PanelBody, {
                            title: __('Style Settings', 'nuoria-service-booking-appointments'),
                            initialOpen: false
                        },
                            wp.element.createElement('div', {
                                style: { marginBottom: '16px' }
                            },
                                wp.element.createElement('label', {
                                    style: {
                                        display: 'block',
                                        marginBottom: '8px',
                                        fontWeight: '600',
                                        fontSize: '12px',
                                        textTransform: 'uppercase'
                                    }
                                }, __('Primary Color', 'nuoria-service-booking-appointments')),
                                wp.element.createElement(ColorPicker, {
                                    color: primaryColor,
                                    onChangeComplete: function (value) {
                                        setAttributes({ primaryColor: value.hex });
                                    }
                                })
                            )
                        )
                    ),
                    // Block Content with proper selection
                    wp.element.createElement('div', blockProps,
                        wp.element.createElement('div', {
                            className: 'nuoria-service-booking-appointments-block-placeholder',
                            style: {
                                padding: '40px 20px',
                                border: '2px dashed #ccc',
                                borderRadius: '4px',
                                backgroundColor: '#f9f9f9',
                                textAlign: 'center',
                                minHeight: '150px',
                                display: 'flex',
                                flexDirection: 'column',
                                alignItems: 'center',
                                justifyContent: 'center',
                                cursor: 'pointer'
                            }
                        },
                            wp.element.createElement('span', {
                                className: 'dashicons dashicons-calendar-alt',
                                style: {
                                    fontSize: '48px',
                                    width: '48px',
                                    height: '48px',
                                    color: primaryColor || '#0073aa',
                                    marginBottom: '15px'
                                }
                            }),
                            wp.element.createElement('h3', {
                                style: {
                                    margin: '0 0 10px',
                                    fontSize: '18px',
                                    fontWeight: '600',
                                    color: '#1e1e1e'
                                }
                            }, __('Appointment Booking Widget', 'nuoria-service-booking-appointments')),
                            wp.element.createElement('p', {
                                style: {
                                    margin: '0 0 10px',
                                    fontSize: '14px',
                                    color: '#666'
                                }
                            }, __('Booking Form will be displayed on the frontend', 'nuoria-service-booking-appointments')),
                            wp.element.createElement('p', {
                                style: {
                                    margin: '0',
                                    fontSize: '12px',
                                    color: '#999',
                                    fontStyle: 'italic'
                                }
                            }, __('Click to select and edit settings in the sidebar →', 'nuoria-service-booking-appointments'))
                        )
                    )
                );
            },

            save: function () {
                // Server-side rendering, return null
                return null;
            },

            // Enable block controls - make it draggable and removable
            supports: {
                align: ['wide', 'full', 'left', 'center', 'right'],
                html: false,
                inserter: true,
                multiple: true,
                reusable: true,
                spacing: {
                    margin: true,
                    padding: true,
                    blockGap: true,
                },
                color: {
                    background: true,
                    text: false,
                    gradients: true,
                },
                typography: {
                    fontSize: true,
                    lineHeight: true,
                },
                customClassName: true,
                anchor: true,
            },
        });

        if (blockResult) {
            console.log('Appointment Booking Block registered successfully');
        } else {
            console.error('Appointment Booking Block registration failed');
        }
    } catch (error) {
        console.error('Appointment Booking Block registration error:', error);
        console.error('Error stack:', error.stack);
    }

})();
