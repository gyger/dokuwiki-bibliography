jQuery(function () {
    'use strict';

    const FIELD_SELECTOR = '#plugin__bibliography_source_editor textarea.bibliography-config';
    const EDITOR_CLASS = 'bibliography-jsoneditor';

    jQuery(FIELD_SELECTOR).each(function () {
        const field = this;
        const container = document.createElement('div');
        container.className = EDITOR_CLASS;
        field.before(container);

        let editor;
        try {
            editor = new JSONEditor(container, {
                history: false,
                mainMenuBar: false,
                mode: 'form',
                navigationBar: false,
                onChange: sync,
                search: false,
                statusBar: false
            });
            editor.setText(field.value || '{}');
        } catch (error) {
            container.remove();
            return;
        }

        // Preserve the textarea as the submitted, no-JavaScript fallback.
        field.hidden = true;
        field.form.addEventListener('submit', sync);

        function sync() {
            field.value = editor.getText();
        }
    });
});
