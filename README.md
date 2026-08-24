# Bibliography for DokuWiki

Render CSL citations and bibliographies from a Zotero library.

## Requirements

- DokuWiki Mort or newer
- PHP 8.2 with `intl`, `json`, `mbstring`, and `SimpleXML`
- DokuWiki [SQLite plugin](https://www.dokuwiki.org/plugin:sqlite)
- Zotero with Better BibTeX when citation keys are used

Install PHP dependencies inside `lib/plugins/bibliography`:

```sh
composer install --no-dev --classmap-authoritative
```

## Configure

Open **Admin → Bibliography**. Add a read-only Zotero API key and library
details:

```json
{
  "api_key": "secret",
  "library_id": 123456,
  "library_is_group": false,
  "collection_id": "OPTIONAL"
}
```

Omit `collection_id` to use the whole library. Pin Better BibTeX citation
keys before citing items. Save the source, open **Synchronization**, then
select **Sync now**. Large imports run in batches and can be resumed after
interruption.

## Use

```text
Evidence supports this. \cite{doe2024}
Several sources agree. \cite[pp. 7-9]{doe2024,roe2025}

\bibliography{}
```

The legacy `[(doe2024>>p. 7)]` syntax remains supported.

## Development

The official DokuWiki workflow checks current stable and development releases.
Tests are in `_test/`.

License: MIT.
