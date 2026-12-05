const {chromium}=require('playwright');
// Schließanlagen (Schema 500): Anlage, Zylinder, Schlüssel, Schließplan, Nachbestellung, Mieterwechsel → Angebot, Rundum-Vorlage. Synthetische Daten.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 await p.goto(base+'/schliessanlage.php');await p.locator('.list a').first().click();await p.waitForURL(/objekt=\d+/);const pid=new URL(p.url()).searchParams.get('objekt');
 const af=p.locator('#anlage form');ok(await af.locator('[name=manufacturer]').inputValue()==='BKS','BKS default');await af.locator('[name=system_no]').fill('12345-AB');await af.getByRole('button',{name:'Speichern'}).click();ok((await p.textContent('main')).includes('Anlage gespeichert'),'system saved');
 for(const d of ['Haustür','Keller','Whg. 3']){await p.locator('#zylinder summary').click();const f=p.locator('#zylinder form').last();await f.locator('[name=door]').fill(d);await f.getByRole('button',{name:'Hinzufügen'}).click();}
 for(const [k,l] of [['GHS','Hausmeister'],['W3','Whg. 3']]){await p.locator('#schluessel summary').click();const f=p.locator('#schluessel form').last();await f.locator('[name=key_no]').fill(k);await f.locator('[name=label]').fill(l);await f.getByRole('button',{name:'Hinzufügen'}).click();}
 ok(await p.locator('table.plan tbody tr').count()===2&&await p.locator('table.plan thead th').count()===4,'matrix 2×3');
 const boxes=p.locator('table.plan tbody tr').first().locator('input[type=checkbox]');for(let i=0;i<3;i++)await boxes.nth(i).check();const r2=p.locator('table.plan tbody tr').nth(1).locator('input[type=checkbox]');await r2.nth(0).check();await r2.nth(2).check();
 await p.locator('#plan').getByRole('button',{name:'Schließplan speichern'}).click();ok((await p.textContent('main')).includes('5 Kreuze'),'matrix saved');
 if(shots)await p.screenshot({path:shots+'/schliessanlage.png',fullPage:true});
 const plan=await c.request.get(base+'/schliessanlage.php?objekt='+pid+'&pdf=plan');ok(plan.status()===200&&(await plan.body()).subarray(0,4).toString()==='%PDF','plan pdf');
 await p.locator('#bestellungen summary').click();const of=p.locator('#bestellungen form').first();await of.locator('[name^="key_qty"]').nth(1).fill('2');await of.locator('[name=ordered_by]').fill('HV, Frau Muster');await of.locator('[name=card_checked]').check();await of.getByRole('button',{name:'Nachbestellung anlegen'}).click();
 ok((await p.textContent('main')).includes('Nachbestellung angelegt')&&(await p.textContent('#bestellungen')).includes('2× Schlüssel W3'),'order created');
 const bs=await c.request.get(base+'/schliessanlage.php'+(await p.locator('#bestellungen a',{hasText:'Bestellschein'}).first().getAttribute('href')).replace(/&amp;/g,'&'));ok(bs.status()===200&&(await bs.body()).subarray(0,4).toString()==='%PDF','order pdf');
 await p.locator('#bestellungen').getByRole('button',{name:'Beim Händler bestellt'}).click();await p.locator('#bestellungen').getByRole('button',{name:'Geliefert'}).click();await p.locator('#bestellungen [name=handed_to]').fill('Mieter Whg. 3');await p.locator('#bestellungen').getByRole('button',{name:'Übergeben'}).click();
 ok(await p.locator('#bestellungen .pill',{hasText:'Übergeben'}).count()===1,'order handed over');
 const mw=p.locator('#mieterwechsel form').first();await mw.locator('[name=unit]').fill('Whg. 3');await mw.locator('[name=day]').fill('2026-12-15');await mw.getByRole('button',{name:'Angebot vorbereiten'}).click();await p.waitForURL(/angebot\.php\?id=\d+/);
 ok((await p.locator('[name="items[0][t]"]').inputValue()).includes('Endreinigung Wohnung Whg. 3')&&(await p.locator('[name="items[1][t]"]').inputValue()).includes('Zylindertausch'),'move-out offer');
 await p.goto(base+'/angebote.php');await p.getByRole('button',{name:'+ Rundum-Paket für Hausverwaltung'}).click();await p.waitForURL(/angebot\.php/);ok((await p.textContent('main')).includes('Rundum-Paket angelegt')&&(await p.locator('[name="items[3][t]"]').inputValue()).includes('Winterdienst'),'rundum template');
 await p.goto(base+'/property.php?id='+pid);ok(await p.locator('#schluessel a',{hasText:'Schließanlage'}).count()===1,'property link');
 await p.goto(base+'/suche.php?q=Schlie%C3%9F');ok((await p.textContent('main')).includes('Schließanlagen'),'search');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const q=await m.newPage();q.on('pageerror',e=>errors.push(e.message));
 for(const path of ['/schliessanlage.php','/schliessanlage.php?objekt='+pid]){const r=await q.goto(base+path);ok(r.status()===200&&await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px '+path);}
 const anon=await b.newContext({ignoreHTTPSErrors:true});ok((await anon.request.get(base+'/schliessanlage.php?objekt='+pid+'&pdf=plan')).status()===403,'plan needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('lock systems browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
