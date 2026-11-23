<?php

declare(strict_types=1);

/**
 * ClientZone - MCPRACK SaaS order plugin.
 *
 * @author     Vítězslav Dvořák <vitex@arachne.cz>
 * @copyright  2017-2026 VitexSoftware
 */

namespace ClientZone\orderplugins;

/**
 * Order access to the MCPRACK MCP server catalog (product MCPRACK).
 *
 * Provisioning (mcprack user on https://mcp.vitexsoftware.com/ + AbraFlexi
 * contract) runs automatically after the invoice is paid: the settled event
 * triggers a Semaphore task (playbooks/mcprack-saas-provision.yml).
 */
class MCPRack extends \ClientZone\OrderPlugin
{
    public $name = null;

    public $productCode = 'MCPRACK';

    /**
     * Paid for: every period until the contract ends.
     */
    public ?string $billing = \ClientZone\BillingKind::RECURRING;

    public function __construct()
    {
        $this->name = _('MCPRACK (MCP server catalog)');
    }

    /**
     * @param \ClientZone\OrderItem $order
     */
    public function controlFields($order): bool
    {
        return parent::controlFields($order) && $this->checkLogin();
    }

    public function processFields($order): array
    {
        $orderItemData = parent::processFields($order);
        // One account per order: the number of users is not chosen here.
        $orderItemData['mnozMj'] = 1.0;
        $orderItemData['nazev'] = _('MCPRACK (MCP server catalog)');
        $orderItemData['typZasobyK'] = 'typZasoby.poplatek';
        // Only labels that exist in AbraFlexi (as the MultiFlexi plugin): AbraFlexi refuses the document otherwise.
        $orderItemData['stitky'] = 'API';

        return $orderItemData;
    }

    /**
     * Provisioning is done after payment (faktura-vydana/settled event
     * triggers a Semaphore task which creates the mcprack user and contract).
     */
    public function settled()
    {
        $this->addStatusMessage(
            sprintf(_('Item %s will be provisioned after payment'), $this->productCode),
            'info',
        );

        return true;
    }
}
