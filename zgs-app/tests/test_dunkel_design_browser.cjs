const {chromium}=require('playwright');
// Design v2 „Dunkel“: Zentrale-Seiten in 390/820/1180/1440 px dunkel, ohne seitliches Scrollen, Text lesbar (Kontrast ≥ 4,5:1),
// Heute-Kacheln vorhanden und groß genug, Drucken hell, Helfer-App bleibt hell. Erfundene Testdaten (tests/dev/screens_fixture.php).
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
// Kontrast: Textfarbe gegen den nächsten nicht durchsichtigen Hintergrund (Verläufe: erste Verlaufsfarbe)
const contrastFn=()=>{const rgb=s=>{const m=s.match(/rgba?\(([^)]+)\)/);if(!m)return null;const p=m[1].split(/[ ,\/]+/).filter(Boolean).map(Number);return {r:p[0],g:p[1],b:p[2],a:p.length>3?p[3]:1}};
 const lum=c=>{const f=v=>{v/=255;return v<=.03928?v/12.92:Math.pow((v+.055)/1.055,2.4)};return .2126*f(c.r)+.7152*f(c.g)+.0722*f(c.b)};
 const bgOf=el=>{for(let e=el;e;e=e.parentElement){const cs=getComputedStyle(e);const g=cs.backgroundImage.match(/rgba?\([^)]+\)/);if(g&&cs.backgroundImage.includes('linear-gradient')){const c=rgb(g[0]);if(c&&c.a>.9)return c;}const c=rgb(cs.backgroundColor);if(c&&c.a>.9)return c;}return rgb(getComputedStyle(document.body).backgroundColor)||{r:16,g:20,b:18,a:1}};
 window.__contrast=el=>{const fg=rgb(getComputedStyle(el).color),bg=bgOf(el);const a=lum(fg),c=lum(bg);return (Math.max(a,c)+.05)/(Math.min(a,c)+.05)};};
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');
 ok(await p.evaluate(()=>{const m=getComputedStyle(document.body).backgroundColor.match(/\d+/g).map(Number);return m[0]<40&&m[1]<40&&m[2]<40}),'login page is dark');
 await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 ok(await p.locator('meta[name=theme-color]').getAttribute('content')==='#101412','dark theme-color for the iPhone status bar');
 const pages=['/index.php','/planner.php?view=week','/objects.php','/mail.php','/more.php','/leads.php','/notes.php'];
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));await x.addInitScript(contrastFn);
  for(const u of pages){const r=await x.goto(base+u);await x.waitForLoadState('load');ok(r.status()===200,'status '+u+' '+w);
   ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll '+u+' at '+w);
   ok(await x.evaluate(()=>{const m=getComputedStyle(document.body).backgroundColor.match(/\d+/g).map(Number);return m[0]<40&&m[1]<40&&m[2]<40}),'dark background '+u+' at '+w);
   const low=await x.evaluate(()=>[...document.querySelectorAll('main h1,main h2,main h3,main p,main a,main button,main summary,main label,main small,main .muted,main .tile-label,main .tile-num,main .tile-sub,main .tile-text,main strong,main .tag,main .badge,main .pill,main span')].filter(e=>e.tagName!=='SPAN'||[...e.childNodes].some(c=>c.nodeType===3&&c.textContent.trim())).filter(e=>{const r=e.getBoundingClientRect();if(!r.width||!r.height||!e.textContent.trim())return false;if(e.closest('details:not([open])')&&e.tagName!=='SUMMARY')return false;const cs=getComputedStyle(e);if(cs.visibility==='hidden'||+cs.opacity<.9)return false;return window.__contrast(e)<4.5;}).map(e=>e.textContent.trim().slice(0,30)+':'+window.__contrast(e).toFixed(2)));
   ok(!low.length,'text contrast ≥ 4.5 on '+u+' at '+w+': '+low.slice(0,6).join(' | '));}
  await x.goto(base+'/index.php');await x.waitForLoadState('load');
  const tiles=await x.locator('.tiles .tile').evaluateAll(t=>t.map(e=>({c:e.className,h:e.getBoundingClientRect().height,href:e.getAttribute('href')})));
  ok(tiles.length>=2&&tiles[0].c.includes('t-today'),'tiles start with today at '+w);
  ok(tiles.every(t=>t.h>=44&&t.href),'tiles are links ≥ 44 px at '+w);
  ok(tiles.some(t=>t.c.includes('t-leads')&&t.href==='leads.php')&&tiles.some(t=>t.c.includes('t-late')),'leads and late tiles with fixture data at '+w);
  const rows=await x.locator('.tiles .tile').evaluateAll(t=>[...new Set(t.map(e=>Math.round(e.getBoundingClientRect().top)))].length);
  ok(w<700?rows>=2:(w>=1024?rows===1:rows<=2),'tile rows at '+w+': '+rows);
  if(w<1024){const tb=await x.evaluate(()=>{const t=document.querySelector('.tabbar'),r=t.getBoundingClientRect(),c=document.querySelector('.content');return {gap:innerHeight-r.bottom,side:r.left,rad:parseFloat(getComputedStyle(t).borderTopLeftRadius),h:r.height,pad:parseFloat(getComputedStyle(c).paddingBottom),cur:getComputedStyle(t.querySelector('a[aria-current=page]')).backgroundColor}});
   ok(tb.gap>=8&&tb.side>=8&&tb.rad>=20,'floating tab bar at '+w+': '+JSON.stringify(tb));ok(tb.pad>=tb.h+tb.gap,'content clears the tab bar at '+w);ok(tb.cur!=='rgba(0, 0, 0, 0)','active tab highlighted at '+w);}
  await v.close();}
 // Drucken bleibt hell
 await p.goto(base+'/index.php');await p.emulateMedia({media:'print'});
 ok(await p.evaluate(()=>getComputedStyle(document.body).backgroundColor==='rgb(255, 255, 255)'),'print is light');await p.emulateMedia({media:'screen'});
 // Helfer-App bleibt hell (eigenes Stylesheet aussen.css)
 const hc=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844}});const hp=await hc.newPage();await hp.goto(base+'/helfer.php');await hp.waitForLoadState('load');
 ok(await hp.evaluate(()=>![...document.styleSheets].some(s=>(s.href||'').includes('zentrale.css'))),'helper app does not load zentrale.css');
 ok(await hp.evaluate(()=>{const m=getComputedStyle(document.body).backgroundColor.match(/\d+/g).map(Number);return m[0]>200&&m[1]>200&&m[2]>200}),'helper app stays light');await hc.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('dunkel design browser checks passed: '+n+' (390/820/1180/1440, synthetic data, no real device test)');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
