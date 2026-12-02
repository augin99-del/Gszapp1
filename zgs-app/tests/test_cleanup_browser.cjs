const {chromium}=require('playwright');
// Aufräum-Paket: Seitenleiste in Gruppen, „Heute“ nach Dringlichkeit, Einrichtung, Hilfe + Helfer-Anleitung. Synthetische Daten.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 const labels=await p.locator('.side-label').allTextContents();ok(['Kunden & Vertrieb','Objekte & Schließtechnik','Team & Firma'].every(x=>labels.some(l=>l.trim().toLowerCase()===x.toLowerCase())),'nav groups '+labels.join('|'));
 ok(await p.locator('.side-nav > a').count()===6,'main nav unchanged');ok(await p.locator('.side-areas a').count()===14,'all 14 areas still there');ok(await p.locator('.side-help a[href="einrichtung.php"]').count()===1&&await p.locator('.side-help a[href="hilfe.php"]').count()===1,'help links');
 let main=await p.textContent('main');ok(main.includes('Braucht Aufmerksamkeit')&&await p.locator('.att-group').count()>=1,'grouped attention');ok(await p.locator('.att',{hasText:'Einrichtung:'}).count()===1,'setup hint on Heute');
 ok(await p.locator('.att-group.att-info + .att-list .att',{hasText:'Einrichtung:'}).count()===1,'setup hint is info');
 if(shots)await p.screenshot({path:shots+'/heute.png',fullPage:true});
 await p.locator('.att-more',{has:p.locator('.att',{hasText:'Einrichtung:'})}).locator('summary').click();await p.locator('.att',{hasText:'Einrichtung:'}).click();ok(p.url().includes('einrichtung.php'),'to setup');main=await p.textContent('main');ok(/\d+ von \d+ erledigt/.test(main)&&main.includes('Wecker läuft')&&await p.locator('.setup-list li').count()>=12,'setup list');
 ok(await p.locator('.setup-list li:not(.ok) a.btn').count()>=1,'fix links');if(shots)await p.screenshot({path:shots+'/einrichtung.png',fullPage:true});
 await p.getByRole('button',{name:'Hinweis auf „Heute“ ausblenden'}).click();await p.goto(base+'/index.php');ok(await p.locator('.att',{hasText:'Einrichtung:'}).count()===0,'hidden on Heute');
 await p.goto(base+'/einrichtung.php');await p.getByRole('button',{name:'Hinweis auf „Heute“ wieder anzeigen'}).click();await p.goto(base+'/index.php');ok(await p.locator('.att',{hasText:'Einrichtung:'}).count()===1,'shown again');
 await p.goto(base+'/hilfe.php');main=await p.textContent('main');ok(['Heute','Schlüsseldienst / Türöffnung','Team','Vertrieb','Firma, Sicherung & Technik'].every(x=>main.includes(x))&&await p.locator('.help section.card').count()>=12,'help sections');
 if(shots)await p.screenshot({path:shots+'/hilfe.png',fullPage:true});
 await p.locator('a',{hasText:'Anleitung für Helfer'}).click();main=await p.textContent('main');ok(main.includes('/helfer.php')&&main.includes('Start')&&main.includes('Mangel melden')&&main.includes('Winterdienst'),'helper guide');
 await p.goto(base+'/suche.php?q=Hilfe');ok((await p.textContent('main')).includes('Hilfe'),'search');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const q=await m.newPage();q.on('pageerror',e=>errors.push(e.message));
 for(const u of ['index.php','einrichtung.php','hilfe.php','hilfe.php?teil=helfer']){const x=await q.goto(base+'/'+u);ok(x.status()===200&&await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px '+u);}
 if(shots)await q.goto(base+'/hilfe.php?teil=helfer').then(()=>q.screenshot({path:shots+'/helfer-anleitung-handy.png',fullPage:true}));
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('cleanup browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
