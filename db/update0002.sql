-- Speed source updates and key lookups.
CREATE INDEX IF NOT EXISTS idx_items_source ON items(datasource_id);
CREATE INDEX IF NOT EXISTS idx_items_source_version ON items(datasource_id, last_modified);
