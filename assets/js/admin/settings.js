jQuery(document).ready(function ($) {
    // Booking Widget Settings
    // Initialize color pickers if wp-color-picker is available
    if ($.fn.wpColorPicker) {
        $('.nuoria-service-booking-appointments-color-picker').wpColorPicker();
    }

    // Holiday Management
    // Add new holiday
    $('#nuoria-service-booking-appointments-add-holiday').on('click', function () {
        if (typeof NuoriaServiceBookingAppointmentsSettings === 'undefined') {
            console.error('NuoriaServiceBookingAppointmentsSettings is not defined');
            return;
        }

        var rowHtml = '<tr class="nuoria-service-booking-appointments-holiday-item">' +
            '<td><input type="text" class="holiday-name regular-text" style="width: 100%;" placeholder="' + NuoriaServiceBookingAppointmentsSettings.holidayPlaceholder + '" /></td>' +
            '<td><input type="date" class="holiday-date" required /></td>' +
            '<td><label><input type="checkbox" class="holiday-recurring" value="1" /> ' + NuoriaServiceBookingAppointmentsSettings.repeatYearlyText + '</label></td>' +
            '<td style="text-align: center;"><button type="button" class="button button-small nuoria-service-booking-appointments-remove-holiday"><span class="dashicons dashicons-trash" style="margin-top: 3px;"></span></button></td>' +
            '</tr>';

        $('#nuoria-service-booking-appointments-holidays-list').append(rowHtml);
        $('#nuoria-service-booking-appointments-no-holidays-message').hide();
    });

    // Remove holiday
    $(document).on('click', '.nuoria-service-booking-appointments-remove-holiday', function () {
        $(this).closest('tr').remove();
        if ($('#nuoria-service-booking-appointments-holidays-list tr').length === 0) {
            $('#nuoria-service-booking-appointments-no-holidays-message').show();
        }
    });

    // General Settings Save
    $('#nuoria-service-booking-appointments-settings-form').on('submit', function (e) {
        e.preventDefault();

        if (typeof NuoriaServiceBookingAppointmentsSettings === 'undefined') {
            console.error('NuoriaServiceBookingAppointmentsSettings is not defined');
            return;
        }

        var $form = $(this);
        var $submitBtn = $form.find('button[type="submit"]');
        $submitBtn.prop('disabled', true).text(NuoriaServiceBookingAppointmentsSettings.savingText);

        // First, fetch existing settings to preserve them
        $.ajax({
            url: NuoriaServiceBookingAppointmentsSettings.ajaxUrl || ajaxurl,
            type: 'POST',
            data: {
                action: 'nuoria_service_booking_appointments_get_settings',
                nonce: NuoriaServiceBookingAppointmentsSettings.nonce
            },
            success: function (getResponse) {
                // Start with existing settings or empty object
                var settings = getResponse.success && getResponse.data ? $.extend(true, {}, getResponse.data) : {};
                saveSettings(settings, $form, $submitBtn);
            },
            error: function () {
                // If we can't get existing settings, start with empty object
                // The backend will merge with defaults
                saveSettings({}, $form, $submitBtn);
            }
        });
    });

    function saveSettings(existingSettings, $form, $submitBtn) {
        // Start with existing settings
        var settings = existingSettings || {};

        // General settings (only update if fields exist in current tab)
        if ($('[name="time_slot_duration"]').length) {
            settings.time_slot_duration = $('[name="time_slot_duration"]').val() || settings.time_slot_duration || 30;
        }
        if ($('[name="buffer_time"]').length) {
            settings.buffer_time = $('[name="buffer_time"]').val() || settings.buffer_time || 0;
        }
        if ($('[name="appointments_per_slot"]').length) {
            settings.appointments_per_slot = parseInt($('[name="appointments_per_slot"]').val()) || settings.appointments_per_slot || 1;
        }

        // Booking Widget Settings
        if ($('[name="show_booking_steps"]').length) {
            settings.show_booking_steps = $('[name="show_booking_steps"]').is(':checked');
        }
        if ($('[name="step_indicator_color"]').length) {
            settings.step_indicator_color = $('[name="step_indicator_color"]').val() || settings.step_indicator_color || '';
        }
        if ($('[name="step_indicator_inactive_color"]').length) {
            settings.step_indicator_inactive_color = $('[name="step_indicator_inactive_color"]').val() || settings.step_indicator_inactive_color || '';
        }
        if ($('[name="step_indicator_completed_color"]').length) {
            settings.step_indicator_completed_color = $('[name="step_indicator_completed_color"]').val() || settings.step_indicator_completed_color || '';
        }
        if ($('[name="button_color"]').length) {
            settings.button_color = $('[name="button_color"]').val() || settings.button_color || '';
        }
        if ($('[name="button_text_color"]').length) {
            settings.button_text_color = $('[name="button_text_color"]').val() || settings.button_text_color || '';
        }
        if ($('[name="background_color"]').length) {
            settings.background_color = $('[name="background_color"]').val() || settings.background_color || '';
        }
        if ($('[name="text_color"]').length) {
            settings.text_color = $('[name="text_color"]').val() || settings.text_color || '';
        }
        if ($('[name="font_size_base"]').length) {
            settings.font_size_base = parseInt($('[name="font_size_base"]').val()) || settings.font_size_base || 16;
        }
        if ($('[name="font_size_heading"]').length) {
            settings.font_size_heading = parseInt($('[name="font_size_heading"]').val()) || settings.font_size_heading || 24;
        }

        // Business hours (only update if fields exist in current tab)
        if ($('.nuoria-service-booking-appointments-business-hours-row').length > 0) {
            // Always create a new business_hours object when on general tab
            settings.business_hours = {};
            $('.nuoria-service-booking-appointments-business-hours-row').each(function () {
                var day = $(this).data('day');
                if (day) {
                    var startVal = $(this).find('.day-start').val();
                    var endVal = $(this).find('.day-end').val();
                    settings.business_hours[day] = {
                        enabled: $(this).find('.day-enabled').is(':checked'),
                        start: startVal || '09:00',
                        end: endVal || '17:00'
                    };
                }
            });
        } else {
            // Preserve existing business hours if not in current tab
            if (!settings.business_hours || typeof settings.business_hours !== 'object') {
                settings.business_hours = settings.business_hours || {};
            }
        }

        // Email settings (only update if fields exist in current tab)
        if ($('[name="email_enabled"]').length) {
            settings.email_enabled = $('[name="email_enabled"]').is(':checked');
        }
        if ($('[name="email_from_name"]').length) {
            settings.email_from_name = $('[name="email_from_name"]').val() || settings.email_from_name || '';
        }
        if ($('[name="email_from_email"]').length) {
            settings.email_from_email = $('[name="email_from_email"]').val() || settings.email_from_email || '';
        }
        if ($('[name="admin_email"]').length) {
            settings.admin_email = $('[name="admin_email"]').val() || settings.admin_email || '';
        }

        // Email notifications (only update if fields exist in current tab)
        if ($('[name="email_notifications[booking_confirmed]"]').length) {
            settings.email_notifications = settings.email_notifications || {};
            settings.email_notifications.booking_confirmed = $('[name="email_notifications[booking_confirmed]"]').is(':checked');
            settings.email_notifications.booking_cancelled = $('[name="email_notifications[booking_cancelled]"]').is(':checked');
            settings.email_notifications.booking_rescheduled = $('[name="email_notifications[booking_rescheduled]"]').is(':checked');
            settings.email_notifications.booking_reminder = $('[name="email_notifications[booking_reminder]"]').is(':checked');
        } else {
            // Preserve existing email notifications if not in current tab
            if (!settings.email_notifications) {
                settings.email_notifications = {};
            }
        }

        // Reminder intervals (only update if fields exist in current tab)
        if ($('[name="reminder_intervals[]"]').length) {
            settings.reminder_intervals = [];
            $('[name="reminder_intervals[]"]').each(function () {
                var val = parseInt($(this).val());
                if (val > 0) {
                    settings.reminder_intervals.push(val);
                }
            });
        } else {
            // Preserve existing reminder intervals if not in current tab
            if (!settings.reminder_intervals) {
                settings.reminder_intervals = [];
            }
        }

        // Holidays (only update if fields exist in current tab)
        if ($('#nuoria-service-booking-appointments-holidays-list').length > 0) {
            settings.holidays = [];
            $('.nuoria-service-booking-appointments-holiday-item').each(function () {
                var name = $(this).find('.holiday-name').val();
                var date = $(this).find('.holiday-date').val();
                var recurring = $(this).find('.holiday-recurring').is(':checked');

                if (name && date) {
                    settings.holidays.push({
                        name: name,
                        date: date,
                        recurring: recurring ? 1 : 0
                    });
                }
            });
        } else {
            // Preserve existing holidays if not in current tab
            if (!settings.holidays) {
                settings.holidays = [];
            }
        }

        // Security Settings (only update if fields exist in current tab)
        if ($('[name="enable_honeypot"]').length) {
            settings.enable_honeypot = $('[name="enable_honeypot"]').is(':checked');
        }
        if ($('[name="enable_rate_limit"]').length) {
            settings.enable_rate_limit = $('[name="enable_rate_limit"]').is(':checked');
        }
        if ($('[name="rate_limit_max_requests"]').length) {
            settings.rate_limit_max_requests = parseInt($('[name="rate_limit_max_requests"]').val()) || settings.rate_limit_max_requests || 3;
        }
        if ($('[name="rate_limit_time_window"]').length) {
            settings.rate_limit_time_window = parseInt($('[name="rate_limit_time_window"]').val()) || settings.rate_limit_time_window || 3600;
        }

        // Create new FormData with settings
        var ajaxData = new FormData();
        ajaxData.append('action', 'nuoria_service_booking_appointments_save_settings');
        ajaxData.append('nonce', NuoriaServiceBookingAppointmentsSettings.nonce);
        ajaxData.append('settings', JSON.stringify(settings));

        $.ajax({
            url: NuoriaServiceBookingAppointmentsSettings.ajaxUrl || ajaxurl,
            type: 'POST',
            data: ajaxData,
            processData: false,
            contentType: false,
            success: function (response) {
                $submitBtn.prop('disabled', false).text(NuoriaServiceBookingAppointmentsSettings.saveSettingsText);

                if (response.success) {
                    // Show success message
                    if ($('.notice-success').length) {
                        $('.notice-success').remove();
                    }
                    $('h1').after('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>');

                    // Scroll to top
                    $('html, body').animate({ scrollTop: 0 }, 'fast');
                } else {
                    alert(response.data.message || 'Error saving settings');
                }
            },
            error: function () {
                $submitBtn.prop('disabled', false).text(NuoriaServiceBookingAppointmentsSettings.saveSettingsText);
                alert('Error saving settings. Please try again.');
            }
        });
    }
    // Security Settings
    // Toggle rate limit settings visibility
    toggleRateLimitSettings();
    $('#enable_rate_limit').on('change', function () {
        toggleRateLimitSettings();
    });

    function toggleRateLimitSettings() {
        if ($('#enable_rate_limit').is(':checked')) {
            $('.rate-limit-settings').show();
        } else {
            $('.rate-limit-settings').hide();
        }
    }

});
