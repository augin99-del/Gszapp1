const {chromium}=require('playwright');const fs=require('fs');const path=require('path');
// Bewegung (Design v2, 29.12.2026): die sechs Bewegungen in 390/820/1180/1440 px, je einmal normal und einmal mit
// „Bewegung reduzieren“. Abhaken (Aufgaben, Merkliste, Einkauf) inkl. schnellem Doppeltippen und Serverfehler, rollende Zahl
// auf der Kachel „Heute“, Hinweis unten, Knopftext beim Senden, Fehler im Formular, Platzhalter bei Suche und Mail.
// Erfundene Testdaten (tests/dev/screens_fixture.php). Ob es am echten iPhone flüssig läuft, prüft dieser Test nicht.
const mailQ=u=>u.pathname.endsWith('/mail.php')&&u.searchParams.has('q');
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
// Regeln aus dem Stylesheet: im Abschnitt „Bewegung“ bewegen Keyframes nur transform/opacity, keine Dauer über 300 ms
const css=fs.readFileSync(path.join(__dirname,'..','public','zentrale.css'),'utf8');const sec=css.slice(css.indexOf('/* Bewegung (Design v2'));ok(sec.length>500,'motion section present');
for(const m of sec.matchAll(/@keyframes\s+([\w-]+)\s*\{((?:[^{}]*\{[^{}]*\})*)\s*\}/g)){for(const d of m[2].matchAll(/\{([^{}]*)\}/g))for(const prop of d[1].split(';').map(x=>x.split(':')[0].trim()).filter(Boolean))ok(['transform','opacity'].includes(prop),'keyframes '+m[1]+' moves only transform/opacity, found '+prop);}
for(const m of sec.matchAll(/--m-[\w-]+:(\d+)ms/g))ok(Number(m[1])<=300,'duration token ≤ 300 ms: '+m[0]);
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 const cookies=await c.cookies();
 for(const reduce of [false,true])for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){
  const tag=w+(reduce?' reduziert':' normal');
  const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h},reducedMotion:reduce?'reduce':'no-preference',serviceWorkers:'block'});await v.addCookies(cookies);const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));x.on('dialog',d=>d.accept());
  // 1 + 2 + 3: Abhaken auf „Heute“, Kachel zählt mit, Hinweis unten
  await x.goto(base+'/index.php');await x.waitForLoadState('load');
  const tile=x.locator('.tile.t-today');ok(await tile.getAttribute('data-open')!==null,'today tile carries counts '+tag);
  const open0=Number(await tile.getAttribute('data-open')),done0=Number(await tile.getAttribute('data-done'));
  ok(await x.locator('.tile.t-today .roll').count()===0,'numbers stand still on page open '+tag);
  const blk=x.locator('#tag .block:not(.is-done):has(button.check)').first();ok(await blk.count()===1,'open task on Heute '+tag);
  const idx=await blk.locator('input[name=task_id]').first().getAttribute('value');
  await blk.locator('button.check').click();
  const st=await x.evaluate(()=>{const b=document.querySelector('#tag .block.is-done button.check.is-ticking');const t=document.querySelector('.tile.t-today .tile-text');return {ticking:!!b};});
  const blk2=x.locator('#tag .block:has(input[name=task_id][value="'+idx+'"])');
  await x.waitForFunction(n=>Number(document.querySelector('.tile.t-today').getAttribute('data-open'))===n,open0-1,{timeout:5000});
  ok(await blk2.evaluate(e=>e.classList.contains('is-done')),'block marked done '+tag);
  const roll=await x.evaluate(()=>{const t=document.querySelector('.tile.t-today .tile-text');const cs=getComputedStyle(t);return {same:[...t.querySelectorAll('.roll-col')].every(e=>{const c=getComputedStyle(e);return c.fontSize===cs.fontSize&&c.color===cs.color;}),rolls:t.querySelectorAll('.roll').length,hidden:!!t.querySelector('[aria-hidden=true] .roll'),sr:(t.querySelector('.sr-only')||{}).textContent||'',text:t.textContent};});
  const want=(open0-1)===0?'Alles erledigt für heute.':((open0-1)===1?'Noch 1 Aufgabe offen':'Noch '+(open0-1)+' Aufgaben offen')+', '+(done0+1)+' erledigt.';
  if(reduce){ok(!st.ticking,'no tick animation with reduced motion '+tag);ok(roll.rolls===0&&roll.text===want,'number changes at once with reduced motion '+tag+': '+roll.text);}
  else{ok(st.ticking,'tick animation runs '+tag);if((open0-1)>0){ok(roll.rolls>0&&roll.hidden,'changed digits roll, hidden from screen readers '+tag);ok(roll.same,'rolling digits look like the sentence (size, colour) '+tag);ok(roll.sr===want,'screen reader gets the whole sentence '+tag+': '+roll.sr);}}
  await x.waitForTimeout(400);ok((await tile.locator('.tile-text').textContent())===want,'tile sentence after roll '+tag);
  ok(await x.evaluate(()=>!document.querySelector('.check.is-ticking,.check.is-unticking,.roll')),'animation classes cleaned up '+tag);
  ok(Number(await tile.locator('progress').getAttribute('value'))===done0+1,'progress follows '+tag);
  const toast=x.locator('#gsz-toast');await toast.waitFor({state:'visible'});ok(await toast.getAttribute('role')==='status','toast keeps role=status '+tag);
  const tr=await toast.evaluate(e=>getComputedStyle(e).transitionDuration);ok(reduce?/^0s/.test(tr):tr.startsWith('0.22s'),'toast enters in 220 ms ('+tr+') '+tag);
  // Rückgängig: läuft umgekehrt, Kachel zählt zurück
  await toast.getByRole('button',{name:'Rückgängig'}).click();
  const back=await x.evaluate(()=>!!document.querySelector('#tag .check.is-unticking'));ok(reduce?!back:back,'undo plays tick backwards '+tag);
  const tr2=await toast.evaluate(e=>getComputedStyle(e).transitionDuration);ok(reduce?/^0s/.test(tr2):tr2.startsWith('0.14s'),'toast leaves in 140 ms ('+tr2+') '+tag);
  await x.waitForFunction(n=>Number(document.querySelector('.tile.t-today').getAttribute('data-open'))===n,open0,{timeout:5000});
  ok(!(await blk2.evaluate(e=>e.classList.contains('is-done'))),'undo reopens '+tag);
  // Schnelles Doppeltippen: Ergebnis stimmt mit dem Server überein
  await x.waitForTimeout(300);await blk2.locator('button.check').dblclick();await x.waitForTimeout(900);
  const domDone=await blk2.evaluate(e=>e.classList.contains('is-done'));const domOpen=Number(await tile.getAttribute('data-open'));
  await x.reload();await x.waitForLoadState('load');const blk3=x.locator('#tag .block:has(input[name=task_id][value="'+idx+'"])');
  const srvDone=await blk3.evaluate(e=>e.classList.contains('is-done'));ok(srvDone===domDone,'double tap: screen matches server '+tag+' dom='+domDone+' srv='+srvDone+' idx='+idx+' '+(await blk3.textContent()));ok(Number(await tile.getAttribute('data-open'))===domOpen,'double tap: tile matches server '+tag);
  if(domDone){await blk3.locator('button.check').evaluate(b=>b.click());await x.waitForFunction(()=>!document.querySelector('#gsz-toast')||document.querySelector('#gsz-toast.show'));await x.waitForTimeout(700);}
  // Serverfehler beim Abhaken: zurück auf offen, Hinweis, Kachel unverändert
  await x.reload();await x.waitForLoadState('load');const o1=await tile.getAttribute('data-open');
  await x.route('**/planner.php',r=>r.request().method()==='POST'?r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:false,error:'Gerade anders geändert. Bitte neu laden.'})}):r.continue());
  const blk4=x.locator('#tag .block:not(.is-done):has(button.check)').first();await blk4.locator('button.check').click();
  await x.locator('#gsz-toast.show').waitFor();ok((await x.locator('#gsz-toast span').textContent()).includes('Gerade anders geändert'),'server error shown in toast '+tag);
  ok(!(await blk4.evaluate(e=>e.classList.contains('is-done'))),'server error: task back to open '+tag);ok(await tile.getAttribute('data-open')===o1,'server error: tile unchanged '+tag);
  if(!reduce)ok(await x.evaluate(()=>!!document.querySelector('#tag .check.is-unticking')),'server error: tick runs backwards '+tag);
  await x.unroute('**/planner.php');
  // Merkliste und Einkaufsliste
  for(const [u,label] of [['/notes.php','Merkliste'],['/notes.php?view=einkauf','Einkauf']]){await x.goto(base+u);await x.waitForLoadState('load');
   let it=x.locator('main :is(.block,.take-item):not(.is-done):has(button.check)').first();
   if(!(await it.count())&&label==='Merkliste'){await x.locator('main form.quick-note [name=title]').fill('Glühbirne Keller tauschen');await x.locator('main form.quick-note details.more>summary').click();await x.locator('main form.quick-note [name=material]').fill('Glühbirne E27');await x.locator('main form.quick-note').getByRole('button',{name:'Merken'}).click();await x.waitForLoadState('load');it=x.locator('main :is(.block,.take-item):not(.is-done):has(button.check)').first();}
   ok(await it.count()===1,label+': open entry to tick '+tag);it=await it.elementHandle();
   await (await it.$('button.check')).click();const t=await x.evaluate(()=>!!document.querySelector('main .is-done .check.is-ticking'));ok(reduce?!t:t,label+': tick '+(reduce?'off':'on')+' '+tag);
   await x.locator('#gsz-toast.show').waitFor();ok(await it.evaluate(e=>e.classList.contains('is-done')),label+': done '+tag);
   ok(await it.evaluate(e=>Number(getComputedStyle(e.querySelector('.what,.take-title')||e).opacity)>=.79),label+': calmer but readable '+tag);
   await x.locator('#gsz-toast').getByRole('button',{name:'Rückgängig'}).click();await x.waitForFunction(e=>!e.classList.contains('is-done'),it);}
  // 5 Fehler im Formular: „+ Schnell notieren“ leer abschicken
  await x.goto(base+'/notes.php');await x.waitForLoadState('load');
  const qf=x.locator('main form.quick-note').first();ok(await qf.count()===1,'quick note form '+tag);
  await qf.getByRole('button',{name:'Merken'}).click();
  const fe=await qf.evaluate(f=>{const i=f.querySelector('[name=title]');const m=document.getElementById((i.getAttribute('aria-describedby')||'').split(' ').pop());return {inv:i.getAttribute('aria-invalid'),focus:document.activeElement===i,msg:m?m.textContent:'',shake:i.classList.contains('field-shake'),url:location.pathname}});
  ok(fe.inv==='true'&&fe.focus,'invalid field marked and focused '+tag);ok(fe.msg==='Bitte kurz aufschreiben, was zu tun ist.','error sentence says what to do '+tag+': '+fe.msg);ok(reduce?!fe.shake:fe.shake,'field shakes '+(reduce?'not ':'')+tag);
  ok(await qf.evaluate(f=>getComputedStyle(f.querySelector('[name=title]')).borderTopColor)==='rgb(255, 145, 130)','red border on invalid field '+tag);
  await qf.locator('[name=title]').fill('Test');ok(await qf.evaluate(f=>!f.querySelector('[aria-invalid]')&&!f.querySelector('.field-error')),'error disappears once fixed '+tag);
  // 6 Platzhalter: Suche (langsam → graue Zeilen ab 200 ms; schnell → keine)
  await x.goto(base+'/index.php');await x.waitForLoadState('load');
  await x.route('**/suche.php?q=*',async r=>{await new Promise(z=>setTimeout(z,700));await r.continue();});
  await x.evaluate(()=>document.querySelector('[data-cmdk]').click());await x.waitForTimeout(120);
  ok(await x.locator('#cmdk .skel').count()===0,'no placeholder before 200 ms '+tag);await x.waitForTimeout(250);
  ok(await x.locator('#cmdk .skel').count()>0&&await x.locator('#cmdk .cmdk-list').getAttribute('aria-busy')==='true','placeholder rows while search loads '+tag);
  await x.waitForFunction(()=>!document.querySelector('#cmdk .skel'),null,{timeout:5000});ok(await x.locator('#cmdk .cmdk-list').getAttribute('aria-busy')===null,'aria-busy cleared '+tag);
  await x.unroute('**/suche.php?q=*');await x.keyboard.press('Escape');
  await x.evaluate(()=>{window.__sk=0;new MutationObserver(()=>{if(document.querySelector('#cmdk .skel'))window.__sk=1;}).observe(document.getElementById('cmdk'),{subtree:true,childList:true});document.querySelector('[data-cmdk]').click();});
  await x.waitForTimeout(500);ok(await x.evaluate(()=>window.__sk)===0,'fast search shows no placeholder '+tag);await x.keyboard.press('Escape');
  // Mail durchsuchen (Seite lädt langsam) → graue Zeilen in der Liste
  await x.goto(base+'/mail.php');await x.waitForLoadState('load');
  if(await x.locator('.mail-pane-list form.search').count()){
   await x.route(mailQ,async r=>{await new Promise(z=>setTimeout(z,900));await r.continue();});
   await x.locator('#mq').fill('Test');const nav=x.waitForNavigation().catch(()=>{});
   const seen=await x.evaluate(()=>new Promise(res=>{const t0=performance.now();let first=null;const mo=new MutationObserver(()=>{if(first===null&&document.querySelector('.mail-skel .skel'))first=performance.now()-t0;});mo.observe(document.body,{subtree:true,childList:true});document.getElementById('mq').form.requestSubmit();setTimeout(()=>res({first,busy:document.querySelector('.mail-pane-list').getAttribute('aria-busy')}),450);}));
   ok(seen.first!==null&&seen.first>=190&&seen.busy==='true','mail placeholder after 200 ms while loading '+tag+' '+JSON.stringify(seen));
   await nav;await x.waitForLoadState('load');ok(await x.locator('.mail-skel').count()===0,'placeholder gone after load '+tag);await x.unroute(mailQ);}
  // 4 Knopftext beim Senden: „Wird gesendet …“, kein zweites Absenden
  await x.goto(base+'/compose.php');await x.waitForLoadState('load');const send=x.locator('button[data-send]');
  if(await send.count()&&await x.locator('[name=confirm_send]').count()){
   await x.locator('[name=to_address]').fill('test@example.invalid');await x.locator('[name=subject]').fill('Test');
   // Absenden abfangen, nachdem zentrale.js reagiert hat (window kommt nach document): kein echter Versand im Test
   await x.evaluate(()=>{window.confirm=()=>true;window.__posts=0;window.addEventListener('submit',e=>{if(!e.defaultPrevented)window.__posts++;e.preventDefault();});});
   await send.click();
   ok((await send.textContent()).trim()==='Wird gesendet …'&&await send.getAttribute('aria-busy')==='true','button says sending while waiting '+tag);
   await send.evaluate(b=>b.click());ok(await x.evaluate(()=>window.__posts)===1,'second tap does not send again '+tag);
   ok((await send.textContent()).trim()!=='Gesendet','no „Gesendet“ before the server confirms '+tag);
   ok(reduce||await send.evaluate(b=>!!b.querySelector('.send-lbl.is-swap')),'label swaps softly '+tag);}
  await v.close();}
 ok(errors.length===0,'no page errors: '+errors.join(' | '));
 console.log('bewegung browser checks passed: '+n+' (390/820/1180/1440, normal + reduced motion, synthetic data, no real device test)');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
