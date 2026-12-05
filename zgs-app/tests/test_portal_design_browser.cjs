const {chromium}=require('playwright');
// Portal und Meldeseite nach Design-System v1: 4 Breiten ohne seitliches Scrollen, Tippflächen ≥ 44 px, nur Objektname (keine PLZ),
// Zustände (leer, ungültiger Link, lädt, ohne Netz – Eingaben bleiben), keine Großbuchstaben-Überschrift. Erfundene Daten (tests/prepare_portal_browser.php).
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const R='MeldenTestLink0000000000000000AA',P='PortalTestLink0000000000000000BB',E='PortalLeerLink00000000000000000C';
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
const small=x=>x.evaluate(()=>[...document.querySelectorAll('main a[href],main button,main summary,main select,main textarea,main input:not([type=hidden]):not([type=radio]):not([type=file]),main label.tile span,main .pub-photo span,footer a[href]')].filter(e=>{const r=e.getBoundingClientRect();if(!r.width||!r.height)return false;if(e.closest('details:not([open])')&&e.tagName!=='SUMMARY')return false;if(e.closest('[hidden],.hp'))return false;return r.height<44;}).map(e=>(e.textContent||e.name||e.tagName).trim().slice(0,30)+':'+Math.round(e.getBoundingClientRect().height)));
try{
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  for(const [url,name] of [['/melden.php?k='+R,'melden'],['/portal.php?k='+P,'portal']]){const r=await x.goto(base+url);ok(r.status()===200,name+' status '+w);
   ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),name+': no horizontal scroll '+w);const s=await small(x);ok(!s.length,name+': tap targets '+w+': '+s.join('|'));
   const t=await x.textContent('body');ok(!/\b\d{5}\b/.test(t.replace(/\d[\d ]{6,}/g,'')),name+': no postcode '+w);ok(t.includes('Heiligenhäuschenweg 2–4'),name+': object name shown '+w);
   const caps=await x.evaluate(()=>[...document.querySelectorAll('main *')].filter(e=>e.children.length===0&&e.textContent.trim()&&getComputedStyle(e).textTransform==='uppercase').map(e=>e.textContent.trim()));ok(!caps.length,name+': no all-caps text '+w+': '+caps.join('|'));
   if(shots)await x.screenshot({path:shots+'/'+name+'-'+w+'.png',fullPage:true});}
  const pt=await x.textContent('main');ok(pt.includes('2 offene Meldungen.')&&await x.locator('.pub-kpis').count()===0,'portal: sentence instead of number tiles '+w);
  await v.close();}
 const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844},isMobile:true,hasTouch:true});const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
 // leerer Zustand und ungültiger Link
 await x.goto(base+'/portal.php?k='+E);ok((await x.textContent('main')).includes('Keine offenen Meldungen.')&&await x.locator('.pub-empty').count()===1,'empty portal state');
 let r=await x.goto(base+'/melden.php?k='+'A'.repeat(32));ok(r.status()===404&&(await x.textContent('main')).includes('Dieser Link gilt nicht mehr.'),'invalid link: clear message');
 // ohne Netz: Senden wird angehalten, Eingaben bleiben
 await x.goto(base+'/melden.php?k='+R);await x.locator('label.tile',{hasText:'Treppenhaus'}).tap();await x.locator('label.tile',{hasText:'Licht defekt'}).tap();
 await x.fill('[name=message]','2. OG flackert');await x.fill('[name=name]','Frau Beispiel');await x.fill('[name=phone]','0176 1112223');
 await v.setOffline(true);await x.evaluate(()=>dispatchEvent(new Event('offline')));ok(await x.locator('[data-offline]').isVisible(),'offline notice');
 await x.locator('[data-send]').tap();await x.waitForTimeout(300);ok(x.url().includes('melden.php')&&await x.inputValue('[name=message]')==='2. OG flackert'&&await x.inputValue('[name=name]')==='Frau Beispiel','offline: not sent, input kept');
 await v.setOffline(false);await x.evaluate(()=>dispatchEvent(new Event('online')));ok(await x.locator('[data-offline]').isHidden(),'online again: notice gone');
 await Promise.all([x.waitForNavigation(),x.locator('[data-send]').tap()]);ok((await x.textContent('main')).includes('Ihre Meldung ist angekommen'),'sent after reconnect');
 // Portal: Ladezustand und kein Doppel-Senden
 await x.goto(base+'/portal.php?k='+P);await x.evaluate(()=>{window.__subs=0;window.addEventListener('submit',e=>{if(!e.defaultPrevented)window.__subs++;e.preventDefault();});});
 const btn=x.locator('.pub-done-btn').first();await btn.evaluate(el=>el.click());ok(await btn.getAttribute('aria-busy')==='true','portal button shows busy state');
 await btn.evaluate(el=>el.click());ok(await x.evaluate(()=>window.__subs)===1,'no double submit');
 await v.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('portal design browser checks passed: '+n);
}catch(e){e.message='after check '+n+': '+e.message;throw e;}finally{await b.close();}})().catch(e=>{console.error(String(e.message).replace(/\s+/g,' ').slice(0,400));process.exit(1)});
