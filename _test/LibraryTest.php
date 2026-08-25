<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use dokuwiki\plugin\bibliography\meta\data\Library;
use dokuwiki\plugin\bibliography\meta\data\LoadMode;
use dokuwiki\plugin\bibliography\meta\data\SourceScope;
use dokuwiki\plugin\bibliography\meta\data\SourceMove;
use PDO;
use PDOStatement;
use ReflectionClass;

/**
 * @group plugin_bibliography
 * @group plugins
 */
class LibraryTest extends DokuWikiTest
{
    public function testStorageBoundary(): void
    {
        $library = $this->library();

        $library->saveSource(null, [
            'source_name' => 'main',
            'dataprovider_type' => 'zotero',
            'access_data' => '{}',
            'enabled' => 1,
        ]);
        $library->storeItem([
            'refKey' => 'doe2024',
            'datasource_id' => 1,
            'datasource_item_id' => 'ABC123',
            'csl' => '{}',
            'last_modified' => 2,
        ]);

        $this->assertCount(1, $library->sources(SourceScope::Enabled));
        $this->assertSame('doe2024', $library->getEntry('doe2024', LoadMode::Local)['refKey']);
        $this->assertSame(['ABC123' => 2], $library->itemVersions(1, ['ABC123']));

        $library->startSync(1, ['XYZ789', 'ABC123'], 7);
        $this->assertSame(2, (int) $library->syncJob(1)['total']);
        $this->assertSame(['ABC123'], $library->syncItems(1, 1));
        $library->finishSyncItems(1, ['ABC123']);
        $this->assertSame(1, (int) $library->syncJob(1)['processed']);
        $library->clearSync(1);
        $this->assertFalse($library->syncJob(1));

        $library->deleteItems(1, ['ABC123']);
        $this->assertFalse($library->getEntry('doe2024', LoadMode::Local));

        $library->storeItem([
            'refKey' => 'doe2024',
            'datasource_id' => 1,
            'datasource_item_id' => 'ABC123',
            'csl' => '{}',
            'last_modified' => 2,
        ]);
        $library->startSync(1, ['ABC123'], 7);
        $library->touchSource(1, 7);
        $library->resetSource(1);
        $this->assertFalse($library->getEntry('doe2024', LoadMode::Local));
        $this->assertFalse($library->syncJob(1));
        $this->assertSame(0, (int) $library->source(1)['last_modified']);
    }

    public function testDuplicateResolution(): void
    {
        $library = $this->library();
        $this->source($library, 'first');
        $this->source($library, 'second');

        $this->item($library, 1, 'FIRST', 'shared', 'first');
        $this->item($library, 2, 'SECOND', 'shared', 'second');
        $this->item($library, 1, 'FIRST_AGAIN', 'shared', 'first again');

        $this->assertSame('first', $this->title($library->getEntry('shared', LoadMode::Local)));
        $this->assertSame('second', $this->title($library->getEntry('second::shared', LoadMode::Local)));

        $library->moveSource(2, SourceMove::Up);

        $this->assertSame('second', $this->title($library->getEntry('shared', LoadMode::Local)));
    }

    private function library(): Library
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0001.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0003.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0004.sql'));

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

            public function res2arr(PDOStatement $statement): array
            {
                return $statement->fetchAll(PDO::FETCH_ASSOC);
            }

            public function res_close(PDOStatement $statement): void
            {
                $statement->closeCursor();
            }

            public function quote_and_join(array $values, string $separator): string
            {
                return implode($separator, array_map($this->pdo->quote(...), $values));
            }
        };
        $reflection->getProperty('sqlite')->setValue($library, $sqlite);

        return $library;
    }

    private function source(Library $library, string $name): void
    {
        $library->saveSource(null, [
            'source_name' => $name,
            'dataprovider_type' => 'zotero',
            'access_data' => '{}',
            'enabled' => 1,
        ]);
    }

    private function item(Library $library, int $source, string $item, string $key, string $title): void
    {
        $library->storeItem([
            'refKey' => $key,
            'datasource_id' => $source,
            'datasource_item_id' => $item,
            'csl' => json_encode(['title' => $title]),
            'last_modified' => 1,
        ]);
    }

    /** @param array<string, mixed>|false $entry */
    private function title(array|false $entry): string
    {
        $this->assertIsArray($entry);

        return json_decode($entry['csl'], true)['title'];
    }
}
