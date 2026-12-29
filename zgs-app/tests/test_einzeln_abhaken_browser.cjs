const {chromium}=require('playwright');
// Jede Sache wird einzeln abgehakt (Wunsch 29.12.2026): Tonnen erledigt ≠ zweite Arbeit am selben Objekt erledigt.
// Geprüft: To-do der Merkliste am Einsatz und zwei Aufgaben am selben Objekt; auch nach dem Neuladen. Synthetische Daten.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 // Objekt mit genau einem Einsatz heute; dazu ein To-do ohne Datum
 await p.goto(base+'/notes.php');const nf=p.locator('#neu form');await nf.locator('[name=title]').fill('Loch Wand Fröbelstraße');await Promise.all([p.waitForNavigation(),nf.getByRole('button',{name:'Merken'}).tap()]);
 const looksDone=t=>p.evaluate(t=>{const el=[...document.querySelectorAll('#tag .block,#tag .take-item')].filter(e=>e.textContent.includes(t)).pop();if(!el)return null;const btn=el.querySelector('.acts button.check, form button.check');
  return {cls:!!btn.closest('.is-done'),tick:getComputedStyle(btn,'::before').opacity,strike:getComputedStyle(el.querySelector('.act,.take-title')).textDecorationLine};},t);
 const settled=async()=>{await p.waitForFunction(()=>/erledigt|offen/.test(document.getElementById('gsz-toast')?.textContent||'')&&!document.querySelector('#tag button.check:disabled'));await p.waitForTimeout(450);};
 const check=async(t,name)=>{const all=p.locator('#tag .block:not(.is-done)').filter({hasText:t});await all.first().locator('.acts button.check').tap();await settled();};
 await p.goto(base+'/index.php');ok(await looksDone('Loch Wand Fröbelstraße')!==null,'todo shown on the day');
 await check('Treppenhaus reinigen');
 let v=await p.locator('#tag .block.is-done').first().textContent();ok(v.includes('Treppenhaus reinigen'),'visit ticked');
 let s=await looksDone('Loch Wand Fröbelstraße');ok(!s.cls&&s.tick==='0'&&!s.strike.includes('line-through'),'todo at the same object still looks open after ticking the visit: '+JSON.stringify(s));
 await p.reload();ok((await p.locator('main').textContent()).includes('Loch Wand Fröbelstraße'),'todo still on Heute after reload');
 s=await looksDone('Loch Wand Fröbelstraße');ok(s&&!s.cls&&s.tick==='0','todo still open next to the finished visit after reload');
 ok(await p.locator('main button.check[aria-label="Erledigt: Loch Wand Fröbelstraße"]').count()===1,'todo shown exactly once');
 // Zwei Aufgaben am selben Objekt
 const href=await p.locator('main a[href^="property.php"]').first().getAttribute('href').catch(()=>null)||'property.php?id=1';const pid=/id=(\d+)/.exec(href)[1];
 for(const t of ['Mülltonnen rausstellen','Türschloss prüfen'])await p.evaluate(async([pid,t])=>{const d=new FormData(),x=new Date();d.set('csrf',document.querySelector('input[name=csrf]').value);d.set('action','task');d.set('title',t);d.set('due_date',new Date(x-x.getTimezoneOffset()*6e4).toISOString().slice(0,10));await fetch('property.php?id='+pid,{method:'POST',body:d,credentials:'same-origin'});},[pid,t]);
 await p.reload();await check('Mülltonnen rausstellen');s=await looksDone('Türschloss prüfen');ok(s&&!s.cls&&s.tick==='0','second task stays open on screen');
 await p.reload();ok(await p.locator('#tag .block:not(.is-done)').filter({hasText:'Türschloss prüfen'}).count()===1&&await p.locator('#tag .block.is-done').filter({hasText:'Mülltonnen rausstellen'}).count()===1,'second task stays open on the server');
 // To-do für sich abhaken: Einsatz unberührt, Rückgängig geht
 const todo=p.locator('#tag button.check[aria-label="Erledigt: Loch Wand Fröbelstraße"]');await todo.tap();await settled();ok((await looksDone('Loch Wand Fröbelstraße')).cls,'todo ticked on its own');
 ok(await p.locator('#tag .block:not(.is-done)').filter({hasText:'Türschloss prüfen'}).count()===1,'other work untouched');
 if(process.env.GSZ_SHOT)await p.screenshot({path:process.env.GSZ_SHOT,fullPage:true});
 for(const w of [390,820,1180,1440]){await p.setViewportSize({width:w,height:900});await p.goto(base+'/index.php');ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'fits '+w);}
 ok(errors.length===0,'no JavaScript errors: '+errors.join(' | '));console.log(`Einzeln abhaken browser PASS (${n} checks; synthetic data).`);
}finally{await b.close()}})().catch(e=>{console.error(e);process.exit(1)});
