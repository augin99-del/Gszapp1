const {chromium}=require('playwright');
// Woche, Tag, Route, Termine nach Design-System v1: 4 Breiten ohne seitliches Scrollen, Tippflächen ≥ 44 px, keine
// Großbuchstaben-Überschriften, Woche fasst vergangene freie Tage zusammen und zeigt die Art je Aufgabe, Termine als Liste
// mit Wochentag statt ISO-Datum, Texte ohne Fachjargon. Erfundene Daten (tests/dev/screens_fixture.php).
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';
const small=x=>x.evaluate(()=>[...document.querySelectorAll('main a[href],main button,main summary,main select,main input:not([type=hidden]):not([type=checkbox])')].filter(e=>{const r=e.getBoundingClientRect();if(!r.width||!r.height)return false;if(e.closest('details:not([open])')&&e.tagName!=='SUMMARY')return false;if(getComputedStyle(e).visibility==='hidden')return false;return r.height<44;}).map(e=>(e.textContent||e.name||e.tagName).trim().slice(0,30)+':'+Math.round(e.getBoundingClientRect().height)));
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  for(const [url,name] of [['planner.php?view=week','woche'],['planner.php','tag'],['route.php','route'],['appointments.php','termine']]){const r=await x.goto(base+'/'+url);await x.waitForLoadState('load');ok(r.status()===200,name+' status '+w);
   const main=await x.textContent('main');ok(!main.includes('GSZ_FATAL'),name+' renders '+w);
   ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),name+': no horizontal scroll '+w);const s=await small(x);ok(!s.length,name+': tap targets '+w+': '+s.join('|'));
   const caps=await x.evaluate(()=>[...document.querySelectorAll('main h1,main h2,main h3,main summary')].filter(e=>getComputedStyle(e).textTransform==='uppercase').map(e=>e.textContent.trim()));ok(!caps.length,name+': no all-caps headings '+w);
   ok(!/Heuristik|Provider|Uni\b|Fitnessstudio|Fixtermin|maximal 200|Schätzpuffer:/.test(main),name+': no jargon '+w);
   if(shots)await x.screenshot({path:shots+'/'+name+'-'+w+'.png',fullPage:true});}
  await v.close();}
 const x=p;await x.setViewportSize({width:390,height:844});
 await x.goto(base+'/planner.php?view=week');const wk=await x.textContent('main');
 ok(await x.locator('.row[data-kind]').count()>=3&&await x.locator('.row[data-kind="waste"]').count()>=1,'week rows carry their kind');
 ok(!/(Gestern|Heute|Morgen) ·/.test(wk),'day headings without middot');
 const free=await x.locator('.week-free').count(),frei=(wk.match(/Nichts geplant\./g)||[]).length;ok(free<=1,'past free days merged into one line ('+free+'/'+frei+')');
 await x.goto(base+'/appointments.php');const ap=await x.textContent('main');ok(await x.locator('.appt-row').count()>=1&&!/\d{4}-\d{2}-\d{2}/.test(ap)&&/(Heute|Morgen|Mo|Di|Mi|Do|Fr|Sa|So), \d+\.\d+\./.test(ap)&&!/[a-z]+, \d+\. [A-Z][a-z]+, \d/.test(ap),'appointments as list with weekday, no ISO date');
 await x.goto(base+'/planner.php');ok(await x.locator('#tag .blocks').count()>=1,'day view uses the route-style timeline container');
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('woche design browser checks passed: '+n);
}catch(e){e.message='after check '+n+': '+e.message;throw e;}finally{await b.close();}})().catch(e=>{console.error(String(e.message).replace(/\s+/g,' ').slice(0,400));process.exit(1)});
