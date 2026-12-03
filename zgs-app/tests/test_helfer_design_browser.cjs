const {chromium}=require('playwright');
// Helfer-App nach Design-System v1: 390/820/1180/1440 px ohne seitliches Scrollen, Tippflächen ≥ 44 px, keine Postleitzahl,
// Zustände (offen/läuft/erledigt, leer, lädt, ohne Netz), Foto mit einem Tipp, Hinweis vor „Fertig“. Erfundene Daten
// (tests/prepare_helfer_browser.php); Netz nur zum lokalen Testserver.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
const jpg=Buffer.from('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=','base64');
const small=x=>x.evaluate(()=>[...document.querySelectorAll('header a[href],header button,main a[href],main button,main summary,main label.hf-shot,main select,main input:not([type=hidden]):not([type=file])')].filter(e=>{const r=e.getBoundingClientRect();if(!r.width||!r.height)return false;if(e.closest('details:not([open])')&&e.tagName!=='SUMMARY')return false;if(e.closest('[hidden]'))return false;return r.height<44;}).map(e=>(e.textContent||e.name||e.tagName).trim().slice(0,30)+':'+Math.round(e.getBoundingClientRect().height)));
const login=async x=>{await x.goto(base+'/helfer.php');await x.locator('[name=login]').fill('max');await x.locator('[name=password]').fill('Helfer-Test-2026');await Promise.all([x.waitForNavigation(),x.getByRole('button',{name:'Anmelden'}).click()]);};
try{
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  await x.goto(base+'/helfer.php');ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'login: no horizontal scroll '+w);let s=await small(x);ok(!s.length,'login: tap targets '+w+': '+s.join('|'));
  ok((await x.textContent('header')).includes('Gebäudeservice & Schlüsseldienst Zentrum'),'company name in header '+w);
  await login(x);const main=await x.textContent('main');
  ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'tasks: no horizontal scroll '+w);s=await small(x);ok(!s.length,'tasks: tap targets '+w+': '+s.join('|'));
  ok(!/\b\d{5}\b/.test(main),'no postcode on the page '+w);ok(await x.locator('.hf-route').count()===2,'route buttons for open tasks '+w);
  ok(main.includes('Noch 2 Aufgaben offen.')&&await x.locator('.hf-task.is-running').count()===1&&await x.locator('.hf-task.is-open').count()===1,'states running/open '+w);
  ok(await x.locator('.hf-done .hf-task.is-done').count()===1&&await x.locator('.hf-done .hf-task').first().isHidden(),'done task collapsed at the end '+w);
  ok((await x.locator('.is-running .hf-warn').textContent()).includes('3 Punkte der Checkliste noch offen'),'warning before finish '+w);
  ok(await x.locator('.hf-upload').first().isHidden(),'upload button replaced by one-tap photo '+w);
  if(shots)await x.screenshot({path:shots+'/helfer-'+w+'.png',fullPage:true});await v.close();}
 // Ablauf am iPhone: Foto, Checkliste, ohne Netz, Ladezustand, Fertig
 const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true});const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));await login(x);
 const run=x.locator('.hf-task.is-running');const before=run.locator('form').filter({has:x.locator('[name=label][value=before]')});
 await Promise.all([x.waitForNavigation(),before.locator('[name=photo]').setInputFiles({name:'a.jpg',mimeType:'image/jpeg',buffer:jpg})]);
 ok((await x.locator('.hf-task.is-running .hf-shot.has').first().textContent()).includes('1 Foto'),'photo uploaded with one tap, tile shows it');
 await Promise.all([x.waitForNavigation(),x.locator('.is-running .wk-ck').first().tap()]);ok(await x.locator('.is-running .wk-ck.on').count()===1&&(await x.locator('.is-running .hf-warn').textContent()).includes('2 Punkte'),'checklist ticked, warning updates');
 await v.setOffline(true);await x.evaluate(()=>dispatchEvent(new Event('offline')));ok(await x.locator('[data-offline]').isVisible()&&await x.locator('.is-running .hf-main').isDisabled(),'offline: notice shown, buttons locked');
 await v.setOffline(false);await x.evaluate(()=>dispatchEvent(new Event('online')));ok(await x.locator('[data-offline]').isHidden()&&!(await x.locator('.is-running .hf-main').isDisabled()),'online again: notice gone, buttons free');
 // Ladezustand: Senden im Test anhalten (nach dem Handler der Seite), dann Knopf-Zustand und Doppel-Senden prüfen
 await x.evaluate(()=>{window.__subs=0;window.addEventListener('submit',e=>{if(!e.defaultPrevented)window.__subs++;if(!window.__go)e.preventDefault();});});
 const fin=x.locator('.is-running .hf-main');await fin.evaluate(el=>el.click());
 ok(await fin.getAttribute('aria-busy')==='true','finish button shows busy state while sending');
 await fin.evaluate(el=>el.click());ok(await x.evaluate(()=>window.__subs)===1,'second tap does not send again');
 await x.evaluate(()=>{window.__go=true;document.querySelector('.is-running .hf-finish').dataset.busy='';delete document.querySelector('.is-running .hf-finish').dataset.busy;});
 await Promise.all([x.waitForNavigation(),fin.evaluate(el=>el.click())]);
 const done=await x.textContent('main');ok(done.includes('Erledigt – danke!')&&done.includes('2 Punkte der Checkliste sind nicht abgehakt'),'finished with honest note');
 ok(await x.locator('[role=status]').count()>=1,'notice announced via role=status');
 await v.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('helfer design browser checks passed: '+n);
}catch(e){e.message='after check '+n+': '+e.message;throw e;}finally{await b.close();}})().catch(e=>{console.error(String(e.message).replace(/\s+/g,' ').slice(0,300));process.exit(1)});
