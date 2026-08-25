<?php

namespace dokuwiki\plugin\bibliography\meta\data;

use dokuwiki\Form\Form;
use InvalidArgumentException;

final class SourceEditor
{
    private const NEW_ID = 'new';
    private const SYNC_START = 'start';
    private const SYNC_STEP = 'step';
    private const SYNC_RESET = 'reset';

    private readonly Library $library;
    private $lang;

    public function __construct()
    {
        $this->library = Library::getInstance();
        $this->lang = plugin_load('helper', 'bibliography_config');
    }

    public function getEditor(): string
    {
        $form = new Form(['id' => 'plugin__bibliography_source_editor']);
        $form->setHiddenField('do', 'admin');
        $form->setHiddenField('page', 'bibliography_datasource');
        $form->setHiddenField('section', 'sources');
        $form->addHTML('<table class="inline"><thead><tr>');

        foreach (['source_type', 'source_name', 'source_conf', 'source_enabled'] as $label) {
            $form->addHTML('<th>' . hsc($this->lang->getLang($label)) . '</th>');
        }

        $form->addHTML('</tr></thead><tbody>');
        $sources = DataLoader::getDatasources();
        foreach ($sources as $index => $source) {
            $moves = [];
            if ($index > 0) {
                $moves[] = SourceMove::Up;
            }
            if ($index < count($sources) - 1) {
                $moves[] = SourceMove::Down;
            }

            $form->addHTML($this->row((string) $source['id'], $source, $moves));
        }

        $provider = DataLoader::providerTypes()[0];
        $form->addHTML($this->row(self::NEW_ID, [
            'source_name' => '',
            'dataprovider_type' => $provider,
            'access_data' => $this->configJson(DataLoader::defaultConfig($provider)),
            'enabled' => 1,
        ]));
        $form->addHTML('</tbody></table>');
        $form->addButton('bibliography_save', $this->lang->getLang('save_sources'));

        return $form->toHTML();
    }

    public function move(int $id, SourceMove $move): void
    {
        $this->library->moveSource($id, $move);
    }

    public function getSyncEditor(): string
    {
        $form = new Form(['id' => 'plugin__bibliography_sync']);
        $form->addHTML('<table class="inline"><thead><tr>');

        foreach (['source_name', 'source_manage'] as $label) {
            $form->addHTML('<th>' . hsc($this->lang->getLang($label)) . '</th>');
        }

        $form->addHTML('</tr></thead><tbody>');
        foreach (DataLoader::getDatasources() as $source) {
            $form->addHTML('<tr><td>' . hsc($source['source_name']) . '</td><td>');
            $form->addHTML($this->syncControl((string) $source['id']));
            $form->addHTML('</td></tr>');
            $form->addHTML(
                '<tr class="bibliography-sync-error-row" hidden><td colspan="2">'
                . '<div class="error bibliography-sync-error" role="alert"></div></td></tr>'
            );
        }
        $form->addHTML('</tbody></table>');

        return $form->toHTML();
    }

    /** @param array<string, array<string, mixed>> $sources */
    public function save(array $sources): void
    {
        foreach ($sources as $id => $source) {
            $data = $this->validate($source);
            if ($id === self::NEW_ID && $data['source_name'] === '') {
                continue;
            }

            if ($data['source_name'] === '') {
                throw new InvalidArgumentException($this->lang->getLang('source_name_required'));
            }

            if ($id === self::NEW_ID) {
                $this->insert($data);
                continue;
            }

            if (!ctype_digit((string) $id)) {
                throw new InvalidArgumentException($this->lang->getLang('invalid_source'));
            }

            $this->update((int) $id, $data);
        }
    }

    /** @param array<string, mixed> $source */
    private function row(string $id, array $source, array $moves = []): string
    {
        $base = 'source[' . hsc($id) . ']';
        $required = $id === self::NEW_ID ? '' : ' required';
        $html = '<tr><td><select class="bibliography-provider" name="';
        $html .= $base . '[dataprovider_type]">';

        foreach (DataLoader::providerTypes() as $type) {
            $selected = $source['dataprovider_type'] === $type ? ' selected' : '';
            $default = json_encode(DataLoader::defaultConfig($type), JSON_THROW_ON_ERROR);
            $html .= '<option data-bibliography-default="' . hsc($default) . '" value="';
            $html .= hsc($type) . '"' . $selected . '>' . hsc($type) . '</option>';
        }

        $checked = !empty($source['enabled']) ? ' checked' : '';
        $html .= '</select></td>';
        $html .= '<td><input' . $required . ' type="text" name="' . $base . '[source_name]" value="';
        $html .= hsc($source['source_name']) . '"></td>';
        $html .= '<td><textarea class="bibliography-config"' . $required;
        $html .= ' name="' . $base . '[access_data]" cols="45" rows="5">';
        $html .= hsc($source['access_data']) . '</textarea></td>';
        $html .= '<td class="bibliography-source-order">';
        $html .= '<input type="checkbox" name="' . $base . '[enabled]" value="1"' . $checked . '>';
        foreach ($moves as $move) {
            $label = $move === SourceMove::Up ? 'source_up' : 'source_down';
            $html .= '<button type="submit" name="bibliography_move" value="';
            $html .= hsc($id . ':' . $move->name) . '" title="' . hsc($this->lang->getLang($label)) . '">';
            $html .= $move === SourceMove::Up ? '↑' : '↓';
            $html .= '</button>';
        }
        $html .= '</td>';
        $html .= '</tr>';

        return $html;
    }

    /** @param array<string, mixed> $source */
    private function validate(array $source): array
    {
        $type = (string) ($source['dataprovider_type'] ?? '');
        if (!in_array($type, DataLoader::providerTypes(), true)) {
            throw new InvalidArgumentException($this->lang->getLang('invalid_provider'));
        }

        $access = trim((string) ($source['access_data'] ?? ''));
        if (!is_array(json_decode($access, true))) {
            throw new InvalidArgumentException($this->lang->getLang('invalid_json'));
        }

        return [
            'source_name' => trim((string) ($source['source_name'] ?? '')),
            'dataprovider_type' => $type,
            'access_data' => $access,
            'enabled' => isset($source['enabled']) ? 1 : 0,
        ];
    }

    private function insert(array $source): void
    {
        $this->library->saveSource(null, $source);
    }

    private function update(int $id, array $source): void
    {
        $this->library->saveSource($id, $source);
    }

    /** @param array<string, mixed> $config */
    private function configJson(array $config): string
    {
        return json_encode($config, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }

    private function syncControl(string $id): string
    {
        $job = $this->library->syncJob((int) $id);
        $mode = $job === false ? self::SYNC_START : self::SYNC_STEP;
        $label = $job === false ? 'sync_now' : 'sync_resume';
        $progress = 0;
        $status = '';
        if ($job !== false) {
            $data = SyncProgress::running((int) $job['processed'], (int) $job['total'])->data();
            $progress = $data['progress'];
            $status = $job['processed'] . '/' . $job['total'];
        }

        $html = '<div class="bibliography-sync-controls">';
        $html .= '<button type="button" class="bibliography-sync" data-source="' . hsc($id) . '"';
        foreach (
            ['start' => 'sync_now', 'resume' => 'sync_resume', 'syncing' => 'sync_running',
                     'complete' => 'sync_complete', 'failed' => 'sync_failed'] as $attribute => $lang
        ) {
            $html .= ' data-' . $attribute . '="' . hsc($this->lang->getLang($lang)) . '"';
        }
        $html .= ' data-mode="' . $mode . '">' . hsc($this->lang->getLang($label)) . '</button>';
        $html .= '<progress max="100" value="' . $progress . '"' . ($job === false ? ' hidden' : '') . '>';
        $html .= $progress . '%</progress>';
        $html .= '<span class="bibliography-sync-status" aria-live="polite">' . hsc($status) . '</span>';
        $html .= '<button type="button" class="bibliography-full-sync" data-source="' . hsc($id) . '"';
        $html .= ' data-mode="' . self::SYNC_RESET . '" data-confirm="';
        $html .= hsc($this->lang->getLang('sync_reset_confirm')) . '">';
        $html .= hsc($this->lang->getLang('sync_reset')) . '</button>';
        $html .= '</div>';

        return $html;
    }
}
