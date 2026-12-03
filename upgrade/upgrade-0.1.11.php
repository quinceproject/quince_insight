<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 0.1.11: zakladki modulu dostaja nazwy w jezyku panelu.
 *
 * Dotad kazdy jezyk mial nazwe angielska, wiec okruszki nad tytulem ekranu
 * pokazywaly „Setup” zamiast „Konfiguracja”. Tlumaczenie bierzemy z katalogu
 * modulu (`Modules.Quinceinsight.Admin`), tak samo jak przy instalacji.
 */
function upgrade_module_0_1_11($module): bool
{
    $nazwy = [
        'AdminQuinceInsightOverview' => 'Overview',
        'AdminQuinceInsightWizard' => 'Setup',
        'AdminQuinceInsightAnalytics' => 'Analytics',
        'AdminQuinceInsightEvents' => 'Events',
        'AdminQuinceInsightMerchant' => 'Merchant Center',
        'AdminQuinceInsightSearchConsole' => 'Search Console',
        'AdminQuinceInsightPageSpeed' => 'Page speed',
        'AdminQuinceInsightStructuredData' => 'Structured data',
        'AdminQuinceInsightSettings' => 'Settings',
        'AdminQuinceInsightSupport' => 'Support',
    ];
    $tlumacz = Context::getContext()->getTranslator();

    foreach ($nazwy as $klasa => $nazwa) {
        $idTab = (int) Tab::getIdFromClassName($klasa);

        if ($idTab <= 0) {
            continue;
        }

        foreach (Language::getLanguages(false) as $jezyk) {
            Db::getInstance()->update(
                'tab_lang',
                ['name' => pSQL($tlumacz->trans($nazwa, [], 'Modules.Quinceinsight.Admin', (string) $jezyk['locale']))],
                '`id_tab` = ' . $idTab . ' AND `id_lang` = ' . (int) $jezyk['id_lang']
            );
        }
    }

    return true;
}
