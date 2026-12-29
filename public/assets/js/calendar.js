(function () {
    'use strict';

    var element = document.getElementById('calendar');
    var userFilter = document.getElementById('filter-user');
    var typeFilter = document.getElementById('filter-type');
    var isNarrow = window.matchMedia('(max-width: 700px)').matches;

    function isoDate(date) {
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        return date.getFullYear() + '-' + month + '-' + day;
    }

    var calendar = new FullCalendar.Calendar(element, {
        locale: 'es',
        firstDay: 1,
        initialView: isNarrow ? 'listMonth' : 'dayGridMonth',
        height: 'auto',
        selectable: true,
        unselectAuto: false,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,dayGridWeek,listMonth' },
        eventSources: [{
            url: element.dataset.eventsUrl,
            extraParams: function () {
                return { user: userFilter.value, type: typeFilter.value };
            }
        }],
        select: function (info) {
            var lastDay = new Date(info.end.getTime());
            lastDay.setDate(lastDay.getDate() - 1);
            window.location.href = element.dataset.newUrl + '?start=' + isoDate(info.start) + '&end=' + isoDate(lastDay);
        },
        eventDidMount: function (arg) {
            var detail = arg.event.extendedProps.detail;
            if (detail) {
                arg.el.title = arg.event.title + ' — ' + detail;
            }
        }
    });

    calendar.render();
    userFilter.addEventListener('change', function () { calendar.refetchEvents(); });
    typeFilter.addEventListener('change', function () { calendar.refetchEvents(); });
}());
