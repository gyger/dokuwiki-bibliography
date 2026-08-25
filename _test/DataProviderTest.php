<?php

namespace dokuwiki\plugin\bibliography\test;

use DokuWikiTest;
use dokuwiki\plugin\bibliography\meta\data\DataLoader;
use dokuwiki\plugin\bibliography\meta\data\DataProvider;
use dokuwiki\plugin\bibliography\meta\data\Library;
use dokuwiki\plugin\bibliography\meta\data\LoadMode;
use dokuwiki\plugin\bibliography\meta\data\SourceEditor;
use dokuwiki\plugin\bibliography\meta\data\SyncProgress;
use dokuwiki\plugin\bibliography\meta\data\zotero\ZoteroApi;
use dokuwiki\plugin\bibliography\meta\data\zotero\ZoteroDataProvider;
use PDO;
use PDOStatement;
use ReflectionClass;

final class SyncProvider extends DataProvider
{
    private static bool $synced = false;
    private static bool $stepped = false;

    public function __construct(int|string $sourceId, string $config, int|string|null $version)
    {
    }

    public static function defaultConfig(): array
    {
        return [];
    }

    public static function reset(): void
    {
        self::$synced = false;
        self::$stepped = false;
    }

    public static function wasSynced(): bool
    {
        return self::$synced;
    }

    public static function wasStepped(): bool
    {
        return self::$stepped;
    }

    public function lookupKey(string $refKey): array|false
    {
        return false;
    }

    public function startSync(): SyncProgress
    {
        self::$synced = true;

        return SyncProgress::complete(0, 0);
    }

    public function stepSync(): SyncProgress
    {
        self::$stepped = true;

        return SyncProgress::complete(0, 0);
    }
}

/**
 * @group plugin_bibliography
 * @group plugins
 */
class DataProviderTest extends DokuWikiTest
{
    protected $pluginsEnabled = ['bibliography'];

    public function testZoteroDefaultConfig(): void
    {
        $this->assertSame([
            'api_key' => '',
            'library_id' => 0,
            'library_is_group' => false,
        ], DataLoader::defaultConfig('zotero'));
    }

    public function testStartSourceSync(): void
    {
        $library = $this->library();
        $library->saveSource(null, [
            'source_name' => 'test',
            'dataprovider_type' => 'test',
            'access_data' => '{}',
            'enabled' => 1,
        ]);

        $instance = (new ReflectionClass(Library::class))->getProperty('instance');
        $previousInstance = $instance->getValue();
        $previousTypes = DataLoader::$provider_types;
        $instance->setValue(null, $library);
        DataLoader::$provider_types = ['test' => SyncProvider::class];
        SyncProvider::reset();

        try {
            $progress = DataLoader::startSync(1);
            $this->assertTrue($progress->isComplete());
            $this->assertTrue(SyncProvider::wasSynced());

            $this->assertTrue(DataLoader::stepSync(1)->isComplete());
            $this->assertTrue(SyncProvider::wasStepped());

            $library->startSync(1, ['ABC123'], 2);
            $html = (new SourceEditor())->getEditor();
            $this->assertStringNotContainsString('bibliography-sync', $html);

            $sync = (new SourceEditor())->getSyncEditor();
            $this->assertStringContainsString('data-mode="step"', $sync);
            $this->assertStringContainsString('Resume sync', $sync);
            $this->assertStringContainsString('bibliography-sync-error-row', $sync);
            $this->assertStringContainsString('data-mode="reset"', $sync);

            SyncProvider::reset();
            DataLoader::resetSync(1);
            $this->assertTrue(SyncProvider::wasSynced());
        } finally {
            DataLoader::$provider_types = $previousTypes;
            $instance->setValue(null, $previousInstance);
        }
    }

    public function testResumeCompletedBatch(): void
    {
        $library = $this->library();
        $library->startSync(1, ['ABC123'], 7);
        $library->finishSyncItems(1, ['ABC123']);

        $instance = (new ReflectionClass(Library::class))->getProperty('instance');
        $previousInstance = $instance->getValue();
        $instance->setValue(null, $library);

        try {
            $reflection = new ReflectionClass(ZoteroDataProvider::class);
            $provider = $reflection->newInstanceWithoutConstructor();
            $reflection->getProperty('sourceId')->setValue($provider, 1);
            $reflection->getProperty('version')->setValue($provider, 0);

            $this->assertTrue($provider->stepSync()->isComplete());
            $this->assertFalse($library->syncJob(1));
        } finally {
            $instance->setValue(null, $previousInstance);
        }
    }

    public function testFormatsZoteroTimeout(): void
    {
        $api = new ZoteroApi('secret');
        $reflection = new ReflectionClass(ZoteroApi::class);
        $client = $reflection->getProperty('client')->getValue($api);
        $client->status = -100;
        $client->error = 'Timeout while reading headers (5.366s)';

        $provider = (new ReflectionClass(ZoteroDataProvider::class))->newInstanceWithoutConstructor();
        $method = (new ReflectionClass(ZoteroDataProvider::class))->getMethod('apiError');

        $this->expectExceptionMessage(
            'Zotero timed out while loading Zotero items. Retry the synchronization.'
        );
        $method->invoke($provider, 'loading Zotero items', $api);
    }

    public function testStoresNativeCitationKey(): void
    {
        $library = $this->library();
        $library->saveSource(null, [
            'source_name' => 'test',
            'dataprovider_type' => 'zotero',
            'access_data' => '{}',
            'enabled' => 1,
        ]);
        $instance = (new ReflectionClass(Library::class))->getProperty('instance');
        $previousInstance = $instance->getValue();
        $instance->setValue(null, $library);

        try {
            $reflection = new ReflectionClass(ZoteroDataProvider::class);
            $provider = $reflection->newInstanceWithoutConstructor();
            $reflection->getProperty('sourceId')->setValue($provider, 1);
            $reflection->getMethod('storeItem')->invoke($provider, [
                'key' => 'ABC123',
                'version' => 2,
                'data' => ['citationKey' => 'native2026'],
                'csljson' => [
                    'note' => 'Citation Key: legacy2025',
                    'title' => 'Native citation keys',
                ],
            ]);

            $this->assertSame('native2026', $library->getEntry('native2026', LoadMode::Local)['refKey']);
            $this->assertFalse($library->getEntry('legacy2025', LoadMode::Local));
        } finally {
            $instance->setValue(null, $previousInstance);
        }
    }

    private function library(): Library
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0001.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/../db/update0004.sql'));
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

        return $library;
    }
}
