<?php

namespace dokuwiki\plugin\bibliography\meta\data;

use dokuwiki\plugin\bibliography\meta\BibliographyException;

final class Library
{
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
        if (self::$instance === null) {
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
        $result = $this->sqlite->query(
            'SELECT id, refKey, datasource_id, csl FROM items WHERE refKey = ?',
            $key,
        );
        $entry = $this->sqlite->res2row($result);
        $this->sqlite->res_close($result);

        if ($entry || $mode === LoadMode::Local) {
            return $entry;
        }

        if ($this->loader === null) {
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
            'SELECT id, source_name, dataprovider_type, enabled, access_data, last_modified, last_updated '
            . 'FROM datasources' . $where . ' ORDER BY source_name'
        );
        $sources = $this->sqlite->res2arr($result);
        $this->sqlite->res_close($result);

        return $sources;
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
                'INSERT INTO datasources (source_name, dataprovider_type, access_data, enabled) '
                . 'VALUES (?, ?, ?, ?)',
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
    }

    public function touchSource(int $id, int $version): void
    {
        $this->sqlite->query(
            'UPDATE datasources SET last_modified = ?, last_updated = ? WHERE id = ?',
            [$version, date(DATE_ATOM), $id],
        );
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
        $item = array_intersect_key($item, array_flip(self::ITEM_COLUMNS));
        $keys = implode(',', array_keys($item));
        $placeholders = implode(',', array_fill(0, count($item), '?'));

        $this->sqlite->query(
            "INSERT OR REPLACE INTO items ($keys) VALUES ($placeholders)",
            array_values($item),
        );
    }
}
