# Bibliography for DokuWiki

Render CSL citations and bibliographies from a Zotero library.

> [!IMPORTANT]
> Development after commit
> [`a7b8f25`](https://github.com/gyger/dokuwiki-bibliography/commit/a7b8f25179a4a1cad319cfbfd8e691996788159c)
> was assisted by LLM coding agents. The work also included human guidance
> and contributions, but generated changes may not have received line-by-line
> human validation.

## Requirements

- DokuWiki Mort or newer
- PHP 8.2 with `intl`, `json`, `mbstring`, and `SimpleXML`
- DokuWiki [SQLite plugin](https://www.dokuwiki.org/plugin:sqlite)
- Zotero

Download `bibliography-head.zip` from the rolling HEAD release and extract it
to `lib/plugins/`. The archive includes production dependencies.

For a source checkout, install dependencies inside
`lib/plugins/bibliography`:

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

Omit `collection_id` to use the whole library. Assign each cited item a native
Zotero Citation Key. Save the source, open **Synchronization**, then select
**Sync now**. Large imports run in batches and can be resumed after
interruption.

Use **Full resync** after changing citation-key storage. It deletes that
source's cached items before rebuilding them.

## Use

```text
Evidence supports this. \cite{doe2024}
Several sources agree. \cite[pp. 7-9]{doe2024,roe2025}

\bibliography{}
```

Source order resolves shared keys. Use `source_name::refKey` to select a source:

```text
\cite{archive::doe2024}
```

The legacy `[(doe2024>>p. 7)]` syntax remains supported.

### Imagebox captions

Imagebox does not recognize captions containing the `}` used by `\cite`.
Use the brace-free legacy syntax inside an imagebox:

```text
[{{example.png?360|Caption text. [(doe2024>>Fig. 1)]}}]
```

## Development

The official DokuWiki workflow checks current stable and development releases.
Tests are in `_test/`.

License: MIT.
