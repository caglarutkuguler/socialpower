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
 * 3.2.0: tables of the share report and of the thank-you voucher. Both features stay off until
 * the merchant turns them on; only "device share menu first on phones" is on from the start.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_3_2_0($module)
{
    require_once dirname(__FILE__) . '/../classes/SocialpowerStats.php';
    require_once dirname(__FILE__) . '/../classes/SocialpowerReward.php';

    foreach (['SP_NATIVE_FIRST' => 1, 'SP_STATS' => 0, 'SP_COUPON' => 0, 'SP_COUPON_PERCENT' => 5, 'SP_COUPON_DAYS' => 14] as $key => $value) {
        if (Configuration::get($key) === false) {
            Configuration::updateValue($key, $value);
        }
    }

    return SocialpowerStats::createTable() && SocialpowerReward::createTable();
}
