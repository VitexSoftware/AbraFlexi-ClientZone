<?php
/**
 * clientzone - Objednavka.
 *
 * @author     Vítězslav Dvořák <vitex@arachne.cz>
 * @copyright  2017 VitexSoftware v.s.cz
 */

namespace ClientZone;

/**
 * Description of Order
 *
 * @author vitex
 */
class OrderItem extends \AbraFlexi\RW
{
    /**
     * Customer
     * @var Customer
     */
    public $customer;

    /**
     * Pricelist
     * @var \AbraFlexi\Cenik
     */
    public $cenik = null;

    /**
     * Currency Amount
     * @var float
     */
    public $credit = null;

    /**
     * Service FlexiBee Code
     * @var string
     */
    public $service = null;

    /**
     * Domain Name or Phone Number
     * @var string
     */
    public $detail = null;

    /**
     * Array of Form Plugins
     * @var array
     */
    public $plugins = [];

    /**
     * Order Class
     * @param array $formdata
     */
    public function __construct($formdata = array())
    {
        parent::__construct();
        $this->takeData($formdata);
        $this->customer = new Customer();
        $this->cenik    = new \AbraFlexi\Cenik();
        $this->loadPlugins();
    }

    /**
     * Data to use in object
     *
     * @param array $data
     * @return int
     */
    public function takeData(array $data): int
    {
        if (isset($data['lmsid'])) {
            $data['lmsid'] = intval($data['lmsid']);
        }
        return parent::takeData($data);
    }

    /**
     * Load Order Plugins
     *
     * @return int Loaded plugins count
     */
    public function loadPlugins()
    {
        $this->plugins = self::findPlugins();

        return count($this->plugins);
    }

    /**
     * Discover order plugins in ClientZone/orderplugins.
     *
     * @return array<string, OrderPlugin>
     */
    public static function findPlugins(): array
    {
        $plugins = [];
        $d = dir(__DIR__.'/orderplugins');
        while (false !== ($entry = $d->read())) {
            if ($entry[0] === '.' || !str_ends_with($entry, '.php')) {
                continue;
            }
            $pluginName = str_replace('.php', '', $entry);
            $className = '\\ClientZone\\orderplugins\\'.$pluginName;
            try {
                /** @var OrderPlugin $plugin */
                $plugin = new $className();
                $plugins[$pluginName] = $plugin;
            } catch (\Throwable $exc) {
                // Extension plugin with a missing dependency must not break the core
                error_log('ClientZone: order plugin '.$pluginName.' skipped: '.$exc->getMessage());
            }
        }
        $d->close();

        return $plugins;
    }

    /**
     * Service (order form parameter) of a product nobody sells under its own code.
     *
     * @param array<string, OrderPlugin> $plugins
     */
    public static function catalogService(string $code, array $plugins): string
    {
        foreach ($plugins as $pluginName => $plugin) {
            if ($plugin->catalogOnly && $plugin->sells($code)) {
                return $pluginName.'&kod='.rawurlencode($code);
            }
        }

        return 'Common&kod='.rawurlencode($code);
    }

    /**
     * Check order input
     *
     * @return boolean
     */
    public function checkInput()
    {
        return $this->checkService($this->getDataValue('service')) && $this->checkByPlugin();
    }

    /**
     * Check if service/product is choosen
     *
     * @param null|string $service
     *
     * @return bool
     */
    public function checkService($service)
    {
        $service = is_string($service) ? trim($service) : '';
        if ($service === '') {
            $this->addStatusMessage(_('Please choose service'), 'info');

            return false;
        }

        $catalogOnly = isset($this->plugins[$service]) && $this->plugins[$service]->catalogOnly;

        if ($service === 'Common' || $catalogOnly) {
            $code = (string) ($this->getDataValue('kod') ?? '');

            if ($catalogOnly && !$this->plugins[$service]->sells($code)) {
                $this->addStatusMessage(sprintf(_('Product with code %s does not exist'), \htmlspecialchars($code, \ENT_QUOTES)), 'warning');

                return false;
            }
        } elseif (isset($this->plugins[$service])) {
            $code = urlencode((string) $this->plugins[$service]->productCode);
        } else {
            $this->addStatusMessage(sprintf(_('Unknown service %s'), \htmlspecialchars($service, \ENT_QUOTES)), 'warning');

            return false;
        }

        $code = trim($code);
        if ($code === '') {
            $this->addStatusMessage(_('Missing product code'), 'warning');

            return false;
        }

        $this->cenik->loadFromAbraFlexi('code:'.$code);
        if ($this->cenik->lastResponseCode == 200) {
            return true;
        }

        $this->addStatusMessage(sprintf(_('Product with code %s does not exist'), \htmlspecialchars($code, \ENT_QUOTES)), 'warning');

        return false;
    }

    /**
     * Check requirements for form choosen Plugin
     *
     * @return bool
     */
    public function checkByPlugin()
    {
        $plugin = $this->getServicePlugin();
        if ($plugin === null) {
            return false;
        }

        return $plugin->controlFields($this);
    }

    /**
     * Obtain Current Service plugin object
     *
     * @return OrderPlugin
     */
    public function getServicePlugin()
    {
        $servicePlugin = null;
        $service       = $this->getDataValue('service');
        if (isset($this->plugins[$service]) && is_object($this->plugins[$service])) {
            $servicePlugin = $this->plugins[$service];
        }
        return $servicePlugin;
    }

    /**
     * Make proforma for customer
     *
     * @param float $credit
     * @param string $service
     *
     * @return \AbraFlexi\FakturaVydana
     */
    public function makeProforma()
    {
        $polozka = $this->getServicePlugin()->processFields($this);

        $proforma = new \AbraFlexi\FakturaVydana();

        $today = date('Y-m-d');
        $proforma->setDataValue('firma', $this->customer->getAdresar());
        $proforma->setDataValue('typDokl', \AbraFlexi\Functions::code(
            \Ease\Shared::cfg('ABRAFLEXI_PROFORMA_DOCTYPE', 'ZALOHA')));
        $proforma->setDataValue('uvodTxt',
            $this->cenik->getDataValue('nazev').' '.$polozka['poznam']);
        $proforma->setDataValue('zavTxt', '');
        $proforma->setDataValue('poznam', 'WebForm');
        $proforma->setDataValue('duzpPuv', $today);
        $proforma->setDataValue('duzpUcto', $today);
        $proforma->setDataValue('datUcto', $today);
        $proforma->setDataValue('stitky', ['SYSTEM', 'API']);
        $proforma->addArrayToBranch($polozka, 'polozkyFaktury');
        //$proforma->debug = true;
        $proforma->insertToAbraFlexi();

        $attachment = \AbraFlexi\Priloha::addAttachment(
            $proforma,
            'order.json',
            json_encode(array_merge($polozka, [
                'service' => $this->getDataValue('service'),
            ])),
            'application/json',
        );
        if ($attachment->lastResponseCode !== 201) {
            $proforma->addStatusMessage(
                sprintf(_('Saving Order Details %s Failed'), $proforma->getAbraFlexiURL()),
                'error',
            );
        }

        return $proforma;
    }

    /**
     * Add Item to cart
     * 
     * @param int $itemId
     */
    public function addToCart($itemId = null)
    {
        $polozka            = $this->getServicePlugin()->processFields($this);
        $polozka['service'] = $this->getDataValue('service');
        if (array_key_exists('cenik', $polozka)) {
            $this->cenik->loadFromAbraFlexi($polozka['cenik']);
            $polozka['icon'] = $this->cenik->getDataValue('id');
            $nazev = $this->cenik->getDataValue('nazev');
            if (empty($polozka['typZasobyK'])) {
                $polozka['typZasobyK'] = $this->cenik->getDataValue('typZasobyK');
            }
            if (empty($polozka['cenaMj'])) {
                if (!array_key_exists('cenaZaklBezDph', $polozka)) {
                    $polozka['cenaZaklBezDph'] = $this->cenik->getDataValue('cenaZaklBezDph');
                }
                if (!array_key_exists('cenaZaklVcDph', $polozka)) {
                    $polozka['cenaZaklVcDph'] = $this->cenik->getDataValue('cenaZaklVcDph');
                }
            } else {
                if (!array_key_exists('cenaZaklBezDph', $polozka)) {
                    $polozka['cenaZaklBezDph'] = $polozka['cenaMj'];
                }
                if (!array_key_exists('cenaZaklVcDph', $polozka)) {
                    $polozka['cenaZaklVcDph'] = $polozka['cenaMj'];
                }
            }
        } else {
            $nazev = $polozka['nazev'];
        }

        if (is_null($itemId)) {
            $_SESSION['cart'][] = $polozka;
            $this->addStatusMessage(sprintf(_('%s added to cart'), $nazev),
                'success');
        } else {
            $_SESSION['cart'][$itemId] = $polozka;
            $this->addStatusMessage(sprintf(_('%s chnged in cart'), $nazev),
                'success');
        }
    }
}
