(function () {
    const container = document.getElementById('rmb-booking-calendar');
    const data = window.RMBookingCalendarData;

    if (!container || !data) {
        return;
    }

    const calendar = new FullCalendar.Calendar(container, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
        },
        events: function (fetchInfo, successCallback, failureCallback) {
            fetch(
                data.eventsEndpoint +
                    '?start=' +
                    encodeURIComponent(fetchInfo.startStr) +
                    '&end=' +
                    encodeURIComponent(fetchInfo.endStr),
                {
                    headers: {
                        'X-WP-Nonce': data.nonce,
                    },
                }
            )
                .then((response) => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then((json) => successCallback(json))
                .catch((error) => failureCallback(error));
        },
        eventClick: function (info) {
            if (info.event.url) {
                window.open(info.event.url, '_blank');
                info.jsEvent.preventDefault();
            }
        },
        height: 'auto',
    });

    calendar.render();
})();

