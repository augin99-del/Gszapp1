const {chromium}=require('playwright');
// „Heute“, rechte Spalte unten: Widget „Letzte Mails“ mit den 3 neuesten Mails aus dem Posteingang.
// Prüft in 390/820/1180/1440 px: sichtbar, letztes Widget, genau 3 Zeilen, neueste zuerst, Ungelesen erkennbar (auch für Screenreader),
// Zeilen ≥ 44 px, Kontrast ≥ 4,5:1, Tipp öffnet die Mail, „Alle“ führt zu Mail. Erfundene Testdaten (tests/dev/screens_fixture.php).
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 // Erwartung aus der Mail-Liste selbst (Posteingang, neueste zuerst)
 await p.goto(base+'/mail.php');const expected=(await p.locator('a.mail-item .mi-subj').allInnerTexts()).slice(0,3).map(t=>t.trim());ok(expected.length===3,'fixture has ≥ 3 inbox mails');
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  await x.goto(base+'/index.php');await x.waitForLoadState('load');
  const wd=x.locator('.cockpit-rail .widget').filter({has:x.locator('h2',{hasText:'Letzte Mails'})});
  ok(await wd.count()===1&&await wd.isVisible(),'mail widget visible at '+w);
  ok(await x.evaluate(()=>{const all=[...document.querySelectorAll('.cockpit-rail .widget')].filter(e=>e.offsetParent);return all.length&&all[all.length-1].querySelector('h2').textContent==='Letzte Mails'}),'mail widget is the last one at '+w);
  const rows=wd.locator('a.w-mail');ok(await rows.count()===3,'exactly 3 mails at '+w);
  const subj=(await rows.locator('.w-main small').allInnerTexts()).map(t=>t.trim());ok(JSON.stringify(subj)===JSON.stringify(expected),'newest first, same as inbox at '+w+': '+subj.join(' | '));
  const info=await rows.evaluateAll(as=>as.map(a=>({h:a.getBoundingClientRect().height,unread:a.classList.contains('is-unread'),sr:!!a.querySelector('.sr-only'),href:a.getAttribute('href')})));
  ok(info.every(i=>i.h>=44),'rows ≥ 44 px at '+w);ok(info.every(i=>i.unread===i.sr),'unread marked for screen readers at '+w);ok(info.some(i=>i.unread),'fixture shows an unread mail at '+w);
  ok(info.every(i=>/^mail\.php\?id=\d+$/.test(i.href)),'rows link to the mail at '+w);
  const low=await wd.evaluate(el=>{const lum=c=>{const m=c.match(/[\d.]+/g).map(Number);const f=v=>{v/=255;return v<=.03928?v/12.92:((v+.055)/1.055)**2.4};return .2126*f(m[0])+.7152*f(m[1])+.0722*f(m[2])};const bg=getComputedStyle(el).backgroundColor;const out=[];
   for(const e of el.querySelectorAll('*')){if(!e.offsetParent||e.closest('.sr-only'))continue;if(![...e.childNodes].some(t=>t.nodeType===3&&t.textContent.trim()))continue;const A=lum(getComputedStyle(e).color),B=lum(bg);const cr=(Math.max(A,B)+.05)/(Math.min(A,B)+.05);if(cr<4.5)out.push(e.textContent.trim().slice(0,20)+' '+cr.toFixed(2))}return out});
  ok(!low.length,'contrast ≥ 4.5 at '+w+': '+low.join(' | '));
  ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll at '+w);
  await v.close();}
 await p.goto(base+'/index.php');const first=p.locator('a.w-mail').first();const s1=(await first.locator('.w-main small').innerText()).trim();await first.click();await p.waitForLoadState('load');
 ok(/mail\.php\?id=\d+/.test(p.url())&&(await p.locator('.mail-read h2').innerText()).trim()===s1,'tap opens the mail');
 await p.goto(base+'/index.php');await p.locator('.widget').filter({has:p.locator('h2',{hasText:'Letzte Mails'})}).getByRole('link',{name:'Alle'}).click();await p.waitForLoadState('load');ok(/mail\.php$/.test(p.url()),'„Alle“ opens Mail');
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('heute mail widget browser checks passed: '+n+' (390/820/1180/1440, synthetic data, no real mailbox)');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
