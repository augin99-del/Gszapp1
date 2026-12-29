const {chromium}=require('playwright');
// Vertrieb (Schema 520): HV-Liste importieren, Kontakt festhalten, Mail-Vorlage, Angebot, Empfehlung, Bewertungen, Preisanpassung. Synthetische Daten.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));p.on('dialog',d=>d.accept());
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 let r=await p.goto(base+'/vertrieb.php');ok(r.status()===200&&(await p.textContent('main')).includes('Noch keine Hausverwaltungen'),'empty list');ok(await p.locator('.side-areas a[href="vertrieb.php"]').count()===1,'sidebar');
 await p.locator('summary',{hasText:'Liste aus Excel einfügen'}).click();await p.locator('[name=rows]').fill('HV Alpha GmbH;Frau Muster;05241 1;alpha@example.invalid;Gütersloh;40\nHV Beta;;;;Verl;12\nHV Alpha GmbH;;;;Gütersloh;');await p.getByRole('button',{name:'Übernehmen'}).click();
 let main=await p.textContent('main');ok(main.includes('2 übernommen, 1 schon vorhanden'),'import');ok(main.includes('Diese Woche dran')&&await p.locator('.sales-week .list a').count()===2,'week');
 if(shots)await p.screenshot({path:shots+'/vertrieb.png',fullPage:true});
 await p.locator('.sales-week .list a',{hasText:'HV Alpha GmbH'}).click();ok(p.url().includes('interessent.php?id='),'detail');
 await p.locator('#kontakt [name=kind]').selectOption('anruf');await p.locator('#kontakt [name=text]').fill('Vertrag läuft bis Juni, im April melden');await p.locator('#kontakt').getByRole('button',{name:'Festhalten'}).click();
 main=await p.textContent('main');ok(main.includes('Festgehalten')&&main.includes('Kontaktiert')&&main.includes('Wiedervorlage')&&main.includes('im April melden'),'logged');
 if(shots)await p.screenshot({path:shots+'/interessent.png',fullPage:true});
 await p.getByRole('button',{name:'Mail: Vorstellung'}).click();ok(p.url().includes('compose.php?draft='),'intro draft');ok((await p.locator('[name=body]').inputValue()).includes('Guten Tag Frau Muster'),'draft body');
 await p.goBack();await p.reload();await p.getByRole('button',{name:'Angebot erstellen'}).click();ok(p.url().includes('angebot.php?id='),'offer');ok((await p.locator('[name=client_name]').inputValue())==='HV Alpha GmbH','offer prefilled');
 // Schlüsseldienst: Startplan → Kontakte und Aufgaben, Gerichtsvollzieher anlegen, Brief
 await p.goto(base+'/vertrieb.php?tab=schluesseldienst');if(shots)await p.screenshot({path:shots+'/startplan.png',fullPage:true});await p.getByRole('button',{name:'Kontakte und Aufgaben anlegen'}).click();main=await p.textContent('main');ok(main.includes('6 Kontakte und 7 Aufgaben angelegt')&&main.includes('DRK Hausnotruf')&&await p.locator('#startplan').count()===0,'outreach start');
 await p.locator('#neuer-kontakt summary').click();await p.locator('#neuer-kontakt [name=name]').fill('OGV Test');await p.locator('#neuer-kontakt [name=contact_name]').fill('Frau Test');await p.locator('#neuer-kontakt [name=email]').fill('gv@example.invalid');await p.locator('#neuer-kontakt').getByRole('button',{name:'Eintragen'}).click();
 ok(p.url().includes('interessent.php?id=')&&await p.getByRole('button',{name:'Mail: Vorstellung'}).count()===0,'bailiff created');const brief=await c.request.get(base+'/'+(await p.locator('a',{hasText:'Brief (PDF)'}).getAttribute('href')));ok(brief.status()===200&&(await brief.body()).slice(0,4).toString()==='%PDF','letter pdf');
 if(shots)await p.screenshot({path:shots+'/gv.png',fullPage:true});
 await p.goto(base+'/vertrieb.php?tab=schluesseldienst');ok((await c.request.get(base+'/anschreiben_pdf.php')).status()===200,'all letters');if(shots)await p.screenshot({path:shots+'/schluesseldienst.png',fullPage:true});
 // Empfehlung
 await p.goto(base+'/vertrieb.php?tab=empfehlungen');await p.locator('#neu [name=referrer_name]').fill('Herr Nachbar');await p.locator('#neu [name=referrer_phone]').fill('0176 4440001');await p.locator('#neu [name=referred_name]').fill('Familie Neu');await p.locator('#neu').getByRole('button',{name:'Eintragen'}).click();
 main=await p.textContent('main');ok(main.includes('Empfehlung eingetragen')&&main.includes('Herr Nachbar → Familie Neu'),'referral');ok(await p.locator('a[href^="https://wa.me/49176"]').count()===1,'thank whatsapp');
 await p.getByRole('button',{name:'Danke gesagt'}).click();ok((await p.textContent('main')).includes('bedankt'),'thanked');
 await p.goto(base+'/vertrieb.php?tab=bewertungen');ok((await p.textContent('main')).includes('Bewertung'),'reviews tab');
 await p.goto(base+'/vertrieb.php?tab=preise');main=await p.textContent('main');ok(main.includes('Neuer Preis-Lauf')||main.includes('Keine aktiven Unternehmer-Verträge'),'price tab');
 if(main.includes('Neuer Preis-Lauf')){await p.locator('[name=percent]').fill('3,5');await p.getByRole('button',{name:'Lauf anlegen'}).click();main=await p.textContent('main');ok(main.includes('Preis-Lauf angelegt')&&main.includes('+3,50 %'),'run');
  const pdf=await c.request.get(base+'/'+(await p.locator('a',{hasText:'Alle Briefe (PDF)'}).getAttribute('href')));ok(pdf.status()===200&&(await pdf.body()).slice(0,4).toString()==='%PDF','letters pdf');if(shots)await p.screenshot({path:shots+'/preisanpassung.png',fullPage:true});
  await p.getByRole('button',{name:'Lauf löschen'}).click();ok((await p.textContent('main')).includes('Preis-Lauf gelöscht'),'run deleted');}
 await p.goto(base+'/suche.php?q=Preisanpassung');ok((await p.textContent('main')).includes('Preisanpassung'),'search');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const q=await m.newPage();q.on('pageerror',e=>errors.push(e.message));
 for(const u of ['vertrieb.php','vertrieb.php?tab=schluesseldienst','vertrieb.php?tab=bewertungen','vertrieb.php?tab=preise','vertrieb.php?tab=empfehlungen']){const x=await q.goto(base+'/'+u);ok(x.status()===200&&await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px '+u);}
 await q.goto(base+'/vertrieb.php');await q.locator('.list a').first().click();ok(await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px detail');if(shots)await q.screenshot({path:shots+'/interessent-handy.png',fullPage:true});
 const anon=await b.newContext({ignoreHTTPSErrors:true});ok((await anon.request.get(base+'/preisbrief_pdf.php?run=1')).status()===403,'pdf needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('sales browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
