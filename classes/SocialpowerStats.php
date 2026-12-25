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
 * Share report: how often each share button was pressed, per day, network, page type and product.
 *
 * Nothing about the visitor is stored - no address, no cookie, no customer. A press of a button is
 * counted; whether the visitor then really posted something cannot be known and is not claimed.
 */
class SocialpowerStats
{
    const TABLE = 'socialpower_share';
    const KEEP_DAYS = 400;

    public static $pages = ['product', 'category', 'cms', 'index', 'other'];

    /**
     * Key of the shop that a count request must carry. It only keeps stray requests out.
     */
    public static function token($secret, $idShop)
    {
        return substr(md5($secret . '|socialpower-share|' . (int) $idShop), 0, 16);
    }

    public static function tokenMatches($given, $secret, $idShop)
    {
        $token = self::token($secret, $idShop);
        if (!is_string($given) || strlen($given) !== strlen($token)) {
            return false;
        }

        return function_exists('hash_equals') ? hash_equals($token, $given) : $token === $given;
    }

    public static function isBot($userAgent)
    {
        $userAgent = is_string($userAgent) ? $userAgent : '';

        return $userAgent === ''
            || preg_match('/bot|crawl|spider|slurp|headless|preview|monitor|lighthouse|curl|wget|python|scrapy/i', $userAgent) === 1;
    }

    /**
     * Page type of a front controller name.
     */
    public static function pageType($phpSelf)
    {
        $phpSelf = is_string($phpSelf) ? $phpSelf : '';

        return in_array($phpSelf, ['product', 'category', 'cms', 'index'], true) ? $phpSelf : 'other';
    }

    /**
     * A count request reduced to known values, or null when anything in it is unknown.
     *
     * @param array $networks keys of the networks the module knows
     */
    public static function clean($network, $page, $idProduct, array $networks)
    {
        if (!is_string($network) || !in_array($network, $networks, true)) {
            return null;
        }
        if (!is_string($page) || !in_array($page, self::$pages, true)) {
            return null;
        }
        if (!is_scalar($idProduct) || !preg_match('/^[0-9]{1,9}$/', (string) $idProduct)) {
            return null;
        }

        return ['network' => $network, 'page' => $page, 'id_product' => (int) $idProduct];
    }

    /**
     * Totals for the report from rows of the last 30 days.
     *
     * @param array $rows day, network, page, id_product, shares
     * @param string $today Y-m-d
     */
    public static function summarize(array $rows, $today)
    {
        $base = strtotime($today . ' 12:00:00 UTC');
        $days = [];
        for ($i = 13; $i >= 0; --$i) {
            $days[gmdate('Y-m-d', $base - $i * 86400)] = 0;
        }
        $from7 = gmdate('Y-m-d', $base - 6 * 86400);
        $from30 = gmdate('Y-m-d', $base - 29 * 86400);
        $out = ['today' => 0, 'd7' => 0, 'd30' => 0, 'networks' => [], 'pages' => [], 'products' => [], 'days' => $days, 'max' => 0];
        foreach ($rows as $row) {
            $day = isset($row['day']) ? (string) $row['day'] : '';
            $shares = isset($row['shares']) ? max(0, (int) $row['shares']) : 0;
            if ($shares === 0 || $day > $today || $day < $from30) {
                continue;
            }
            $out['d30'] += $shares;
            if ($day >= $from7) {
                $out['d7'] += $shares;
            }
            if ($day === $today) {
                $out['today'] += $shares;
            }
            if (isset($out['days'][$day])) {
                $out['days'][$day] += $shares;
            }
            foreach (['networks' => 'network', 'pages' => 'page'] as $group => $field) {
                $key = isset($row[$field]) ? (string) $row[$field] : '';
                $out[$group][$key] = (isset($out[$group][$key]) ? $out[$group][$key] : 0) + $shares;
            }
            $idProduct = isset($row['id_product']) ? (int) $row['id_product'] : 0;
            if ($idProduct > 0) {
                $out['products'][$idProduct] = (isset($out['products'][$idProduct]) ? $out['products'][$idProduct] : 0) + $shares;
            }
        }
        foreach (['networks', 'pages', 'products'] as $group) {
            arsort($out[$group]);
        }
        $out['products'] = array_slice($out['products'], 0, 10, true);
        $out['max'] = $out['days'] ? max($out['days']) : 0;

        return $out;
    }

    public static function createTable()
    {
        return (bool) Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_shop` INT UNSIGNED NOT NULL DEFAULT 0,
                `day` DATE NOT NULL,
                `network` VARCHAR(16) NOT NULL,
                `page` VARCHAR(16) NOT NULL,
                `id_product` INT UNSIGNED NOT NULL DEFAULT 0,
                `shares` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_shop`, `day`, `network`, `page`, `id_product`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8');
    }

    public static function dropTable()
    {
        return (bool) Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    public static function add($idShop, array $share, $day)
    {
        return (bool) Db::getInstance()->execute('INSERT INTO `' . _DB_PREFIX_ . self::TABLE . '`
            (`id_shop`, `day`, `network`, `page`, `id_product`, `shares`)
            VALUES (' . (int) $idShop . ', \'' . pSQL($day) . '\', \'' . pSQL($share['network']) . '\', \'' . pSQL($share['page']) . '\', '
            . (int) $share['id_product'] . ', 1)
            ON DUPLICATE KEY UPDATE `shares` = `shares` + 1');
    }

    public static function rows($idShop, $today)
    {
        $from = gmdate('Y-m-d', strtotime($today . ' 12:00:00 UTC') - 29 * 86400);
        $rows = Db::getInstance()->executeS('SELECT `day`, `network`, `page`, `id_product`, SUM(`shares`) AS shares
            FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE `day` >= \'' . pSQL($from) . '\'' . ((int) $idShop > 0 ? ' AND `id_shop` = ' . (int) $idShop : '') . '
            GROUP BY `day`, `network`, `page`, `id_product`');

        return is_array($rows) ? $rows : [];
    }

    public static function prune($today)
    {
        $before = gmdate('Y-m-d', strtotime($today . ' 12:00:00 UTC') - self::KEEP_DAYS * 86400);
        Db::getInstance()->execute('DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE `day` < \'' . pSQL($before) . '\'');
    }
}
