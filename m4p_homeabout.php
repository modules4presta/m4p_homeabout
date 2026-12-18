<?php

/**
 * m4p_homeabout
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/M4pHomeaboutMedia.php';
require_once __DIR__ . '/classes/M4pHomeaboutSeed.php';

class M4p_Homeabout extends Module
{
    /** The lists of items: most items, their count key, order field, item fields and the slots used before 1.4.0. */
    private const LISTS = [
        'numbers' => ['max' => 4, 'count' => 'M4P_HA_NUMBERS', 'order' => 'M4P_HA_NUM_ORDER', 'prefix' => 'M4P_HA_NUM_', 'fields' => ['VALUE', 'LABEL'], 'legacy' => 4],
        'parts' => ['max' => 8, 'count' => 'M4P_HA_PARTS', 'order' => 'M4P_HA_PART_ORDER', 'prefix' => 'M4P_HA_PART_', 'fields' => ['TITLE', 'TEXT'], 'legacy' => 6],
    ];
    private const HEAD_KEYS = ['M4P_HA_TITLE', 'M4P_HA_LEAD', 'M4P_HA_FILM_TITLE', 'M4P_HA_FILM_HEADING'];
    private const PAGE_ID = 'm4p-homeabout';
    private const SUBMIT = 'submitM4pHomeabout';
    private const CORE_MODULE = 'm4p_core';
    private const CONFIG_VIDEO = 'M4P_HA_VIDEO';
    private const CONFIG_VIDEO_MOBILE = 'M4P_HA_VIDEO_MOBILE';
    private const CONFIG_POSTER = 'M4P_HA_POSTER';

    public function __construct()
    {
        $this->name = 'm4p_homeabout';
        $this->tab = 'front_office_features';
        $this->version = '1.4.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('Home company section', [], 'Modules.M4phomeabout.Admin');
        $this->description = $this->trans('A home page section about the company: a heading, a full-width film with key numbers and text blocks that unfold.', [], 'Modules.M4phomeabout.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook(['displayHome', 'actionFrontControllerSetMedia'])
            && M4pHomeaboutSeed::run(self::CONFIG_POSTER);
    }

    public function uninstall(): bool
    {
        M4pHomeaboutMedia::deleteAll();
        $keys = array_merge($this->textKeys(), array_column(self::LISTS, 'count'), [self::CONFIG_VIDEO, self::CONFIG_VIDEO_MOBILE, self::CONFIG_POSTER]);
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /** @return string[] keys of the texts, one value per language */
    private function textKeys(): array
    {
        $keys = self::HEAD_KEYS;
        foreach (self::LISTS as $list) {
            foreach (range(1, $list['max']) as $i) {
                foreach ($list['fields'] as $field) {
                    $keys[] = $list['prefix'] . $i . '_' . $field;
                }
            }
        }

        return $keys;
    }

    /** Items of a list in use; before the 1.4.0 upgrade every former slot counts. */
    private function itemCount(string $list): int
    {
        $config = self::LISTS[$list];
        if (!Configuration::hasKey($config['count'])) {
            return $config['legacy'];
        }

        return max(0, min($config['max'], (int) Configuration::get($config['count'])));
    }

    // ---- Back office -------------------------------------------------------------------------

    public function getContent(): string
    {
        $alerts = [];
        if (Tools::isSubmit(self::SUBMIT)) {
            $errors = $this->save();
            if ($errors === []) {
                Tools::redirectAdmin($this->adminUrl(['saved' => 1]));
            }
            foreach ($errors as $error) {
                $alerts[] = ['type' => 'danger', 'text' => $error];
            }
            $alerts[] = ['type' => 'info', 'text' => $this->trans('The other settings were saved.', [], 'Modules.M4phomeabout.Admin')];
        }
        if (Tools::getValue('saved')) {
            $alerts[] = ['type' => 'success', 'text' => $this->trans('Settings saved.', [], 'Modules.M4phomeabout.Admin')];
        }

        $controller = $this->context->controller;
        foreach (['m4p-admin', 'back'] as $file) {
            $controller->addCSS($this->_path . 'views/css/' . $file . '.css?v=' . filemtime(__DIR__ . '/views/css/' . $file . '.css'), 'all');
            $controller->addJS($this->_path . 'views/js/' . $file . '.js?v=' . filemtime(__DIR__ . '/views/js/' . $file . '.js'));
        }
        $this->context->smarty->assign('m4p_page', $this->adminPage($alerts));

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    private function adminUrl(array $params = []): string
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], array_merge(['configure' => $this->name], $params));
    }

    /** @return string[] errors of the files that were not saved; the texts are saved in any case */
    private function save(): array
    {
        foreach (self::HEAD_KEYS as $key) {
            Configuration::updateValue($key, $this->postedLangValues($key));
        }
        foreach (array_keys(self::LISTS) as $list) {
            $this->saveList($list);
        }

        $errors = [];
        $size = ['%size%' => (int) ($this->uploadLimit() / 1048576)];
        $video = $this->saveVideo('video', self::CONFIG_VIDEO, $this->trans('The film was not saved. Choose an MP4 or WebM file up to %size% MB.', $size, 'Modules.M4phomeabout.Admin'), $errors);
        $this->saveVideo('video_mobile', self::CONFIG_VIDEO_MOBILE, $this->trans('The phone film was not saved. Choose an MP4 or WebM file up to %size% MB.', $size, 'Modules.M4phomeabout.Admin'), $errors);
        $currentVideo = (string) Configuration::get(self::CONFIG_VIDEO);
        // The photo field wins; without it the first film frame captured in the browser becomes the photo.
        $currentPoster = (string) Configuration::get(self::CONFIG_POSTER);
        $image = $this->uploadedFile('image')
            ?? ($video !== null || ($currentVideo !== '' && $currentPoster === '') ? $this->uploadedFile('poster') : null);
        if ($image !== null) {
            $name = M4pHomeaboutMedia::storeImage($image);
            if ($name === '') {
                $errors[] = $this->trans('The photo was not saved. Choose a JPG, PNG or WEBP file up to 8 MB.', [], 'Modules.M4phomeabout.Admin');
            } else {
                M4pHomeaboutMedia::delete($currentPoster);
                Configuration::updateValue(self::CONFIG_POSTER, $name);
            }
        }

        return $errors;
    }

    /** Saves the posted items in the order of the order field as items 1..n and removes the ones after them. */
    private function saveList(string $list): void
    {
        $config = self::LISTS[$list];
        if (!Tools::getIsset($config['order'])) {
            return;
        }
        $slots = array_slice(array_values(array_unique(array_filter(
            array_map('intval', explode(',', (string) Tools::getValue($config['order']))),
            static function (int $slot) use ($config): bool {
                return $slot >= 1 && $slot <= $config['max'];
            },
        ))), 0, $config['max']);

        $items = [];
        foreach ($slots as $slot) {
            $item = [];
            foreach ($config['fields'] as $field) {
                $item[$field] = $this->postedLangValues($config['prefix'] . $slot . '_' . $field);
            }
            $items[] = $item;
        }
        foreach (range(1, $config['max']) as $position) {
            foreach ($config['fields'] as $field) {
                $key = $config['prefix'] . $position . '_' . $field;
                if (isset($items[$position - 1])) {
                    Configuration::updateValue($key, $items[$position - 1][$field]);
                } else {
                    Configuration::deleteByName($key);
                }
            }
        }
        Configuration::updateValue($config['count'], count($items));
    }

    /** @return array<int, string> */
    private function postedLangValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
        }

        return $values;
    }

    /** @return array<int, string> */
    private function langValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = (string) Configuration::get($key, (int) $idLang);
        }

        return $values;
    }

    /**
     * Removes, stores or replaces the film of one file field.
     *
     * @param string[] $errors
     *
     * @return string|null the uploaded file, null when none was sent
     */
    private function saveVideo(string $field, string $key, string $error, array &$errors): ?string
    {
        $current = (string) Configuration::get($key);
        if (Tools::getValue('remove_' . $field)) {
            M4pHomeaboutMedia::delete($current);
            Configuration::updateValue($key, '');
            $current = '';
        }
        $upload = $this->uploadedFile($field);
        if ($upload === null) {
            return null;
        }
        $name = M4pHomeaboutMedia::storeVideo($upload, $this->uploadLimit());
        if ($name === '') {
            $errors[] = $error;

            return $upload;
        }
        M4pHomeaboutMedia::delete($current);
        Configuration::updateValue($key, $name);

        return $upload;
    }

    private function uploadedFile(string $field): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!$file || (int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return null;
        }

        return (string) $file['tmp_name'];
    }

    /** The largest upload PHP accepts, in bytes. */
    private function uploadLimit(): int
    {
        $limits = array_map(static function (string $key): int {
            $value = trim((string) ini_get($key));
            $number = (int) $value;
            $unit = strtolower(substr($value, -1));

            return $number * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][$unit] ?? 1);
        }, ['upload_max_filesize', 'post_max_size']);

        return max(1, min(array_filter($limits) ?: [8388608]));
    }

    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;
        $page = [
            'id' => self::PAGE_ID,
            'action' => $this->adminUrl(),
            'submit_name' => self::SUBMIT,
            'multipart' => true,
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'HA',
                'name' => $this->displayName,
                'purpose' => $this->trans('A heading, a film with key numbers and text blocks about the company.', [], 'Modules.M4phomeabout.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4phomeabout.Admin') : $this->trans('Disabled', [], 'Modules.M4phomeabout.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4phomeabout.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4phomeabout.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4phomeabout.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4phomeabout.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4phomeabout.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4phomeabout.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4phomeabout.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4phomeabout.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4phomeabout.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4phomeabout.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4phomeabout.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4phomeabout.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4phomeabout.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4phomeabout.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4phomeabout.Admin'),
                'on' => $this->trans('Yes', [], 'Modules.M4phomeabout.Admin'),
                'off' => $this->trans('No', [], 'Modules.M4phomeabout.Admin'),
                'file_pending' => $this->trans('saved with the settings', [], 'Modules.M4phomeabout.Admin'),
            ],
        ];
        $page['tabs'] = [
            ['id' => 'content', 'label' => $this->trans('Heading and texts', [], 'Modules.M4phomeabout.Admin'), 'cards' => [
                [
                    'title' => $this->trans('Heading', [], 'Modules.M4phomeabout.Admin'),
                    'fields' => [
                        [
                            'type' => 'ml_text', 'name' => 'M4P_HA_TITLE', 'value' => $this->langValues('M4P_HA_TITLE'),
                            'label' => $this->trans('Title', [], 'Modules.M4phomeabout.Admin'),
                            'help' => $this->trans('Empty: the section is not shown.', [], 'Modules.M4phomeabout.Admin'),
                        ],
                        ['type' => 'ml_textarea', 'name' => 'M4P_HA_LEAD', 'value' => $this->langValues('M4P_HA_LEAD'), 'rows' => 3, 'label' => $this->trans('Text under the title', [], 'Modules.M4phomeabout.Admin')],
                    ],
                ],
                [
                    'title' => $this->trans('Text blocks', [], 'Modules.M4phomeabout.Admin'),
                    'desc' => $this->trans('Blocks in two columns; when they are long, the end hides under "Read more".', [], 'Modules.M4phomeabout.Admin'),
                    'fields' => [$this->listField('parts', $page)],
                ],
            ]],
            ['id' => 'film', 'label' => $this->trans('Film and numbers', [], 'Modules.M4phomeabout.Admin'), 'cards' => [
                [
                    'title' => $this->trans('Film', [], 'Modules.M4phomeabout.Admin'),
                    'fields' => [
                        [
                            'type' => 'ml_text', 'name' => 'M4P_HA_FILM_HEADING', 'value' => $this->langValues('M4P_HA_FILM_HEADING'),
                            'label' => $this->trans('Heading on the film', [], 'Modules.M4phomeabout.Admin'),
                            'help' => $this->trans('Empty: no heading on the film.', [], 'Modules.M4phomeabout.Admin'),
                        ],
                        [
                            'type' => 'ml_text', 'name' => 'M4P_HA_FILM_TITLE', 'value' => $this->langValues('M4P_HA_FILM_TITLE'),
                            'label' => $this->trans('Film name', [], 'Modules.M4phomeabout.Admin'),
                            'help' => $this->trans('Read out by screen readers on the play button, e.g. "A day in the warehouse".', [], 'Modules.M4phomeabout.Admin'),
                        ],
                        ['type' => 'html', 'html' => $this->mediaHtml($page)],
                    ],
                ],
                [
                    'title' => $this->trans('Numbers on the film', [], 'Modules.M4phomeabout.Admin'),
                    'desc' => $this->trans('On phones the numbers show under the film, two per row.', [], 'Modules.M4phomeabout.Admin'),
                    'fields' => [$this->listField('numbers', $page)],
                ],
            ]],
        ];

        return $page;
    }

    /** @return array<string, mixed> the repeat field of a list */
    private function listField(string $list, array $page): array
    {
        $config = self::LISTS[$list];
        $count = $this->itemCount($list);
        $idLang = (int) $page['lang_id'];
        $numbers = $list === 'numbers';
        $items = [];
        foreach (range(1, $config['max']) as $i) {
            $prefix = $config['prefix'] . $i . '_';
            $fields = $numbers
                ? [
                    [
                        'type' => 'ml_text', 'name' => $prefix . 'VALUE', 'value' => $this->langValues($prefix . 'VALUE'),
                        'label' => $this->trans('Number', [], 'Modules.M4phomeabout.Admin'),
                        'help' => $this->trans('Short, e.g. "2 400" or "14:00".', [], 'Modules.M4phomeabout.Admin'),
                    ],
                    [
                        'type' => 'ml_text', 'name' => $prefix . 'LABEL', 'value' => $this->langValues($prefix . 'LABEL'),
                        'label' => $this->trans('Label', [], 'Modules.M4phomeabout.Admin'),
                        'help' => $this->trans('e.g. "products in the regular range".', [], 'Modules.M4phomeabout.Admin'),
                    ],
                ]
                : [
                    ['type' => 'ml_text', 'wide' => true, 'name' => $prefix . 'TITLE', 'value' => $this->langValues($prefix . 'TITLE'), 'label' => $this->trans('Title', [], 'Modules.M4phomeabout.Admin')],
                    ['type' => 'ml_textarea', 'wide' => true, 'name' => $prefix . 'TEXT', 'value' => $this->langValues($prefix . 'TEXT'), 'rows' => 3, 'label' => $this->trans('Text', [], 'Modules.M4phomeabout.Admin')],
                ];
            $summaryKey = $prefix . ($numbers ? 'VALUE' : 'TITLE');
            $items[] = [
                'id' => $i,
                'used' => $i <= $count,
                'label' => $numbers
                    ? $this->trans('Number %number%', ['%number%' => $i], 'Modules.M4phomeabout.Admin')
                    : $this->trans('Block %number%', ['%number%' => $i], 'Modules.M4phomeabout.Admin'),
                'summary' => trim((string) Configuration::get($summaryKey, $idLang)),
                'summary_name' => $summaryKey,
                'fields' => $fields,
            ];
        }

        return [
            'type' => 'repeat', 'name' => $config['order'], 'value' => $count ? implode(',', range(1, $count)) : '',
            'min' => 0, 'max' => $config['max'], 'items' => $items,
            'i18n' => $numbers
                ? [
                    'item' => $this->trans('Number %number%', [], 'Modules.M4phomeabout.Admin'),
                    'count' => $this->trans('Numbers: %count% of %total%', [], 'Modules.M4phomeabout.Admin'),
                    'add' => $this->trans('Add a number', [], 'Modules.M4phomeabout.Admin'),
                    'remove' => $this->trans('Remove the number', [], 'Modules.M4phomeabout.Admin'),
                    'untitled' => $this->trans('No number – it is left out', [], 'Modules.M4phomeabout.Admin'),
                    'empty' => $this->trans('No numbers. The film shows the heading only.', [], 'Modules.M4phomeabout.Admin'),
                    'up' => $this->trans('Move up', [], 'Modules.M4phomeabout.Admin'),
                    'down' => $this->trans('Move down', [], 'Modules.M4phomeabout.Admin'),
                    'changed' => $this->trans('Changed', [], 'Modules.M4phomeabout.Admin'),
                ]
                : [
                    'item' => $this->trans('Block %number%', [], 'Modules.M4phomeabout.Admin'),
                    'count' => $this->trans('Blocks: %count% of %total%', [], 'Modules.M4phomeabout.Admin'),
                    'add' => $this->trans('Add a block', [], 'Modules.M4phomeabout.Admin'),
                    'remove' => $this->trans('Remove the block', [], 'Modules.M4phomeabout.Admin'),
                    'untitled' => $this->trans('No title – the block is left out', [], 'Modules.M4phomeabout.Admin'),
                    'empty' => $this->trans('No text blocks. The section ends with the film.', [], 'Modules.M4phomeabout.Admin'),
                    'up' => $this->trans('Move up', [], 'Modules.M4phomeabout.Admin'),
                    'down' => $this->trans('Move down', [], 'Modules.M4phomeabout.Admin'),
                    'changed' => $this->trans('Changed', [], 'Modules.M4phomeabout.Admin'),
                ],
        ];
    }

    private function mediaHtml(array $page): string
    {
        $size = (int) ($this->uploadLimit() / 1048576);
        $video = (string) Configuration::get(self::CONFIG_VIDEO);
        $videoMobile = (string) Configuration::get(self::CONFIG_VIDEO_MOBILE);
        $poster = M4pHomeaboutMedia::imageSources((string) Configuration::get(self::CONFIG_POSTER));
        $remove = static function (string $name, string $label, string $help): array {
            return ['type' => 'switch', 'name' => $name, 'value' => 0, 'label' => $label, 'help' => $help];
        };
        $this->context->smarty->assign([
            'm4p_page' => $page,
            'm4p_ha_media' => [
                'kit_dir' => __DIR__ . '/views/templates/admin/m4p-admin',
                'uploads' => [
                    [
                        'name' => 'video', 'accept' => 'video/mp4,video/webm', 'icon' => 'video', 'thumb' => $poster['src_m'] ?? '',
                        'label' => $this->trans('Film', [], 'Modules.M4phomeabout.Admin'),
                        'current' => $video,
                        'empty' => $this->trans('No film. The section shows the photo.', [], 'Modules.M4phomeabout.Admin'),
                        'help' => $this->trans('MP4 or WebM up to %size% MB, landscape 16:9, without sound. It plays in a loop while the section is in view. The first frame becomes the photo shown until the film loads.', ['%size%' => $size], 'Modules.M4phomeabout.Admin'),
                        'remove' => $video !== '' ? $remove('remove_video', $this->trans('Remove the film', [], 'Modules.M4phomeabout.Admin'), $this->trans('The section keeps the photo.', [], 'Modules.M4phomeabout.Admin')) : null,
                    ],
                    [
                        'name' => 'video_mobile', 'accept' => 'video/mp4,video/webm', 'icon' => 'video', 'thumb' => '',
                        'label' => $this->trans('Film on phones', [], 'Modules.M4phomeabout.Admin'),
                        'current' => $videoMobile,
                        'empty' => $this->trans('No phone film. Phones play the film above.', [], 'Modules.M4phomeabout.Admin'),
                        'help' => $this->trans('Optional. MP4 or WebM up to %size% MB, a lighter version of the film above, e.g. 1280×720.', ['%size%' => $size], 'Modules.M4phomeabout.Admin'),
                        'remove' => $videoMobile !== '' ? $remove('remove_video_mobile', $this->trans('Remove the phone film', [], 'Modules.M4phomeabout.Admin'), $this->trans('Phones play the film above.', [], 'Modules.M4phomeabout.Admin')) : null,
                    ],
                    [
                        'name' => 'image', 'accept' => 'image/jpeg,image/png,image/webp', 'icon' => 'image', 'thumb' => $poster['src_m'] ?? '',
                        'label' => $this->trans('Photo', [], 'Modules.M4phomeabout.Admin'),
                        'current' => $poster ? $this->trans('Current photo', [], 'Modules.M4phomeabout.Admin') : '',
                        'empty' => $this->trans('No photo.', [], 'Modules.M4phomeabout.Admin'),
                        'help' => $this->trans('JPG, PNG or WEBP up to 8 MB, landscape 16:9 or wider. Without a film it takes the film\'s place; with a film it replaces the first frame.', [], 'Modules.M4phomeabout.Admin'),
                        'remove' => null,
                    ],
                ],
                'i18n' => [
                    'change' => $this->trans('Change', [], 'Modules.M4phomeabout.Admin'),
                    'choose' => $this->trans('Choose a file', [], 'Modules.M4phomeabout.Admin'),
                ],
            ],
        ]);

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/media.tpl');
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled(self::CORE_MODULE)) {
            return null;
        }
        Module::getInstanceByName(self::CORE_MODULE);
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }
        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4phomeabout.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4phomeabout.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4phomeabout.Admin'), 'url' => ''];
    }

    /** @return array<int, array<string, mixed>> */
    private function stateTiles(): array
    {
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $info = $this->trans('Information', [], 'Modules.M4phomeabout.Admin');
        $shown = trim((string) Configuration::get('M4P_HA_TITLE', $idLang)) !== '';
        $video = (string) Configuration::get(self::CONFIG_VIDEO) !== '' || (string) Configuration::get(self::CONFIG_VIDEO_MOBILE) !== '';
        $photo = M4pHomeaboutMedia::imageSources((string) Configuration::get(self::CONFIG_POSTER)) !== [];
        $filled = function (string $list, string $field) use ($idLang): int {
            $config = self::LISTS[$list];
            $count = 0;
            for ($i = 1; $i <= $this->itemCount($list); ++$i) {
                $count += trim((string) Configuration::get($config['prefix'] . $i . '_' . $field, $idLang)) !== '' ? 1 : 0;
            }

            return $count;
        };
        $parts = $filled('parts', 'TITLE');
        $numbers = $filled('numbers', 'VALUE');

        return [
            [
                'label' => $this->trans('Home page', [], 'Modules.M4phomeabout.Admin'),
                'value' => $shown ? $this->trans('Section shown', [], 'Modules.M4phomeabout.Admin') : $this->trans('Section hidden', [], 'Modules.M4phomeabout.Admin'),
                'note' => $shown ? '' : $this->trans('Fill in the title', [], 'Modules.M4phomeabout.Admin'),
                'state' => $shown ? 'ok' : 'warning',
                'state_label' => $shown ? $this->trans('Fine', [], 'Modules.M4phomeabout.Admin') : $this->trans('The section is not shown', [], 'Modules.M4phomeabout.Admin'),
            ],
            [
                'label' => $this->trans('Film', [], 'Modules.M4phomeabout.Admin'),
                'value' => $video ? $this->trans('Uploaded', [], 'Modules.M4phomeabout.Admin') : ($photo ? $this->trans('Photo only', [], 'Modules.M4phomeabout.Admin') : $this->trans('None', [], 'Modules.M4phomeabout.Admin')),
                'note' => $this->trans('Numbers on the film: %amount%', ['%amount%' => $numbers], 'Modules.M4phomeabout.Admin'),
                'state' => $video || $photo ? 'ok' : 'empty',
                'state_label' => $info,
            ],
            [
                'label' => $this->trans('Text blocks', [], 'Modules.M4phomeabout.Admin'), 'value' => $parts,
                'suffix' => $this->trans('of %total%', ['%total%' => self::LISTS['parts']['max']], 'Modules.M4phomeabout.Admin'),
                'state' => $parts ? 'ok' : 'empty', 'state_label' => $info,
            ],
        ];
    }

    // ---- Front office ------------------------------------------------------------------------

    public function hookActionFrontControllerSetMedia(): void
    {
        if (($this->context->controller->php_self ?? '') !== 'index') {
            return;
        }
        $base = 'modules/' . $this->name . '/views/';
        $this->context->controller->registerStylesheet('m4p-homeabout', $base . 'css/front.css', [
            'media' => 'all', 'priority' => 150, 'version' => (string) filemtime(__DIR__ . '/views/css/front.css'),
        ]);
        // In the head with defer: the theme may delay bottom scripts until the first interaction.
        $this->context->controller->registerJavascript('m4p-homeabout', $base . 'js/front.js', [
            'position' => 'head', 'priority' => 150, 'attributes' => 'defer', 'version' => (string) filemtime(__DIR__ . '/views/js/front.js'),
        ]);
    }

    public function hookDisplayHome(): string
    {
        $idLang = (int) $this->context->language->id;
        $get = static function (string $key) use ($idLang): string {
            return trim((string) Configuration::get($key, $idLang));
        };
        $title = $get('M4P_HA_TITLE');
        if ($title === '') {
            return '';
        }

        $numbers = [];
        for ($i = 1; $i <= $this->itemCount('numbers'); ++$i) {
            if ($get("M4P_HA_NUM_{$i}_VALUE") !== '') {
                $numbers[] = ['value' => $get("M4P_HA_NUM_{$i}_VALUE"), 'label' => $get("M4P_HA_NUM_{$i}_LABEL")];
            }
        }
        $parts = [];
        for ($i = 1; $i <= $this->itemCount('parts'); ++$i) {
            if ($get("M4P_HA_PART_{$i}_TITLE") !== '') {
                $parts[] = ['title' => $get("M4P_HA_PART_{$i}_TITLE"), 'text' => $get("M4P_HA_PART_{$i}_TEXT")];
            }
        }
        $video = (string) Configuration::get(self::CONFIG_VIDEO);
        $videoMobile = (string) Configuration::get(self::CONFIG_VIDEO_MOBILE);

        $this->context->smarty->assign('m4pAbout', [
            'title' => $title,
            'lead' => $get('M4P_HA_LEAD'),
            'film_title' => $get('M4P_HA_FILM_TITLE'),
            'heading' => $get('M4P_HA_FILM_HEADING'),
            'video' => $video !== '' ? M4pHomeaboutMedia::url($video) : '',
            'video_mobile' => $videoMobile !== '' && $videoMobile !== $video ? M4pHomeaboutMedia::url($videoMobile) : '',
            'has_video' => $video !== '' || $videoMobile !== '',
            'image' => M4pHomeaboutMedia::imageSources((string) Configuration::get(self::CONFIG_POSTER)),
            'numbers' => $numbers,
            'parts' => $parts,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/about.tpl');
    }
}
