const {chromium}=require('playwright');
// Design v2, Seiten Objekte / Objektseite / Kunden in 390/820/1180/1440 px: kein seitliches Scrollen, keine Adresse mit PLZ im Kopf
// und in Listen (nur Objektname), keine Großbuchstaben-Überschriften, Tippflächen ≥ 44 px, Textkontrast ≥ 4,5:1, leere Suche erklärt sich.
// Erfundene Testdaten (tests/dev/screens_fixture.php), kein Gerätetest.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 await p.goto(base+'/objects.php');const obj=await p.locator('.list a[href*="property.php?id="]').first().getAttribute('href');
 await p.goto(base+'/customers.php');const cus=await p.locator('.cus-list a[href*="customers.php?id="]').first().getAttribute('href');ok(obj&&cus,'links found');
 const PLZ=/\b\d{5}\s+[A-ZÄÖÜ][a-zäöüß]+/;
 const pages=[['objekte','/objects.php'],['objekt','/'+obj.replace(/^\//,'')],['kunden','/customers.php'],['kunde','/'+cus.replace(/^\//,'')]];
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  for(const [name,u] of pages){const r=await x.goto(base+u);await x.waitForLoadState('load');ok(r.status()===200,name+' status '+w);
   ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll '+name+' at '+w);
   const head=await x.evaluate(()=>[...document.querySelectorAll('main h1, main h1 + p, main .page-sub, main .sub, main .list a, main .cus-list a')].map(e=>e.innerText).join(' | '));
   ok(!PLZ.test(head),'no address with postcode in header/lists on '+name+' at '+w+': '+(head.match(PLZ)||[''])[0]);
   if(name==='kunden'){const cb=await x.locator('.cus-search input[type=checkbox]').boundingBox();ok(cb&&cb.x>=8&&cb.width>=16,'archive checkbox fully visible at '+w+': '+JSON.stringify(cb));}
   const caps=await x.evaluate(()=>[...document.querySelectorAll('main h2,main h3,main .section-title')].filter(e=>e.offsetParent&&getComputedStyle(e).textTransform==='uppercase').map(e=>e.textContent.trim()));
   ok(!caps.length,'no all-caps headings on '+name+' at '+w+': '+caps.join('|'));
   const small=await x.evaluate(()=>[...document.querySelectorAll('main a[href],main button,main summary,main select,main input:not([type=hidden]):not([type=checkbox]):not([type=radio])')].filter(e=>{const r=e.getBoundingClientRect();if(!r.width||!r.height)return false;if(e.closest('p,li,small,.hint,.muted,td')&&e.tagName==='A'&&getComputedStyle(e).display==='inline')return false;return r.height<43.5}).map(e=>e.tagName+'.'+e.className+' '+(e.textContent||e.name||e.type).trim().slice(0,40)+' '+Math.round(e.getBoundingClientRect().height)));
   ok(!small.length,'tap targets ≥ 44 px on '+name+' at '+w+': '+small.join(' | '));
   const low=await x.evaluate(()=>{const lum=c=>{const m=c.match(/[\d.]+/g).map(Number);const f=v=>{v/=255;return v<=.03928?v/12.92:((v+.055)/1.055)**2.4};return .2126*f(m[0])+.7152*f(m[1])+.0722*f(m[2])};
    const bg=el=>{for(let e=el;e;e=e.parentElement){const s=getComputedStyle(e);if(s.backgroundImage!=='none'&&e!==document.body&&e!==document.documentElement)return null;const c=s.backgroundColor;const a=c.match(/[\d.]+/g);if(a&&(a.length<4||+a[3]>.5))return c}return 'rgb(16,20,18)'};
    const out=[];for(const e of document.querySelectorAll('main *')){if(!e.offsetParent||e.closest('svg,.sr-only,[hidden]'))continue;const own=[...e.childNodes].some(t=>t.nodeType===3&&t.textContent.trim());if(!own)continue;const s=getComputedStyle(e);if(s.visibility==='hidden'||+s.opacity<.5)continue;const g=bg(e);if(!g)continue;const A=lum(s.color),B=lum(g);const cr=(Math.max(A,B)+.05)/(Math.min(A,B)+.05);if(cr<4.5)out.push(e.textContent.trim().slice(0,30)+' '+cr.toFixed(2))}return out});
   ok(!low.length,'text contrast ≥ 4.5 on '+name+' at '+w+': '+low.slice(0,5).join(' | '));
  }
  await v.close();}
 // Objektliste: Nebenlinks unter der Liste, Anlegen oben
 await p.goto(base+'/objects.php');const pos=await p.evaluate(()=>{const y=s=>document.querySelector(s).getBoundingClientRect().top;return [y('.obj-actions'),y('.list'),y('.obj-more')]});ok(pos[0]<pos[1]&&pos[1]<pos[2],'actions → list → more links');
 ok(await p.locator('.obj-more a').count()===3,'three side links below the list');
 // Leere Suche
 await p.goto(base+'/customers.php?q=gibtesnicht-xyz');ok(/Kein Kunde gefunden/.test(await p.locator('.empty').innerText()),'customer empty search explained');
 await p.goto(base+'/objects.php?q=gibtesnicht-xyz');ok(/Kein Objekt gefunden/.test(await p.locator('.empty').innerText()),'object empty search explained');
 // Kunde: Objekte nur mit Namen, Änderungen eingeklappt
 await p.goto(base+'/'+cus.replace(/^\//,''));ok(!PLZ.test(await p.locator('main .card').first().innerText()),'customer card without postcode address');
 const hist=p.locator('.cus-history');if(await hist.count())ok(!(await hist.getAttribute('open')!==null),'history collapsed');
 ok(!/UTC/.test(await p.locator('main').innerText()),'no UTC wording');
 // Ohne Anmeldung: zurück zur Anmeldung
 const anon=await b.newContext({ignoreHTTPSErrors:true});const a=await anon.newPage();await a.goto(base+'/customers.php');ok(/index\.php/.test(a.url()),'customers needs login');await a.goto(base+'/objects.php');ok(/index\.php/.test(a.url()),'objects needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('objekte design browser checks passed: '+n+' (390/820/1180/1440, synthetic data, no real device test)');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
