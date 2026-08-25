<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use dokuwiki\plugin\bibliography\meta\Bibliography;
use dokuwiki\plugin\bibliography\meta\data\Library;
use PDO;
use PDOStatement;
use ReflectionClass;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class RenderTest extends DokuWikiTest
{
    protected $pluginsEnabled = ['bibliography'];

    public function testPreviewDecodesEntities(): void
    {
        $plugin = new \syntax_plugin_bibliography_references();
        $method = (new ReflectionClass($plugin))->getMethod('preview');

        $this->assertSame('Gyger &amp; Englund', $method->invoke($plugin, 'Gyger &#38; Englund'));
    }

    public function testCitationPage(): void
    {
        require_once __DIR__ . '/../vendor/autoload.php';

        $library = $this->library();
        $library->storeItem($this->item('doe2024', 'First', 'Doe', 'A'));
        $library->storeItem($this->item('roe2025', 'Second', 'Roe', 'B'));

        $libraryInstance = (new ReflectionClass(Library::class))->getProperty('instance');
        $bibliographies = (new ReflectionClass(Bibliography::class))->getProperty('instance');
        $libraryInstance->setValue(null, $library);
        $bibliographies->setValue(null, []);

        global $ID;
        $ID = 'wiki:bibliography-test';
        $markup = '\\cite[pp. 7-9]{doe2024,roe2025} \\bibliography{}';

        try {
            $instructions = p_get_instructions($markup);
            $html = p_render('xhtml', $instructions, $info);
        } finally {
            $libraryInstance->setValue(null, null);
            $bibliographies->setValue(null, []);
        }

        $this->assertStringContainsString('href="#bib-doe2024"', $html);
        $this->assertStringContainsString('pp. 7-9', $html);
        $this->assertStringContainsString('First', $html);
        $this->assertStringContainsString('Second', $html);
    }

    private function library(): Library
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0001.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0004.sql'));
        $pdo->exec(
            "INSERT INTO datasources (source_name, dataprovider_type, enabled, sort_order) "
            . "VALUES ('main', 'zotero', 1, 1)"
        );

        $reflection = new ReflectionClass(Library::class);
        $library = $reflection->newInstanceWithoutConstructor();
        $sqlite = new class ($pdo) {
            public function __construct(private PDO $pdo)
            {
            }

            public function query(string $sql, mixed $parameters = []): PDOStatement|false
            {
                $parameters = is_array($parameters) ? $parameters : [$parameters];
                $statement = $this->pdo->prepare($sql);

                return $statement->execute($parameters) ? $statement : false;
            }

            public function res2row(PDOStatement $statement): array|false
            {
                return $statement->fetch(PDO::FETCH_ASSOC);
            }

            public function res_close(PDOStatement $statement): void
            {
                $statement->closeCursor();
            }
        };
        $reflection->getProperty('sqlite')->setValue($library, $sqlite);

        return $library;
    }

    /** @return array<string, mixed> */
    private function item(string $key, string $title, string $author, string $zoteroKey): array
    {
        return [
            'refKey' => $key,
            'datasource_id' => 1,
            'datasource_item_id' => $zoteroKey,
            'csl' => json_encode([
                'id' => $key,
                'type' => 'book',
                'title' => $title,
                'author' => [['family' => $author]],
            ]),
            'last_modified' => 1,
        ];
    }
}
