<?php

declare(strict_types=1);

namespace ClientZone;

/**
 * clientzone - Hlavní strana (e-shop).
 *
 * @author     Vítězslav Dvořák <vitex@arachne.cz>
 * @copyright  2017-2026 VitexSoftware v.s.cz
 */
require_once 'includes/Init.php';

$oPage->addToHeader(new ui\PageTop(\Ease\Shared::appName()));

$oPage->addOpenGraph([
    'title' => (string) \Ease\Shared::appName(),
    'description' => ui\ShopHero::welcomeText(),
    'url' => ui\WebPage::absoluteUrl('index.php'),
    'image' => ui\WebPage::absoluteUrl(Branding::shareImage()),
] + (Branding::shareImage() === Branding::DEFAULT_SHARE_IMAGE
    ? ['og:image:width' => '1200', 'og:image:height' => '630']
    : []));

// Marketing hero for guests only — customers use dashboard.php after login.
if (!$oUser instanceof Customer) {
    $oPage->container->addItem(new ui\ShopHero());
}

if ($shared->getConfigValue('SHOW_PRICELIST') == 'true') {
    $oPage->container->addItem(new ui\Pricelist(
        (int) ($shared->getConfigValue('PROD_CAT') ?: 1),
        ['ESHOP', 'AKTIVNI'],
    ));
}

$oPage->addItem(new ui\PageBottom());
$oPage->draw();
