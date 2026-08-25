-- Preserve duplicate citation keys and order their sources.
ALTER TABLE datasources ADD COLUMN sort_order INTEGER;
UPDATE datasources SET sort_order = id;

ALTER TABLE items RENAME TO items_old;

CREATE TABLE items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    refKey TEXT,
    datasource_id TEXT,
    datasource_item_id TEXT,
    csl TEXT,
    last_modified TEXT,
    UNIQUE(datasource_id, datasource_item_id)
);

INSERT INTO items (id, refKey, datasource_id, datasource_item_id, csl, last_modified)
SELECT id, refKey, datasource_id, datasource_item_id, csl, last_modified FROM items_old;

DROP TABLE items_old;

CREATE INDEX idx_items_refkey ON items(refKey);
CREATE INDEX idx_items_source ON items(datasource_id);
CREATE INDEX idx_items_source_version ON items(datasource_id, last_modified);
