<?php

declare(strict_types=1);

/**
 * clientzone - Logo or hero image stored outside of the web root (binary response).
 *
 * @author     Vítězslav Dvořák <vitex@arachne.cz>
 * @copyright  2026 VitexSoftware v.s.cz
 */

namespace ClientZone;

// Image endpoint must never emit HTML (xdebug/warnings break <img>).
ini_set('display_errors', '0');
ini_set('html_errors', '0');

require_once 'includes/Init.php';

// Only the two configured files can be asked for, never a path from the request
$file = Branding::file((string) $oPage->getRequestValue('which'));

if ($file === null) {
    http_response_code(404);
    exit;
}

$mime = [
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'svg' => 'image/svg+xml',
    'webp' => 'image/webp',
][strtolower(pathinfo($file, \PATHINFO_EXTENSION))];

ProductImager::output([$mime => (string) file_get_contents($file)]);
