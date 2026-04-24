/**
 * Appointment Booking Form - Main Frontend Component
 * @package Nuoria_Service_Booking_Appointments
 */

(function ($) {
    'use strict';

    class AppointmentBookingForm {
        constructor(element, options) {
            this.element = element;
            this.$element = $(element);
            this.options = $.extend({}, this.defaults, options);
            this.currentStep = 1;
            this.selectedService = null;
            this.selectedDate = null;
            this.selectedTime = null;
            this.init();
        }

        defaults = {
            ajaxUrl: typeof NuoriaServiceBookingAppointmentsData !== 'undefined' ? NuoriaServiceBookingAppointmentsData.ajaxUrl : '/wp-admin/admin-ajax.php',
            nonce: typeof NuoriaServiceBookingAppointmentsData !== 'undefined' ? NuoriaServiceBookingAppointmentsData.nonce : '',
            dateFormat: 'Y-m-d',
            timeFormat: 'H:i',
            minDate: 'today',
            maxDate: '+3M',
            disabledDates: [],
            businessHours: {}
        };

        init() {
            this.bindEvents();
            this.initDatePicker();
            this.loadServices();
        }

        bindEvents() {
            const self = this;

            // Service selection
            this.$element.on('click', '.nuoria-service-booking-appointments-service-item', function (e) {
                e.preventDefault();
                self.selectService($(this));
            });

            // Date selection
            this.$element.on('change', '.nuoria-service-booking-appointments-date-picker', function () {
                self.selectDate($(this).val());
            });

            // Time slot selection
            this.$element.on('click', '.nuoria-service-booking-appointments-time-slot', function (e) {
                e.preventDefault();
                self.selectTimeSlot($(this));
            });

            // Navigation buttons
            this.$element.on('click', '.nuoria-service-booking-appointments-btn-next', function (e) {
                e.preventDefault();
                self.nextStep();
            });

            this.$element.on('click', '.nuoria-service-booking-appointments-btn-prev', function (e) {
                e.preventDefault();
                self.prevStep();
            });

            // Form submission
            this.$element.on('submit', '.nuoria-service-booking-appointments-booking-form', function (e) {
                e.preventDefault();
                self.submitBooking();
            });
        }

        loadServices() {
            const self = this;
            const $container = this.$element.find('.nuoria-service-booking-appointments-services-list');

            $container.html('<div class="nuoria-service-booking-appointments-loading">Loading services...</div>');

            $.ajax({
                url: this.options.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nuoria_service_booking_appointments_get_services',
                    nonce: this.options.nonce
                },
                success: function (response) {
                    if (response.success) {
                        self.renderServices(response.data);
                    } else {
                        const errorMsg = response.data && response.data.message ? response.data.message : 'No services available';
                        $container.html('<div class="nuoria-service-booking-appointments-error">' + errorMsg + '</div>');
                    }
                },
                error: function () {
                    $container.html('<div class="nuoria-service-booking-appointments-error">Failed to load services. Please try again.</div>');
                }
            });
        }

        renderServices(services) {
            const $container = this.$element.find('.nuoria-service-booking-appointments-services-list');
            let html = '';

            if (services.length === 0) {
                html = '<div class="nuoria-service-booking-appointments-no-services">No services available at the moment.</div>';
            } else {
                services.forEach(function (service) {
                    html += `
                        <div class="nuoria-service-booking-appointments-service-item" data-service-id="${service.id}">
                            <div class="nuoria-service-booking-appointments-service-content">
                                <h3 class="nuoria-service-booking-appointments-service-name">${service.name}</h3>
                                <p class="nuoria-service-booking-appointments-service-description">${service.description || ''}</p>
                                <div class="nuoria-service-booking-appointments-service-meta">
                                    <span class="nuoria-service-booking-appointments-service-duration">${service.duration} min</span>
                                    <span class="nuoria-service-booking-appointments-service-price">${service.price}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            $container.html(html);
        }

        selectService($serviceItem) {
            this.$element.find('.nuoria-service-booking-appointments-service-item').removeClass('selected');
            $serviceItem.addClass('selected');
            this.selectedService = $serviceItem.data('service-id');
            this.$element.find('.nuoria-service-booking-appointments-btn-next').prop('disabled', false);
        }

        initDatePicker() {
            const self = this;
            const $datePicker = this.$element.find('.nuoria-service-booking-appointments-date-picker');

            if ($datePicker.length && typeof flatpickr !== 'undefined') {
                flatpickr($datePicker[0], {
                    minDate: this.options.minDate,
                    maxDate: this.options.maxDate,
                    dateFormat: this.options.dateFormat,
                    disable: this.options.disabledDates,
                    onChange: function (selectedDates, dateStr) {
                        self.selectDate(dateStr);
                    }
                });
            }
        }

        selectDate(date) {
            this.selectedDate = date;
            this.loadTimeSlots();
        }

        loadTimeSlots() {
            const self = this;
            const $container = this.$element.find('.nuoria-service-booking-appointments-time-slots');

            $container.html('<div class="nuoria-service-booking-appointments-loading">Loading available times...</div>');

            $.ajax({
                url: this.options.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nuoria_service_booking_appointments_get_time_slots',
                    nonce: this.options.nonce,
                    service_id: this.selectedService,
                    date: this.selectedDate
                },
                success: function (response) {
                    if (response.success) {
                        self.renderTimeSlots(response.data);
                    } else {
                        $container.html('<div class="nuoria-service-booking-appointments-error">' + response.data.message + '</div>');
                    }
                },
                error: function () {
                    $container.html('<div class="nuoria-service-booking-appointments-error">Failed to load time slots. Please try again.</div>');
                }
            });
        }

        renderTimeSlots(slots) {
            const $container = this.$element.find('.nuoria-service-booking-appointments-time-slots');
            let html = '';

            if (slots.length === 0) {
                html = '<div class="nuoria-service-booking-appointments-no-slots">No available time slots for this date.</div>';
            } else {
                html = '<div class="nuoria-service-booking-appointments-time-slots-grid">';
                slots.forEach(function (slot) {
                    html += `
                        <button type="button" class="nuoria-service-booking-appointments-time-slot" data-time="${slot.time}">
                            ${slot.formatted}
                        </button>
                    `;
                });
                html += '</div>';
            }

            $container.html(html);
        }

        selectTimeSlot($slot) {
            this.$element.find('.nuoria-service-booking-appointments-time-slot').removeClass('selected');
            $slot.addClass('selected');
            this.selectedTime = $slot.data('time');
            this.$element.find('.nuoria-service-booking-appointments-btn-next').prop('disabled', false);
        }

        nextStep() {
            if (this.validateStep(this.currentStep)) {
                this.currentStep++;
                this.updateSteps();
            }
        }

        prevStep() {
            if (this.currentStep > 1) {
                this.currentStep--;
                this.updateSteps();
            }
        }

        validateStep(step) {
            switch (step) {
                case 1:
                    if (!this.selectedService) {
                        this.showError('Please select a service');
                        return false;
                    }
                    break;
                case 2:
                    if (!this.selectedDate || !this.selectedTime) {
                        this.showError('Please select a date and time');
                        return false;
                    }
                    break;
            }
            return true;
        }

        updateSteps() {
            this.$element.find('.nuoria-service-booking-appointments-step').removeClass('active');
            this.$element.find('.nuoria-service-booking-appointments-step[data-step="' + this.currentStep + '"]').addClass('active');

            this.$element.find('.nuoria-service-booking-appointments-step-indicator').removeClass('active completed');
            for (let i = 1; i < this.currentStep; i++) {
                this.$element.find('.nuoria-service-booking-appointments-step-indicator[data-step="' + i + '"]').addClass('completed');
            }
            this.$element.find('.nuoria-service-booking-appointments-step-indicator[data-step="' + this.currentStep + '"]').addClass('active');
        }

        submitBooking() {
            const self = this;
            const $form = this.$element.find('.nuoria-service-booking-appointments-booking-form');
            const $submitBtn = $form.find('button[type="submit"]');
            const formData = $form.serializeArray();

            // Add booking details
            formData.push(
                { name: 'action', value: 'nuoria_service_booking_appointments_submit_booking' },
                { name: 'nonce', value: this.options.nonce },
                { name: 'service_id', value: this.selectedService },
                { name: 'booking_date', value: this.selectedDate },
                { name: 'booking_time', value: this.selectedTime }
            );

            $submitBtn.prop('disabled', true).text('Processing...');

            $.ajax({
                url: this.options.ajaxUrl,
                type: 'POST',
                data: $.param(formData),
                success: function (response) {
                    if (response.success) {
                        self.showSuccess(response.data.message);
                        self.hideForm();
                    } else {
                        self.showError(response.data.message);
                        $submitBtn.prop('disabled', false).text('Book Appointment');
                    }
                },
                error: function () {
                    self.showError('Booking failed. Please try again.');
                    $submitBtn.prop('disabled', false).text('Book Appointment');
                }
            });
        }

        showError(message) {
            const $error = $('<div class="nuoria-service-booking-appointments-message nuoria-service-booking-appointments-message-error">' + message + '</div>');
            this.$element.find('.nuoria-service-booking-appointments-messages').html($error);
            setTimeout(function () { $error.fadeOut(); }, 5000);
        }

        showSuccess(message) {
            const $success = $('<div class="nuoria-service-booking-appointments-message nuoria-service-booking-appointments-message-success nuoria-service-booking-appointments-thank-you-message">' + message + '</div>');
            this.$element.find('.nuoria-service-booking-appointments-messages').html($success);
        }

        hideForm() {
            // Hide step indicators
            this.$element.find('.nuoria-service-booking-appointments-step-indicators').fadeOut();

            // Hide steps container
            this.$element.find('.nuoria-service-booking-appointments-steps').fadeOut();

            // Show messages container prominently
            const $messages = this.$element.find('.nuoria-service-booking-appointments-messages');
            $messages.css({
                'display': 'block',
                'text-align': 'center',
                'padding': '40px 20px'
            });
        }

        resetForm() {
            this.currentStep = 1;
            this.selectedService = null;
            this.selectedDate = null;
            this.selectedTime = null;
            this.updateSteps();
            this.$element.find('.nuoria-service-booking-appointments-booking-form')[0].reset();
        }
    }

    // jQuery plugin
    $.fn.appointmentBookingForm = function (options) {
        return this.each(function () {
            if (!$.data(this, 'appointmentBookingForm')) {
                $.data(this, 'appointmentBookingForm', new AppointmentBookingForm(this, options));
            }
        });
    };

    // Auto-initialize
    $(document).ready(function () {
        $('.nuoria-service-booking-appointments-booking-widget').appointmentBookingForm();
    });

})(jQuery);
