const {chromium}=require("playwright"),fs=require("fs"),assert=require("node:assert/strict");
(async()=>{const b=await chromium.launch({channel:'chrome',headless:true});try{
for(const width of [390,1440,920,320]){
 const p=await b.newPage({viewport:{width,height:800}});p.setDefaultTimeout(4500);
 if(!process.argv[2])await p.route('**/*',r=>{
 let k=new URL(r.request().url()).pathname;
 if(k==='/')return r.fulfill({path:'_site/index.html'});
 if(k.startsWith('/assets/') && fs.existsSync('.'+k)) return r.fulfill({path:'.'+k});
 return r.abort()});
 await p.goto('https://tabdex.ir/',{waitUntil:'domcontentloaded',timeout:30000});
 if(width<=900)await p.click('#menu-toggle');
 const menus=p.locator('.market-menu');assert.equal(await menus.count(),5);
 for(let i=0;i<5;i++){
 let m=menus.nth(i);await m.locator('summary').click();
 assert.equal(await m.locator('a:visible').count(),6);
 assert.equal(await p.locator('.market-menu[open]').count(),1);
 let box=await m.locator('div').boundingBox();assert(box.x>=0&&box.x+box.width<=width,JSON.stringify(box));
 await p.keyboard.press('Escape');assert.equal(await p.locator('.market-menu[open]').count(),0);
 }
 console.log(width,await p.locator('header.site-header').first().evaluate(h=>[h.scrollWidth,h.clientWidth,h.offsetHeight]));await p.close();
}
}finally{await b.close()}})()
