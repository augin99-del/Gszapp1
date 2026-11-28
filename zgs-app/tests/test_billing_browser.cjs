const {chromium}=require('playwright');
// Abrechnungsliste (Schema 470): Vertrag aktiv mit Preis → erscheint im Monat → abhaken → CSV. Synthetische Daten.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
const ym=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Berlin'}).format(new Date()).slice(0,7);
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 await p.goto(base+'/abrechnung.php?monat='+ym);let main=await p.textContent('main');ok(main.includes('Für ')&&main.includes('nichts abzurechnen')||main.includes('keinen aktiven Vertrag'),'empty or warning at start');
 // zwei Verträge aktiv schalten
 await p.goto(base+'/vertraege.php');await p.getByRole('button',{name:/Entwürfe für .* ohne Vertrag anlegen/}).click();
 for(const [i,price] of [[0,'189,00'],[1,'240,00']]){await p.goto(base+'/vertraege.php?f=entwurf');await p.locator('.list > a').nth(i).click();const f=p.locator('form#daten');
  await f.locator('[name=client_name]').fill(i?'Erika Probe':'HV Alpha GmbH');await f.locator('[name=client_address]').fill('Weg 1\n33330 Gütersloh');await f.locator('[name=price]').fill(price);await f.locator('[name=starts_on]').fill(ym+'-01');if(!(await f.locator('[name=services]').inputValue()))await f.locator('[name=services]').fill('Treppenhausreinigung – wöchentlich');
  await f.getByRole('button',{name:'Speichern'}).click();await p.getByRole('button',{name:'Direkt als unterschrieben markieren'}).click();ok(await p.locator('.contract-head .pill',{hasText:'Aktiv'}).count()===1,'contract '+i+' active');}
 await p.goto(base+'/abrechnung.php?monat='+ym);main=await p.textContent('main');
 ok(main.includes('HV Alpha GmbH')&&main.includes('Erika Probe')&&main.includes('189,00 €')&&main.includes('240,00 €'),'both customers listed');ok(/2\s*Rechnungen offen/.test(main),'2 open');
 ok(await p.locator('.bill-card .pill',{hasText:'neu'}).count()>=2,'new badge');
 if(shots)await p.screenshot({path:shots+'/abrechnung.png',fullPage:true});
 await p.locator('.bill-card',{hasText:'HV Alpha GmbH'}).getByRole('button',{name:/In Lexware erstellt/}).click();main=await p.textContent('main');
 ok(main.includes('Abgehakt')&&await p.locator('.bill-card.is-done',{hasText:'HV Alpha GmbH'}).count()===1,'marked done');ok(main.includes('1/2'),'progress 1/2');
 await p.locator('.bill-card.is-done').getByRole('button',{name:'Zurücknehmen'}).click();ok(await p.locator('.bill-card.is-done').count()===0,'undo');
 const csv=await c.request.get(base+'/abrechnung.php?monat='+ym+'&format=csv');const t=await csv.text();ok(csv.status()===200&&/text\/csv/.test(csv.headers()['content-type'])&&t.includes('"HV Alpha GmbH"')&&t.includes('"189,00"')&&!t.includes('<html'),'csv');
 ok(await p.locator('.side-areas a[href="abrechnung.php"]').count()===1,'sidebar entry');await p.goto(base+'/suche.php?q=Abrech');ok((await p.textContent('main')).includes('Abrechnung'),'search');
 await p.goto(base+'/abrechnung.php?monat=2026-13');ok((await p.textContent('main')).includes('Abrechnung'),'invalid month falls back');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const q=await m.newPage();q.on('pageerror',e=>errors.push(e.message));
 const r=await q.goto(base+'/abrechnung.php?monat='+ym);ok(r.status()===200&&await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px');if(shots)await q.screenshot({path:shots+'/abrechnung-handy.png',fullPage:true});
 const anon=await b.newContext({ignoreHTTPSErrors:true});ok((await anon.request.get(base+'/abrechnung.php?format=csv')).status()===403,'csv needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('billing browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
