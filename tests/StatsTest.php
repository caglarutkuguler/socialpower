<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *
 * Guards the 3.2.0 share report and thank-you voucher. Runs without PrestaShop:
 * `php tests/StatsTest.php`. The parts that need the shop (tables, cart rule) are checked
 * against the source here and for real in the lab.
 */
if (!defined('_PS_VERSION_')) {
    if (PHP_SAPI !== 'cli') {
        exit;
    }
    define('_PS_VERSION_', '8.1.0');
}

class Configuration
{
    public static $store = [];

    public static function get($key)
    {
        return isset(self::$store[$key]) ? self::$store[$key] : false;
    }
}

require_once dirname(__FILE__) . '/../classes/SocialpowerStats.php';
require_once dirname(__FILE__) . '/../classes/SocialpowerReward.php';

$pass = 0;
$fail = 0;
function check($label, $ok)
{
    global $pass, $fail;
    if ($ok) {
        ++$pass;
    } else {
        ++$fail;
        echo 'FAIL ' . $label . PHP_EOL;
    }
}

$root = dirname(__FILE__) . '/..';
$networks = ['facebook', 'x', 'whatsapp', 'pinterest', 'linkedin', 'telegram', 'reddit', 'email', 'copy', 'native'];

// --- keys
$key = SocialpowerStats::token('secret', 1);
check('shop key is 16 hex', preg_match('/^[0-9a-f]{16}$/', $key) === 1);
check('shop key matches', SocialpowerStats::tokenMatches($key, 'secret', 1));
check('shop key of another shop', !SocialpowerStats::tokenMatches($key, 'secret', 2));
check('shop key of another secret', !SocialpowerStats::tokenMatches($key, 'other', 1));
check('shop key array', !SocialpowerStats::tokenMatches([$key], 'secret', 1));
check('shop key empty', !SocialpowerStats::tokenMatches('', 'secret', 1));
$rk = SocialpowerReward::token('secret', 1, 7);
check('customer key is 20 hex', preg_match('/^[0-9a-f]{20}$/', $rk) === 1);
check('customer key matches', SocialpowerReward::tokenMatches($rk, 'secret', 1, 7));
check('customer key of another customer', !SocialpowerReward::tokenMatches($rk, 'secret', 1, 8));
check('customer key of another shop', !SocialpowerReward::tokenMatches($rk, 'secret', 2, 7));
check('customer key is not the shop key', $rk !== $key && !SocialpowerReward::tokenMatches($key, 'secret', 1, 7));
check('customer key false', !SocialpowerReward::tokenMatches(false, 'secret', 1, 7));

// --- bots
foreach (['', 'Googlebot/2.1', 'curl/8.0', 'python-requests/2', 'HeadlessChrome', 'facebookexternalhit preview', null, []] as $agent) {
    check('bot ' . json_encode($agent), SocialpowerStats::isBot($agent));
}
check('browser is no bot', !SocialpowerStats::isBot('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1'));

// --- page types
foreach (['product' => 'product', 'category' => 'category', 'cms' => 'cms', 'index' => 'index', 'cart' => 'other', '' => 'other'] as $in => $out) {
    check('page type ' . $in, SocialpowerStats::pageType($in) === $out);
}
check('page type null', SocialpowerStats::pageType(null) === 'other');

// --- clean
check('clean ok', SocialpowerStats::clean('facebook', 'product', '12', $networks) === ['network' => 'facebook', 'page' => 'product', 'id_product' => 12]);
check('clean native', SocialpowerStats::clean('native', 'index', '0', $networks) !== null);
foreach ([
    ['myspace', 'product', '1'], ['facebook', 'checkout', '1'], ['facebook', 'product', '-1'], ['facebook', 'product', '1 OR 1=1'],
    ['facebook', 'product', '1.5'], ['facebook', 'product', '1234567890'], [['facebook'], 'product', '1'], ['facebook', ['product'], '1'],
    ['facebook', 'product', ['1']], ['', 'product', '1'], ["facebook'", 'product', '1'], ['facebook', 'product', ''],
] as $bad) {
    check('clean refuses ' . json_encode($bad), SocialpowerStats::clean($bad[0], $bad[1], $bad[2], $networks) === null);
}

// --- summary
$today = '2026-12-26';
$rows = [
    ['day' => '2026-12-26', 'network' => 'facebook', 'page' => 'product', 'id_product' => 5, 'shares' => 3],
    ['day' => '2026-12-26', 'network' => 'native', 'page' => 'index', 'id_product' => 0, 'shares' => 2],
    ['day' => '2026-12-20', 'network' => 'facebook', 'page' => 'product', 'id_product' => 9, 'shares' => 4],
    ['day' => '2026-12-19', 'network' => 'x', 'page' => 'product', 'id_product' => 5, 'shares' => 1],
    ['day' => '2026-11-27', 'network' => 'x', 'page' => 'cms', 'id_product' => 0, 'shares' => 10],
    ['day' => '2026-11-26', 'network' => 'x', 'page' => 'cms', 'id_product' => 0, 'shares' => 99],
    ['day' => '2026-12-27', 'network' => 'x', 'page' => 'cms', 'id_product' => 0, 'shares' => 99],
    ['day' => '2026-12-25', 'network' => 'x', 'page' => 'cms', 'id_product' => 0, 'shares' => -5],
    ['day' => '2026-12-25'],
];
$s = SocialpowerStats::summarize($rows, $today);
check('today', $s['today'] === 5);
check('7 days', $s['d7'] === 9);
check('30 days', $s['d30'] === 20);
check('14 day keys', count($s['days']) === 14 && array_keys($s['days'])[13] === $today && array_keys($s['days'])[0] === '2026-12-13');
check('14 day values', $s['days']['2026-12-26'] === 5 && $s['days']['2026-12-20'] === 4 && $s['days']['2026-12-19'] === 1 && array_sum($s['days']) === 10);
check('max', $s['max'] === 5);
check('networks sorted', $s['networks'] === ['x' => 11, 'facebook' => 7, 'native' => 2]);
check('pages', $s['pages'] === ['cms' => 10, 'product' => 8, 'index' => 2]);
check('products', $s['products'] === [5 => 4, 9 => 4] || $s['products'] === [9 => 4, 5 => 4]);
$empty = SocialpowerStats::summarize([], $today);
check('empty', $empty['d30'] === 0 && $empty['max'] === 0 && count($empty['days']) === 14 && $empty['products'] === []);
$many = [];
for ($i = 1; $i <= 15; ++$i) {
    $many[] = ['day' => $today, 'network' => 'x', 'page' => 'product', 'id_product' => $i, 'shares' => $i];
}
$top = SocialpowerStats::summarize($many, $today);
check('ten products at most', count($top['products']) === 10 && array_keys($top['products'])[0] === 15);

// --- voucher settings
check('voucher off without setting', !SocialpowerReward::isEnabled());
check('default percent', SocialpowerReward::percent() === 5);
check('default days', SocialpowerReward::days() === 14);
Configuration::$store = ['SP_COUPON' => '1', 'SP_COUPON_PERCENT' => '80', 'SP_COUPON_DAYS' => '0'];
check('voucher on', SocialpowerReward::isEnabled());
check('percent over the limit falls back', SocialpowerReward::percent() === 5);
check('days under the limit fall back', SocialpowerReward::days() === 14);
Configuration::$store = ['SP_COUPON_PERCENT' => '50', 'SP_COUPON_DAYS' => '365'];
check('limits themselves are fine', SocialpowerReward::percent() === 50 && SocialpowerReward::days() === 365);
check('clamp text', SocialpowerReward::clamp('abc', 1, 50, 5) === 5);
$codes = [];
for ($i = 0; $i < 50; ++$i) {
    $codes[SocialpowerReward::newCode()] = true;
}
check('codes differ', count($codes) === 50);
check('code form', preg_match('/^SHARE[0-9A-F]{10}$/', key($codes)) === 1);

// --- source: the rules that only the shop can run
$reward = file_get_contents($root . '/classes/SocialpowerReward.php');
$module = file_get_contents($root . '/socialpower.php');
$controller = file_get_contents($root . '/controllers/front/share.php');
$js = file_get_contents($root . '/views/js/front.js');
$tpl = file_get_contents($root . '/views/templates/hook/share.tpl');
check('no Tools::getBytes (gone from PrestaShop 9)', strpos($reward . $module . $controller, 'Tools::getBytes') === false);
check('voucher tied to the customer', strpos($reward, '$rule->id_customer = $idCustomer;') !== false);
check('voucher for one order', strpos($reward, '$rule->quantity = 1;') !== false && strpos($reward, '$rule->quantity_per_user = 1;') !== false);
check('voucher not combinable', strpos($reward, '$rule->cart_rule_restriction = 1;') !== false);
check('voucher not on discounted products', strpos($reward, '$rule->reduction_exclude_special = 1;') !== false);
check('voucher not highlighted', strpos($reward, '$rule->highlight = 0;') !== false);
check('one per customer by primary key', strpos($reward, 'PRIMARY KEY (`id_customer`)') !== false && strpos($reward, 'INSERT IGNORE') !== false);
check('Throwable caught', strpos($reward, 'catch (Throwable $e)') !== false);
check('controller POST only', strpos($controller, "\$_SERVER['REQUEST_METHOD'] !== 'POST'") !== false);
check('controller needs a logged-in customer', strpos($controller, '$customer->isLogged()') !== false);
check('controller checks the customer key', strpos($controller, 'SocialpowerReward::tokenMatches(') !== false);
check('controller counts only when on', strpos($controller, "Configuration::get('SP_STATS')") !== false);
check('both features off by default', strpos($module, "'SP_STATS'         => 0,") !== false && strpos($module, "'SP_COUPON'        => 0,") !== false);
check('uninstall drops both tables', strpos($module, 'SocialpowerStats::dropTable();') !== false && strpos($module, 'SocialpowerReward::dropTable();') !== false);
check('install makes both tables', strpos($module, 'SocialpowerStats::createTable() && SocialpowerReward::createTable()') !== false);
check('no address without a feature', strpos($module, 'if (!$stats && !$coupon) {') !== false);
check('offer asks for disclosure', strpos($module, 'Please say in your post that you received a discount for sharing.') !== false);
check('floating bar never asks for a voucher', strpos($tpl, "{if \$sp.reward_key && \$sp.mode != 'floating'}\r\n     data-reward=") !== false || strpos($tpl, "{if \$sp.reward_key && \$sp.mode != 'floating'}\n     data-reward=") !== false);
check('js sends nothing without an address', strpos($js, "if (!url) {") !== false);
check('js reports a native share only when completed', strpos($js, 'navigator.share({ title: data.title, url: data.url }).then(') !== false);
check('js loads no third party', preg_match('/<script|import\s*\(|createElement\(.script/', $js) === 0);
$upgrade = file_get_contents($root . '/upgrade/upgrade-3.2.0.php');
check('upgrade keeps features off', strpos($upgrade, "'SP_STATS' => 0, 'SP_COUPON' => 0") !== false);
check('version 3.2.0', strpos($module, "\$this->version = '3.2.0';") !== false && strpos(file_get_contents($root . '/config.xml'), '3.2.0') !== false);

echo $pass . ' passed, ' . $fail . ' failed' . PHP_EOL;
exit($fail ? 1 : 0);
