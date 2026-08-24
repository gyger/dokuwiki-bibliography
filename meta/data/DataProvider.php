<?php

namespace dokuwiki\plugin\bibliography\meta\data;

abstract class DataProvider
{
    public static $provider_name;

    /** @return array<string, mixed> */
    abstract public static function defaultConfig(): array;

    abstract public function startSync(): SyncProgress;

    abstract public function stepSync(): SyncProgress;

    /** @return array<string, mixed>|false */
    abstract public function lookupKey(string $refKey): array|false;
}
