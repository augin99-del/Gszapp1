const {chromium}=require('playwright');
// Design v2: Anfragen (leads.php), Merkliste (notes.php), Immobilien (immobilien.php) in 390/820/1180/1440 px:
// kein seitliches Scrollen, keine Adresse mit PLZ in Kopf und Listen, keine Großbuchstaben-Überschriften,
// Tippflächen ≥ 44 px, Textkontrast ≥ 4,5:1, Zustände erklären sich. Erfundene Testdaten, kein Gerätetest.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 // Leere Zustände erklären sich (vor dem Anlegen)
 await p.goto(base+'/leads.php');ok(/Keine offenen Anfragen/.test(await p.locator('main').innerText()),'leads empty state');
 await p.goto(base+'/notes.php');ok(/Keine offenen To-dos/.test(await p.locator('main').innerText()),'notes empty state');
 // Erfundene Anfrage und To-dos über die Oberfläche anlegen
 await p.goto(base+'/leads.php');await p.locator('#neu summary').click();const f=p.locator('#neu form');await f.locator('[name=name]').fill('Erika Beispiel');await f.locator('[name=phone]').fill('0000 000000');await f.locator('[name=service]').fill('Treppenhausreinigung');await f.locator('[name=place]').fill('Gütersloh');await f.locator('[name=message]').fill('Angebot für ein Haus mit 8 Parteien.');await f.getByRole('button',{name:'Speichern'}).click();await p.waitForLoadState('load');
 ok(await p.locator('.lead-list .lead').count()>=1,'lead listed');
 for(const t of ['Glühbirne Keller tauschen','Tür Hinterhof ölen']){await p.goto(base+'/notes.php');const q=p.locator('main form.quick-note').first();await q.locator('[name=title]').fill(t);await q.getByRole('button',{name:'Merken'}).click();await p.waitForLoadState('load');}
 await p.goto(base+'/notes.php');ok(/Glühbirne Keller/.test(await p.locator('main').innerText()),'notes listed');
 const PLZ=/\b\d{5}\s+[A-ZÄÖÜ][a-zäöüß]+/;
 const pages=[['anfragen','/leads.php'],['anfragen-auftrag','/leads.php?status=auftrag'],['merkliste','/notes.php'],['immobilien','/immobilien.php']];
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  for(const [name,u] of pages){const r=await x.goto(base+u);await x.waitForLoadState('load');ok(r.status()===200,name+' status '+w);
   ok(await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll '+name+' at '+w);
   const head=await x.evaluate(()=>[...document.querySelectorAll('main h1, main h1 + p, main .page-sub, main .list a, main .estate-card, main .ep-card, main .house-card, main a.card')].map(e=>e.innerText).join(' | '));
   ok(!PLZ.test(head),'no address with postcode in header/lists on '+name+' at '+w+': '+(head.match(PLZ)||[''])[0]);
   const caps=await x.evaluate(()=>[...document.querySelectorAll('main h2,main h3,main .section-title')].filter(e=>e.offsetParent&&getComputedStyle(e).textTransform==='uppercase').map(e=>e.textContent.trim()));
   ok(!caps.length,'no all-caps headings on '+name+' at '+w+': '+caps.join('|'));
   const small=await x.evaluate(()=>[...document.querySelectorAll('main a[href],main button,main summary,main select,main input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=file])')].filter(e=>{const r=e.getBoundingClientRect();if(!r.width||!r.height)return false;if(e.closest('p,li,small,.hint,.muted,td')&&e.tagName==='A'&&getComputedStyle(e).display==='inline')return false;const lab=e.closest('label');const t=lab&&lab.getBoundingClientRect();return Math.max(r.height,t&&lab.contains(e)&&e.tagName==='INPUT'?0:0)<44}).map(e=>(e.innerText||e.getAttribute('aria-label')||e.name||e.tagName).trim().slice(0,30)+' '+Math.round(e.getBoundingClientRect().height)));
   ok(!small.length,'tap targets ≥ 44 px on '+name+' at '+w+': '+small.join(' | '));
   const low=await x.evaluate(()=>{const lum=c=>{const m=c.match(/[\d.]+/g).map(Number);const f=v=>{v/=255;return v<=.03928?v/12.92:((v+.055)/1.055)**2.4};return .2126*f(m[0])+.7152*f(m[1])+.0722*f(m[2])};
    const bg=el=>{for(let e=el;e;e=e.parentElement){const s=getComputedStyle(e);if(s.backgroundImage!=='none'&&e!==document.body&&e!==document.documentElement)return null;const c=s.backgroundColor;const a=c.match(/[\d.]+/g);if(a&&(a.length<4||+a[3]>.5))return c}return 'rgb(16,20,18)'};
    const out=[];for(const e of document.querySelectorAll('main *')){if(!e.offsetParent||e.closest('svg,.sr-only,[hidden]'))continue;const own=[...e.childNodes].some(t=>t.nodeType===3&&t.textContent.trim());if(!own)continue;const s=getComputedStyle(e);if(s.visibility==='hidden'||+s.opacity<.5)continue;const g=bg(e);if(!g)continue;const A=lum(s.color),B=lum(g);const cr=(Math.max(A,B)+.05)/(Math.min(A,B)+.05);if(cr<4.5)out.push(e.textContent.trim().slice(0,24)+' '+cr.toFixed(2))}return out});
   ok(!low.length,'text contrast ≥ 4.5 on '+name+' at '+w+': '+low.slice(0,5).join(' | '));
  }
  await v.close();}
 // Ohne Anmeldung: zurück zur Anmeldung
 const anon=await b.newContext({ignoreHTTPSErrors:true});const a=await anon.newPage();for(const u of ['/leads.php','/notes.php','/immobilien.php']){await a.goto(base+u);ok(/index\.php/.test(a.url()),u+' needs login');}await anon.close();
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('drei seiten design browser checks passed: '+n+' (390/820/1180/1440, synthetic data, no real device test)');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
