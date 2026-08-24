<?php

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\plugin\bibliography\meta\data\SourceEditor;

class admin_plugin_bibliography_datasource extends AdminPlugin
{
    public function getMenuSort(): int
    {
        return 555;
    }

    public function handle(): void
    {
        global $INPUT;

        if (!$INPUT->post->has('bibliography_save')) {
            return;
        }

        if (!checkSecurityToken()) {
            msg($this->getLang('invalid_token'), -1);
            return;
        }

        try {
            (new SourceEditor())->save($INPUT->post->arr('source'));
            msg($this->getLang('sources_saved'), 1);
        } catch (Throwable $error) {
            msg(hsc($error->getMessage()), -1);
        }
    }

    public function html(): void
    {
        echo '<h1>' . hsc($this->getLang('admin_title')) . '</h1>';

        try {
            echo (new SourceEditor())->getEditor();
        } catch (Throwable $error) {
            echo '<div class="error">' . hsc($error->getMessage()) . '</div>';
        }
    }
}
