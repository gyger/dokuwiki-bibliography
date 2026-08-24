<?php

use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\Parsing\Handler;
use dokuwiki\Parsing\ModeRegistry;
use dokuwiki\plugin\bibliography\meta\Bibliography;

class syntax_plugin_bibliography_bibliography extends SyntaxPlugin
{
    public function getType()
    {
        return ModeRegistry::CATEGORY_SUBSTITUTION;
    }

    public function getPType()
    {
        return 'block';
    }

    public function getSort()
    {
        return 150;
    }

    public function connectTo($mode)
    {
        $this->Lexer->addSpecialPattern('\\\\bibliography\{\}', $mode, 'plugin_bibliography_bibliography');
    }

    public function handle($match, $state, $pos, Handler $handler)
    {
        try {
            $page = (string) ($GLOBALS['ID'] ?? '');
            $bibliography = Bibliography::getInstance($this->getConf('citation-style'), $page);

            return [
                'css' => $bibliography->css(),
                'bibliography' => $bibliography->getBibliography(),
            ];
        } catch (Throwable $error) {
            return ['error' => $error->getMessage()];
        }
    }

    public function render($mode, Doku_Renderer $renderer, $data)
    {
        if ($mode !== 'xhtml') {
            return false;
        }

        if (isset($data['error'])) {
            $renderer->doc .= '<div class="bibliography-error">' . hsc($data['error']) . '</div>';
            return true;
        }

        $renderer->doc .= '<style>' . $data['css'] . '</style>';
        $renderer->doc .= '<div class="bibliography">' . $data['bibliography'] . '</div>';

        return true;
    }
}
