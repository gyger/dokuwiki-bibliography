<?php

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\plugin\bibliography\meta\data\SourceEditor;
use dokuwiki\plugin\bibliography\meta\data\SourceMove;

class admin_plugin_bibliography_datasource extends AdminPlugin
{
    private const SECTION_SOURCES = 'sources';
    private const SECTION_SYNC = 'sync';

    public function getMenuSort(): int
    {
        return 555;
    }

    public function handle(): void
    {
        global $INPUT;

        $save = $INPUT->post->has('bibliography_save');
        $move = $INPUT->post->str('bibliography_move');
        if (!$save && $move === '') {
            return;
        }

        if (!checkSecurityToken()) {
            msg($this->getLang('invalid_token'), -1);
            return;
        }

        try {
            $editor = new SourceEditor();
            if ($move !== '') {
                $this->move($editor, $move);
                return;
            }

            $editor->save($INPUT->post->arr('source'));
            msg($this->getLang('sources_saved'), 1);
        } catch (Throwable $error) {
            msg(hsc($error->getMessage()), -1);
        }
    }

    private function move(SourceEditor $editor, string $value): void
    {
        [$id, $direction] = array_pad(explode(':', $value, 2), 2, '');
        if (!ctype_digit($id)) {
            throw new InvalidArgumentException($this->getLang('invalid_source'));
        }

        $move = SourceMove::tryFromName($direction);
        if (!$move instanceof SourceMove) {
            throw new InvalidArgumentException($this->getLang('invalid_source_order'));
        }

        $editor->move((int) $id, $move);
    }

    public function html(): void
    {
        global $INPUT;

        $section = $INPUT->str('section') === self::SECTION_SYNC
            ? self::SECTION_SYNC
            : self::SECTION_SOURCES;
        echo '<h1>' . hsc($this->getLang('admin_title')) . '</h1>';
        $this->tabs($section);

        try {
            $editor = new SourceEditor();
            echo $section === self::SECTION_SYNC
                ? $editor->getSyncEditor()
                : $editor->getEditor();
        } catch (Throwable $error) {
            echo '<div class="error">' . hsc($error->getMessage()) . '</div>';
        }
    }

    private function tabs(string $section): void
    {
        global $ID;

        echo '<ul class="tabs">';
        foreach ([self::SECTION_SOURCES => 'source_settings', self::SECTION_SYNC => 'source_manage'] as $id => $label) {
            echo '<li>';
            if ($id === $section) {
                echo '<strong>' . hsc($this->getLang($label)) . '</strong>';
            } else {
                $url = wl($ID, ['do' => 'admin', 'page' => 'bibliography_datasource', 'section' => $id]);
                echo '<a href="' . $url . '">' . hsc($this->getLang($label)) . '</a>';
            }
            echo '</li>';
        }
        echo '</ul>';
    }
}
