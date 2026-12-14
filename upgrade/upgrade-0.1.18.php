<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

use PrestaShop\PrestaShop\Adapter\EntityTranslation\EntityTranslatorFactory;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use Symfony\Contracts\Translation\TranslatorInterface;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 0.1.18: zakladki modulu tlumacza sie takze na jezyki doinstalowane pozniej.
 *
 * 0.1.11 wpisala nazwy w jezyku panelu, ale tylko do `tab_lang`. Jezyk dodany
 * pozniej dostawal nazwe angielska, a kontener „Quince Insight” nie byl tlumaczony
 * wcale. Zakladki dostaja `wording` i `wording_domain`: z nich rdzen tlumaczy
 * nazwe (TabTranslator) przy kazdej instalacji jezyka.
 *
 * Tylko klasy rdzenia: w trakcie aktualizacji w pamieci siedza jeszcze stare
 * klasy modulu.
 *
 * @param Module $module
 */
function upgrade_module_0_1_18($module): bool
{
    $zakladki = [
        'AdminQuinceInsight' => 'Quince Insight',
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

    foreach ($zakladki as $klasa => $nazwa) {
        Db::getInstance()->update(
            'tab',
            ['wording' => pSQL($nazwa), 'wording_domain' => pSQL('Modules.Quinceinsight.Admin')],
            "`class_name` = '" . pSQL($klasa) . "'"
        );
    }

    // Nazwy we wszystkich jezykach od nowa, z tlumaczen modulow.
    $container = SymfonyContainer::getInstance();

    if ($container !== null) {
        $translator = $container->get(TranslatorInterface::class);
        $loader = $container->get('prestashop.translation.translator_language_loader');
        $loader->setIsAdminContext(true);

        foreach (Language::getLanguages(false) as $language) {
            try {
                $loader->loadLanguage($translator, $language['locale'], true, null);
                (new EntityTranslatorFactory($translator))->buildFromTableName('tab', $language['locale'])
                    ->translate((int) $language['id_lang'], (int) Context::getContext()->shop->id);
            } catch (Throwable $e) {
                // Nieudane odswiezenie nie moze zatrzymac aktualizacji; nazwy zostaja, jakie byly.
            }
        }
    }

    return true;
}
