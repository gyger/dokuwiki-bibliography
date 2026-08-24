<?php

use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\Parsing\Handler;
use dokuwiki\Parsing\ModeRegistry;
use dokuwiki\plugin\bibliography\meta\Bibliography;
use dokuwiki\plugin\bibliography\meta\CitationParser;

class syntax_plugin_bibliography_references extends SyntaxPlugin
{
    private const COMPONENT = 'plugin_bibliography_references';
    private const LATEX_PATTERN = '\\\\cite(?:\[[^\]\r\n]*\])?\{[^}\r\n]+\}';
    private const LEGACY_PATTERN = '\[\([^\]\r\n]+\)\]';
    private const URL_PATTERN = '~(https?://[^\s<>"\']+)~i';

    public function getType()
    {
        return ModeRegistry::CATEGORY_SUBSTITUTION;
    }

    public function getPType()
    {
        return 'normal';
    }

    public function getSort()
    {
        return 50;
    }

    public function connectTo($mode)
    {
        $this->Lexer->addSpecialPattern(self::LEGACY_PATTERN, $mode, self::COMPONENT);
        $this->Lexer->addSpecialPattern(self::LATEX_PATTERN, $mode, self::COMPONENT);
    }

    public function handle($match, $state, $pos, Handler $handler)
    {
        try {
            $citation = (new CitationParser())->parse($match);
            $page = (string) ($GLOBALS['ID'] ?? '');
            $result = Bibliography::getInstance($this->getConf('citation-style'), $page)
                ->cite($citation->keys());
        } catch (Throwable $error) {
            return ['error' => $error->getMessage()];
        }

        if ($result === null) {
            return ['error' => 'Unknown citation key: ' . implode(', ', $citation->keys())];
        }

        return [
            'citation' => $result['citation'],
            'note' => $citation->note(),
            'preview' => $this->preview($result['bibliography']),
        ];
    }

    public function render($mode, Doku_Renderer $renderer, $data)
    {
        if ($mode !== 'xhtml') {
            return false;
        }

        if (isset($data['error'])) {
            $renderer->doc .= '<span class="bibliography-error">' . hsc($data['error']) . '</span>';
            return true;
        }

        $renderer->doc .= '<span class="bibliography-citation">' . $data['citation'];
        if ($data['note'] !== '') {
            $renderer->doc .= '<span class="bibliography-note">, ' . hsc($data['note']) . '</span>';
        }
        $renderer->doc .= '<span class="inlineBibliography">' . $data['preview'] . '</span>';
        $renderer->doc .= '</span>';

        return true;
    }

    private function preview(string $html): string
    {
        // Citeproc emits entities; decode before linkify escapes plain text.
        $text = html_entity_decode(
            strip_tags($html),
            ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE,
            'UTF-8',
        );

        return $this->linkify($text);
    }

    private function linkify(string $text): string
    {
        $parts = preg_split(self::URL_PATTERN, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return hsc($text);
        }

        $html = '';
        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $html .= hsc($part);
                continue;
            }

            $url = hsc($part);
            $html .= '<a href="' . $url . '" rel="noopener noreferrer">' . $url . '</a>';
        }

        return $html;
    }
}
