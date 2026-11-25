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
 * Order an addition to a SaaS product: a MultiFlexi application or an MCP server.
 *
 * One plugin sells many pricelist items, recognized by the prefix of their code and by
 * their external id (both given by the VSAnsible playbook abraflexi-app-pricelist.yml).
 * The addition is activated after the payment.
 */
abstract class SaasOrderPlugin extends OrderPlugin
{
    /**
     * Prefix of the pricelist codes sold.
     */
    public const CODE_PREFIX = '';

    /**
     * Prefix of the external id of the pricelist items sold.
     */
    public const EXT_PREFIX = '';

    /**
     * Contract type of the base product the addition belongs to.
     */
    public const CONTRACT_TYPE = '';

    public ?string $billing = BillingKind::RECURRING;

    /**
     * Offered from the catalog only: the product is given by its code, not by the plugin.
     */
    public bool $catalogOnly = true;

    /**
     * Does this plugin sell the product?
     */
    public function sells(string $code): bool
    {
        return static::CODE_PREFIX !== '' && str_starts_with(strtoupper($code), static::CODE_PREFIX);
    }

    /**
     * @param ui\OrderFormHtml $form
     *
     * @return ui\OrderFormHtml
     */
    public function formFields($form)
    {
        $form->addItem(new \Ease\Html\InputHiddenTag('kod', (string) $form->order->getDataValue('kod')));

        return $form;
    }

    /**
     * @param OrderItem $order
     */
    public function controlFields($order): bool
    {
        return parent::controlFields($order) && $this->checkLogin() && $this->checkProduct($order) && $this->checkNotOrdered($order);
    }

    public function processFields($order): array
    {
        $this->productCode = Searcher::plainCode((string) $order->cenik->getDataValue('kod'));
        $orderItemData = parent::processFields($order);
        // Paid once per customer, however many companies use it
        $orderItemData['mnozMj'] = 1.0;
        $orderItemData['typZasobyK'] = 'typZasoby.poplatek';
        $orderItemData['stitky'] = 'API';

        return $orderItemData;
    }

    /**
     * Activation is done after the payment (faktura-vydana/settled event).
     */
    public function settled()
    {
        $this->addStatusMessage(_('The application will be activated after payment'), 'info');

        return true;
    }

    /**
     * Does the pricelist item carry the external id this plugin sells?
     *
     * @param array<int|string, mixed> $externalIds
     */
    public static function hasExternalId(array $externalIds): bool
    {
        foreach ($externalIds as $id) {
            if (\is_string($id) && static::EXT_PREFIX !== '' && str_starts_with($id, static::EXT_PREFIX)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The code comes from the request: sell only what can be activated.
     *
     * @param OrderItem $order
     */
    private function checkProduct($order): bool
    {
        $code = Searcher::plainCode((string) $order->cenik->getDataValue('kod'));
        // Read raw: the external ids are kept in one shape, whatever the library makes of them
        $row = $order->cenik->getColumnsFromAbraFlexi(['id', 'external-ids'], ['id' => (int) $order->cenik->getMyKey()]);
        $ids = (array) (\is_array($row) ? (current($row)['external-ids'] ?? []) : []);

        if ($this->sells($code) && static::hasExternalId($ids)) {
            return true;
        }

        $this->addStatusMessage(sprintf(_('Product %s cannot be ordered'), $code), 'warning');

        return false;
    }

    /**
     * The customer has the base product when a contract of its type is active.
     */
    public function hasRequired(): bool
    {
        return $this->activeContracts() !== [];
    }

    /**
     * Is the product waiting in the cart already?
     *
     * @param array<int|string, array<string, mixed>> $cart
     */
    public static function inCart(string $code, array $cart): bool
    {
        foreach ($cart as $item) {
            if (strcasecmp(Searcher::plainCode((string) ($item['cenik'] ?? '')), $code) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * It is paid once per customer: neither twice in the cart nor when it is on the contract.
     *
     * @param OrderItem $order
     */
    private function checkNotOrdered($order): bool
    {
        $code = Searcher::plainCode((string) $order->cenik->getDataValue('kod'));

        if (self::inCart($code, (array) ($_SESSION['cart'] ?? []))) {
            $this->addStatusMessage(sprintf(_('%s is already in the cart'), $code), 'warning');

            return false;
        }

        foreach ($this->activeContracts() as $contractId) {
            $rows = (new \AbraFlexi\SmlouvaPolozka())->getColumnsFromAbraFlexi(['id', 'platiDoData'], [
                'smlouva' => $contractId,
                'cenik' => \AbraFlexi\Functions::code($code),
            ]);

            foreach (\is_array($rows) ? $rows : [] as $row) {
                if (self::isValidUntil($row['platiDoData'] ?? null)) {
                    $this->addStatusMessage(sprintf(_('You already use %s'), $code), 'warning');

                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Ids of the active contracts of the customer for the base product.
     *
     * @return array<int, int>
     */
    private function activeContracts(): array
    {
        $user = \Ease\Shared::user();
        $customer = $user instanceof Customer ? $user->getAdresar()->getMyKey() : null;

        if (empty($customer)) {
            return [];
        }

        $rows = (new \AbraFlexi\Smlouva())->getColumnsFromAbraFlexi(['id', 'smlouvaDo'], [
            'firma' => $customer,
            'typSml' => \AbraFlexi\Functions::code(static::CONTRACT_TYPE),
        ]);
        $active = [];

        foreach (\is_array($rows) ? $rows : [] as $row) {
            if (self::isValidUntil($row['smlouvaDo'] ?? null)) {
                $active[] = (int) $row['id'];
            }
        }

        return $active;
    }

    /**
     * Is the date empty (no end) or not over yet?
     */
    private static function isValidUntil(mixed $until): bool
    {
        $day = $until instanceof \DateTimeInterface ? $until->format('Y-m-d') : substr((string) $until, 0, 10);

        return $day === '' || $day >= date('Y-m-d');
    }
}
