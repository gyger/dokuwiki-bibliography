<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use dokuwiki\plugin\bibliography\meta\data\DataLoader;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class DataProviderTest extends DokuWikiTest
{
    public function testZoteroDefaultConfig(): void
    {
        $this->assertSame([
            'api_key' => '',
            'library_id' => 0,
            'library_is_group' => false,
        ], DataLoader::defaultConfig('zotero'));
    }
}
