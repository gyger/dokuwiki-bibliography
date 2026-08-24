jQuery(function () {
    'use strict';

    const ROOT_SELECTOR = '#plugin__bibliography_sync';
    const BUTTON_SELECTOR = '.bibliography-sync';
    const AJAX_CALL = 'plugin_bibliography_sync';
    const START_MODE = 'start';
    const STEP_MODE = 'step';

    jQuery(ROOT_SELECTOR).on('click', BUTTON_SELECTOR, function () {
        const button = this;
        const controls = button.closest('.bibliography-sync-controls');
        const progress = controls.querySelector('progress');
        const status = controls.querySelector('.bibliography-sync-status');
        const errorRow = controls.closest('tr').nextElementSibling;
        const errorBox = errorRow.querySelector('.bibliography-sync-error');
        const token = button.form.querySelector('input[name="sectok"]').value;

        button.disabled = true;
        progress.hidden = false;
        status.textContent = button.dataset.syncing;
        clearError();
        request(button.dataset.mode);

        function request(mode) {
            jQuery.ajax({
                data: {
                    call: AJAX_CALL,
                    mode: mode,
                    sectok: token,
                    source: button.dataset.source
                },
                dataType: 'json',
                method: 'POST',
                url: DOKU_BASE + 'lib/exe/ajax.php'
            }).done(function (data) {
                if (data.error) {
                    fail(data.error);
                    return;
                }

                button.dataset.mode = STEP_MODE;
                progress.value = data.progress;
                status.textContent = button.dataset.syncing + ' ' + data.processed + '/' + data.total;
                if (!data.complete) {
                    request(STEP_MODE);
                    return;
                }

                button.dataset.mode = START_MODE;
                button.textContent = button.dataset.start;
                button.disabled = false;
                status.textContent = button.dataset.complete;
            }).fail(function (request) {
                const error = request.responseJSON && request.responseJSON.error
                    ? request.responseJSON.error
                    : button.dataset.failed;
                fail(error);
            });
        }

        function fail(error) {
            button.disabled = false;
            button.textContent = button.dataset.mode === STEP_MODE
                ? button.dataset.resume
                : button.dataset.start;
            status.textContent = '';
            errorBox.textContent = error;
            errorRow.hidden = false;
        }

        function clearError() {
            errorBox.textContent = '';
            errorRow.hidden = true;
        }
    });
});
