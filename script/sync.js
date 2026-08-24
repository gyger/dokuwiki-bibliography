jQuery(function () {
    'use strict';

    const ROOT_SELECTOR = '#plugin__bibliography_sync';
    const BUTTON_SELECTOR = '.bibliography-sync, .bibliography-full-sync';
    const AJAX_CALL = 'plugin_bibliography_sync';
    const START_MODE = 'start';
    const STEP_MODE = 'step';
    const RESET_MODE = 'reset';

    jQuery(ROOT_SELECTOR).on('click', BUTTON_SELECTOR, function () {
        const button = this;
        const controls = button.closest('.bibliography-sync-controls');
        const syncButton = controls.querySelector('.bibliography-sync');
        const buttons = controls.querySelectorAll('button');
        const progress = controls.querySelector('progress');
        const status = controls.querySelector('.bibliography-sync-status');
        const errorRow = controls.closest('tr').nextElementSibling;
        const errorBox = errorRow.querySelector('.bibliography-sync-error');
        const token = button.form.querySelector('input[name="sectok"]').value;

        if (button.dataset.mode === RESET_MODE && !window.confirm(button.dataset.confirm)) {
            return;
        }

        if (button.dataset.mode === RESET_MODE) {
            syncButton.dataset.mode = START_MODE;
            syncButton.textContent = syncButton.dataset.start;
        }

        disableButtons();
        progress.hidden = false;
        status.textContent = syncButton.dataset.syncing;
        clearError();
        request(button.dataset.mode);

        function request(mode) {
            jQuery.ajax({
                data: {
                    call: AJAX_CALL,
                    mode: mode,
                    sectok: token,
                    source: syncButton.dataset.source
                },
                dataType: 'json',
                method: 'POST',
                url: DOKU_BASE + 'lib/exe/ajax.php'
            }).done(function (data) {
                if (data.error) {
                    fail(data.error);
                    return;
                }

                syncButton.dataset.mode = STEP_MODE;
                syncButton.textContent = syncButton.dataset.resume;
                progress.value = data.progress;
                status.textContent = syncButton.dataset.syncing + ' ' + data.processed + '/' + data.total;
                if (!data.complete) {
                    request(STEP_MODE);
                    return;
                }

                syncButton.dataset.mode = START_MODE;
                syncButton.textContent = syncButton.dataset.start;
                enableButtons();
                status.textContent = syncButton.dataset.complete;
            }).fail(function (request) {
                const error = request.responseJSON && request.responseJSON.error
                    ? request.responseJSON.error
                    : syncButton.dataset.failed;
                fail(error);
            });
        }

        function fail(error) {
            enableButtons();
            syncButton.textContent = syncButton.dataset.mode === STEP_MODE
                ? syncButton.dataset.resume
                : syncButton.dataset.start;
            status.textContent = '';
            errorBox.textContent = error;
            errorRow.hidden = false;
        }

        function clearError() {
            errorBox.textContent = '';
            errorRow.hidden = true;
        }

        function disableButtons() {
            buttons.forEach(function (control) {
                control.disabled = true;
            });
        }

        function enableButtons() {
            buttons.forEach(function (control) {
                control.disabled = false;
            });
        }
    });
});
