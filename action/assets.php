<?php

use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\EventHandler;

class action_plugin_bibliography_assets extends ActionPlugin
{
    private const ADMIN_ACTION = 'admin';
    private const ADMIN_PAGE = 'bibliography_datasource';
    private const PLUGIN_DIR = 'lib/plugins/bibliography/';
    private const ASSET_DIR = self::PLUGIN_DIR . 'vendor/jsoneditor/';

    public function register(EventHandler $controller): void
    {
        $controller->register_hook('TPL_METAHEADER_OUTPUT', 'BEFORE', $this, 'handleHeader');
    }

    public function handleHeader(Event &$event, mixed $param): void
    {
        if (!$this->isAdminPage()) {
            return;
        }

        // Keep the editor out of normal wiki requests.
        $base = DOKU_BASE . self::ASSET_DIR;
        $event->data['link'][] = ['rel' => 'stylesheet', 'href' => $base . 'jsoneditor.min.css'];
        $event->data['link'][] = ['rel' => 'stylesheet', 'href' => $base . 'setup.css'];
        $event->data['script'][] = [
            '_data' => '',
            'defer' => 'defer',
            'src' => $base . 'jsoneditor-minimalist.min.js',
        ];
        $event->data['script'][] = [
            '_data' => '',
            'defer' => 'defer',
            'src' => $base . 'setup.js',
        ];
        $event->data['script'][] = [
            '_data' => '',
            'defer' => 'defer',
            'src' => DOKU_BASE . self::PLUGIN_DIR . 'script/sync.js',
        ];
    }

    private function isAdminPage(): bool
    {
        global $ACT, $INPUT;

        return $ACT === self::ADMIN_ACTION && $INPUT->str('page') === self::ADMIN_PAGE;
    }
}
