<?php

namespace dokuwiki\plugin\bibliography\meta\data;

final readonly class SyncProgress
{
    private function __construct(
        private int $processed,
        private int $total,
        private SyncState $state,
    ) {
    }

    public static function running(int $processed, int $total): self
    {
        return new self($processed, $total, SyncState::Running);
    }

    public static function complete(int $processed, int $total): self
    {
        return new self($processed, $total, SyncState::Complete);
    }

    /** @return array{complete: bool, processed: int, total: int, progress: int} */
    public function data(): array
    {
        return [
            'complete' => $this->state === SyncState::Complete,
            'processed' => $this->processed,
            'total' => $this->total,
            'progress' => $this->percent(),
        ];
    }

    public function isComplete(): bool
    {
        return $this->state === SyncState::Complete;
    }

    private function percent(): int
    {
        if ($this->total === 0) {
            return $this->isComplete() ? 100 : 0;
        }

        return min(100, (int) floor(($this->processed * 100) / $this->total));
    }
}
