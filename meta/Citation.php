<?php

namespace dokuwiki\plugin\bibliography\meta;

final class Citation
{
    /** @param list<string> $keys */
    public function __construct(
        private readonly array $keys,
        private readonly string $note,
    ) {
    }

    /** @return list<string> */
    public function keys(): array
    {
        return $this->keys;
    }

    public function note(): string
    {
        return $this->note;
    }
}
