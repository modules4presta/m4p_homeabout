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
 * The starting section of a fresh install: a heading, a photo with key numbers and four text
 * blocks about the store. A shop that already has a title keeps everything it has.
 */
class M4pHomeaboutSeed
{
    /** Texts per language: Polish for a Polish language, English for every other one. */
    private const TEXTS = [
        'pl' => [
            'M4P_HA_TITLE' => 'Sklep, który dba o każde zamówienie',
            'M4P_HA_LEAD' => 'Sprzedajemy przez internet firmom i klientom indywidualnym. Zamówienia kompletujemy w dni robocze, a na pytania odpowiada dział obsługi klienta.',
            'M4P_HA_FILM_TITLE' => 'O sklepie',
            'M4P_HA_FILM_HEADING' => 'Każde zamówienie sprawdzamy przed wysyłką',
            'M4P_HA_NUM_1_VALUE' => '24/7',
            'M4P_HA_NUM_1_LABEL' => 'zamówienia przyjmujemy przez całą dobę',
            'M4P_HA_NUM_2_VALUE' => '14 dni',
            'M4P_HA_NUM_2_LABEL' => 'na zwrot zakupów przez internet',
            'M4P_HA_NUM_3_VALUE' => '2 lata',
            'M4P_HA_NUM_3_LABEL' => 'rękojmi na produkty',
            'M4P_HA_PART_1_TITLE' => 'Pakowanie',
            'M4P_HA_PART_1_TEXT' => 'Każdą paczkę zabezpieczamy tak, żeby towar dotarł w całości.',
            'M4P_HA_PART_2_TITLE' => 'Reklamacje',
            'M4P_HA_PART_2_TEXT' => 'Reklamację zgłosisz przez formularz kontaktowy. Podaj numer zamówienia i opisz, co się stało.',
            'M4P_HA_PART_3_TITLE' => 'Płatności online',
            'M4P_HA_PART_3_TEXT' => 'Płatności obsługują zewnętrzni operatorzy, a dane karty nie trafiają do sklepu.',
            'M4P_HA_PART_4_TITLE' => 'Dane osobowe',
            'M4P_HA_PART_4_TEXT' => 'Dane klientów przetwarzamy zgodnie z polityką prywatności, do której link jest w stopce.',
        ],
        'en' => [
            'M4P_HA_TITLE' => 'A store that looks after every order',
            'M4P_HA_LEAD' => 'We sell online to businesses and private customers. Orders are packed on working days, and the customer service desk answers your questions.',
            'M4P_HA_FILM_TITLE' => 'About the store',
            'M4P_HA_FILM_HEADING' => 'Every order is checked before it ships',
            'M4P_HA_NUM_1_VALUE' => '24/7',
            'M4P_HA_NUM_1_LABEL' => 'orders taken around the clock',
            'M4P_HA_NUM_2_VALUE' => '14 days',
            'M4P_HA_NUM_2_LABEL' => 'to return an online purchase',
            'M4P_HA_NUM_3_VALUE' => '2 years',
            'M4P_HA_NUM_3_LABEL' => 'of statutory warranty',
            'M4P_HA_PART_1_TITLE' => 'Packing',
            'M4P_HA_PART_1_TEXT' => 'Every parcel is packed so that the goods arrive intact.',
            'M4P_HA_PART_2_TITLE' => 'Complaints',
            'M4P_HA_PART_2_TEXT' => 'Report a complaint through the contact form with the order number and what happened.',
            'M4P_HA_PART_3_TITLE' => 'Online payments',
            'M4P_HA_PART_3_TEXT' => 'Payments are handled by payment providers; card details never reach the store.',
            'M4P_HA_PART_4_TITLE' => 'Personal data',
            'M4P_HA_PART_4_TEXT' => 'Customer data is processed under the privacy policy linked in the footer.',
        ],
    ];

    /** @return bool false when a setting could not be saved */
    public static function run(string $posterKey): bool
    {
        if (trim((string) Configuration::get('M4P_HA_TITLE', (int) Configuration::get('PS_LANG_DEFAULT'))) !== '') {
            return true;
        }

        $languages = Language::getLanguages(false);
        foreach (array_keys(self::TEXTS['en']) as $key) {
            $values = [];
            foreach ($languages as $language) {
                $values[(int) $language['id_lang']] = self::TEXTS[$language['iso_code'] === 'pl' ? 'pl' : 'en'][$key];
            }
            if (!Configuration::updateValue($key, $values)) {
                return false;
            }
        }

        if (!Configuration::updateValue('M4P_HA_NUMBERS', 3) || !Configuration::updateValue('M4P_HA_PARTS', 4)) {
            return false;
        }

        $poster = M4pHomeaboutMedia::storeImage(__DIR__ . '/../views/img/seed/about.jpg');

        return $poster === '' || Configuration::updateValue($posterKey, $poster);
    }
}
