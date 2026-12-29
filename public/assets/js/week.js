(function () {
    'use strict';

    var modal = document.getElementById('week-modal');
    if (!modal) {
        return;
    }

    var entryInput = document.getElementById('wm-entry');
    var dateInput = document.getElementById('wm-date');
    var dayLabel = document.getElementById('wm-day');
    var start = document.getElementById('wm-start');
    var end = document.getElementById('wm-end');
    var breakInput = document.getElementById('wm-break');
    var mode = document.getElementById('wm-mode');
    var incidenceBlock = document.getElementById('wm-incidence-block');
    var incidence = document.getElementById('wm-incidence');
    var reason = document.getElementById('wm-reason');
    var form = document.getElementById('week-form');

    function syncReasonRequirement() {
        var editing = entryInput.value !== '';
        reason.required = editing && incidence.checked;
    }

    document.querySelectorAll('[data-date]').forEach(function (button) {
        button.addEventListener('click', function () {
            var editing = button.dataset.entry !== '';
            entryInput.value = button.dataset.entry;
            dateInput.value = button.dataset.date;
            dayLabel.textContent = button.dataset.dateLabel;
            start.value = button.dataset.start;
            end.value = button.dataset.end;
            breakInput.value = button.dataset.break;
            mode.value = button.dataset.mode;
            incidenceBlock.hidden = !editing;
            incidence.checked = false;
            incidence.required = editing;
            reason.value = '';
            syncReasonRequirement();
            modal.showModal();
        });
    });

    incidence.addEventListener('change', syncReasonRequirement);

    form.addEventListener('submit', function (event) {
        if (entryInput.value !== '' && !incidence.checked) {
            event.preventDefault();
            incidence.focus();
            incidenceBlock.hidden = false;
        }
    });

    document.getElementById('wm-cancel').addEventListener('click', function () {
        modal.close();
    });
}());
