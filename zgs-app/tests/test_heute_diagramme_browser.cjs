const {chromium}=require('playwright');
// Diagramme auf „Heute“ (rechte Spalte): „Erledigt diese Woche“ (7 Tage) und Schlüsseldienst-Umsatz (6 Monate).
// Prüft in 390/820/1180/1440 px (Umsatz erst ab 1024 px): sichtbar, im Kasten, Werte stimmen mit den erfundenen Testdaten, heute/laufender Monat hervorgehoben,
// Beschriftungen überlappen nicht, versteckte Tabelle für Screenreader, Textkontrast ≥ 4,5:1, Säulen ≥ 3:1. Testdaten: tests/dev/screens_fixture.php.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];
try{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:1440,height:1000}});const p=await c.newPage();
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();await p.waitForLoadState('load');
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));
  await x.goto(base+'/index.php');await x.waitForLoadState('load');
  const r=await x.evaluate(()=>{const lum=c=>{const m=c.match(/[\d.]+/g).map(Number);const f=v=>{v/=255;return v<=.03928?v/12.92:((v+.055)/1.055)**2.4};return .2126*f(m[0])+.7152*f(m[1])+.0722*f(m[2])};const cr=(a,b)=>{const A=lum(a),B=lum(b);return (Math.max(A,B)+.05)/(Math.min(A,B)+.05)};
   const bg=el=>{for(let e=el;e;e=e.parentElement){const c=getComputedStyle(e).backgroundColor;if(!/rgba\(0, 0, 0, 0\)|transparent/.test(c)&&!/, 0\)$/.test(c))return c}return 'rgb(16,20,18)'};
   return [...document.querySelectorAll('.mc-wrap')].map(wr=>{const svg=wr.querySelector('svg'),box=wr.closest('.widget,.card,section')||wr.parentElement,sr=svg.getBoundingClientRect(),br=box.getBoundingClientRect();
    const cardBg=bg(box);const texts=[...svg.querySelectorAll('text')].map(t=>{const q=t.getBoundingClientRect();return {t:t.textContent,cls:t.getAttribute('class'),x:q.left,y:q.top,r:q.right,b:q.bottom,c:cr(getComputedStyle(t).fill,cardBg)}});
    const bars=[...svg.querySelectorAll('.mc-bar')].map(e=>({hi:e.classList.contains('is-hi'),c:cr(getComputedStyle(e).fill,cardBg),h:e.getBoundingClientRect().height}));
    const rows=[...wr.querySelectorAll('table tr')].map(tr=>[tr.querySelector('th').textContent,tr.querySelector('td').textContent]);
    return {label:svg.getAttribute('aria-label'),role:svg.getAttribute('role'),vis:sr.width>0&&sr.height>0,inside:sr.left>=br.left-1&&sr.right<=br.right+1,w:sr.width,texts,bars,rows,cap:(wr.querySelector('table caption')||{}).textContent,srHidden:(()=>{const t=wr.querySelector('table'),s=getComputedStyle(t);return s.position==='absolute'&&s.overflow==='hidden'&&t.getBoundingClientRect().height<=2})()}})});
  const wk=r.find(d=>/Erledigte Aufgaben/.test(d.label)),lk=r.find(d=>/Schlüsseldienst-Umsatz/.test(d.label));
  ok(wk&&lk,'both charts present at '+w+': '+r.map(d=>d.label).join('|'));
  // Unter 1024 px blendet Design v1 die Zahlen-Kacheln der rechten Spalte aus (wenige Zahlen am Handy) – der Umsatz gehört dazu.
  ok(w<1024?!lk.vis:lk.vis,'revenue chart only from 1024 px at '+w);
  for(const d of (w<1024?[wk]:[wk,lk])){
   ok(d.role==='img'&&d.vis&&d.inside,'chart visible and inside its card at '+w+': '+d.label+' '+JSON.stringify({vis:d.vis,inside:d.inside}));
   ok(d.w>=240,'chart wide enough at '+w+': '+d.w);
   ok(d.srHidden&&d.cap===d.label&&d.rows.length===(d===wk?7:6),'screen-reader table with all values at '+w+': '+d.label);
   ok(d.bars.filter(x=>x.hi).length===1,'exactly one highlighted bar (heute / laufender Monat) at '+w+': '+d.label);
   ok(d.bars.every(x=>x.c>=3),'bars ≥ 3:1 against card at '+w+': '+d.bars.map(x=>x.c.toFixed(2)).join(','));
   ok(d.texts.every(t=>t.c>=4.5),'labels ≥ 4.5:1 at '+w+': '+d.texts.filter(t=>t.c<4.5).map(t=>t.t+' '+t.c.toFixed(2)).join(','));
   const lab=d.texts;const hit=[];for(let i=0;i<lab.length;i++)for(let j=i+1;j<lab.length;j++){const a=lab[i],c2=lab[j];if(a.x<c2.r-1&&c2.x<a.r-1&&a.y<c2.b-1&&c2.y<a.b-1)hit.push(a.t+'/'+c2.t)}
   ok(!hit.length,'no overlapping labels at '+w+': '+hit.join(','));
  }
  ok(wk.rows.map(x=>x[0]).join(',')==='Mo,Di,Mi,Do,Fr,Sa,So','week days Mo–So at '+w);
  if(w>=1024){ok(lk.rows.every(x=>/^\d{1,3}(\.\d{3})* €$/.test(x[1])),'revenue formatted in euro at '+w+': '+lk.rows.map(x=>x[1]).join(','));
  ok(lk.rows.some(x=>x[1]!=='0 €'),'fixture revenue visible at '+w);}
  const lead=await x.locator('.w-lead').first().textContent();ok(/erledigt/.test(lead)&&/(letzte Woche bis \w+|noch nichts erledigt)/.test(lead),'week sentence compares to the same weekday last week at '+w+': '+lead);
  await v.close();}
 ok(!errors.length,'no page errors '+errors.join('|'));console.log('heute diagramme browser checks passed: '+n+' (390/820/1180/1440, synthetic data, no real device test)');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
