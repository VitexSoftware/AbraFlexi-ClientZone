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
 * Relations of products given by the AbraFlexi evidence "prislustenstvi" (accessories).
 *
 * cenikOtec is the main product, cenik its accessory. When the note (poznam) contains the
 * word VYZADUJE, the accessory cannot be ordered without the main product.
 */
class ProductAccessories
{
    public const REQUIRED_WORD = 'VYZADUJE';

    /**
     * @var array<string, array<int, array{main: string, accessory: string, required: bool}>>
     */
    private array $cache = [];

    /**
     * Codes of the products that must be ordered with the product.
     *
     * @return array<int, string>
     */
    public function requiredBy(string $code): array
    {
        return array_values(array_unique(array_column(array_filter(
            $this->relations('cenik', $code),
            static fn (array $relation): bool => $relation['required'],
        ), 'main')));
    }

    /**
     * Main products the product is an accessory of.
     *
     * @return array<string, bool> is it required? by the code of the main product
     */
    public function mainsOf(string $code): array
    {
        $mains = [];

        foreach ($this->relations('cenik', $code) as $relation) {
            $mains[$relation['main']] = ($mains[$relation['main']] ?? false) || $relation['required'];
        }

        return $mains;
    }

    /**
     * Codes of the accessories of the product.
     *
     * @return array<int, string>
     */
    public function accessoriesOf(string $code): array
    {
        return array_values(array_unique(array_column($this->relations('cenikOtec', $code), 'accessory')));
    }

    /**
     * Does the note say that the main product is required?
     */
    public static function isRequired(string $note): bool
    {
        return preg_match('/(?<![\p{L}\p{N}_])'.self::REQUIRED_WORD.'(?![\p{L}\p{N}_])/iu', $note) === 1;
    }

    /**
     * Rows of the evidence as relations; a row without both products or of a product with itself is ignored.
     *
     * @param array<int|string, mixed> $rows
     *
     * @return array<int, array{main: string, accessory: string, required: bool}>
     */
    public static function parse(array $rows): array
    {
        $relations = [];

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $main = self::code($row['cenikOtec'] ?? '');
            $accessory = self::code($row['cenik'] ?? '');

            if ($main !== '' && $accessory !== '' && strcasecmp($main, $accessory) !== 0) {
                $relations[] = ['main' => $main, 'accessory' => $accessory, 'required' => self::isRequired((string) ($row['poznam'] ?? ''))];
            }
        }

        return $relations;
    }

    /**
     * Read relations by one side.
     *
     * @return array<int|string, mixed>
     */
    protected function fetch(string $column, string $code): array
    {
        $evidence = new \AbraFlexi\RO(null, ['evidence' => 'prislustenstvi', 'nativeTypes' => false]);
        $rows = $evidence->getColumnsFromAbraFlexi(['id', 'cenik', 'cenikOtec', 'poznam'], [$column => \AbraFlexi\Functions::code($code), 'limit' => 0]);

        return \is_array($rows) ? $rows : [];
    }

    /**
     * @return array<int, array{main: string, accessory: string, required: bool}>
     */
    private function relations(string $column, string $code): array
    {
        $code = Searcher::plainCode($code);

        if ($code === '') {
            return [];
        }

        return $this->cache[$column.':'.$code] ??= self::parse($this->fetch($column, $code));
    }

    private static function code(mixed $reference): string
    {
        if (\is_array($reference)) {
            $reference = $reference['value'] ?? '';
        }

        return \is_scalar($reference) || $reference instanceof \Stringable ? Searcher::plainCode((string) $reference) : '';
    }
}
