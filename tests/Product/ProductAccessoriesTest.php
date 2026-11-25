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

namespace Test\ClientZone\Product;

use ClientZone\CartDependencies;
use ClientZone\CustomerContracts;
use ClientZone\ProductAccessories;
use PHPUnit\Framework\TestCase;

class ProductAccessoriesTest extends TestCase
{
    public function testRequiredIsAWordOfTheNote(): void
    {
        foreach (['VYZADUJE', 'vyzaduje', 'x VYZADUJE, y'] as $note) {
            $this->assertTrue(ProductAccessories::isRequired($note), $note);
        }

        foreach (['', 'NEVYZADUJE', 'VYZADUJE_NE', 'doporučeno'] as $note) {
            $this->assertFalse(ProductAccessories::isRequired($note), $note);
        }
    }

    public function testRowsAreRead(): void
    {
        $this->assertSame([
            ['main' => 'MCPRACK', 'accessory' => 'MCP-ZABBIX', 'required' => true],
            ['main' => 'A', 'accessory' => 'B', 'required' => false],
        ], ProductAccessories::parse([
            ['cenikOtec' => 'code:MCPRACK', 'cenik' => 'code:MCP-ZABBIX', 'poznam' => 'VYZADUJE'],
            ['cenikOtec' => ['value' => 'code:A'], 'cenik' => 'code:B'],
            ['cenikOtec' => 'code:A', 'cenik' => 'code:A', 'poznam' => 'VYZADUJE'],
            ['cenikOtec' => '', 'cenik' => 'code:B'],
            'message',
        ]));
    }

    public function testRelationsOfAProduct(): void
    {
        $accessories = new class() extends ProductAccessories {
            protected function fetch(string $column, string $code): array
            {
                return array_filter([
                    ['cenikOtec' => 'code:MCPRACK', 'cenik' => 'code:MCP-ZABBIX', 'poznam' => 'VYZADUJE'],
                    ['cenikOtec' => 'code:OTHER', 'cenik' => 'code:MCP-ZABBIX', 'poznam' => ''],
                ], static fn (array $row): bool => $row[$column] === 'code:'.$code);
            }
        };

        $this->assertSame(['MCPRACK' => true, 'OTHER' => false], $accessories->mainsOf('MCP-ZABBIX'));
        $this->assertSame(['MCPRACK'], $accessories->requiredBy('code:MCP-ZABBIX'));
        $this->assertSame([], $accessories->requiredBy('MCPRACK'));
        $this->assertSame(['MCP-ZABBIX'], $accessories->accessoriesOf('MCPRACK'));
        $this->assertSame(['MCP-ZABBIX'], $accessories->accessoriesOf('OTHER'));
    }

    public function testRelatedProductsAreLinked(): void
    {
        $names = ['MCPRACK' => 'MCPRACK', 'MF-A' => 'App <A>', 'OTHER' => 'Other'];
        $html = (string) new \ClientZone\ui\RelatedProducts(['MCPRACK' => true, 'OTHER' => false], ['MF-A', 'NOT-SOLD'], $names);

        foreach (['MCPRACK', 'OTHER', 'MF-A'] as $code) {
            $this->assertStringContainsString('href="product.php?kod='.$code.'"', $html);
        }

        $this->assertStringContainsString('App &lt;A&gt;', $html);
        $this->assertStringNotContainsString('NOT-SOLD', $html);
        $this->assertStringNotContainsString('<a ', (string) new \ClientZone\ui\RelatedProducts(['X' => true], ['Y'], []));
    }

    public function testConditionOfSeveralItems(): void
    {
        $this->assertSame("kod in ('A','B-1') and stitky = 'code:ESHOP' and stitky = 'code:AKTIVNI'", \ClientZone\ProductDetail::conditionAny(['A', 'B-1']));
    }

    public function testMissingProducts(): void
    {
        $requires = static fn (string $code): array => ['MF-X' => ['MULTIFLEXI'], 'MF-Y' => ['MULTIFLEXI'], 'MCP-X' => ['MCPRACK']][$code] ?? [];
        $none = static fn (string $code): bool => false;
        $app = ['cenik' => 'code:MF-X'];
        $server = ['cenik' => 'code:MCP-X'];

        $this->assertSame([], CartDependencies::missing([], $requires, $none));
        $this->assertSame([], CartDependencies::missing([['cenik' => 'code:MULTIFLEXI'], []], $requires, $none));
        $this->assertSame(['MULTIFLEXI'], CartDependencies::missing([$app, ['cenik' => 'code:MF-Y']], $requires, $none));
        $this->assertSame(['MULTIFLEXI', 'MCPRACK'], CartDependencies::missing([$app, $server], $requires, $none));
        $this->assertSame([], CartDependencies::missing([$app, ['cenik' => 'code:multiflexi']], $requires, $none));
        // MCPRACK does not replace MultiFlexi
        $this->assertSame(['MULTIFLEXI'], CartDependencies::missing([$app, ['cenik' => 'code:MCPRACK']], $requires, $none));
        $this->assertSame([], CartDependencies::missing([$app], $requires, static fn (string $code): bool => $code === 'MULTIFLEXI'));
    }

    public function testValidity(): void
    {
        $this->assertTrue(CustomerContracts::isValidUntil(null));
        $this->assertTrue(CustomerContracts::isValidUntil(date('Y-m-d').'+01:00'));
        $this->assertFalse(CustomerContracts::isValidUntil('2020-01-01+01:00'));
    }
}
