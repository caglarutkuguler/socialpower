<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Thank-you voucher for a signed-in customer who presses a share button: once per customer account.
 *
 * Off by default. A share cannot be verified, so the voucher is given for pressing a share button;
 * the limits below are what keeps that cheap: one per account, one order, a small per cent.
 */
class SocialpowerReward
{
    const TABLE = 'socialpower_reward';

    public static function isEnabled()
    {
        return (bool) Configuration::get('SP_COUPON');
    }

    /**
     * A setting inside its limits, or the default when it is outside them.
     */
    public static function clamp($value, $min, $max, $default)
    {
        $value = (int) $value;

        return $value < $min || $value > $max ? (int) $default : $value;
    }

    public static function percent()
    {
        return self::clamp(Configuration::get('SP_COUPON_PERCENT'), 1, 50, 5);
    }

    public static function days()
    {
        return self::clamp(Configuration::get('SP_COUPON_DAYS'), 1, 365, 14);
    }

    /**
     * Key of one customer that a reward request must carry.
     */
    public static function token($secret, $idShop, $idCustomer)
    {
        return substr(md5($secret . '|socialpower-reward|' . (int) $idShop . '|' . (int) $idCustomer), 0, 20);
    }

    public static function tokenMatches($given, $secret, $idShop, $idCustomer)
    {
        $token = self::token($secret, $idShop, $idCustomer);
        if (!is_string($given) || strlen($given) !== strlen($token)) {
            return false;
        }

        return function_exists('hash_equals') ? hash_equals($token, $given) : $token === $given;
    }

    /**
     * Random voucher code. The byte helper of the Tools class is gone from PrestaShop 9, so it is not used.
     */
    public static function newCode()
    {
        $random = function_exists('random_bytes') ? random_bytes(5) : openssl_random_pseudo_bytes(5);

        return 'SHARE' . strtoupper(bin2hex($random));
    }

    public static function createTable()
    {
        return (bool) Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_customer` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_cart_rule` INT UNSIGNED NOT NULL DEFAULT 0,
                `code` VARCHAR(32) NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_customer`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8');
    }

    public static function dropTable()
    {
        return (bool) Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    public static function hasReward($idCustomer)
    {
        return (bool) Db::getInstance()->getValue('SELECT `id_customer` FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE `id_customer` = ' . (int) $idCustomer);
    }

    public static function count($idShop)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE . '`'
            . ((int) $idShop > 0 ? ' WHERE `id_shop` = ' . (int) $idShop : ''));
    }

    /**
     * Whether the customer may be offered the voucher.
     */
    public static function canOffer($idCustomer)
    {
        return self::isEnabled() && (int) $idCustomer > 0 && !self::hasReward($idCustomer);
    }

    /**
     * Make the voucher of a customer.
     *
     * The row of the customer is written first: its primary key is what makes two requests at the
     * same moment end in one voucher.
     *
     * @param string $name label of the cart rule, already translated
     *
     * @return array|null code, percent and until (Unix time); null when none may be or could be made
     */
    public static function create($idCustomer, $idShop, $name)
    {
        $idCustomer = (int) $idCustomer;
        if (!self::canOffer($idCustomer)) {
            return null;
        }
        $code = self::newCode();
        $db = Db::getInstance();
        try {
            $claimed = $db->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . self::TABLE . '`
                (`id_customer`, `id_shop`, `id_cart_rule`, `code`, `date_add`)
                VALUES (' . $idCustomer . ', ' . (int) $idShop . ', 0, \'' . pSQL($code) . '\', \'' . pSQL(date('Y-m-d H:i:s')) . '\')');
            if (!$claimed || (int) $db->Affected_Rows() !== 1) {
                return null;
            }
            $percent = self::percent();
            $until = time() + self::days() * 86400;

            $rule = new CartRule();
            foreach (Language::getLanguages(false) as $language) {
                $rule->name[(int) $language['id_lang']] = Tools::substr((string) $name, 0, 254);
            }
            $rule->code = $code;
            $rule->id_customer = $idCustomer;
            $rule->date_from = date('Y-m-d H:i:s');
            $rule->date_to = date('Y-m-d H:i:s', $until);
            $rule->quantity = 1;
            $rule->quantity_per_user = 1;
            $rule->highlight = 0;
            $rule->partial_use = 0;
            $rule->active = 1;
            $rule->reduction_percent = $percent;
            // Not on products that are already discounted, and not together with another voucher.
            $rule->reduction_exclude_special = 1;
            $rule->cart_rule_restriction = 1;
            $rule->shop_restriction = Shop::isFeatureActive() && (int) $idShop > 0 ? 1 : 0;
            if (!$rule->add()) {
                self::release($idCustomer);

                return null;
            }
            if ($rule->shop_restriction && !$db->insert('cart_rule_shop', ['id_cart_rule' => (int) $rule->id, 'id_shop' => (int) $idShop])) {
                $rule->delete();
                self::release($idCustomer);

                return null;
            }
            $db->update(self::TABLE, ['id_cart_rule' => (int) $rule->id], '`id_customer` = ' . $idCustomer);

            return ['code' => $code, 'percent' => $percent, 'until' => $until];
        } catch (Exception $e) {
            self::release($idCustomer);
            PrestaShopLogger::addLog('socialpower voucher error: ' . $e->getMessage(), 2);

            return null;
        } catch (Throwable $e) {
            self::release($idCustomer);
            PrestaShopLogger::addLog('socialpower voucher error: ' . $e->getMessage(), 2);

            return null;
        }
    }

    /**
     * Free the row of a customer whose voucher could not be made, so that a later try can succeed.
     */
    private static function release($idCustomer)
    {
        Db::getInstance()->execute('DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE `id_customer` = ' . (int) $idCustomer . ' AND `id_cart_rule` = 0');
    }
}
