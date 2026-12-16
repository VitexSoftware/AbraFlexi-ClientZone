<?php

declare(strict_types=1);

/**
 * clientzone - Logo and hero image configurable in .env.
 *
 * LOGO_IMAGE and HERO_IMAGE accept an address (https://…, or a path on the web)
 * or the path of an image file on the server.
 *
 * @author     Vítězslav Dvořák <vitex@arachne.cz>
 * @copyright  2026 VitexSoftware v.s.cz
 */

namespace ClientZone;

class Branding
{
    public const DEFAULT_LOGO = 'images/clientzone-logo.svg';
    public const DEFAULT_ICON = 'images/logo.png';
    public const DEFAULT_SHARE_IMAGE = 'images/og-shop.png';

    /**
     * Configuration keys by the name brandimage.php is asked for.
     */
    public const KEYS = ['logo' => 'LOGO_IMAGE', 'hero' => 'HERO_IMAGE'];

    public static function logo(): string
    {
        return self::configured('logo') ?? self::DEFAULT_LOGO;
    }

    public static function icon(): string
    {
        return self::configured('logo') ?? self::DEFAULT_ICON;
    }

    /**
     * Picture of the front page intro; null keeps the plain styled background.
     */
    public static function heroImage(): ?string
    {
        return self::configured('hero');
    }

    /**
     * Picture shown when a link to the shop is shared (crawlers ignore SVG).
     */
    public static function shareImage(): string
    {
        $hero = self::heroImage();
        $source = self::value('hero');

        if ($hero === null || str_ends_with(strtolower((string) parse_url($source, \PHP_URL_PATH)), '.svg')) {
            return self::DEFAULT_SHARE_IMAGE;
        }

        return $hero;
    }

    /**
     * File on the server configured for the picture, if it is an image we can serve.
     */
    public static function file(string $name): ?string
    {
        $value = self::value($name);
        $extension = strtolower(pathinfo($value, \PATHINFO_EXTENSION));

        return \in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'], true)
            && str_starts_with($value, '/') && is_file($value) && is_readable($value)
            ? $value
            : null;
    }

    private static function value(string $name): string
    {
        return isset(self::KEYS[$name]) ? trim((string) \Ease\Shared::cfg(self::KEYS[$name], '')) : '';
    }

    private static function configured(string $name): ?string
    {
        $value = self::value($name);

        if ($value === '') {
            return null;
        }

        $file = self::file($name);

        // The modification time makes browsers fetch a replaced file again
        return $file === null ? $value : 'brandimage.php?which='.$name.'&v='.filemtime($file);
    }
}
