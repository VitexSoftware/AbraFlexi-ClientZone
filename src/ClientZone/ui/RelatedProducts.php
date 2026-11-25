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

namespace ClientZone\ui;

/**
 * Products related to a product, with links to their pages.
 */
class RelatedProducts extends \Ease\Html\DivTag
{
    /**
     * @param array<string, bool>   $mains       main products the product is an accessory of: code => is it required?
     * @param array<int, string>    $accessories codes of the accessories of the product
     * @param array<string, string> $names       names of the products the shop sells; a product without a name is not shown
     */
    public function __construct(array $mains, array $accessories, array $names)
    {
        parent::__construct(null, ['class' => 'cz-related']);
        $required = array_keys(array_filter($mains));
        $optional = array_keys(array_filter($mains, static fn (bool $isRequired): bool => !$isRequired));
        $shown = self::links($required, $names);

        if ($shown !== []) {
            $this->addItem('<div class="alert alert-info"><strong>'.self::e(_('Accessory of')).':</strong> '.implode(', ', $shown).'<br>'
                .self::e(_('It cannot be ordered alone. We add the product to your cart if you do not use it yet.')).'</div>');
        }

        $shown = self::links($optional, $names);

        if ($shown !== []) {
            $this->addItem('<p><strong>'.self::e(_('Accessory of')).':</strong> '.implode(', ', $shown).'</p>');
        }

        $shown = self::links($accessories, $names);

        if ($shown !== []) {
            $this->addItem(new \Ease\Html\H3Tag(_('Accessories')));
            $this->addItem('<ul class="cz-accessories"><li>'.implode('</li><li>', $shown).'</li></ul>');
        }
    }

    /**
     * Links in the order of the names.
     *
     * @param array<int, int|string> $codes
     * @param array<string, string>  $names
     *
     * @return array<int, string>
     */
    private static function links(array $codes, array $names): array
    {
        $wanted = array_flip(array_map(static fn ($code): string => mb_strtoupper((string) $code), $codes));
        $links = [];

        foreach ($names as $code => $name) {
            if (isset($wanted[mb_strtoupper((string) $code)])) {
                $links[] = '<a href="product.php?kod='.rawurlencode((string) $code).'">'.self::e($name).'</a>';
            }
        }

        return $links;
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
