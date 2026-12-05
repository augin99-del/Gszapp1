const {chromium}=require('playwright');
// Team (Schema 510): Bewerbung → Probetag → Einstellen → Einarbeitung, Unterweisung, Stundenzettel, Abwesenheit, Bereitschaft, Objektinfo. Synthetische Daten.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
const day=o=>{const d=new Date(Date.now()+o*864e5);return new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Berlin'}).format(d)};
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));p.on('dialog',d=>d.accept());
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 let r=await p.goto(base+'/team.php');ok(r.status()===200&&(await p.textContent('main')).includes('Bereitschaft jetzt'),'overview');ok(await p.locator('.side-areas a[href="team.php"]').count()===1,'sidebar');
 // Bewerbung
 await p.goto(base+'/team.php?tab=bewerbungen');const det=p.locator('details',{hasText:'Bewerbung von Hand erfassen'});if(!(await det.getAttribute('open')!==null))await det.locator('summary').click();
 await det.locator('[name=name]').fill('Paula Probe');await det.locator('[name=role]').selectOption('Reinigungskraft');await det.locator('[name=phone]').fill('0176 5550001');await det.locator('[name=email]').fill('paula@example.invalid');await det.getByRole('button',{name:'Anlegen'}).click();
 ok(p.url().includes('bewerbung.php?id='),'to applicant');let main=await p.textContent('main');ok(main.includes('Paula Probe')&&main.includes('Reinigungskraft'),'applicant page');ok(await p.locator('a[href^="https://wa.me/49176"]').count()===1,'whatsapp');
 await p.locator('[name=trial_day]').fill(day(3));await p.locator('[name=trial_time]').fill('08:30');await p.getByRole('button',{name:'Probetag eintragen'}).click();main=await p.textContent('main');ok(main.includes('Probetag eingetragen')&&main.includes('08:30 Uhr'),'trial');
 if(shots)await p.screenshot({path:shots+'/bewerbung.png',fullPage:true});
 await p.getByRole('button',{name:'Einladung als Mail-Entwurf'}).click();ok(p.url().includes('compose.php?draft='),'invite draft');ok((await p.locator('[name=subject]').inputValue()).includes('Probetag'),'draft subject');
 await p.goBack();await p.goto(base+'/team.php?tab=bewerbungen');await p.locator('.list a',{hasText:'Paula Probe'}).click();await p.getByRole('button',{name:'✓ Einstellen'}).click();
 ok(p.url().includes('mitarbeiter.php?id='),'hired → worker page');const wid=new URL(p.url()).searchParams.get('id');main=await p.textContent('main');ok(main.includes('Einarbeitung')&&main.includes('0/10'),'onboarding 0/10');
 await p.locator('.ob-toggle').first().click();ok((await p.textContent('#einarbeitung')).includes('1/10'),'onboarding toggled');
 ok(await p.locator('#unterweisungen .pill',{hasText:'fehlt'}).count()===2,'2 required trainings missing');
 await p.locator('#unterweisungen summary',{hasText:'Unterweisung eintragen'}).click();await p.locator('#unterweisungen [name=topic]').selectOption('allgemein');await p.locator('#unterweisungen [name=trainer]').fill('Inhaber');await p.locator('#unterweisungen').getByRole('button',{name:'Eintragen'}).click();
 ok(await p.locator('#unterweisungen .pill',{hasText:'fehlt'}).count()===1&&await p.locator('#unterweisungen .pill',{hasText:'aktuell'}).count()===1,'training recorded');
 if(shots)await p.screenshot({path:shots+'/mitarbeiter.png',fullPage:true});
 const ym=day(0).slice(0,7);let pdf=await c.request.get(base+'/stundenzettel.php?id='+wid+'&monat='+ym);ok(pdf.status()===200&&/pdf/.test(pdf.headers()['content-type'])&&(await pdf.body()).slice(0,4).toString()==='%PDF','timesheet pdf');
 pdf=await c.request.get(base+'/unterweisung_pdf.php?topic=leiter&workers[]='+wid);ok(pdf.status()===200&&(await pdf.body()).slice(0,4).toString()==='%PDF','sheet pdf');
 // Abwesenheit
 await p.goto(base+'/team.php?tab=abwesenheit');await p.locator('[name=worker]').selectOption(wid);await p.locator('[name=kind]').selectOption('urlaub');await p.locator('[name=from]').fill(day(1));await p.locator('[name=to]').fill(day(5));
 await p.getByRole('button',{name:'Eintragen und Termine prüfen'}).click();main=await p.textContent('main');ok(main.includes('Abwesenheit eingetragen')&&main.includes('Paula Probe · Urlaub')&&main.includes('Keine offenen Termine'),'absence');
 if(shots)await p.screenshot({path:shots+'/team-abwesenheit.png',fullPage:true});
 // Bereitschaft
 await p.goto(base+'/team.php?tab=bereitschaft');await p.locator('[name=worker]').selectOption(wid);await p.locator('[name=from_day]').fill(day(0));await p.locator('[name=from_time]').fill('00:00');await p.locator('[name=to_day]').fill(day(1));await p.locator('[name=to_time]').fill('23:00');
 await p.getByRole('button',{name:'Eintragen'}).click();main=await p.textContent('main');ok(main.includes('Dienst eingetragen')&&main.includes('Paula Probe'),'shift');
 await p.locator('[name=from_day]').fill(day(0));await p.locator('[name=from_time]').fill('10:00');await p.locator('[name=to_day]').fill(day(0));await p.locator('[name=to_time]').fill('11:00');await p.getByRole('button',{name:'Eintragen'}).click();ok((await p.textContent('main')).includes('Überschneidet'),'overlap rejected');
 if(shots)await p.screenshot({path:shots+'/team-bereitschaft.png',fullPage:true});
 await p.goto(base+'/team.php');main=await p.textContent('main');ok(/Bereitschaft jetzt:\s*Paula Probe/.test(main),'on duty now');ok(main.includes('Urlaub bis')||main.includes('Paula Probe'),'listed');
 if(shots)await p.screenshot({path:shots+'/team.png',fullPage:true});
 // Objektinfo für Helfer
 await p.goto(base+'/objects.php');const href=await p.locator('a[href^="property.php?id="]').first().getAttribute('href');await p.goto(base+'/'+href.replace(/^\//,''));
 await p.locator('#helfer textarea').fill('Schlüssel im Büro der HV. Kellerlicht links.');await p.locator('#helfer').getByRole('button',{name:'Speichern'}).click();ok((await p.textContent('main')).includes('Infos für Helfer gespeichert')&&(await p.locator('#helfer textarea').inputValue()).includes('Kellerlicht'),'worker info');
 await p.goto(base+'/suche.php?q=Bewerbung');ok((await p.textContent('main')).includes('Bewerbungen'),'search');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const q=await m.newPage();q.on('pageerror',e=>errors.push(e.message));
 for(const u of ['team.php','team.php?tab=bewerbungen','team.php?tab=abwesenheit','team.php?tab=bereitschaft','mitarbeiter.php?id='+wid]){const x=await q.goto(base+'/'+u);ok(x.status()===200&&await q.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px '+u);}
 if(shots)await q.goto(base+'/mitarbeiter.php?id='+wid).then(()=>q.screenshot({path:shots+'/mitarbeiter-handy.png',fullPage:true}));
 const anon=await b.newContext({ignoreHTTPSErrors:true});ok((await anon.request.get(base+'/stundenzettel.php?id='+wid+'&monat='+ym)).status()===403,'pdf needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('team browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
