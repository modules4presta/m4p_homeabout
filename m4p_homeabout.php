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
    private const NUMBERS = 4;
    private const PARTS = 6;
    private const CONFIG_VIDEO = 'M4P_HA_VIDEO';
    private const CONFIG_VIDEO_MOBILE = 'M4P_HA_VIDEO_MOBILE';
    private const CONFIG_POSTER = 'M4P_HA_POSTER';

    public function __construct()
    {
        $this->name = 'm4p_homeabout';
        $this->tab = 'front_office_features';
        $this->version = '1.3.0';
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
            && $this->registerHook(['displayHome', 'actionFrontControllerSetMedia', 'displayBackOfficeHeader'])
            && M4pHomeaboutSeed::run(self::CONFIG_POSTER);
    }

    public function uninstall(): bool
    {
        M4pHomeaboutMedia::deleteAll();
        foreach (array_merge($this->textKeys(), [self::CONFIG_VIDEO, self::CONFIG_VIDEO_MOBILE, self::CONFIG_POSTER]) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /** @return string[] keys of the texts, one value per language */
    private function textKeys(): array
    {
        $keys = ['M4P_HA_TITLE', 'M4P_HA_LEAD', 'M4P_HA_FILM_TITLE', 'M4P_HA_FILM_HEADING'];
        foreach (range(1, self::NUMBERS) as $i) {
            $keys[] = "M4P_HA_NUM_{$i}_VALUE";
            $keys[] = "M4P_HA_NUM_{$i}_LABEL";
        }
        foreach (range(1, self::PARTS) as $i) {
            $keys[] = "M4P_HA_PART_{$i}_TITLE";
            $keys[] = "M4P_HA_PART_{$i}_TEXT";
        }

        return $keys;
    }

    // ---- Back office -------------------------------------------------------------------------

    public function getContent(): string
    {
        $output = Tools::isSubmit('submitM4pHomeabout') ? $this->save() : '';

        return $output . $this->renderForm();
    }

    private function save(): string
    {
        foreach ($this->textKeys() as $key) {
            $values = [];
            foreach (Language::getIDs(false) as $idLang) {
                $values[$idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
            }
            Configuration::updateValue($key, $values);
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

        return $errors !== []
            ? $this->displayError(implode('<br>', $errors))
            : $this->displayConfirmation($this->trans('Settings saved.', [], 'Modules.M4phomeabout.Admin'));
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

    private function renderForm(): string
    {
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitM4pHomeabout';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->fields_value = ['remove_video' => 0, 'remove_video_mobile' => 0];
        foreach ($this->textKeys() as $key) {
            foreach (Language::getIDs(false) as $idLang) {
                $helper->fields_value[$key][$idLang] = Tools::getValue($key . '_' . $idLang, (string) Configuration::get($key, $idLang));
            }
        }

        $text = static function (string $name, string $label, string $desc = ''): array {
            return ['type' => 'text', 'name' => $name, 'label' => $label, 'lang' => true, 'desc' => $desc];
        };
        $area = static function (string $name, string $label, string $desc = ''): array {
            return ['type' => 'textarea', 'name' => $name, 'label' => $label, 'lang' => true, 'rows' => 3, 'desc' => $desc];
        };
        $save = ['title' => $this->trans('Save', [], 'Modules.M4phomeabout.Admin')];

        $video = (string) Configuration::get(self::CONFIG_VIDEO);
        $videoMobile = (string) Configuration::get(self::CONFIG_VIDEO_MOBILE);
        $poster = M4pHomeaboutMedia::imageSources((string) Configuration::get(self::CONFIG_POSTER));
        $filmInputs = [
            $text('M4P_HA_FILM_TITLE', $this->trans('Film name', [], 'Modules.M4phomeabout.Admin'), $this->trans('Read out by screen readers on the play button, e.g. "A day in the warehouse".', [], 'Modules.M4phomeabout.Admin')),
            $text('M4P_HA_FILM_HEADING', $this->trans('Heading on the film', [], 'Modules.M4phomeabout.Admin')),
            [
                'type' => 'file', 'name' => 'video', 'label' => $this->trans('Film', [], 'Modules.M4phomeabout.Admin'),
                'desc' => $this->trans('MP4 or WebM up to %size% MB, landscape 16:9, without sound. It plays in a loop while the section is in view. The first frame becomes the photo shown until the film loads.', ['%size%' => (int) ($this->uploadLimit() / 1048576)], 'Modules.M4phomeabout.Admin')
                    . ($video !== '' ? ' ' . $this->trans('Current film: %file%.', ['%file%' => $video], 'Modules.M4phomeabout.Admin') : ''),
            ],
        ];
        if ($video !== '') {
            $filmInputs[] = [
                'type' => 'switch', 'name' => 'remove_video', 'label' => $this->trans('Remove the film', [], 'Modules.M4phomeabout.Admin'),
                'desc' => $this->trans('The section keeps the photo.', [], 'Modules.M4phomeabout.Admin'), 'is_bool' => true,
                'values' => [
                    ['id' => 'remove_video_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
                    ['id' => 'remove_video_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
                ],
            ];
        }
        $filmInputs[] = [
            'type' => 'file', 'name' => 'video_mobile', 'label' => $this->trans('Film on phones', [], 'Modules.M4phomeabout.Admin'),
            'desc' => $this->trans('Optional. MP4 or WebM up to %size% MB, a lighter version of the film above, e.g. 1280×720. Phones play it instead of the film above; without it they play the film above. Without the film above, computers show the photo.', ['%size%' => (int) ($this->uploadLimit() / 1048576)], 'Modules.M4phomeabout.Admin')
                . ($videoMobile !== '' ? ' ' . $this->trans('Current film: %file%.', ['%file%' => $videoMobile], 'Modules.M4phomeabout.Admin') : ''),
        ];
        if ($videoMobile !== '') {
            $filmInputs[] = [
                'type' => 'switch', 'name' => 'remove_video_mobile', 'label' => $this->trans('Remove the phone film', [], 'Modules.M4phomeabout.Admin'),
                'desc' => $this->trans('Phones play the film above.', [], 'Modules.M4phomeabout.Admin'), 'is_bool' => true,
                'values' => [
                    ['id' => 'remove_video_mobile_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
                    ['id' => 'remove_video_mobile_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
                ],
            ];
        }
        $filmInputs[] = [
            'type' => 'file', 'name' => 'image', 'label' => $this->trans('Photo', [], 'Modules.M4phomeabout.Admin'),
            'desc' => $this->trans('JPG, PNG or WEBP up to 8 MB, landscape 16:9 or wider; without a film it takes the film\'s place. With a film, a photo chosen here replaces the first frame.', [], 'Modules.M4phomeabout.Admin'),
            'image' => $poster ? '<img src="' . htmlspecialchars($poster['src_m'], ENT_QUOTES) . '" alt="" class="m4p-homeabout-admin__preview">' : false,
        ];

        $numberInputs = [];
        foreach (range(1, self::NUMBERS) as $i) {
            $numberInputs[] = $text("M4P_HA_NUM_{$i}_VALUE", $this->trans('Number %number%', ['%number%' => $i], 'Modules.M4phomeabout.Admin'), $i === 1 ? $this->trans('Short, e.g. "2 400" or "14:00". Empty: the number is left out.', [], 'Modules.M4phomeabout.Admin') : '');
            $numberInputs[] = $text("M4P_HA_NUM_{$i}_LABEL", $this->trans('Label of number %number%', ['%number%' => $i], 'Modules.M4phomeabout.Admin'), $i === 1 ? $this->trans('e.g. "products in the regular range".', [], 'Modules.M4phomeabout.Admin') : '');
        }
        $partInputs = [];
        foreach (range(1, self::PARTS) as $i) {
            $partInputs[] = $text("M4P_HA_PART_{$i}_TITLE", $this->trans('Block %number% title', ['%number%' => $i], 'Modules.M4phomeabout.Admin'), $i === 1 ? $this->trans('Empty: the block is left out.', [], 'Modules.M4phomeabout.Admin') : '');
            $partInputs[] = $area("M4P_HA_PART_{$i}_TEXT", $this->trans('Block %number% text', ['%number%' => $i], 'Modules.M4phomeabout.Admin'));
        }

        return $helper->generateForm([
            ['form' => [
                'legend' => ['title' => $this->trans('Heading', [], 'Modules.M4phomeabout.Admin'), 'icon' => 'icon-align-left'],
                'input' => [
                    $text('M4P_HA_TITLE', $this->trans('Title', [], 'Modules.M4phomeabout.Admin'), $this->trans('Empty: the section is not shown.', [], 'Modules.M4phomeabout.Admin')),
                    $area('M4P_HA_LEAD', $this->trans('Text under the title', [], 'Modules.M4phomeabout.Admin')),
                ],
                'submit' => $save,
            ]],
            ['form' => ['legend' => ['title' => $this->trans('Film', [], 'Modules.M4phomeabout.Admin'), 'icon' => 'icon-film'], 'input' => $filmInputs, 'submit' => $save]],
            ['form' => [
                'legend' => ['title' => $this->trans('Numbers on the film', [], 'Modules.M4phomeabout.Admin'), 'icon' => 'icon-bar-chart'],
                'description' => $this->trans('On phones the numbers show under the film, two per row.', [], 'Modules.M4phomeabout.Admin'),
                'input' => $numberInputs, 'submit' => $save,
            ]],
            ['form' => [
                'legend' => ['title' => $this->trans('Text blocks', [], 'Modules.M4phomeabout.Admin'), 'icon' => 'icon-list'],
                'description' => $this->trans('Blocks in two columns; when they are long, the end hides under "Read more".', [], 'Modules.M4phomeabout.Admin'),
                'input' => $partInputs, 'submit' => $save,
            ]],
        ]);
    }

    public function hookDisplayBackOfficeHeader(): void
    {
        if (Tools::getValue('configure') !== $this->name) {
            return;
        }
        $this->context->controller->addCSS($this->_path . 'views/css/back.css');
        $this->context->controller->addJS($this->_path . 'views/js/back.js');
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
        foreach (range(1, self::NUMBERS) as $i) {
            if ($get("M4P_HA_NUM_{$i}_VALUE") !== '') {
                $numbers[] = ['value' => $get("M4P_HA_NUM_{$i}_VALUE"), 'label' => $get("M4P_HA_NUM_{$i}_LABEL")];
            }
        }
        $parts = [];
        foreach (range(1, self::PARTS) as $i) {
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
