<?php

declare(strict_types=1);

/**
 * This file is part of the ClientZone package
 *
 * https://github.com/VitexSoftware/AbraFlexi-ClientZone
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace ClientZone;

/**
 * Products that cannot be ordered without another one (an MCP server without MCPRACK,
 * an application without MultiFlexi): the required product is added to the cart.
 *
 * What requires what is given by the accessories in AbraFlexi, see ProductAccessories.
 */
final class CartDependencies
{
    /**
     * A required product may require another one; more levels than this are a mistake in the data.
     */
    private const MAX_DEPTH = 5;

    private function __construct()
    {
    }

    /**
     * Required products that are neither in the cart nor used by the customer.
     *
     * @param array<int|string, array<string, mixed>> $cart
     * @param callable(string): array<int, string>     $requiredBy products required by a product
     * @param callable(string): bool                   $uses       does the customer use the product?
     *
     * @return array<int, string> pricelist codes
     */
    public static function missing(array $cart, callable $requiredBy, callable $uses): array
    {
        $codes = [];

        foreach ($cart as $item) {
            $code = Searcher::plainCode(urldecode((string) ($item['cenik'] ?? '')));

            if ($code !== '') {
                $codes[mb_strtoupper($code)] = $code;
            }
        }

        $missing = [];

        foreach ($codes as $code) {
            foreach ($requiredBy($code) as $required) {
                $key = mb_strtoupper($required);

                if (!isset($codes[$key]) && !isset($missing[$key]) && !$uses($required)) {
                    $missing[$key] = $required;
                }
            }
        }

        return array_values($missing);
    }

    /**
     * Add the required products to the cart in the session.
     *
     * @return bool true when the cart was already complete
     */
    public static function complete(): bool
    {
        $accessories = new ProductAccessories();
        $contracts = new CustomerContracts();
        $wasComplete = true;

        for ($depth = 0; $depth < self::MAX_DEPTH; ++$depth) {
            $missing = self::missing((array) ($_SESSION['cart'] ?? []), $accessories->requiredBy(...), $contracts->uses(...));

            if ($missing === []) {
                break;
            }

            $wasComplete = false;
            $added = 0;

            foreach ($missing as $code) {
                $added += self::add($code) ? 1 : 0;
            }

            if ($added === 0) {
                break;
            }
        }

        return $wasComplete;
    }

    /**
     * Put one piece of the product to the cart.
     */
    private static function add(string $code): bool
    {
        // "Service" or "Service&kod=CODE", as the links of the catalog have it
        parse_str('service='.ProductDetail::serviceOf($code), $order);
        $item = new OrderItem($order + ['count' => 1]);

        if (!$item->checkInput()) {
            $item->addStatusMessage(sprintf(_('Required product %s cannot be ordered'), $code), 'error');

            return false;
        }

        $item->addToCart();
        $item->addStatusMessage(sprintf(_('%s is required by an item in the cart and was added'), (string) $item->cenik->getDataValue('nazev')), 'info');

        return true;
    }
}
