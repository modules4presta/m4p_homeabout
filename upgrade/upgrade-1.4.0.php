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

/**
 * The numbers and the text blocks become lists: the filled items move up to 1..n in their order and the number of
 * items is stored; empty slots are removed. The back office header hook is no longer used.
 */
function upgrade_module_1_4_0(Module $module): bool
{
    $lists = [
        ['count' => 'M4P_HA_NUMBERS', 'prefix' => 'M4P_HA_NUM_', 'fields' => ['VALUE', 'LABEL'], 'main' => 'VALUE', 'slots' => 4],
        ['count' => 'M4P_HA_PARTS', 'prefix' => 'M4P_HA_PART_', 'fields' => ['TITLE', 'TEXT'], 'main' => 'TITLE', 'slots' => 6],
    ];
    $languages = Language::getIDs(false);
    foreach ($lists as $list) {
        if (Configuration::hasKey($list['count'])) {
            continue;
        }
        $items = [];
        for ($slot = 1; $slot <= $list['slots']; ++$slot) {
            $item = [];
            $filled = false;
            foreach ($list['fields'] as $field) {
                foreach ($languages as $idLang) {
                    $value = trim((string) Configuration::get($list['prefix'] . $slot . '_' . $field, (int) $idLang));
                    $item[$field][(int) $idLang] = $value;
                    $filled = $filled || ($field === $list['main'] && $value !== '');
                }
            }
            if ($filled) {
                $items[] = $item;
            }
        }
        for ($position = 1; $position <= $list['slots']; ++$position) {
            foreach ($list['fields'] as $field) {
                $key = $list['prefix'] . $position . '_' . $field;
                if (isset($items[$position - 1])) {
                    Configuration::updateValue($key, $items[$position - 1][$field]);
                } else {
                    Configuration::deleteByName($key);
                }
            }
        }
        Configuration::updateValue($list['count'], count($items));
    }
    $module->unregisterHook('displayBackOfficeHeader');

    return true;
}
