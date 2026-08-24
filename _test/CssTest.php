<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use LesserPHP\Lessc;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class CssTest extends DokuWikiTest
{
    public function testDokuWikiCompilation(): void
    {
        $css = file_get_contents(__DIR__ . '/../style.css');
        $compiled = (new Lessc())->compile($css);

        $this->assertStringContainsString('width:', $compiled);
        $this->assertStringContainsString('display: inline-block;', $compiled);
        $this->assertStringContainsString('top: 100%;', $compiled);
    }
}
