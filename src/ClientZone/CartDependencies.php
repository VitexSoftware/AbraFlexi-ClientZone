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
 */
final class CartDependencies
{
    private function __construct()
    {
    }

    /**
     * Required services that are neither in the cart nor owned by the customer.
     *
     * @param array<int|string, array<string, mixed>> $cart
     * @param array<string, OrderPlugin>              $plugins
     *
     * @return array<int, string> service names
     */
    public static function missing(array $cart, array $plugins): array
    {
        $services = array_column($cart, 'service');
        $missing = [];

        foreach (array_unique($services) as $service) {
            $plugin = $plugins[$service] ?? null;

            if ($plugin === null || $plugin->requires === null || \in_array($plugin->requires, $services, true)) {
                continue;
            }

            if (!\in_array($plugin->requires, $missing, true) && !$plugin->hasRequired()) {
                $missing[] = $plugin->requires;
            }
        }

        return $missing;
    }

    /**
     * Add the required products to the cart in the session.
     *
     * @return bool true when the cart was already complete
     */
    public static function complete(): bool
    {
        $missing = self::missing((array) ($_SESSION['cart'] ?? []), OrderItem::findPlugins());

        foreach ($missing as $service) {
            $required = new OrderItem(['service' => $service]);

            if ($required->checkInput()) {
                $required->addToCart();
                $required->addStatusMessage(sprintf(
                    _('%s is required by an item in the cart and was added'),
                    $required->getServicePlugin()->name,
                ), 'info');
            } else {
                $required->addStatusMessage(sprintf(_('Required product %s cannot be ordered'), $service), 'error');
            }
        }

        return $missing === [];
    }
}
