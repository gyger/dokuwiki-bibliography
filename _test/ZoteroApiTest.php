<?php

namespace dokuwiki\plugin\bibliography\test;

use dokuwiki\plugin\bibliography\meta\data\zotero\ZoteroApi;
use DokuWikiTest;
use ReflectionClass;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class ZoteroApiTest extends DokuWikiTest
{
    public function testUsesDokuWikiTimeout(): void
    {
        $reflection = new ReflectionClass(ZoteroApi::class);

        $this->assertSame(15, $reflection->getConstant('DEFAULT_TIMEOUT'));
    }

    public function testQueryValuesAreEncoded(): void
    {
        $api = (new ReflectionClass(ZoteroApi::class))->newInstanceWithoutConstructor();

        $api->user(42)->items(['A&B', 'C D']);

        $this->assertSame('users/42/items?itemKey=A%26B%2CC%20D', $api->getPath());
    }

    public function testIncludesNativeAndCslData(): void
    {
        $api = (new ReflectionClass(ZoteroApi::class))->newInstanceWithoutConstructor();

        $api->user(42)->items(['ABC123'])->include(['data', 'csljson']);

        $this->assertSame(
            'users/42/items?itemKey=ABC123&include=data%2Ccsljson',
            $api->getPath(),
        );
    }

    public function testDeletedItemsPath(): void
    {
        $api = (new ReflectionClass(ZoteroApi::class))->newInstanceWithoutConstructor();

        $api->user(42)->deleted()->since(7);

        $this->assertSame('users/42/deleted?since=7', $api->getPath());
    }
}
