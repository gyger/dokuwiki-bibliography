<?php

namespace dokuwiki\plugin\bibliography\meta\data;

use dokuwiki\Form\Form;
use InvalidArgumentException;

final class SourceEditor
{
    private const NEW_ID = 'new';

    private Library $library;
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
        $form->addHTML('<table class="inline"><thead><tr>');

        foreach (['source_type', 'source_name', 'source_conf', 'source_enabled'] as $label) {
            $form->addHTML('<th>' . hsc($this->lang->getLang($label)) . '</th>');
        }

        $form->addHTML('</tr></thead><tbody>');
        foreach (DataLoader::getDatasources() as $source) {
            $form->addHTML($this->row((string) $source['id'], $source));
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
    private function row(string $id, array $source): string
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
        $html .= ' name="' . $base . '[access_data]" cols="45" rows="8">';
        $html .= hsc($source['access_data']) . '</textarea></td>';
        $html .= '<td><input type="checkbox" name="' . $base . '[enabled]" value="1"' . $checked . '></td></tr>';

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
}
