<?php

namespace dokuwiki\plugin\bibliography\meta;

use dokuwiki\plugin\bibliography\meta\data\Library;
use RuntimeException;
use Seboettg\CiteProc\CiteProc;
use Seboettg\CiteProc\StyleSheet;

final class Bibliography
{
    private const DEFAULT_PAGE = 'default';
    private const DEFAULT_STYLE = 'apa';
    private const LOCALE = 'en-US';

    private $library;
    private readonly CiteProc $citeproc;
    private readonly string $css;
    private array $citedKeys = [];
    private array $citedCsl = [];

    /** @var array<string, self> */
    private static array $instance = [];

    public static function getInstance(
        string $stylesheet = self::DEFAULT_STYLE,
        string $page = self::DEFAULT_PAGE,
    ): self {
        if (!isset(self::$instance[$page])) {
            self::$instance[$page] = new self($stylesheet);
        }

        return self::$instance[$page];
    }

    public function __construct(string $stylesheet = self::DEFAULT_STYLE)
    {
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Run composer install in the bibliography plugin directory.');
        }
        require_once $autoload;

        $this->library = Library::getInstance();
        $style = StyleSheet::loadStyleSheet($stylesheet);
        $this->citeproc = new CiteProc($style, self::LOCALE, $this->markup());
        $this->css = $this->citeproc->renderCssStyles();
    }

    /**
     * @param list<string> $keys
     * @return array{citation: string, bibliography: string}|null
     */
    public function cite(array $keys): ?array
    {
        $items = [];
        foreach ($keys as $key) {
            if ($this->load($key) === null) {
                return null;
            }

            $items[] = ['id' => $key];
        }

        $cluster = json_decode((string) json_encode($items));

        return [
            'citation' => $this->citeproc->render($this->citedCsl, 'citation', $cluster),
            'bibliography' => $this->renderEntries($keys),
        ];
    }

    public function getBibliography(): string
    {
        if ($this->citedCsl === []) {
            return '';
        }

        return $this->citeproc->render($this->citedCsl, 'bibliography');
    }

    public function css(): string
    {
        return $this->css;
    }

    private function load(string $key): ?object
    {
        $index = array_search($key, $this->citedKeys, true);
        if ($index !== false) {
            return $this->citedCsl[$index];
        }

        $entry = $this->library->getEntry($key);
        if (!$entry) {
            return null;
        }

        $item = json_decode($entry['csl']);
        if (!is_object($item)) {
            return null;
        }

        // Qualified keys must match CiteProc's citation identifier.
        $item->id = $key;

        $this->citedKeys[] = $key;
        $this->citedCsl[] = $item;

        return $item;
    }

    /** @param list<string> $keys */
    private function renderEntries(array $keys): string
    {
        $entries = [];
        foreach ($keys as $key) {
            $index = array_search($key, $this->citedKeys, true);
            if ($index === false) {
                continue;
            }

            $entries[] = $this->citedCsl[$index];
        }

        return $this->citeproc->render($entries, 'bibliography');
    }

    private function markup(): array
    {
        $bibliographyEntry = static fn($item, $text): string => sprintf(
            '<span id="bib-%s">%s</span>',
            self::escape((string) $item->id),
            $text,
        );
        $citationEntry = static fn($item, $text): string => sprintf(
            '<a href="#bib-%s" class="reference">%s</a>',
            self::escape((string) $item->id),
            $text,
        );

        return [
            'bibliography' => [
                'author' => static fn($item, $text): string => '<span class="bibliography-author">' . $text . '</span>',
                'title' => static fn($item, $text): string => '<cite class="bibliography-title">' . $text . '</cite>',
                'csl-entry' => $bibliographyEntry,
            ],
            'citation' => [
                'csl-entry' => $citationEntry,
            ],
        ];
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
