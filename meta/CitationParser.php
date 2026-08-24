<?php

namespace dokuwiki\plugin\bibliography\meta;

use InvalidArgumentException;

final class CitationParser
{
    private const KEY = '[A-Za-z0-9][A-Za-z0-9_.:-]*';
    private const LATEX = '/^\\\\cite(?:\[([^\]]*)\])?\{(' . self::KEY . '(?:\s*,\s*' . self::KEY . ')*)\}$/';
    private const LEGACY = '/^\[\((' . self::KEY . ')(?:>>([^\]]*))?\)\]$/';

    public function parse(string $markup): Citation
    {
        $parts = [];
        if (preg_match(self::LATEX, $markup, $parts) === 1) {
            return new Citation($this->keys($parts[2]), trim($parts[1] ?? ''));
        }

        if (preg_match(self::LEGACY, $markup, $parts) === 1) {
            return new Citation([$parts[1]], trim($parts[2] ?? ''));
        }

        throw new InvalidArgumentException('Invalid citation syntax');
    }

    /** @return list<string> */
    private function keys(string $value): array
    {
        return array_map(trim(...), explode(',', $value));
    }
}
