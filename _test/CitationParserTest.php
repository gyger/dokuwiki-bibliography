<?php

namespace dokuwiki\plugin\bibliography\test;

use dokuwiki\plugin\bibliography\meta\CitationParser;
use DokuWikiTest;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class CitationParserTest extends DokuWikiTest
{
    /** @dataProvider citations */
    public function testParse(string $markup, array $keys, string $note): void
    {
        $citation = (new CitationParser())->parse($markup);

        $this->assertSame($keys, $citation->keys());
        $this->assertSame($note, $citation->note());
    }

    public static function citations(): array
    {
        return [
            'legacy' => ['[(doe2024>>p. 7)]', ['doe2024'], 'p. 7'],
            'latex' => ['\\cite[pp. 7-9]{doe2024}', ['doe2024'], 'pp. 7-9'],
            'multiple' => ['\\cite{doe2024,roe2025}', ['doe2024', 'roe2025'], ''],
            'qualified' => ['\\cite{archive::doe2024}', ['archive::doe2024'], ''],
        ];
    }

    /** @dataProvider invalidCitations */
    public function testReject(string $markup): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CitationParser())->parse($markup);
    }

    public static function invalidCitations(): array
    {
        return [
            'empty key' => ['\\cite{}'],
            'markup injection' => ['\\cite{<script>}'],
            'trailing text' => ['\\cite{doe2024} trailing'],
        ];
    }
}
