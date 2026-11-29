const {chromium}=require('playwright');
// Steuerung (Paket 4): Kennzahlen, Rentabilität, Kapazität, Preis-Rechner, Annahmen speichern. Synthetische Daten.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 let r=await p.goto(base+'/steuerung.php');ok(r.status()===200,'page 200');let main=await p.textContent('main');
 ok(main.includes('wiederkehrend / Monat')&&main.includes('Angebotsquote')&&main.includes('Reaktionszeit Meldungen')&&main.includes('Schlüsseldienst'),'kpis');ok(await p.locator('.ctl-kpis .dk').count()===8,'8 tiles');
 if(shots)await p.screenshot({path:shots+'/steuerung-kennzahlen.png',fullPage:true});
 await p.locator('.month-nav a[aria-label=Vormonat]').click();ok(/monat=\d{4}-\d{2}/.test(p.url()),'month nav');
 await p.getByRole('link',{name:'Rentabilität'}).click();main=await p.textContent('main');ok(main.includes('Lege zuerst deine Untergrenze fest'),'asks for floor');ok(await p.locator('#einstellungen[open]').count()===1,'settings open');
 await p.locator('[name=min_rate]').fill('38,00');await p.locator('[name=week_hours]').fill('30');await p.locator('#einstellungen').getByRole('button',{name:'Speichern'}).click();
 main=await p.textContent('main');ok(main.includes('Einstellungen gespeichert')&&main.includes('Untergrenze 38,00 €/Std.')&&!main.includes('Lege zuerst'),'floor saved');ok(p.url().includes('tab=rentabilitaet'),'stays on tab');
 if(shots)await p.screenshot({path:shots+'/steuerung-rentabilitaet.png',fullPage:true});
 await p.getByRole('link',{name:'Kapazität'}).click();main=await p.textContent('main');ok(/KW \d+/.test(main)&&main.includes('verplant von 30:00 h')&&await p.locator('.ctl-row').count()===4,'4 weeks');
 if(shots)await p.screenshot({path:shots+'/steuerung-kapazitaet.png',fullPage:true});
 await p.getByRole('link',{name:'Preis-Rechner'}).click();ok(await p.locator('[name=satz]').inputValue()==='38,00','rate prefilled');
 await p.locator('[name=min]').fill('45');await p.locator('[name=besuche]').fill('4,33');await p.locator('[name=fahrt]').fill('15');await p.getByRole('button',{name:'Berechnen'}).click();
 main=await p.textContent('.ctl-result');ok(main.includes('165,00 €')&&main.includes('4:20 h'),'price result '+main);
 if(shots)await p.screenshot({path:shots+'/steuerung-rechner.png',fullPage:true});
 ok(await p.locator('.side-areas a[href="steuerung.php"]').count()===1||await p.goto(base+'/index.php').then(()=>p.locator('.side-areas a[href="steuerung.php"]').count()).then(x=>x===1),'sidebar entry');
 await p.goto(base+'/suche.php?q=Rentab');ok((await p.textContent('main')).includes('Steuerung'),'search');await p.goto(base+'/more.php');ok(await p.locator('a[href="steuerung.php"]').count()>=1,'more');
 await p.goto(base+'/steuerung.php?tab=xyz&monat=2026-13');ok((await p.textContent('main')).includes('wiederkehrend'),'invalid params fall back');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const q=await m.newPage();q.on('pageerror',e=>errors.push(e.message));
 for(const t of ['kennzahlen','rentabilitaet','kapazitaet','rechner']){const x=await q.goto(base+'/steuerung.php?tab='+t);ok(x.status()===200&&await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px '+t);}
 if(shots)await q.goto(base+'/steuerung.php').then(()=>q.screenshot({path:shots+'/steuerung-handy.png',fullPage:true}));
 const anon=await b.newContext({ignoreHTTPSErrors:true});const ap=await anon.newPage();await ap.goto(base+'/steuerung.php');ok(!(await ap.textContent('body')).includes('wiederkehrend'),'needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('control browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
