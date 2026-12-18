const assert = require('node:assert/strict');
const {spawnSync,execFileSync} = require('node:child_process');
if (process.env.CI || spawnSync('php',['-v']).status===0) {
  execFileSync('php',['-r',`
    require "panel/lib/price.php";
    $now = time();
    $cache = ['fetched_unix'=>$now,'assets'=>['gold21'=>['toman'=>123456], 'parsian100'=>['toman'=>200,'updated'=>gmdate('c',$now)]]];
    $html = '<!--price:gold21--><strong id="asset-price">در حال دریافت…</strong>';
    if (!str_contains(price_initial($html,$cache,$now),'۱۲۳٬۴۵۶')) exit(1);
    if (price_row($cache,'parsian50',$now)['value'] != 100) exit(2);
    if (price_initial($html,$cache,$now+3601) !== $html) exit(3);
    if (price_row($cache,'parsian100',$now+7201)) exit(4);
    if (price_row(['carried'=>['gold21']]+$cache,'gold21',$now)) exit(5);
    if (price_initial($html,[],$now) !== $html) exit(6);
  `]);
}
