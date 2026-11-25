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
 * Order an application for MultiFlexi.
 */
class MultiFlexiApp extends \ClientZone\SaasOrderPlugin
{
    public const CODE_PREFIX = 'MF-';
    public const EXT_PREFIX = 'ext:multiflexi:app:';
    public const CONTRACT_TYPE = 'MULTIFLEXI';

    /**
     * Useless without the product itself: it is added to the cart when the customer does not have it.
     */
    public ?string $requires = 'MultiFlexi';

    public function __construct()
    {
        $this->name = _('Application for MultiFlexi');
    }
}
