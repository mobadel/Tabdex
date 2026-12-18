const assert = require('node:assert/strict');
const {spawnSync,execFileSync} = require('node:child_process');
if (process.env.CI || spawnSync('php',['-v']).status===0) {
  execFileSync('php',['-r',`
    require "panel/lib/price.php";
    $now = time();
    $cache = ['fetched_unix'=>$now,'assets'=>['gold21'=>['toman'=>123456], 'parsian100'=>['toman'=>200,'updated'=>gmdate('c',$now)]]];
    $html = '<!--price:gold21--><strong id="asset-price">در حال دریافت…</strong>';
    if (!str_contains(price_initial($html,$cache,$now),'۱۲۳٬۴۵۶')) exit(1);
    $cache['assets']['goldounce'] = ['toman'=>100000, 'usd'=>42.5];
    $ounce = price_initial('<!--rate:ounce--><!--price:goldounce--><strong id="asset-price">در حال دریافت…</strong><small id="asset-unit">تومان</small>', $cache, $now);
    if (!str_contains($ounce,'۴۲٫۵۰ دلار') || !str_contains($ounce,'id="asset-unit">دلار') || substr_count($ounce,'۴۲٫۵۰') !== 2) exit(11);
    $rows = price_initial("<!--rate:parsian50--><!--rate:gold21-->",$cache,$now);
    if (!str_contains($rows,"۱۰۰ تومان") || !str_contains($rows,"۱۲۳٬۴۵۶ تومان")) exit(9);
    if (price_initial("<!--rate:gold21-->",$cache,$now+4000) !== "") exit(10);
    if (price_row($cache,'parsian50',$now)['value'] != 100) exit(2);
    if (!str_contains(price_initial($html,$cache,$now),'۸۷٫۵۰٪')) exit(7);
    if (!str_contains(price_initial('<!--price:parsian50-->',$cache,$now),'۳۷٫۵۰')) exit(8);
    if (str_contains(price_initial($html,$cache,$now+3601),'۱۲۳٬۴۵۶')) exit(3);
    if (price_row($cache,'parsian100',$now+7201)) exit(4);
    if (price_row(['carried'=>['gold21']]+$cache,'gold21',$now)) exit(5);
    if (!str_contains(price_initial($html,[],$now),"در حال دریافت")) exit(6);
  `]);
}
