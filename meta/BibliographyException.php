<?php

namespace dokuwiki\plugin\bibliography\meta;

use RuntimeException;

final class BibliographyException extends RuntimeException
{
    private const TRANSLATION_PREFIX = 'Exception ';

    public function __construct(string $message, mixed ...$values)
    {
        $plugin = plugin_load('helper', 'bibliography_config');
        $translation = $plugin->getLang(self::TRANSLATION_PREFIX . $message) ?: $message;

        parent::__construct(vsprintf($translation, $values), -1);
    }
}
