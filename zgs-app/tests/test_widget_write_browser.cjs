const {chromium}=require('playwright'),crypto=require('crypto');
// Claude trägt ein: verbinden mit Haken → Aufgabe anlegen → unter „Heute“ sichtbar → Verlauf → Liste in den Einstellungen → Schalter aus sperrt sofort.
// Dazu: ohne Haken nur lesen. Breiten 390/820/1180/1440. Synthetische Daten, Claude nur nachgestellt (kein echter Verbindungsaufbau).
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:process.env.GSZ_TEST_CHROMIUM||'/usr/bin/chromium',args:['--no-sandbox','--host-resolver-rules=MAP claude.ai ~NOTFOUND']});const errors=[],shots=process.env.GSZ_TEST_SHOTS;
const widths=[390,820,1180,1440];
try{
 const pass='Local-Test-Only-2026!',cb='https://claude.ai/api/mcp/auth_callback';
 const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));const api=c.request;
 const fits=async(label)=>{for(const w of widths){await p.setViewportSize({width:w,height:900});ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),label+' fits '+w);
  const small=await p.evaluate(()=>[...document.querySelectorAll('main button, main a, main input:not([type=hidden]):not([type=checkbox])')].filter(x=>x.offsetParent&&x.getBoundingClientRect().height<44&&!x.closest('details:not([open])')&&!x.closest('pre')).map(x=>x.textContent.trim()||x.name).slice(0,3));ok(small.length===0,label+' touch targets ≥ 44px at '+w+': '+small.join('|'));
  if(shots)await p.screenshot({path:`${shots}/${label}-${w}.png`,fullPage:true});}await p.setViewportSize({width:390,height:844});};
 const as=await (await api.get(base+'/mcp_meta.php?d=server')).json();ok(as.scopes_supported.join(' ')==='zentrale:lesen zentrale:aufgaben zentrale:kalender zentrale:konto zentrale:nebenkosten zentrale:bau zentrale:vertrieb','both rights announced');
 const un=await api.post(base+'/mcp.php',{data:{}});ok(un.headers()['www-authenticate'].includes('scope="zentrale:lesen zentrale:aufgaben zentrale:kalender zentrale:konto zentrale:nebenkosten zentrale:bau zentrale:vertrieb"'),'401 names both rights');
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill(pass);await p.getByRole('button',{name:/^Anmelden$/}).click();
 const connect=async(tick,konto=false)=>{
  await p.goto(base+'/widget.php');if(!await p.locator('[name=owner_password]').isVisible())await p.locator('summary',{hasText:/verbinden/i}).first().click();await p.locator('[name=owner_password]').fill(pass);await p.getByRole('button',{name:'Verbinden freigeben'}).click();
  const verifier=crypto.randomBytes(40).toString('base64url'),challenge=crypto.createHash('sha256').update(verifier).digest('base64url');
  const auth=as.authorization_endpoint+'?'+new URLSearchParams({response_type:'code',client_id:'gsz-claude',redirect_uri:cb,code_challenge:challenge,code_challenge_method:'S256',state:'st',resource:base+'/mcp.php'});
  let landed='';const h=r=>{if(r.url().startsWith('https://claude.ai/'))landed=r.url();};p.on('request',h);
  await p.goto(auth);const box=p.locator('[name=eintragen]');ok(await box.count()===1&&await box.isChecked(),'write box shown and ticked by default');
  ok(/nichts ändern, verschieben, abhaken oder löschen/.test(await p.textContent('main')),'consent in plain words');
  if(tick==='shots')await fits('zustimmung');
  for(const x of ['kalender','konto','nebenkosten','bau','vertrieb']){const kb=p.locator('[name='+x+']');ok(await kb.count()===1&&!await kb.isChecked(),x+' box shown, not ticked by default');if(konto)await kb.check();}
  if(!tick)await box.uncheck();
  await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill(pass);await p.getByRole('button',{name:'Verbinden'}).click();for(let i=0;i<50&&!landed;i++)await p.waitForTimeout(100);p.off('request',h);
  const code=new URL(landed).searchParams.get('code');const t=await (await api.post(as.token_endpoint,{form:{grant_type:'authorization_code',code,client_id:'gsz-claude',redirect_uri:cb,code_verifier:verifier,resource:base+'/mcp.php'}})).json();return t;};
 const rpc=async(t,method,params)=>(await (await api.post(base+'/mcp.php',{headers:{Authorization:'Bearer '+t.access_token},data:{jsonrpc:'2.0',id:1,method,params}})).json()).result;
 const today=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Berlin'}).format(new Date());
 // Mit Haken: lesen und eintragen
 const t=await connect('shots');ok(t.scope==='zentrale:lesen zentrale:aufgaben','token has write right');
 ok((await rpc(t,'tools/list',{})).tools.map(x=>x.name).join()==='tagesueberblick,aufgabe_anlegen,notiz_anlegen','three tools');
 const title='Amtsgericht anrufen <i>Test</i>';const r=await rpc(t,'tools/call',{name:'aufgabe_anlegen',arguments:{titel:title,datum:today,uhrzeit:'16:00'}});
 ok(r.isError===false&&r.content[0].text.startsWith('Eingetragen: ')&&r.content[0].text.includes(base+'/task.php?id='),'answer with link: '+r.content[0].text);
 const again=await rpc(t,'tools/call',{name:'aufgabe_anlegen',arguments:{titel:title,datum:today,uhrzeit:'16:00'}});ok(again.structuredContent.doppelt===true&&again.structuredContent.id===r.structuredContent.id,'no duplicate');
 const amb=await rpc(t,'tools/call',{name:'aufgabe_anlegen',arguments:{titel:'Licht',datum:today,objekt:'zzz-unbekannt'}});ok(amb.isError===true&&amb.content[0].text.includes('Nichts eingetragen'),'unknown object refused');
 const note=await rpc(t,'tools/call',{name:'notiz_anlegen',arguments:{text:'Silikon kaufen'}});ok(note.isError===false&&note.content[0].text.includes('/notes.php#notiz-'),'note');
 await p.goto(base+'/index.php');ok((await p.textContent('main')).includes(title)&&await p.locator('main i',{hasText:'Test'}).count()===0,'task under Heute, shown as text');
 await p.goto(r.structuredContent.url);ok(new URL(p.url()).pathname==='/task.php'&&(await p.textContent('main')).includes('von Claude eingetragen'),'history says von Claude eingetragen');
 await p.goto(base+'/notes.php');ok((await p.textContent('main')).includes('Silikon kaufen'),'note on Merkliste');
 await p.goto(base+'/widget.php');const log=p.locator('#eintraege li');ok(await log.count()===2&&(await log.first().textContent()).includes('Silikon kaufen')&&(await log.nth(1).textContent()).includes(title),'list of Claude entries');
 ok(await p.locator('#eintraege a[href^="task.php?id="]').count()===1&&(await p.textContent('main')).includes('liest und trägt ein'),'link and rights shown');
 await fits('claude-verbindung');
 // Schalter aus: sofort gesperrt
 await p.getByRole('button',{name:'Eintragen ausschalten'}).click();ok((await p.textContent('main')).includes('Eintragen ist ausgeschaltet'),'switched off');
 const off=await rpc(t,'tools/call',{name:'aufgabe_anlegen',arguments:{titel:'Nach dem Ausschalten',datum:today}});ok(off.isError===true&&off.content[0].text.includes('ausgeschaltet'),'blocked at once');
 ok((await rpc(t,'tools/call',{name:'tagesueberblick',arguments:{}})).isError===false,'reading still works');
 await p.goto(base+'/index.php');ok(!(await p.textContent('main')).includes('Nach dem Ausschalten'),'nothing created');
 await p.goto(base+'/widget.php');await p.getByRole('button',{name:'Eintragen einschalten'}).click();ok((await p.textContent('main')).includes('Eintragen ist erlaubt'),'switched on');
 // Ohne Haken: nur lesen
 const ro=await connect(false);ok(ro.scope==='zentrale:lesen','unticked: read only');ok((await rpc(ro,'tools/list',{})).tools.length===1,'read only: one tool');
 const deny=await rpc(ro,'tools/call',{name:'aufgabe_anlegen',arguments:{titel:'Darf nicht',datum:today}});ok(deny.isError===true&&deny.content[0].text.includes('nur lesen'),'read only cannot write');
 await p.goto(base+'/widget.php');ok((await p.textContent('main')).includes('nur lesen'),'read-only connection labelled');
 // Weitere Rechte: nur mit eigenen Haken
 const kt=await connect(false,true);ok(kt.scope==='zentrale:lesen zentrale:kalender zentrale:konto zentrale:nebenkosten zentrale:bau zentrale:vertrieb','extra rights without task right');ok((await rpc(kt,'tools/list',{})).tools.length===12,'12 tools');
 const big='x'.repeat(100000);const kr=await rpc(kt,'tools/call',{name:'kontoauszug_einreichen',arguments:{text:big,sha256:crypto.createHash('sha256').update(big).digest('hex')}});ok(kr.isError===true&&/gespeichert|übernommen/.test(kr.content[0].text),'100 KB body reaches the tool: '+JSON.stringify(kr));
 const far=new Date(Date.now()+20*864e5).toISOString().slice(0,10);const cal=await rpc(kt,'tools/call',{name:'kalender_lesen',arguments:{von:today,bis:far,suche:'Amtsgericht'}});const tk=cal.structuredContent.eintraege.find(x=>x.titel===title);ok(!!tk,'calendar finds the task');
 const mv=await rpc(kt,'tools/call',{name:'aufgabe_aendern',arguments:{id:tk.id,stand:tk.stand,aktion:'erledigt'}});ok(mv.isError===false&&mv.content[0].text.startsWith('Abgehakt'),'task done: '+mv.content[0].text);
 await p.goto(base+'/task.php?id='+tk.id);ok((await p.textContent('main')).includes('von Claude geändert'),'history says von Claude geändert');
 const co=await rpc(kt,'tools/call',{name:'nebenkosten_lesen',arguments:{haus:'Lindenweg',von:'2025-01-01',bis:'2025-12-31'}});ok(co.isError===false&&co.structuredContent.wohnungen.length>0,'costs read: '+co.content[0].text.slice(0,200));
 await p.goto(base+'/widget.php');ok((await p.textContent('main')).includes('Nebenkosten vorbereiten')&&await p.locator('#aenderungen li').count()===1,'rights and change list shown');await fits('claude-rechte');
 ok(errors.length===0,'JS errors '+errors.join());console.log(`PASS test_widget_write_browser :: ${n} checks (390/820/1180/1440, synthetic data, Claude simulated)`);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
