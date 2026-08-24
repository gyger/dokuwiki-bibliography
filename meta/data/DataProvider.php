<?php

namespace dokuwiki\plugin\bibliography\meta\data;

abstract class DataProvider
{
    public static $provider_name;

    /** @return array<string, mixed>|false */
    abstract public function lookupKey(string $refKey): array|false;
}
