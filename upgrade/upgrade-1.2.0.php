<?php

/**
 * m4p_homeabout
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Text blocks 5 and 6: empty in every language, so the section looks the same until they are filled in.
 */
function upgrade_module_1_2_0(Module $module): bool
{
    foreach (['M4P_HA_PART_5_TITLE', 'M4P_HA_PART_5_TEXT', 'M4P_HA_PART_6_TITLE', 'M4P_HA_PART_6_TEXT'] as $key) {
        if (!Configuration::hasKey($key)) {
            Configuration::updateValue($key, array_fill_keys(Language::getIDs(false), ''));
        }
    }

    return true;
}
