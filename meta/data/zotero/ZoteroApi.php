<?php

namespace dokuwiki\plugin\bibliography\meta\data\zotero;

use BadMethodCallException;
use dokuwiki\HTTP\DokuHTTPClient;

final class ZoteroApi
{
    private const API_BASE_URL = 'https://api.zotero.org/';
    private const API_VERSION = 3;
    private const DEFAULT_FORMAT = 'json';
    private const DEFAULT_TIMEOUT = 15;

    public string|false|null $response = null;

    private readonly DokuHTTPClient $client;
    private ?string $path = null;
    private string $format = self::DEFAULT_FORMAT;
    private int $timeout = self::DEFAULT_TIMEOUT;

    public function __construct(private readonly string $apiKey)
    {
        $this->client = new DokuHTTPClient();
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function setPath(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    public function setFormat(string $format): self
    {
        $this->format = $format;

        return $this;
    }

    public function setTimeout(int $timeout): self
    {
        $this->timeout = $timeout;

        return $this;
    }

    public function raw(string $path): self
    {
        if ($this->path !== null) {
            throw new BadMethodCallException('raw() must be called before another path method');
        }

        return $this->setPath($path);
    }

    public function user(int|string $id): self
    {
        return $this->setPath('users/' . rawurlencode((string) $id));
    }

    public function group(int|string $id): self
    {
        return $this->setPath('groups/' . rawurlencode((string) $id));
    }

    public function deleted(): self
    {
        $this->requireLibrary('deleted()');

        return $this->setPath($this->path . '/deleted');
    }

    /** @param list<string>|string|null $key */
    public function items(array|string|null $key = null): self
    {
        $this->requireLibrary('items()');

        if (is_string($key)) {
            return $this->setPath($this->path . '/items/' . rawurlencode($key));
        }

        $this->setPath($this->path . '/items');
        if (is_array($key)) {
            $this->addQuery(['itemKey' => implode(',', $key)]);
        }

        return $this;
    }

    public function top(): self
    {
        if ($this->path === null || !str_ends_with($this->path, '/items')) {
            throw new BadMethodCallException('top() must be called after items()');
        }

        return $this->setPath($this->path . '/top');
    }

    public function collections(string $key): self
    {
        $this->requireLibrary('collections()');

        return $this->setPath($this->path . '/collections/' . rawurlencode($key));
    }

    public function versions(): self
    {
        if ($this->path === null || !str_contains($this->path, '/items')) {
            throw new BadMethodCallException('versions() must be called after items()');
        }

        $this->addQuery(['format' => 'versions']);

        return $this;
    }

    public function since(int $version): self
    {
        $this->addQuery(['since' => $version]);

        return $this;
    }

    /** @param list<string>|string $formats */
    public function include(array|string $formats): self
    {
        $value = is_array($formats) ? implode(',', $formats) : $formats;
        $this->addQuery(['include' => $value]);

        return $this;
    }

    public function send(): self
    {
        if ($this->path === null) {
            throw new BadMethodCallException('An API path is required');
        }

        if (!$this->hasQuery('format')) {
            $this->addQuery(['format' => $this->format]);
        }

        $this->client->timeout = $this->timeout;
        $this->client->headers['Authorization'] = 'Bearer ' . $this->apiKey;
        $this->client->headers['Zotero-API-Version'] = self::API_VERSION;
        $this->response = $this->client->get(self::API_BASE_URL . $this->path);

        return $this;
    }

    /** @return array<string, string> */
    public function getHeaders(): array
    {
        $this->requireResponse('getHeaders()');

        return $this->client->resp_headers;
    }

    public function getBody(): mixed
    {
        $this->requireResponse('getBody()');

        return json_decode($this->response, true);
    }

    public function getJson(): string
    {
        $this->requireResponse('getJson()');

        return $this->response;
    }

    public function getStatusCode(): int
    {
        return (int) $this->client->status;
    }

    public function getReasonPhrase(): string
    {
        return (string) $this->client->error;
    }

    /** @param array<string, int|string> $parameters */
    private function addQuery(array $parameters): void
    {
        if ($this->path === null) {
            throw new BadMethodCallException('A path is required before query parameters');
        }

        $separator = str_contains($this->path, '?') ? '&' : '?';
        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        $this->path .= $separator . $query;
    }

    private function hasQuery(string $name): bool
    {
        $query = parse_url((string) $this->path, PHP_URL_QUERY);
        if (!is_string($query)) {
            return false;
        }

        parse_str($query, $parameters);

        return array_key_exists($name, $parameters);
    }

    private function requireLibrary(string $method): void
    {
        if ($this->path !== null && preg_match('~^(users|groups)/[^/]+(?:/collections/[^/]+)?$~', $this->path)) {
            return;
        }

        throw new BadMethodCallException($method . ' must follow user(), group(), or collections()');
    }

    private function requireResponse(string $method): void
    {
        if (is_string($this->response)) {
            return;
        }

        throw new BadMethodCallException($method . ' requires a successful response');
    }
}
