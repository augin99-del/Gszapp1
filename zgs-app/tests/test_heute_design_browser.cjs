const {chromium}=require('playwright');
// Design-System v1, Seite „Heute“: in 390/820/1180/1440 px kein seitliches Scrollen, Tippflächen ≥ 44 px, Reihenfolge
// (Kopf → Fortschritt → Braucht Aufmerksamkeit → Tag), eingeklappte Gruppen öffnen sich, keine Großbuchstaben-Überschriften.
// Erfundene Testdaten (tests/dev/screens_fixture.php). Bilder nur mit GSZ_SHOTS.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  const r=await x.goto(base+'/index.php');await x.waitForLoadState('load');ok(r.status()===200,'status '+w);
  ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll at '+w);
  const sum=await x.locator('.today-sum').textContent();ok(/Aufgaben? offen|Alles erledigt|nichts geplant/.test(sum)&&await x.locator('.today-sum progress').count()===(/nichts geplant/.test(sum)?0:1),'summary sentence with progress at '+w+': '+sum.trim());
  ok(await x.locator('.day-kpis').count()===0,'no number tiles any more at '+w);
  const order=await x.evaluate(()=>{const y=s=>{const e=document.querySelector(s);return e?e.getBoundingClientRect().top+scrollY:-1};return [y('.hello h1'),y('.today-sum'),y('.attention'),y('#tag')];});
  ok(order.every(v=>v>=0)&&order[0]<order[1]&&order[1]<order[2]&&order[2]<order[3],'order head → summary → attention → day at '+w+': '+order.join(','));
  const caps=await x.evaluate(()=>[...document.querySelectorAll('main .section-title,main .att-group,main .widget h2')].filter(e=>getComputedStyle(e).textTransform==='uppercase').map(e=>e.textContent.trim()));
  ok(!caps.length,'no all-caps headings at '+w+': '+caps.join('|'));
  // Tippflächen: alle sichtbaren Bedienelemente im Inhalt mindestens 44 px hoch
  const small=await x.evaluate(()=>[...document.querySelectorAll('main a[href],main button,main summary,main select,main input:not([type=hidden])')].filter(e=>{const r=e.getBoundingClientRect();if(!r.width||!r.height)return false;if(getComputedStyle(e).visibility==='hidden')return false;if(e.closest('details:not([open])')&&e.tagName!=='SUMMARY')return false;return r.height<44;}).map(e=>(e.textContent||e.getAttribute('aria-label')||e.tagName).trim().slice(0,30)+':'+Math.round(e.getBoundingClientRect().height)));
  ok(!small.length,'tap targets ≥ 44 px at '+w+': '+small.join(' | '));
  if(w===390){const more=x.locator('.att-more').first();if(await more.count()){ok(await more.locator('.att').first().isHidden(),'week/info collapsed');await more.locator('summary').click();ok(await more.locator('.att').first().isVisible(),'group opens on tap');const gap=await more.evaluate(d=>d.querySelector('.att-list').getBoundingClientRect().top-d.querySelector('summary').getBoundingClientRect().bottom);ok(Math.abs(gap)<1,'open group: list joins its heading (gap '+gap+')');}}
  if(shots)await x.screenshot({path:shots+'/heute-'+w+'.png',fullPage:true});await v.close();}
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('heute design browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
