<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use dokuwiki\Extension\Event;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class AssetsTest extends DokuWikiTest
{
    protected $pluginsEnabled = ['bibliography'];

    private const ADMIN_PAGE = 'bibliography_datasource';
    private const ASSET_DIR = 'lib/plugins/bibliography/vendor/jsoneditor/';

    public function testEditorAssetsLoadOnAdminPage(): void
    {
        global $ACT, $INPUT;

        $previousAction = $ACT;
        $ACT = 'admin';
        $INPUT->set('page', self::ADMIN_PAGE);
        $head = ['link' => [], 'script' => []];
        $event = new Event('TPL_METAHEADER_OUTPUT', $head);

        try {
            $plugin = plugin_load('action', 'bibliography_assets');
            $plugin->handleHeader($event, null);
        } finally {
            $ACT = $previousAction;
            $INPUT->remove('page');
        }

        $base = DOKU_BASE . self::ASSET_DIR;
        $this->assertSame($base . 'jsoneditor.min.css', $head['link'][0]['href']);
        $this->assertSame($base . 'setup.css', $head['link'][1]['href']);
        $this->assertSame($base . 'jsoneditor-minimalist.min.js', $head['script'][0]['src']);
        $this->assertSame($base . 'setup.js', $head['script'][1]['src']);
        $this->assertSame(
            DOKU_BASE . 'lib/plugins/bibliography/script/sync.js',
            $head['script'][2]['src'],
        );
    }

    public function testEditorAssetsStayOffOtherPages(): void
    {
        global $ACT;

        $previousAction = $ACT;
        $ACT = 'show';
        $head = ['link' => [], 'script' => []];
        $event = new Event('TPL_METAHEADER_OUTPUT', $head);

        try {
            $plugin = plugin_load('action', 'bibliography_assets');
            $plugin->handleHeader($event, null);
        } finally {
            $ACT = $previousAction;
        }

        $this->assertSame([], $head['link']);
        $this->assertSame([], $head['script']);
    }
}
