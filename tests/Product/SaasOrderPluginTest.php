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
use ClientZone\OrderItem;
use ClientZone\orderplugins\MCPRackServer;
use ClientZone\orderplugins\MultiFlexiApp;
use PHPUnit\Framework\TestCase;

class SaasOrderPluginTest extends TestCase
{
    public function testEachPluginSellsOnlyItsOwnCodes(): void
    {
        $app = new MultiFlexiApp();
        $server = new MCPRackServer();
        $this->assertTrue($app->sells('MF-EMAIL-SENDER'));
        $this->assertFalse($app->sells('MCP-ZABBIX'));
        $this->assertTrue($server->sells('MCP-ZABBIX'));
        $this->assertFalse($server->sells('MF-EMAIL-SENDER'));

        foreach (['MFAPP-LITE', 'MCPRACK', 'MULTIFLEXI', 'ABRAFLEXI_DIGEST', ''] as $other) {
            $this->assertFalse($app->sells($other) || $server->sells($other), $other);
        }
    }

    public function testExternalId(): void
    {
        $app = ['ext:multiflexi:app:a2b4c6de-0295-4935-afe6-26b47c5104e2'];
        $server = ['ext:mcprack:server:mcp-server-zabbix'];
        $this->assertTrue(MultiFlexiApp::hasExternalId($app));
        $this->assertFalse(MultiFlexiApp::hasExternalId($server));
        $this->assertTrue(MCPRackServer::hasExternalId($server));
        $this->assertFalse(MCPRackServer::hasExternalId($app));
        $this->assertFalse(MultiFlexiApp::hasExternalId([]));
    }

    public function testCatalogService(): void
    {
        $plugins = OrderItem::findPlugins();
        $this->assertSame('MultiFlexiApp&kod=MF-X', OrderItem::catalogService('MF-X', $plugins));
        $this->assertSame('MCPRackServer&kod=MCP-X', OrderItem::catalogService('MCP-X', $plugins));
        $this->assertSame('Common&kod=MFAPP-LITE', OrderItem::catalogService('MFAPP-LITE', $plugins));
        $this->assertSame('Common&kod=MF-X', OrderItem::catalogService('MF-X', []));
    }

    public function testRequiredProductIsMissingOnlyWhenNeeded(): void
    {
        // Nobody is signed in, so no contract exists
        \Ease\Shared::user(new \Ease\Anonym());
        $plugins = OrderItem::findPlugins();
        $app = ['service' => 'MultiFlexiApp', 'cenik' => 'code:MF-X'];
        $server = ['service' => 'MCPRackServer', 'cenik' => 'code:MCP-X'];

        $this->assertSame([], CartDependencies::missing([], $plugins));
        $this->assertSame([], CartDependencies::missing([['service' => 'Common']], $plugins));
        $this->assertSame(['MultiFlexi'], CartDependencies::missing([$app, $app], $plugins));
        $this->assertSame(['MCPRack'], CartDependencies::missing([$server], $plugins));
        $this->assertSame(['MultiFlexi', 'MCPRack'], CartDependencies::missing([$app, $server], $plugins));
        $this->assertSame([], CartDependencies::missing([$app, ['service' => 'MultiFlexi']], $plugins));
        // MCPRACK does not replace MultiFlexi
        $this->assertSame(['MultiFlexi'], CartDependencies::missing([$app, ['service' => 'MCPRack']], $plugins));
    }

    public function testInCart(): void
    {
        $cart = [['cenik' => 'code:MF-X']];
        $this->assertTrue(MultiFlexiApp::inCart('MF-X', $cart));
        $this->assertFalse(MultiFlexiApp::inCart('MF-Y', $cart));
    }
}
