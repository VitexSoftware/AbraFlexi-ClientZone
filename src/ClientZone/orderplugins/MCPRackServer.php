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

namespace ClientZone\orderplugins;

/**
 * Order an MCP server of MCPRACK.
 */
class MCPRackServer extends \ClientZone\SaasOrderPlugin
{
    public const CODE_PREFIX = 'MCP-';
    public const EXT_PREFIX = 'ext:mcprack:server:';
    public const CONTRACT_TYPE = 'MCPRACK';

    /**
     * Useless without the product itself: it is added to the cart when the customer does not have it.
     */
    public ?string $requires = 'MCPRack';

    public function __construct()
    {
        $this->name = _('MCP server for MCPRACK');
    }
}
