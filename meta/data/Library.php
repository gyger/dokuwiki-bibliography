<?php

namespace dokuwiki\plugin\bibliography\meta\data;

use dokuwiki\plugin\bibliography\meta\BibliographyException;

final class Library
{
    private const QUEUE_INSERT_SIZE = 400;

    private const ITEM_COLUMNS = [
        'refKey',
        'datasource_id',
        'datasource_item_id',
        'csl',
        'last_modified',
    ];

    private $sqlite;

    private ?DataLoader $loader = null;
    private static ?self $instance = null;

    public static function getInstance(): self
    {
        if (!self::$instance instanceof \dokuwiki\plugin\bibliography\meta\data\Library) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function __construct()
    {
        $this->sqlite = plugin_load('helper', 'sqlite');
        if (!$this->sqlite) {
            throw new BibliographyException('no sqlite');
        }

        if (!$this->sqlite->init('bibliography', DOKU_PLUGIN . 'bibliography/db/')) {
            throw new BibliographyException('database init');
        }
    }

    /** @return array<string, mixed>|false */
    public function getEntry(string $key, LoadMode $mode = LoadMode::Remote): array|false
    {
        [$source, $refKey] = $this->splitKey($key);
        $where = $source === null ? '' : ' AND datasources.source_name = ?';
        $parameters = $source === null ? [$refKey] : [$refKey, $source];
        $result = $this->sqlite->query(
            'SELECT items.id, items.refKey, items.datasource_id, items.csl FROM items '
            . 'INNER JOIN datasources ON datasources.id = items.datasource_id '
            . 'WHERE items.refKey = ? AND datasources.enabled = 1' . $where
            . ' ORDER BY datasources.sort_order, datasources.id, items.id LIMIT 1',
            $parameters,
        );
        $entry = $this->sqlite->res2row($result);
        $this->sqlite->res_close($result);

        if ($entry || $mode === LoadMode::Local) {
            return $entry;
        }

        if (!$this->loader instanceof DataLoader) {
            $helper = plugin_load('helper', 'bibliography_config');
            $this->loader = new DataLoader($helper->getConf('backup-time'));
        }

        return $this->loader->lookupKey($key) ?: false;
    }

    /** @return list<array<string, mixed>> */
    public function sources(SourceScope $scope): array
    {
        $where = $scope === SourceScope::Enabled ? ' WHERE enabled = 1' : '';
        $result = $this->sqlite->query(
            'SELECT id, source_name, dataprovider_type, enabled, access_data, last_modified, last_updated, sort_order '
            . 'FROM datasources' . $where . ' ORDER BY sort_order, id'
        );
        $sources = $this->sqlite->res2arr($result);
        $this->sqlite->res_close($result);

        return $sources;
    }

    /** @return array<string, mixed>|false */
    public function source(int $id): array|false
    {
        $result = $this->sqlite->query(
            'SELECT id, source_name, dataprovider_type, enabled, access_data, last_modified, last_updated, sort_order '
            . 'FROM datasources WHERE id = ?',
            [$id],
        );
        $source = $this->sqlite->res2row($result);
        $this->sqlite->res_close($result);

        return $source;
    }

    /** @param array<string, mixed> $source */
    public function saveSource(?int $id, array $source): void
    {
        $values = [
            $source['source_name'],
            $source['dataprovider_type'],
            $source['access_data'],
            $source['enabled'],
        ];

        if ($id === null) {
            $result = $this->sqlite->query(
                'INSERT INTO datasources (source_name, dataprovider_type, access_data, enabled, sort_order) '
                . 'VALUES (?, ?, ?, ?, (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM datasources))',
                $values,
            );
        } else {
            $values[] = $id;
            $result = $this->sqlite->query(
                'UPDATE datasources SET source_name = ?, dataprovider_type = ?, access_data = ?, enabled = ? '
                . 'WHERE id = ?',
                $values,
            );
        }

        if ($result === false) {
            throw new BibliographyException('source save');
        }

        if ($id !== null) {
            $this->clearSync($id);
        }
    }

    public function moveSource(int $id, SourceMove $move): void
    {
        $sources = $this->sources(SourceScope::All);
        $index = array_search($id, array_map(static fn(array $source): int => (int) $source['id'], $sources), true);
        if ($index === false) {
            return;
        }

        $target = $index + $move->value;
        if (!isset($sources[$target])) {
            return;
        }

        $this->sqlite->query(
            'UPDATE datasources SET sort_order = CASE id WHEN ? THEN ? WHEN ? THEN ? END WHERE id IN (?, ?)',
            [
                $id,
                $sources[$target]['sort_order'],
                $sources[$target]['id'],
                $sources[$index]['sort_order'],
                $id,
                $sources[$target]['id'],
            ],
        );
    }

    public function touchSource(int $id, int $version): void
    {
        $result = $this->sqlite->query(
            'UPDATE datasources SET last_modified = ?, last_updated = ? WHERE id = ?',
            [$version, date(DATE_ATOM), $id],
        );
        if ($result === false) {
            throw new BibliographyException('source save');
        }
    }

    /** @param list<string> $keys */
    public function startSync(int $sourceId, array $keys, int $targetVersion): void
    {
        $keys = array_values(array_unique($keys));
        $this->sqlite->query('DELETE FROM sync_queue WHERE source_id = ?', [$sourceId]);
        $this->sqlite->query('DELETE FROM sync_jobs WHERE source_id = ?', [$sourceId]);

        // Insert bounded chunks to stay below SQLite's parameter limit.
        foreach (array_chunk($keys, self::QUEUE_INSERT_SIZE) as $chunk) {
            $values = [];
            foreach ($chunk as $key) {
                $values[] = $sourceId;
                $values[] = $key;
            }

            $placeholders = implode(',', array_fill(0, count($chunk), '(?, ?)'));
            $result = $this->sqlite->query(
                'INSERT INTO sync_queue (source_id, item_key) VALUES ' . $placeholders,
                $values,
            );
            if ($result === false) {
                throw new BibliographyException('sync plan');
            }
        }

        $result = $this->sqlite->query(
            'INSERT INTO sync_jobs (source_id, target_version, total, processed, started_at) '
            . 'VALUES (?, ?, ?, 0, ?)',
            [$sourceId, $targetVersion, count($keys), date(DATE_ATOM)],
        );
        if ($result === false) {
            throw new BibliographyException('sync plan');
        }
    }

    /** @return array<string, mixed>|false */
    public function syncJob(int $sourceId): array|false
    {
        $result = $this->sqlite->query(
            'SELECT source_id, target_version, total, processed, started_at FROM sync_jobs WHERE source_id = ?',
            [$sourceId],
        );
        $job = $this->sqlite->res2row($result);
        $this->sqlite->res_close($result);

        return $job;
    }

    /** @return list<string> */
    public function syncItems(int $sourceId, int $limit): array
    {
        $result = $this->sqlite->query(
            'SELECT item_key FROM sync_queue WHERE source_id = ? ORDER BY item_key LIMIT ?',
            [$sourceId, $limit],
        );
        $rows = $this->sqlite->res2arr($result);
        $this->sqlite->res_close($result);

        return array_column($rows, 'item_key');
    }

    /** @param list<string> $keys */
    public function finishSyncItems(int $sourceId, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $result = $this->sqlite->query(
            'DELETE FROM sync_queue WHERE source_id = ? AND item_key IN ('
            . $this->sqlite->quote_and_join($keys, ',') . ')',
            [$sourceId],
        );
        if ($result === false) {
            throw new BibliographyException('sync plan');
        }

        $result = $this->sqlite->query(
            'UPDATE sync_jobs SET processed = processed + ? WHERE source_id = ?',
            [count($keys), $sourceId],
        );
        if ($result === false) {
            throw new BibliographyException('sync plan');
        }
    }

    public function clearSync(int $sourceId): void
    {
        $this->sqlite->query('DELETE FROM sync_queue WHERE source_id = ?', [$sourceId]);
        $this->sqlite->query('DELETE FROM sync_jobs WHERE source_id = ?', [$sourceId]);
    }

    public function resetSource(int $sourceId): void
    {
        if ($this->sqlite->query('BEGIN IMMEDIATE TRANSACTION') === false) {
            throw new BibliographyException('source reset');
        }

        try {
            $queries = [
                ['DELETE FROM sync_queue WHERE source_id = ?', [$sourceId]],
                ['DELETE FROM sync_jobs WHERE source_id = ?', [$sourceId]],
                ['DELETE FROM items WHERE datasource_id = ?', [$sourceId]],
                ['UPDATE datasources SET last_modified = 0, last_updated = NULL WHERE id = ?', [$sourceId]],
            ];
            foreach ($queries as [$sql, $parameters]) {
                if ($this->sqlite->query($sql, $parameters) === false) {
                    throw new BibliographyException('source reset');
                }
            }

            if ($this->sqlite->query('COMMIT') === false) {
                throw new BibliographyException('source reset');
            }
        } catch (\Throwable $error) {
            $this->sqlite->query('ROLLBACK');

            throw $error;
        }
    }

    /**
     * @param list<string> $keys
     * @return array<string, int>
     */
    public function itemVersions(int $sourceId, array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $result = $this->sqlite->query(
            'SELECT last_modified, datasource_item_id FROM items '
            . 'WHERE datasource_id = ? AND datasource_item_id IN ('
            . $this->sqlite->quote_and_join($keys, ',') . ')',
            [$sourceId],
        );

        $versions = [];
        while ($row = $this->sqlite->res2row($result)) {
            $versions[$row['datasource_item_id']] = (int) $row['last_modified'];
        }
        $this->sqlite->res_close($result);

        return $versions;
    }

    /** @param list<string> $keys */
    public function deleteItems(int $sourceId, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $this->sqlite->query(
            'DELETE FROM items WHERE datasource_id = ? AND datasource_item_id IN ('
            . $this->sqlite->quote_and_join($keys, ',') . ')',
            [$sourceId],
        );
    }

    /** @param array<string, mixed> $item */
    public function storeItem(array $item): void
    {
        $item += ['refKey' => null, 'csl' => null];
        $item = array_intersect_key($item, array_flip(self::ITEM_COLUMNS));
        $keys = implode(',', array_keys($item));
        $placeholders = implode(',', array_fill(0, count($item), '?'));

        $updates = array_diff(array_keys($item), ['datasource_id', 'datasource_item_id']);
        $assignments = implode(',', array_map(static fn(string $key): string => "$key = excluded.$key", $updates));
        $result = $this->sqlite->query(
            "INSERT INTO items ($keys) VALUES ($placeholders) "
            . "ON CONFLICT(datasource_id, datasource_item_id) DO UPDATE SET $assignments",
            array_values($item),
        );
        if ($result === false) {
            throw new BibliographyException('item save');
        }
    }

    /** @return array{string|null, string} */
    private function splitKey(string $key): array
    {
        $parts = explode('::', $key, 2);
        if (count($parts) === 1) {
            return [null, $key];
        }

        return [$parts[0], $parts[1]];
    }
}
