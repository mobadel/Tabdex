const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {spawnSync, execFileSync} = require('node:child_process');
const root = fs.mkdtempSync(path.join(require('node:os').tmpdir(), 'tabdex-rates-'));
try {
  const panel = fs.readFileSync('panel/.htaccess','utf8');
  assert.match(panel, /<FilesMatch "\^\(\?!render\\\.php\$\)\.\+">\s*Header set X-Robots-Tag/);
  const render = fs.readFileSync('panel/render.php','utf8');
  assert.ok(render.includes("if (isset($_GET['cms_preview'])) {"));
  assert.match(render, /X-Robots-Tag: noindex, nofollow'\);\s*header\('Cache-Control: no-store/);
  const php = spawnSync('php',['-v']);
  if (php.status !== 0 && !process.env.CI) console.log('PHP runtime checks deferred to CI');
  else {
    assert.equal(php.status, 0);
    fs.mkdirSync(path.join(root,'api/cache'),{recursive:true});
    fs.copyFileSync('api/amount.php',path.join(root,'api/amount.php'));
    const now = Math.floor(Date.now()/1000);
    const rates = {fetched_unix:now,assets:{amd:{toman:250},usd:{toman:100000}}};
    function run(cache,from='amd',to='irt',amount='10000') {
      const pair = from+'-to-'+to;
      const dir = path.join(root,'convert',pair);
      fs.mkdirSync(dir,{recursive:true});
      fs.writeFileSync(path.join(dir,'amount-'+amount+'.html'), 'converter<!--quote:'+from+':'+to+'-->');
      fs.writeFileSync(path.join(root,'api/cache/rates.json'), JSON.stringify(cache));
      return execFileSync('php',['-r','$_SERVER["REQUEST_URI"]=$argv[1]; require "api/amount.php";','/convert/'+pair+'/?amount='+amount],{cwd:root,encoding:'utf8'});
    }
    assert.match(run(rates), /۲٬۵۰۰٬۰۰۰ تومان/);
    assert.match(run(rates,'irt','amd','1000'), /۴ AMD/);
    assert.match(run(rates,'usd','amd','0.5'), /۲۰۰ AMD/);
    assert.match(run({...rates,assets:{jpy:{toman:60000}}},'jpy','irt','2'),
      /۲۰۰ ین ژاپن ≈ <strong>۱۲۰٬۰۰۰ تومان/);
    assert.match(run({...rates,assets:{gold18:{toman:5000000}}},'gold18','irt','0.5'),
      /۰٫۵ گرم طلای ۱۸ عیار ≈ <strong>۲٬۵۰۰٬۰۰۰ تومان/);
    for(const cache of [null,{}, {...rates,stale:true},{...rates,carried:['amd']},{...rates,fetched_unix:now-3700},{...rates,assets:{amd:{toman:0}}}]) {
      const output=run(cache);
      assert.ok(output.startsWith('converter') && !output.includes('initial-quote'));
    }
  }
} finally {fs.rmSync(root,{recursive:true,force:true});}
