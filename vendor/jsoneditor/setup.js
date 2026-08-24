jQuery(function () {
    'use strict';

    const FIELD_SELECTOR = '#plugin__bibliography_source_editor textarea.bibliography-config';
    const PROVIDER_SELECTOR = 'select.bibliography-provider';
    const EDITOR_CLASS = 'bibliography-jsoneditor';
    const EMPTY_CONFIG = '{}';
    const EDITORS = new WeakMap();
    const DEFAULTS = new WeakMap();

    jQuery(FIELD_SELECTOR).each(function () {
        const field = this;
        const select = field.closest('tr').querySelector(PROVIDER_SELECTOR);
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
        EDITORS.set(field, editor);
        DEFAULTS.set(select, selectedDefault(select));
        field.hidden = true;
        field.form.addEventListener('submit', sync);
        select.addEventListener('change', function () {
            applyDefault(select, field);
        });

        function sync() {
            field.value = editor.getText();
        }
    });

    function applyDefault(select, field) {
        const previous = DEFAULTS.get(select) || EMPTY_CONFIG;
        const next = selectedDefault(select);
        DEFAULTS.set(select, next);

        if (!sameConfig(field.value, EMPTY_CONFIG) && !sameConfig(field.value, previous)) {
            return;
        }

        field.value = next;
        EDITORS.get(field).setText(next);
    }

    function selectedDefault(select) {
        return select.options[select.selectedIndex].dataset.bibliographyDefault;
    }

    function sameConfig(left, right) {
        try {
            return JSON.stringify(JSON.parse(left)) === JSON.stringify(JSON.parse(right));
        } catch (error) {
            return false;
        }
    }
});
