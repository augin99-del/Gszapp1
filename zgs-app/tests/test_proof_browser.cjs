const {chromium}=require('playwright');const {execFileSync}=require('child_process');
// Paket 1 Einsatz-Nachweis (Schema 480): Checkliste am Objekt → Helfer hakt ab, meldet Mangel, Winterdienst mit Streuprotokoll → Streuprotokoll/PDF → Leistungsnachweis-Mail. Synthetische Daten.
const q=sql=>JSON.parse(execFileSync('php',['-r',`$p=new PDO(getenv('GSZ_TEST_DSN'),'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$s=$p->query(${JSON.stringify(sql)});echo json_encode($s->columnCount()?$s->fetchAll():[]);`]).toString());
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 const pid=q("SELECT id FROM properties ORDER BY id LIMIT 1")[0].id;const pname=q(`SELECT name FROM properties WHERE id=${pid}`)[0].name;
 q(`UPDATE customers SET email='hv@example.invalid' WHERE id=(SELECT customer_id FROM properties WHERE id=${pid})`);
 // Regel Winterdienst + Treppenhaus am Objekt, Checkliste pflegen
 q(`INSERT INTO recurring_jobs(property_id,title,frequency,active) VALUES(${pid},'Winterdienst','seasonal',1),(${pid},'Treppenhausreinigung','weekly',1)`);
 await p.goto(base+'/property.php?id='+pid+'#checkliste');const sec=p.locator('#checkliste');ok(await sec.count()===1,'checklist card');
 const gen=sec.locator('details').first();await gen.locator('summary').click();await gen.locator('textarea').fill('Licht im Keller prüfen\nHaustür schließt?');await gen.getByRole('button',{name:'Speichern'}).click();
 ok((await p.textContent('main')).includes('Checkliste gespeichert (2 Punkte)'),'general checklist saved');ok(await p.locator('#checkliste a',{hasText:'Streuprotokoll'}).count()===1,'winter object links protocol');
 if(shots)await p.locator('#checkliste').screenshot({path:shots+'/checkliste.png'});
 // Helfer mit Zugang + zwei Aufgaben
 q("INSERT INTO operations_workers(name,kind) VALUES('Max Helfer','employee')");const wid=q("SELECT MAX(id) id FROM operations_workers")[0].id;
 const rw=q(`SELECT id FROM recurring_jobs WHERE property_id=${pid} AND title='Winterdienst'`)[0].id;
 q(`INSERT INTO tasks(property_id,title,due_date,assigned_worker_id) VALUES(${pid},'Treppenhaus wischen',CURDATE(),${wid}),(${pid},'Winterdienst – Glätte',CURDATE(),${wid})`);q(`UPDATE tasks SET recurring_job_id=${rw} WHERE title='Winterdienst – Glätte'`);
 await p.goto(base+`/workers.php?id=${wid}`);const z=p.locator('#zugang');await z.locator('[name=login]').fill('max');await z.locator('[name=password]').fill('Helfer-Test-2026');await Promise.all([p.waitForNavigation(),z.getByRole('button',{name:'Zugang speichern'}).click()]);
 const hc=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true});const h=await hc.newPage();h.on('pageerror',e=>errors.push(e.message));
 await h.goto(base+'/helfer.php');await h.locator('[name=login]').fill('max');await h.locator('[name=password]').fill('Helfer-Test-2026');await Promise.all([h.waitForNavigation(),h.getByRole('button',{name:'Anmelden'}).tap()]);
 const t1=h.locator('article.pub-task',{hasText:'Treppenhaus wischen'});await Promise.all([h.waitForNavigation(),t1.getByRole('button',{name:'Start'}).tap()]);
 ok((await t1.textContent()).includes('Checkliste · 0 von 2 erledigt'),'helper sees checklist');await Promise.all([h.waitForNavigation(),t1.locator('button.wk-ck',{hasText:'Licht im Keller prüfen'}).tap()]);
 ok((await h.locator('article.pub-task',{hasText:'Treppenhaus wischen'}).textContent()).includes('1 von 2 erledigt'),'ticked');
 const t1b=h.locator('article.pub-task',{hasText:'Treppenhaus wischen'});await t1b.locator('summary',{hasText:'Mangel melden'}).tap();const df=t1b.locator('.wk-defect form');await df.locator('[name=location]').fill('2. OG');await df.locator('[name=message]').fill('Licht im Flur defekt');
 await Promise.all([h.waitForNavigation(),df.getByRole('button',{name:'Mangel melden'}).tap()]);ok((await h.textContent('main')).includes('Mangel gemeldet'),'defect reported');
 if(shots)await h.screenshot({path:shots+'/helfer-checkliste.png',fullPage:true});
 await Promise.all([h.waitForNavigation(),h.locator('article.pub-task',{hasText:'Treppenhaus wischen'}).getByRole('button',{name:'Fertig'}).tap()]);ok((await h.textContent('main')).includes('1 Punkt(e) der Checkliste nicht abgehakt'),'finish notes open point');
 const t2=h.locator('article.pub-task',{hasText:'Winterdienst'});await Promise.all([h.waitForNavigation(),t2.getByRole('button',{name:'Start'}).tap()]);
 const wf=h.locator('article.pub-task',{hasText:'Winterdienst'});ok((await wf.textContent()).includes('Streuprotokoll')&&(await wf.textContent()).includes('Muss bis 06:00 Uhr'),'winter fields');
 await wf.locator('[name=cleared]').check();await wf.locator('[name=areas]').fill('Gehweg vorne, Eingang');if(shots)await h.screenshot({path:shots+'/helfer-winter.png',fullPage:true});
 await Promise.all([h.waitForNavigation(),wf.getByRole('button',{name:'Fertig'}).tap()]);ok((await h.textContent('main')).includes('Streuprotokoll gespeichert'),'winter saved');
 // Inhaber: Meldung, Streuprotokoll, Leistungsnachweis
 await p.goto(base+'/meldungen.php');ok((await p.textContent('main')).includes('Licht im Flur defekt')&&(await p.textContent('main')).includes('Helfer: Max Helfer'),'defect in Meldungen');
 await p.goto(base+'/streuprotokoll.php?objekt='+pid);let main=await p.textContent('main');ok(main.includes('aus der Helfer-App')&&main.includes('Gehweg vorne')&&main.includes('Max Helfer'),'protocol lists worker entry');
 const nf=p.locator('#neu form');await p.locator('#neu summary').click().catch(()=>{});await nf.locator('[name=property_id]').selectOption(String(pid));await nf.locator('[name=day]').fill(new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Berlin'}).format(new Date(Date.now()-864e5)));await nf.locator('[name=from]').fill('04:45');await nf.locator('[name=to]').fill('05:30');await nf.getByRole('button',{name:'Eintragen'}).click();
 main=await p.textContent('main');ok(main.includes('Einsatz protokolliert')&&main.includes('von Hand'),'manual entry');
 const pdf=await c.request.get(base+'/streuprotokoll.php?objekt='+pid+'&pdf=1');ok(pdf.status()===200&&(await pdf.body()).subarray(0,4).toString()==='%PDF','winter pdf');
 if(shots)await p.screenshot({path:shots+'/streuprotokoll.png',fullPage:true});
 const ym=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Berlin'}).format(new Date()).slice(0,7);
 const mb=await c.request.get(base+'/monatsbericht.php?id='+pid+'&m='+ym);ok(mb.status()===200&&(await mb.body()).subarray(0,4).toString()==='%PDF','month report pdf');
 await p.goto(base+'/leistungsnachweis.php?monat='+ym);main=await p.textContent('main');ok(main.includes(pname)&&main.includes('hv@example.invalid'),'proof candidate');
 if(shots)await p.screenshot({path:shots+'/leistungsnachweis.png',fullPage:true});
 await p.locator('.proof-row',{hasText:'hv@example.invalid'}).getByRole('button',{name:'Mail vorbereiten'}).click();await p.waitForURL(/compose\.php\?draft=\d+/);main=await p.textContent('main');ok(main.includes('Leistungsnachweis-'+ym)&&main.includes('.pdf'),'draft with pdf');
 await p.goto(base+'/leistungsnachweis.php?monat='+ym);ok(await p.locator('.proof-row a',{hasText:'Entwurf öffnen'}).count()>=1,'state draft');
 await p.goto(base+'/benachrichtigungen.php');ok(await p.locator('[name=winter_deadline]').inputValue()==='06:00','deadline setting visible');
 await p.goto(base+'/suche.php?q=Streu');ok((await p.textContent('main')).includes('Streuprotokoll'),'search');
 const m=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true,storageState:await c.storageState()});const mq=await m.newPage();mq.on('pageerror',e=>errors.push(e.message));
 for(const path of ['/streuprotokoll.php','/leistungsnachweis.php','/property.php?id='+pid]){const r=await mq.goto(base+path);ok(r.status()===200&&await mq.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'390px '+path);}
 const anon=await b.newContext({ignoreHTTPSErrors:true});ok((await anon.request.get(base+'/streuprotokoll.php?objekt='+pid+'&pdf=1')).status()===403,'pdf needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('proof browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
