-- Persist resumable source synchronization jobs.
CREATE TABLE sync_jobs (
    source_id INTEGER PRIMARY KEY,
    target_version INTEGER NOT NULL,
    total INTEGER NOT NULL,
    processed INTEGER NOT NULL DEFAULT 0,
    started_at TEXT NOT NULL
);

CREATE TABLE sync_queue (
    source_id INTEGER NOT NULL,
    item_key TEXT NOT NULL,
    PRIMARY KEY (source_id, item_key)
);

CREATE INDEX idx_sync_queue_source ON sync_queue(source_id);
