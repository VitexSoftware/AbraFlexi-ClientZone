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
 * What the customer already has on active contracts.
 */
class CustomerContracts
{
    /**
     * @var null|array<int, string> contract type by contract id
     */
    private ?array $contracts = null;

    /**
     * Does the customer use the product: by an item of an active contract, or by a contract
     * whose type is named after the product (MULTIFLEXI, MCPRACK)?
     */
    public function uses(string $code): bool
    {
        return $this->hasType($code) || $this->hasItem($code);
    }

    /**
     * Is there a valid item of the product on an active contract?
     */
    public function hasItem(string $code): bool
    {
        foreach (array_keys($this->active()) as $contractId) {
            $rows = (new \AbraFlexi\SmlouvaPolozka())->getColumnsFromAbraFlexi(['id', 'platiDoData'], [
                'smlouva' => $contractId,
                'cenik' => \AbraFlexi\Functions::code($code),
            ]);

            foreach (\is_array($rows) ? $rows : [] as $row) {
                if (self::isValidUntil($row['platiDoData'] ?? null)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Is the date empty (no end) or not over yet?
     */
    public static function isValidUntil(mixed $until): bool
    {
        $day = $until instanceof \DateTimeInterface ? $until->format('Y-m-d') : substr((string) $until, 0, 10);

        return $day === '' || $day >= date('Y-m-d');
    }

    private function hasType(string $code): bool
    {
        foreach ($this->active() as $type) {
            if (strcasecmp($type, Searcher::plainCode($code)) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string> contract type by contract id
     */
    private function active(): array
    {
        if ($this->contracts !== null) {
            return $this->contracts;
        }

        $this->contracts = [];
        $user = \Ease\Shared::user();
        $customer = $user instanceof Customer ? $user->getAdresar()->getMyKey() : null;

        if (empty($customer)) {
            return [];
        }

        $reader = new \AbraFlexi\RO(null, ['evidence' => 'smlouva', 'nativeTypes' => false]);
        $rows = $reader->getColumnsFromAbraFlexi(['id', 'smlouvaDo', 'typSml'], ['firma' => $customer, 'limit' => 0]);

        foreach (\is_array($rows) ? $rows : [] as $row) {
            if (self::isValidUntil($row['smlouvaDo'] ?? null)) {
                $this->contracts[(int) $row['id']] = Searcher::plainCode((string) ($row['typSml'] ?? ''));
            }
        }

        return $this->contracts;
    }
}
