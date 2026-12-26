const {chromium}=require('playwright');
// Design v2, Abfall (alle Objekte, ein Objekt, Woche, leerer Zeitraum) in 390/820/1180/1440 px: kein seitliches Scrollen,
// keine Adresse mit PLZ, keine Großbuchstaben-Überschriften, Tippflächen ≥ 44 px, Textkontrast ≥ 4,5:1, Zustände erklären sich.
// Erfundene Testdaten (tests/dev/screens_fixture.php), kein Gerätetest.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 const PLZ=/\b\d{5}\s+[A-ZÄÖÜ][a-zäöüß]+/;
 const pages=[['abfall','/waste.php'],['abfallobjekt','/waste.php?property_id=1'],['woche','/waste.php?date='+new Date().toISOString().slice(0,10)],['leer','/waste.php?from=2031-01-05']];
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  for(const [name,u] of pages){const r=await x.goto(base+u);await x.waitForLoadState('load');ok(r.status()===200,name+' status '+w);
   ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll '+name+' at '+w);
   const head=await x.evaluate(()=>[...document.querySelectorAll('main h1, main h1 + p, main .page-sub, main .sub, main .list a, main .cus-list a')].map(e=>e.innerText).join(' | '));
   ok(!PLZ.test(head),'no address with postcode in header/lists on '+name+' at '+w+': '+(head.match(PLZ)||[''])[0]);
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
 // Satz unter der Abholung: „Tonnen raus heute …“ – keine Großschreibung mitten im Satz; Weiterblättern sagt, was kommt
 await p.goto(base+'/waste.php');const rows=await p.locator('.waste-row .muted').allInnerTexts();ok(rows.length>0&&rows.every(t=>/^Tonnen raus /.test(t)&&!/ (Heute|Morgen|Gestern)\b/.test(t)),'pickup sentence lowercase mid-sentence: '+rows.slice(0,2).join(' / '));
 ok(await p.getByRole('link',{name:'Spätere Abholungen'}).count()===1,'pager says what comes');
 ok(/Abholungen/.test(await p.locator('.waste-head .section-title').innerText()),'section title present');
 // Leerer Zeitraum erklärt sich
 await p.goto(base+'/waste.php?from=2031-01-05');ok(/Keine Abholungen/.test(await p.locator('.empty').innerText()),'empty range explained');
 // Einrichtung ohne Objekt: kein roher Fehlertext, zurück zur Abfall-Seite mit Hinweis
 const r0=await p.goto(base+'/waste_setup.php');ok(/waste\.php/.test(p.url())&&r0.status()===200,'setup without object goes back to waste page');ok(/Objekt wählen/.test(await p.locator('body').innerText())&&!/Migration/.test(await p.locator('body').innerText()),'friendly hint without jargon');
 // Ohne Anmeldung: zurück zur Anmeldung
 const anon=await b.newContext({ignoreHTTPSErrors:true});const a=await anon.newPage();await a.goto(base+'/waste.php');ok(/index\.php/.test(a.url()),'waste needs login');await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('abfall design browser checks passed: '+n+' (390/820/1180/1440, synthetic data, no real device test)');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
