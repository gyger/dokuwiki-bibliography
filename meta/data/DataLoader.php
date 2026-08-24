<?php

namespace dokuwiki\plugin\bibliography\meta\data;

use DateInterval;
use DateTimeImmutable;
use dokuwiki\plugin\bibliography\meta\data\zotero\ZoteroDataProvider;
use InvalidArgumentException;

final class DataLoader
{
    public static $provider_types = [
        'zotero' => ZoteroDataProvider::class,
    ];

    /** @var array<string, DataProvider> */
    private array $providers = [];

    public function __construct(string $backoff = '1 second')
    {
        $interval = DateInterval::createFromDateString($backoff);
        if ($interval === false) {
            throw new InvalidArgumentException('Invalid datasource backoff time');
        }

        $now = new DateTimeImmutable();
        foreach (Library::getInstance()->sources(SourceScope::Enabled) as $row) {
            $updated = $this->updatedAt($row['last_updated']);
            if ($updated->add($interval) > $now) {
                continue;
            }

            $class = self::$provider_types[$row['dataprovider_type']] ?? null;
            if ($class === null) {
                continue;
            }

            $this->providers[$row['source_name']] = new $class(
                $row['id'],
                $row['access_data'],
                $row['last_modified'],
            );
        }
    }

    /** @return list<string> */
    public static function providerTypes(): array
    {
        return array_keys(self::$provider_types);
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(string $type): array
    {
        $class = self::$provider_types[$type] ?? null;
        if ($class === null) {
            throw new InvalidArgumentException('Unknown datasource provider.');
        }

        return $class::defaultConfig();
    }

    public static function startSync(int $sourceId): SyncProgress
    {
        return self::provider($sourceId)->startSync();
    }

    public static function stepSync(int $sourceId): SyncProgress
    {
        return self::provider($sourceId)->stepSync();
    }

    public static function resetSync(int $sourceId): SyncProgress
    {
        self::provider($sourceId);
        Library::getInstance()->resetSource($sourceId);

        return self::provider($sourceId)->startSync();
    }

    /** @return list<array<string, mixed>> */
    public static function getDatasources(): array
    {
        return Library::getInstance()->sources(SourceScope::All);
    }

    /** @deprecated Use getDatasources(). */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- backward compatibility
    public static function get_datasources(): array
    {
        return self::getDatasources();
    }

    /** @return array<string, mixed>|null */
    public function lookupKey(string $refKey): ?array
    {
        foreach ($this->providers as $provider) {
            $result = $provider->lookupKey($refKey);
            if ($result) {
                return $result;
            }
        }

        return null;
    }

    private function updatedAt(?string $value): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($value ?: '@0');
        } catch (\Exception) {
            return new DateTimeImmutable('@0');
        }
    }

    private static function provider(int $sourceId): DataProvider
    {
        $source = Library::getInstance()->source($sourceId);
        if ($source === false) {
            throw new InvalidArgumentException('Unknown datasource.');
        }

        $class = self::$provider_types[$source['dataprovider_type']] ?? null;
        if ($class === null) {
            throw new InvalidArgumentException('Unknown datasource provider.');
        }

        return new $class(
            $source['id'],
            $source['access_data'],
            $source['last_modified'],
        );
    }
}
