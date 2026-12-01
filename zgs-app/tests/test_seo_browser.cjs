const {chromium}=require('playwright');
// 540 Geo-Grid: Seite mit Karte (Kacheln lokal nachgestellt, keine externen Aufrufe), Rückfall-Raster, „Das bin ich“, Suchbegriffe,
// Wettbewerber, Verlauf, Kosten, Erweitert/CSV – in 390/820/1180/1440 px. Synthetische Daten, kein DataForSEO-Zugang in der Testumgebung.
const PNG=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=','base64');
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:'/usr/bin/chromium',args:['--no-sandbox']});const errors=[];const shots=process.env.GSZ_SHOTS||'';const external=[];
const ctx=async(w,h,tiles)=>{const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:w,height:h}});
 await c.route(/^https?:\/\/(?!127\.0\.0\.1)/,r=>{const u=r.request().url();if(/^https:\/\/tile\.openstreetmap\.org\//.test(u))return tiles?r.fulfill({status:200,contentType:'image/png',body:PNG}):r.abort();external.push(u);return r.abort();});return c;};
try{const c=await ctx(1440,1000,true);const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('Local-Test-Only-2026!');await p.getByRole('button',{name:/^Anmelden$/}).click();
 let r=await p.goto(base+'/seo.php');ok(r.status()===200,'page 200');let main=await p.textContent('main');
 ok(main.includes('der Punkte in den Top 3')&&main.includes('Messung vom'),'kpi + date');ok(!/BLOCKED|autorisierte Quelle|Scraping/.test(main),'old warning texts gone');
 ok(!/place_id|ChIJ_|51\.9069|8\.3785/.test(await p.evaluate(()=>{const m=document.querySelector('main').cloneNode(true);m.querySelectorAll('#erweitert,script').forEach(x=>x.remove());return m.innerText;})),'no ids/coordinates in main view');
 ok(await p.locator('.seo-kw .chip').count()===4&&(await p.locator('.seo-kw .chip.is-on').textContent()).includes('Schlüsseldienst'),'4 keyword chips');
 ok(main.includes('Welcher Eintrag bist du?'),'ask who I am');await p.locator('.seo-me-filter').fill('gebäude');ok(await p.locator('.seo-me-list li:not([hidden])').count()===1,'filter list');
 if(shots)await p.screenshot({path:shots+'/seo-ich.png',fullPage:true});
 await p.locator('.seo-me-list li:not([hidden])').getByRole('button',{name:'Das bin ich'}).click();main=await p.textContent('main');
 ok(main.includes('Deine Positionen sind jetzt')&&!main.includes('Welcher Eintrag bist du?'),'confirmed');const kpi=await p.locator('.seo-kpi strong').textContent();ok(/^\d+ %$/.test(kpi.trim())&&kpi.trim()!=='0 %','share > 0: '+kpi);
 ok(/Punkte zur Messung davor/.test(main),'delta to previous');
 await p.locator('#seo-map .seo-pin').first().waitFor({timeout:8000});ok(await p.locator('#seo-map .seo-pin').count()===49,'49 pins on map');ok(await p.locator('.seo-fallback').isHidden(),'grid hidden when map loads');
 ok((await p.locator('.leaflet-control-attribution').textContent()).includes('OpenStreetMap'),'map attribution');
 await p.locator('#seo-map .seo-pin.seo-top').first().click();let det=await p.locator('#seo-detail').textContent();ok(/Platz \d/.test(det),'tap point: own position '+det);
 await p.locator('#seo-map .seo-pin.seo-none').first().click();det=await p.locator('#seo-detail').textContent();ok(det.includes('nicht unter den ersten 20')&&det.includes('Mitbewerber A'),'not found point shows top 3');
 ok((await p.textContent('main')).includes('Wer steht am häufigsten vor dir')&&await p.locator('.seo-comp li').count()>=3,'competitors');ok(await p.locator('.seo-hist-col').count()===2,'history 2 measurements');
 main=await p.textContent('.seo-measure');ok(main.includes('49 Punkte × 4 Suchbegriffe = 196 Abfragen')&&main.includes('0,12 $')&&await p.locator('.seo-measure button.primary').isDisabled(),'cost shown, button disabled without access');
 // Aufgaben aus der Messung
 ok(await p.locator('#aufgaben').isVisible()&&(await p.textContent('#aufgaben')).includes('Was du jetzt tun kannst')&&await p.locator('#aufgaben .seo-zone').count()>=1,'actions card with weak zones');
 ok((await p.textContent('#aufgaben')).includes('Stadtteil eintragen'),'asks to name districts first');
 await p.locator('#erweitert > summary').click();for(const z of ['n','no','o','so','s','sw','w','nw'])await p.locator(`#erweitert [name="zone[${z}]"]`).fill('Spexard');await p.getByRole('button',{name:'Stadtteile speichern'}).click();await p.waitForLoadState('load');
 main=await p.textContent('main');ok(main.includes('Stadtteile gespeichert')&&main.includes('Spexard (')&&main.includes('Frau Beispiel')&&await p.locator('#aufgaben button',{hasText:'Per WhatsApp bitten'}).count()>=1,'named zone lists customer with WhatsApp request');
 ok(main.includes('Stadtteil-Seite Spexard ergänzen'),'existing district page suggested');
 const before=await p.locator('#aufgaben .seo-steps > li').count();await p.locator('#aufgaben .seo-steps > li',{hasText:'Beitrag im Google-Unternehmensprofil'}).first().getByRole('button',{name:'Erledigt'}).click();await p.waitForLoadState('load');
 ok((await p.textContent('main')).includes('Erledigt – taucht frühestens')&&await p.locator('#aufgaben .seo-steps > li').count()===before-1,'step marked done');
 await p.goto(base+'/index.php');ok((await p.textContent('main')).includes('Google Maps diese Woche'),'Heute shows Google Maps tasks');await p.goto(base+'/seo.php');
 if(shots)await p.screenshot({path:shots+'/seo-1440.png',fullPage:true});
 await p.locator('.seo-kw .chip',{hasText:'Türöffnung'}).click();ok(p.url().includes('begriff=')&&(await p.locator('.seo-kw .chip.is-on').textContent()).includes('Türöffnung'),'switch keyword');
 // Erweitert
 await p.locator('#erweitert > summary').click();await p.locator('#erweitert [name=cap]').fill('1500');await p.locator('#erweitert').getByRole('button',{name:'Speichern'}).last().click();ok((await p.textContent('main')).includes('Monatsgrenze gespeichert'),'cap saved');
 await p.locator('#erweitert > summary').click();ok((await p.textContent('#erweitert')).includes('von 1500 Abfragen')&&(await p.textContent('#erweitert')).includes('Google-Kennung'),'advanced shows usage + own id note');
 const tpl=await c.request.get(base+'/seo_export.php?template=1');ok(tpl.status()===200&&/punkt\W+;\W*breitengrad/.test(await tpl.text()),'csv template still available');
 await p.locator('#erweitert [name=location]').fill('Gütersloh');await p.locator('#erweitert input[placeholder="Keyword"]').fill('Gebäudereinigung');await p.getByRole('button',{name:'Keyword anlegen'}).click();await p.locator('#erweitert > summary').click();ok(await p.locator('#erweitert select[name=keyword_id] option').count()===1,'csv keyword created');
 await p.goto(base+'/connections.php');ok((await p.textContent('main')).includes('Google-Maps-Messung (DataForSEO)')&&await p.locator('#dataforseo').count()===1,'connections section');
 await p.goto(base+'/system_check.php');ok((await p.textContent('body')).includes('Ausgehende HTTPS-Abfragen'),'status check present');
 // Rückfall ohne Kartenkacheln
 const f=await ctx(390,844,false);await f.addCookies(await c.cookies());const q=await f.newPage();q.on('pageerror',e=>errors.push(e.message));await q.goto(base+'/seo.php');await q.waitForTimeout(9000);
 ok(await q.locator('.seo-fallback').isVisible()&&await q.locator('#seo-map').isHidden()&&await q.locator('.seo-cell').count()===49,'fallback grid without tiles');
 await q.locator('.seo-cell.seo-top').first().click();ok(/Platz \d/.test(await q.locator('#seo-detail').textContent()),'fallback cell detail');if(shots)await q.screenshot({path:shots+'/seo-390-rueckfall.png',fullPage:true});
 // Breiten
 for(const [w,h] of [[390,844],[820,1180],[1180,820],[1440,1000]]){const v=await ctx(w,h,true);await v.addCookies(await c.cookies());const x=await v.newPage();x.on('pageerror',e=>errors.push(e.message));const rr=await x.goto(base+'/seo.php');
  ok(rr.status()===200&&await x.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll at '+w);if(shots&&w!==1440){await x.locator('#seo-map .seo-pin').first().waitFor({timeout:8000}).catch(()=>{});await x.screenshot({path:shots+'/seo-'+w+'.png',fullPage:true});}await v.close();}
 ok(!external.length,'no external requests besides mocked tiles: '+external.slice(0,3).join(','));ok(!errors.length,'no page errors '+errors.join('|'));console.log('seo browser checks passed: '+n);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
