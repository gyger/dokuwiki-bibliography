<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use dokuwiki\plugin\bibliography\meta\Bibliography;
use ReflectionClass;
use Seboettg\CiteProc\CiteProc;
use Seboettg\CiteProc\StyleSheet;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class BibliographyTest extends DokuWikiTest
{
    public function testMultipleCitation(): void
    {
        require_once __DIR__ . '/../vendor/autoload.php';

        $entries = [
            'doe2024' => ['id' => 'doe2024', 'type' => 'book', 'title' => 'First', 'author' => [['family' => 'Doe']]],
            'roe2025' => ['id' => 'roe2025', 'type' => 'book', 'title' => 'Second', 'author' => [['family' => 'Roe']]],
            'archive::doe2024' => [
                'id' => 'doe2024',
                'type' => 'book',
                'title' => 'Qualified',
                'author' => [['family' => 'Smith']],
            ],
        ];

        $reflection = new ReflectionClass(Bibliography::class);
        $bibliography = $reflection->newInstanceWithoutConstructor();
        $library = new class ($entries) {
            public function __construct(private array $entries)
            {
            }

            public function getEntry(string $key): array|false
            {
                if (!isset($this->entries[$key])) {
                    return false;
                }

                return ['csl' => json_encode($this->entries[$key])];
            }
        };
        $citeproc = new CiteProc(StyleSheet::loadStyleSheet('apa'), 'en-US');
        $reflection->getProperty('library')->setValue($bibliography, $library);
        $reflection->getProperty('citeproc')->setValue($bibliography, $citeproc);

        $result = $bibliography->cite(['doe2024', 'roe2025']);

        $this->assertNotNull($result);
        $this->assertStringContainsString('Doe', $result['citation']);
        $this->assertStringContainsString('Roe', $result['citation']);

        $qualified = $bibliography->cite(['archive::doe2024']);
        $this->assertNotNull($qualified);
        $this->assertStringContainsString('Smith', $qualified['citation']);
    }
}
