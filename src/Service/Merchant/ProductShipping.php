<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Quince\Insight\Service\Merchant;

if (!defined('_PS_VERSION_')) {
    exit;
}

use Db;
use Quince\Insight\Service\Merchant\Dto\Feed;

/**
 * Koszt dostawy jednego produktu (atrybut `shipping` oferty) dla produktow przypisanych w sklepie
 * do wybranych przewoznikow (zakladka "Wysylka" produktu, tabela `product_carrier`).
 *
 * Po co: koszt takiego produktu czesto nie wynika z ustawien wysylki konta Merchant Center.
 * Typowy przyklad to towar wielkogabarytowy: wysylany tylko wlasnym przewoznikiem o cenie 0
 * plus "Dodatkowy koszt wysylki" produktu. Atrybut `shipping` produktu ma w Google pierwszenstwo
 * przed ustawieniami konta, wiec Google pokazuje dokladnie to, co klient zobaczy w koszyku.
 *
 * Liczymy tak jak `Cart::getPackageShippingCost()` dla koszyka z jedna sztuka produktu:
 * przewoznik darmowy = 0; inaczej przedzial wagi albo ceny w strefie kraju feedu, oplata za
 * obsluge (gdy przewoznik ja dolicza), "Dodatkowy koszt wysylki" produktu, potem podatek
 * przewoznika w kraju feedu (gdy feed wysyla ceny z podatkiem) i kurs waluty feedu.
 * Wybieramy najtanszego przewoznika, jak Google.
 *
 * Zwracamy null (oferta bez atrybutu, Google bierze ustawienia konta), gdy:
 * - produkt nie ma przypisanych przewoznikow (moze go wiezc kazdy),
 * - wsrod przypisanych jest przewoznik modulu (np. DPD): jego cene liczy modul, nie znamy jej,
 * - zaden przypisany przewoznik nie dowozi do kraju feedu.
 */
final class ProductShipping
{
    /** @var array<string,mixed> */
    private array $cache = [];

    /**
     * @param float $price cena oferty w walucie domyslnej sklepu (dla przewoznikow liczonych od ceny)
     *
     * @return array{value:string,currency:string,country:string,service:string}|null
     */
    public function forProduct(Feed $feed, int $idProduct, float $weight, float $price, string $currencyIso): ?array
    {
        $references = $this->carrierReferences($feed->idShop, $idProduct);

        if ($references === []) {
            return null;
        }

        $carriers = $this->carriers($feed->idShop, $references);

        // Przypisany przewoznik, ktorego nie ma (wylaczony, usuniety) po prostu odpada, jak w koszyku.
        if ($carriers === []) {
            return null;
        }

        foreach ($carriers as $carrier) {
            if ($carrier['module']) {
                return null;
            }
        }

        $country = strtoupper($feed->country);
        $idZone = $this->zone($country);

        if ($idZone === 0) {
            return null;
        }

        $extra = $this->additionalCost($feed->idShop, $idProduct);
        $best = null;

        foreach ($carriers as $carrier) {
            $cost = $this->carrierCost($feed->idShop, $carrier, $idZone, $weight, $price, $extra);

            if ($cost === null) {
                continue;
            }

            if ($feed->withTax) {
                $cost *= 1 + $this->taxRate($feed->idShop, (int) $carrier['id'], $country) / 100;
            }

            if ($best === null || $cost < $best['cost']) {
                $best = ['cost' => $cost, 'service' => (string) $carrier['name']];
            }
        }

        if ($best === null) {
            return null;
        }

        return [
            'value' => ProductBuilder::money($best['cost'] * $this->currencyRate($feed)),
            'currency' => $currencyIso,
            'country' => $country,
            'service' => mb_substr($best['service'], 0, 100),
        ];
    }

    public function reset(): void
    {
        $this->cache = [];
    }

    /**
     * Cena przewoznika dla jednej sztuki produktu, netto, w walucie domyslnej; null = przewoznik
     * nie dowozi (brak ceny w strefie albo waga/cena poza przedzialami przy "Wylacz przewoznika").
     *
     * @param array<string,mixed> $carrier
     */
    private function carrierCost(int $idShop, array $carrier, int $idZone, float $weight, float $price, float $extra): ?float
    {
        if (!$this->servesZone((int) $carrier['id'], $idZone)) {
            return null;
        }

        if ($carrier['free']) {
            return 0.0;
        }

        $freePrice = (float) \Configuration::get('PS_SHIPPING_FREE_PRICE', null, null, $idShop);
        $freeWeight = (float) \Configuration::get('PS_SHIPPING_FREE_WEIGHT', null, null, $idShop);

        // Darmowa dostawa sklepu od kwoty / wagi zeruje caly koszt, takze dodatkowy koszt produktu.
        if (($freePrice > 0 && $price >= $freePrice) || ($freeWeight > 0 && $weight >= $freeWeight)) {
            return 0.0;
        }

        $byWeight = $carrier['method'] === 'weight';
        $range = $this->rangePrice((int) $carrier['id'], $idZone, $byWeight ? $weight : $price, $byWeight, (int) $carrier['rangeBehavior']);

        if ($range === null) {
            return null;
        }

        return $range + (float) $carrier['handling'] + $extra;
    }

    /** @return int[] id_reference przewoznikow przypisanych do produktu w sklepie */
    private function carrierReferences(int $idShop, int $idProduct): array
    {
        $rows = Db::getInstance()->executeS('SELECT DISTINCT `id_carrier_reference` FROM `' . _DB_PREFIX_ . 'product_carrier`
            WHERE `id_product` = ' . $idProduct . ' AND `id_shop` = ' . $idShop);

        return array_map('intval', array_column(is_array($rows) ? $rows : [], 'id_carrier_reference'));
    }

    /**
     * Aktywni przewoznicy sklepu o podanych referencjach (biezaca wersja przewoznika).
     *
     * @param int[] $references
     *
     * @return array<int,array<string,mixed>>
     */
    private function carriers(int $idShop, array $references): array
    {
        $all = $this->cache['carriers.' . $idShop] ??= $this->loadCarriers($idShop);
        $out = [];

        foreach ($references as $reference) {
            if (isset($all[$reference])) {
                $out[] = $all[$reference];
            }
        }

        return $out;
    }

    /** @return array<int,array<string,mixed>> id_reference => przewoznik */
    private function loadCarriers(int $idShop): array
    {
        $default = (int) \Configuration::get('PS_SHIPPING_METHOD', null, null, $idShop) ? 'weight' : 'price';
        $handling = (float) \Configuration::get('PS_SHIPPING_HANDLING', null, null, $idShop);
        $rows = Db::getInstance()->executeS('SELECT c.`id_carrier`, c.`id_reference`, c.`name`, c.`is_free`, c.`is_module`,
                c.`shipping_external`, c.`shipping_method`, c.`range_behavior`, c.`shipping_handling`
            FROM `' . _DB_PREFIX_ . 'carrier` c
            INNER JOIN `' . _DB_PREFIX_ . 'carrier_shop` cs ON cs.`id_carrier` = c.`id_carrier` AND cs.`id_shop` = ' . $idShop . '
            WHERE c.`active` = 1 AND c.`deleted` = 0');
        $shopName = (string) \Configuration::get('PS_SHOP_NAME', null, null, $idShop);
        $out = [];

        foreach (is_array($rows) ? $rows : [] as $r) {
            $out[(int) $r['id_reference']] = [
                'id' => (int) $r['id_carrier'],
                // Nazwa "0" w PrestaShop = nazwa sklepu (odbior osobisty).
                'name' => (string) $r['name'] === '0' ? $shopName : (string) $r['name'],
                'free' => (int) $r['is_free'] === 1 || (int) $r['shipping_method'] === 3,
                'module' => (int) $r['is_module'] === 1 || (int) $r['shipping_external'] === 1,
                'method' => match ((int) $r['shipping_method']) {
                    1 => 'weight',
                    2 => 'price',
                    default => $default,
                },
                'rangeBehavior' => (int) $r['range_behavior'],
                'handling' => (int) $r['shipping_handling'] === 1 ? $handling : 0.0,
            ];
        }

        return $out;
    }

    private function zone(string $iso): int
    {
        return $this->cache['zone.' . $iso] ??= (int) Db::getInstance()->getValue('SELECT `id_zone` FROM `' . _DB_PREFIX_ . 'country`
            WHERE `iso_code` = "' . pSQL($iso) . '" AND `active` = 1');
    }

    private function servesZone(int $idCarrier, int $idZone): bool
    {
        return $this->cache['cz.' . $idCarrier . '.' . $idZone] ??= (bool) Db::getInstance()->getValue('SELECT 1 FROM `' . _DB_PREFIX_ . 'carrier_zone`
            WHERE `id_carrier` = ' . $idCarrier . ' AND `id_zone` = ' . $idZone);
    }

    /**
     * Cena z przedzialu. Poza przedzialami: `range_behavior` 0 = cena najwyzszego przedzialu,
     * 1 = przewoznik niedostepny (jak `Carrier::getDeliveryPriceByWeight()` / `ByPrice()`).
     */
    private function rangePrice(int $idCarrier, int $idZone, float $value, bool $byWeight, int $rangeBehavior): ?float
    {
        $key = 'ranges.' . $idCarrier . '.' . $idZone . '.' . ($byWeight ? 'w' : 'p');
        $ranges = $this->cache[$key] ??= $this->loadRanges($idCarrier, $idZone, $byWeight);

        if ($ranges === []) {
            return null;
        }

        foreach ($ranges as [$from, $to, $price]) {
            if ($value >= $from && $value < $to) {
                return $price;
            }
        }

        if ($rangeBehavior === 1) {
            return null;
        }

        $last = end($ranges);

        return $last[2];
    }

    /** @return array<int,array{0:float,1:float,2:float|null}> */
    private function loadRanges(int $idCarrier, int $idZone, bool $byWeight): array
    {
        $table = $byWeight ? 'range_weight' : 'range_price';
        $id = $byWeight ? 'id_range_weight' : 'id_range_price';
        $rows = Db::getInstance()->executeS('SELECT r.`delimiter1`, r.`delimiter2`, d.`price`
            FROM `' . _DB_PREFIX_ . $table . '` r
            INNER JOIN `' . _DB_PREFIX_ . 'delivery` d ON d.`' . $id . '` = r.`' . $id . '` AND d.`id_zone` = ' . $idZone . ' AND d.`id_carrier` = ' . $idCarrier . '
            WHERE r.`id_carrier` = ' . $idCarrier . '
            ORDER BY r.`delimiter1` ASC');

        return array_map(
            static fn (array $r): array => [(float) $r['delimiter1'], (float) $r['delimiter2'], (float) $r['price']],
            is_array($rows) ? $rows : []
        );
    }

    private function additionalCost(int $idShop, int $idProduct): float
    {
        return (float) Db::getInstance()->getValue('SELECT `additional_shipping_cost` FROM `' . _DB_PREFIX_ . 'product_shop`
            WHERE `id_product` = ' . $idProduct . ' AND `id_shop` = ' . $idShop);
    }

    /** Podatek przewoznika w kraju (%), ta sama regula co w zakladce "Wysylka". */
    private function taxRate(int $idShop, int $idCarrier, string $iso): float
    {
        return $this->cache['tax.' . $idCarrier . '.' . $iso] ??= (float) Db::getInstance()->getValue('SELECT MAX(t.`rate`)
            FROM `' . _DB_PREFIX_ . 'carrier_tax_rules_group_shop` ct
            INNER JOIN `' . _DB_PREFIX_ . 'tax_rule` tr ON tr.`id_tax_rules_group` = ct.`id_tax_rules_group`
            INNER JOIN `' . _DB_PREFIX_ . 'country` c ON c.`id_country` = tr.`id_country` AND c.`iso_code` = "' . pSQL($iso) . '"
            INNER JOIN `' . _DB_PREFIX_ . 'tax` t ON t.`id_tax` = tr.`id_tax` AND t.`active` = 1 AND t.`deleted` = 0
            WHERE ct.`id_shop` = ' . $idShop . ' AND ct.`id_carrier` = ' . $idCarrier . ' AND tr.`zipcode_from` IN ("", "0") AND tr.`id_state` = 0');
    }

    /** Kurs waluty feedu wzgledem waluty domyslnej sklepu (koszty przewoznikow sa w walucie domyslnej). */
    private function currencyRate(Feed $feed): float
    {
        return $this->cache['rate.' . $feed->idShop . '.' . $feed->idCurrency] ??= (function () use ($feed): float {
            $default = (int) \Configuration::get('PS_CURRENCY_DEFAULT', null, null, $feed->idShop);
            $rate = static fn (int $id): float => (float) Db::getInstance()->getValue('SELECT `conversion_rate` FROM `' . _DB_PREFIX_ . 'currency` WHERE `id_currency` = ' . $id) ?: 1.0;

            if ($feed->idCurrency <= 0 || $feed->idCurrency === $default) {
                return 1.0;
            }

            return $rate($feed->idCurrency) / $rate($default);
        })();
    }
}
