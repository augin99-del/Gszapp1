const {chromium}=require('playwright');
// Firma (Schema 530): Fristen aus Vorlage mit Dokument, Erledigt → nächste, AV-Vertrag, Statusseite. Synthetische Daten.
const fs=require('fs'),os=require('os'),path=require('path');
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
const day=o=>new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Berlin'}).format(new Date(Date.now()+o*864e5));
const pdfFile=path.join(fs.mkdtempSync(path.join(os.tmpdir(),'gszfirma-')),'police.pdf');fs.writeFileSync(pdfFile,'%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));p.on('dialog',d=>d.accept());
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 let r=await p.goto(base+'/firma.php');ok(r.status()===200&&(await p.textContent('main')).includes('Noch keine Fristen'),'empty');ok(await p.locator('.side-areas a[href="firma.php"]').count()===1,'sidebar');
 await p.locator('.dl-presets a',{hasText:'Betriebshaftpflicht'}).click();ok((await p.locator('[name=title]').inputValue()).includes('Schlüsselverlust')&&(await p.locator('[name=remind_days]').inputValue())==='60','preset');
 await p.locator('[name=due_on]').fill(day(20));await p.locator('[name=provider]').fill('Versicherer X');await p.locator('[name=amount]').fill('480,00');await p.locator('[name=file]').setInputFiles(pdfFile);await p.getByRole('button',{name:'Speichern'}).click();
 let main=await p.textContent('main');ok(main.includes('Frist gespeichert')&&main.includes('Versicherer X')&&main.includes('480,00 €')&&main.includes('bald fällig'),'deadline saved');
 const doc=await p.locator('a',{hasText:'Dokument'}).first().getAttribute('href');const d=await c.request.get(base+'/'+doc);ok(d.status()===200&&(await d.body()).slice(0,4).toString()==='%PDF','document');
 if(shots)await p.screenshot({path:shots+'/firma-fristen.png',fullPage:true});
 await p.getByRole('button',{name:'Erledigt → nächste'}).click();main=await p.textContent('main');ok(main.includes('nächste Fälligkeit')&&!main.includes('bald fällig'),'done → next year');
 await p.goto(base+'/index.php');await p.goto(base+'/firma.php?tab=av');main=await p.textContent('main');ok(main.includes('Auftragsverarbeitung'),'av tab');
 const av=await c.request.get(base+'/av_pdf.php');ok(av.status()===200&&(await av.body()).slice(0,4).toString()==='%PDF','av pdf');
 if(await p.locator('button',{hasText:'Unterschrieben zurück'}).count()){await p.locator('button',{hasText:'Unterschrieben zurück'}).first().click();ok((await p.textContent('main')).includes('unterschrieben'),'signed');}
 if(shots)await p.screenshot({path:shots+'/firma-av.png',fullPage:true});
 await p.goto(base+'/firma.php?tab=status');main=await p.textContent('main');ok(['Wecker','Mail-Abruf','Datensicherung','Speicher','Datenbank'].every(x=>main.includes(x))&&await p.locator('.status-card').count()>=6,'status cards');ok(main.includes('Aktueller Stand 530'),'db current');
 if(shots)await p.screenshot({path:shots+'/firma-status.png',fullPage:true});
 await p.goto(base+'/suche.php?q=Versicherung');ok((await p.textContent('main')).includes('Firma'),'search');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const q=await m.newPage();q.on('pageerror',e=>errors.push(e.message));
 for(const u of ['firma.php','firma.php?tab=av','firma.php?tab=status']){const x=await q.goto(base+'/'+u);ok(x.status()===200&&await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px '+u);}
 if(shots)await q.goto(base+'/firma.php').then(()=>q.screenshot({path:shots+'/firma-handy.png',fullPage:true}));
 const anon=await b.newContext({ignoreHTTPSErrors:true});ok((await anon.request.get(base+'/'+doc)).status()===403&&(await anon.request.get(base+'/av_pdf.php')).status()===403,'files need login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('company browser checks passed: '+n);
}finally{await b.close();fs.rmSync(path.dirname(pdfFile),{recursive:true,force:true});}})().catch(e=>{console.error(e);process.exit(1)});
