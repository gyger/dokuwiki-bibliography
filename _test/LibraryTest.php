<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use dokuwiki\plugin\bibliography\meta\data\Library;
use dokuwiki\plugin\bibliography\meta\data\LoadMode;
use dokuwiki\plugin\bibliography\meta\data\SourceScope;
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
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0001.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0003.sql'));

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
}
