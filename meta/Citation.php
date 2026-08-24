<?php

namespace dokuwiki\plugin\bibliography\meta;

final readonly class Citation
{
    /** @param list<string> $keys */
    public function __construct(
        private array $keys,
        private string $note,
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
