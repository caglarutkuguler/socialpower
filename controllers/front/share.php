<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../../classes/SocialpowerStats.php';
require_once dirname(__FILE__) . '/../../classes/SocialpowerReward.php';

/**
 * Receives one press of a share button: counts it for the share report and, when the shop offers
 * one, answers a signed-in customer with their thank-you voucher. Never shows a page.
 */
class SocialpowerShareModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        $voucher = null;
        try {
            $voucher = $this->handle();
        } catch (Exception $e) {
            // A count that cannot be written never disturbs the visitor.
        }
        header('Cache-Control: no-store');
        if (is_array($voucher)) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode($voucher));
        }
        header('HTTP/1.1 204 No Content');
        exit;
    }

    /**
     * @return array|null voucher text for the customer, or null
     */
    protected function handle()
    {
        $idShop = (int) $this->context->shop->id;
        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST'
            || !SocialpowerStats::tokenMatches(Tools::getValue('k'), _COOKIE_KEY_, $idShop)
            || SocialpowerStats::isBot(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '')) {
            return null;
        }
        $share = SocialpowerStats::clean(Tools::getValue('n'), Tools::getValue('p'), Tools::getValue('i', '0'), Socialpower::NETWORKS);
        if ($share === null) {
            return null;
        }
        if (Configuration::get('SP_STATS')) {
            if ($share['id_product'] > 0 && !Db::getInstance()->getValue('SELECT `id_product` FROM `' . _DB_PREFIX_ . 'product`
                WHERE `id_product` = ' . (int) $share['id_product'])) {
                $share['id_product'] = 0;
            }
            SocialpowerStats::add($idShop, $share, date('Y-m-d'));
        }

        $customer = $this->context->customer;
        $idCustomer = $customer && $customer->isLogged() ? (int) $customer->id : 0;
        if ($idCustomer <= 0 || !SocialpowerReward::isEnabled()
            || !SocialpowerReward::tokenMatches(Tools::getValue('r'), _COOKIE_KEY_, $idShop, $idCustomer)) {
            return null;
        }
        $made = SocialpowerReward::create($idCustomer, $idShop, $this->module->l('Thank you for sharing', 'share'));
        if (!$made) {
            return null;
        }

        return [
            'code' => $made['code'],
            'text' => sprintf(
                $this->module->l('Thank you for sharing. Your voucher: %1$s - %2$d%% off one order, valid until %3$s. It cannot be combined with other vouchers and does not apply to products that are already discounted.', 'share'),
                $made['code'],
                $made['percent'],
                Tools::displayDate(date('Y-m-d', $made['until']))
            ),
        ];
    }
}
