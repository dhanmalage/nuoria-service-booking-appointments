/**
 * Admin Calendar Script
 * @package Nuoria_Service_Booking_Appointments
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        const calendarEl = document.getElementById('nuoria-service-booking-appointments-admin-calendar');

        if (!calendarEl || typeof FullCalendar === 'undefined') {
            return;
        }

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
            },
            slotMinTime: '08:00:00',
            slotMaxTime: '20:00:00',
            slotDuration: '00:30:00',
            allDaySlot: false,
            editable: false,
            selectable: true,
            selectMirror: true,
            dayMaxEvents: true,
            weekends: true,
            events: function (info, successCallback, failureCallback) {
                $.ajax({
                    url: NuoriaServiceBookingAppointmentsAdminCalendar.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'nuoria_service_booking_appointments_get_admin_calendar_bookings',
                        nonce: NuoriaServiceBookingAppointmentsAdminCalendar.nonce,
                        start: info.startStr,
                        end: info.endStr
                    },
                    success: function (response) {
                        if (response.success) {
                            successCallback(response.data);
                        } else {
                            failureCallback(response.data.message);
                        }
                    },
                    error: function () {
                        failureCallback('Failed to load bookings');
                    }
                });
            },
            eventClick: function (info) {
                const booking = info.event.extendedProps;

                // Redirect to view page
                if (booking.view_url) {
                    window.location.href = booking.view_url;
                }
            },
            eventDidMount: function (info) {
                // Add tooltip
                const booking = info.event.extendedProps;
                const tooltipContent = `
                    <strong>${info.event.title}</strong><br>
                    Time: ${booking.time}<br>
                    Status: ${booking.status}
                `;

                $(info.el).attr('title', booking.customer_name + ' - ' + booking.service_name);

                // Add pointer cursor
                $(info.el).css('cursor', 'pointer');
            }
        });

        calendar.render();
    });

})(jQuery);
