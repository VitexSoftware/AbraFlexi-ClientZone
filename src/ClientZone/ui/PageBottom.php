<?php

declare(strict_types=1);

/**
 * clientzone - Spodek Stránky Webu.
 *
 * @author     Vítězslav Dvořák <vitex@arachne.cz>
 * @copyright  2017-2026 VitexSoftware v.s.cz
 */

namespace ClientZone\ui;

class PageBottom extends \Ease\Html\FooterTag
{
    public function __construct($content = null)
    {
        $version = (defined('APP_VERSION') && APP_VERSION !== '' && APP_VERSION !== '0.0.0')
            ? APP_VERSION
            : 'dev';
        // Package layout: .../abraflexi-clientzone/ClientZone/ui → app root is 2 levels up.
        // Dev layout: src/ClientZone/ui → src/ has no composer.json; repo root is one level above src.
        $appRoot = \dirname(__DIR__, 2);
        $composerCandidates = [$appRoot.'/composer.json'];
        if (str_ends_with($appRoot, '/src')) {
            $composerCandidates[] = \dirname($appRoot).'/composer.json';
        }
        foreach ($composerCandidates as $composer) {
            if (!is_readable($composer)) {
                continue;
            }
            $decoded = json_decode((string) file_get_contents($composer));
            if (is_object($decoded) && !empty($decoded->version)) {
                $version = (string) $decoded->version;
            }
            break;
        }

        parent::__construct($content);
        $this->setTagID('footer');
        $this->addTagClass('footer');

        $appName = (string) (\Ease\Shared::appName() ?: _('Client Zone'));
        $parts = preg_split('/\s+/u', $appName, 2) ?: [$appName];
        $brand = '<b>'.htmlspecialchars($parts[0]).'</b>'
            .(isset($parts[1]) ? ' '.htmlspecialchars($parts[1]) : '');
        $copyright = _('&copy; 2017-2026 Vitex Software');
        $versionLabel = htmlspecialchars(_('Version').': '.$version);

        $columns = [
            _('Products') => [
                'https://github.com/Spoje-NET/php-abraflexi' => 'php-abraflexi',
                'https://github.com/VitexSoftware/Flexplorer/' => 'FlexPlorer',
                'https://multiflexi.vitexsoftware.com/' => 'MultiFlexi',
            ],
            _('Hosted by') => [
                'https://spoje.net/' => 'Spoje.Net',
            ],
            _('More') => [
                'about.php' => _('About'),
                'https://github.com/VitexSoftware/AbraFlexi-ClientZone/' => _('Source code'),
                'https://github.com/VitexSoftware/AbraFlexi-ClientZone/issues' => _('Issues'),
            ],
        ];

        $cols = '';
        foreach ($columns as $heading => $links) {
            $cols .= '<div><h4>'.$heading.'</h4><ul>';
            foreach ($links as $url => $label) {
                $cols .= '<li><a href="'.htmlspecialchars((string) $url).'">'.$label.'</a></li>';
            }
            $cols .= '</ul></div>';
        }

        $logo = htmlspecialchars(\ClientZone\Branding::logo());

        $this->addItem(<<<HTML
<div class="foot-wrap">
  <div class="foot-top">
    <a class="brand" href="index.php"><img src="{$logo}" alt="" width="36" height="36"><span class="brand-name">{$brand}</span></a>
    <span class="motto">{$versionLabel}</span>
    <div class="social">
      <a class="icon-btn" href="https://github.com/VitexSoftware/AbraFlexi-ClientZone/" aria-label="GitHub"><i class="fa-brands fa-github"></i></a>
      <a class="icon-btn" href="https://vitexsoftware.cz/" aria-label="Vitex Software"><i class="fa-solid fa-globe"></i></a>
      <a class="icon-btn" href="https://spoje.net/" aria-label="Spoje.Net"><i class="fa-solid fa-network-wired"></i></a>
    </div>
  </div>
  <div class="foot-cols">{$cols}</div>
  <div class="foot-bottom">
    <span>{$copyright}</span>
    <a href="https://vitexsoftware.cz/">Vitex Software</a>
  </div>
</div>
HTML);
    }

    /**
     * Zobrazí přehled právě přihlášených a spodek stránky.
     */
    public function finalize(): void
    {
        parent::finalize();
        if (isset($this->webPage->heroUnit) && !count($this->webPage->heroUnit->pageParts)) {
            unset($this->webPage->container->pageParts['\Ease\Html\DivTag@heroUnit']);
        }
    }
}
