<?php

namespace dokuwiki\plugin\bibliography\meta\data\zotero;

use dokuwiki\plugin\bibliography\meta\data\DataProvider;
use dokuwiki\plugin\bibliography\meta\data\Library;
use dokuwiki\plugin\bibliography\meta\data\LoadMode;
use dokuwiki\plugin\bibliography\meta\data\SyncProgress;
use InvalidArgumentException;
use RuntimeException;

final class ZoteroDataProvider extends DataProvider
{
    private const BATCH_SIZE = 50;
    private const HTTP_TIMEOUT = -100;
    private const CITE_KEY = '/^[A-Za-z0-9][A-Za-z0-9_.:-]*$/';
    private const LEGACY_CITE_KEY = '/^Citation Key:\s*([A-Za-z0-9][A-Za-z0-9_.:-]*)\s*$/mi';

    public static $provider_name = 'Zotero';

    private readonly int $sourceId;
    private int $version;

    private readonly ZoteroApi $api;
    private readonly int $libraryId;
    private readonly bool $isGroup;
    private readonly ?string $collectionId;
    private int $remoteVersion = 0;

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'api_key' => '',
            'library_id' => 0,
            'library_is_group' => false,
        ];
    }

    public function __construct(
        int|string $sourceId,
        string $authenticationData,
        int|string|null $lastModified = null,
    ) {
        $authentication = json_decode($authenticationData, true);
        if (!is_array($authentication)) {
            throw new InvalidArgumentException('Zotero source configuration is invalid JSON.');
        }

        $apiKey = trim((string) ($authentication['api_key'] ?? ''));
        $libraryId = filter_var($authentication['library_id'] ?? null, FILTER_VALIDATE_INT);
        if ($apiKey === '' || preg_match('/[\r\n]/', $apiKey) || $libraryId === false || $libraryId <= 0) {
            throw new InvalidArgumentException(
                'Zotero source configuration needs a safe API key and positive library ID.'
            );
        }

        $this->sourceId = (int) $sourceId;
        $this->api = new ZoteroApi($apiKey);
        $this->libraryId = (int) $libraryId;
        $this->isGroup = !empty($authentication['library_is_group']);
        $this->collectionId = isset($authentication['collection_id'])
            ? trim((string) $authentication['collection_id'])
            : null;
        $this->version = (int) ($lastModified ?: 0);
    }

    public function lookupKey(string $refKey): array|false
    {
        $this->updateDatasource();

        return Library::getInstance()->getEntry($refKey, LoadMode::Local);
    }

    public function startSync(): SyncProgress
    {
        $library = Library::getInstance();
        $deleted = $this->deletedItems();
        $library->deleteItems($this->sourceId, $deleted);

        $keys = $this->modifiedItems();
        $targetVersion = max($this->version, $this->remoteVersion);
        $library->startSync($this->sourceId, $keys, $targetVersion);
        if ($keys !== []) {
            return SyncProgress::running(0, count($keys));
        }

        return $this->finishSync(0, 0, $targetVersion);
    }

    public function stepSync(): SyncProgress
    {
        $library = Library::getInstance();
        $job = $library->syncJob($this->sourceId);
        if ($job === false) {
            throw new RuntimeException('The Zotero synchronization has not been started.');
        }

        $processed = (int) $job['processed'];
        $total = (int) $job['total'];
        if ($processed >= $total) {
            return $this->finishSync($processed, $total, (int) $job['target_version']);
        }

        $keys = $library->syncItems($this->sourceId, self::BATCH_SIZE);
        if ($keys === []) {
            throw new RuntimeException('The Zotero synchronization queue is incomplete.');
        }

        $this->updateItems($keys);
        $library->finishSyncItems($this->sourceId, $keys);
        $processed += count($keys);
        if ($processed < $total) {
            return SyncProgress::running($processed, $total);
        }

        return $this->finishSync($processed, $total, (int) $job['target_version']);
    }

    public function updateDatasource(): bool
    {
        $version = $this->version;
        $job = Library::getInstance()->syncJob($this->sourceId);
        $progress = $job === false
            ? $this->startSync()
            : SyncProgress::running((int) $job['processed'], (int) $job['total']);
        while (!$progress->isComplete()) {
            $progress = $this->stepSync();
        }

        return $this->version > $version;
    }

    /** @param list<string> $keys */
    private function updateItems(array $keys): int
    {
        $version = $this->version;
        foreach (array_chunk($keys, self::BATCH_SIZE) as $chunk) {
            $response = $this->libraryCall()
                ->items($chunk)
                ->setFormat('json')
                ->include(['data', 'csljson'])
                ->send();

            if ($response->response === false) {
                $this->apiError('loading Zotero items', $response);
            }

            $items = $response->getBody();
            if (!is_array($items)) {
                throw new RuntimeException('Zotero returned an invalid item response.');
            }

            $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);
            $version = (int) ($headers['last-modified-version'] ?? $version);

            foreach ($items as $item) {
                $this->storeItem($item);
            }
        }

        return $version;
    }

    /** @return list<string> */
    private function modifiedItems(): array
    {
        $call = $this->libraryCall();
        if ($this->collectionId !== null && $this->collectionId !== '') {
            $call->collections($this->collectionId);
        }

        $response = $call->items()->top()->versions()->since($this->version)->send();
        if ($response->response === false) {
            $this->apiError('checking Zotero updates', $response);
        }

        $updated = $response->getBody();
        $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);
        $this->remoteVersion = (int) ($headers['last-modified-version'] ?? $this->version);
        if (!is_array($updated) || $updated === []) {
            return [];
        }

        $versions = Library::getInstance()->itemVersions($this->sourceId, array_keys($updated));
        foreach ($versions as $key => $version) {
            if ((int) $updated[$key] === $version) {
                unset($updated[$key]);
            }
        }

        return array_keys($updated);
    }

    /** @return list<string> */
    private function deletedItems(): array
    {
        $response = $this->libraryCall()->deleted()->since($this->version)->send();
        if ($response->response === false) {
            $this->apiError('checking deleted Zotero items', $response);
        }

        $deleted = $response->getBody();
        if (!is_array($deleted)) {
            throw new RuntimeException('Zotero returned an invalid deletion response.');
        }

        return array_values(array_filter($deleted['items'] ?? [], is_string(...)));
    }

    private function libraryCall(): ZoteroApi
    {
        if ($this->isGroup) {
            return $this->api->group($this->libraryId);
        }

        return $this->api->user($this->libraryId);
    }

    /** @param array<string, mixed> $item */
    private function storeItem(array $item): void
    {
        if (!isset($item['key'], $item['version'])) {
            return;
        }

        $data = [
            'datasource_id' => $this->sourceId,
            'datasource_item_id' => $item['key'],
            'last_modified' => $item['version'],
        ];

        $csl = $item['csljson'] ?? null;
        if (is_string($csl)) {
            $csl = json_decode($csl, true);
        }

        $citationKey = trim((string) ($item['data']['citationKey'] ?? ''));
        if (preg_match(self::CITE_KEY, $citationKey) !== 1) {
            $note = is_array($csl) ? (string) ($csl['note'] ?? '') : '';
            $citationKey = preg_match(self::LEGACY_CITE_KEY, $note, $matches) === 1 ? $matches[1] : '';
        }

        if ($citationKey !== '' && is_array($csl)) {
            $csl['id'] = $citationKey;
            $data['refKey'] = $citationKey;
            $data['csl'] = json_encode($csl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        Library::getInstance()->storeItem($data);
    }

    private function apiError(string $operation, ZoteroApi $response): never
    {
        if ($response->getStatusCode() === self::HTTP_TIMEOUT) {
            throw new RuntimeException(
                sprintf('Zotero timed out while %s. Retry the synchronization.', $operation)
            );
        }

        throw new RuntimeException(
            sprintf(
                'Zotero request failed while %s (HTTP %d: %s).',
                $operation,
                $response->getStatusCode(),
                $response->getReasonPhrase(),
            )
        );
    }

    private function finishSync(int $processed, int $total, int $version): SyncProgress
    {
        $library = Library::getInstance();
        $library->touchSource($this->sourceId, $version);
        $library->clearSync($this->sourceId);

        $this->version = $version;

        return SyncProgress::complete($processed, $total);
    }
}
