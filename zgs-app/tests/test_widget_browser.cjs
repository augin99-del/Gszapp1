const {chromium}=require('playwright'),crypto=require('crypto');
// iPhone-Widget: Freigabe in der Zentrale → Anmeldung wie aus Claude → Schlüssel → Daten lesen → Trennen. Synthetische Daten, Claude nur nachgestellt.
(async()=>{const base=process.env.GSZ_TEST_URL;if(!base||!/^https:\/\/127\.0\.0\.1:/.test(base))throw Error('Loopback fixture only');let n=0;const ok=(v,s)=>{n++;if(!v)throw Error(s)};
const b=await chromium.launch({executablePath:process.env.GSZ_TEST_CHROMIUM||'/usr/bin/chromium',args:['--no-sandbox','--host-resolver-rules=MAP claude.ai ~NOTFOUND']});const errors=[],shots=process.env.GSZ_TEST_SHOTS;
try{
 const pass='Local-Test-Only-2026!',cb='https://claude.ai/api/mcp/auth_callback';
 const c=await b.newContext({ignoreHTTPSErrors:true,viewport:{width:390,height:844}});const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));const api=c.request;
 ok((await (await api.get(base+'/widget.php')).text()).includes('Willkommen zurück'),'settings page needs login');
 const un=await api.post(base+'/mcp.php',{data:{}});ok(un.status()===401&&un.headers()['www-authenticate'].includes(base+'/mcp_meta.php?d=resource'),'401 with pointer');
 const meta=await (await api.get(base+'/mcp_meta.php?d=resource')).json();ok(meta.resource===base+'/mcp.php','resource matches');const as=await (await api.get(base+'/mcp_meta.php?d=server')).json();
 const reg=await api.post(as.registration_endpoint,{data:{redirect_uris:[cb],client_name:'Claude'}});ok(reg.status()===201,'register');const client=(await reg.json()).client_id;ok((await api.post(as.registration_endpoint,{data:{redirect_uris:['https://evil.invalid/']}})).status()===400,'foreign app refused');
 const verifier=crypto.randomBytes(40).toString('base64url'),challenge=crypto.createHash('sha256').update(verifier).digest('base64url');
 const auth=as.authorization_endpoint+'?'+new URLSearchParams({response_type:'code',client_id:client,redirect_uri:cb,code_challenge:challenge,code_challenge_method:'S256',state:'st-1',scope:'zentrale:lesen',resource:meta.resource});
 await p.goto(base+'/index.php');await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill(pass);await p.getByRole('button',{name:/^Anmelden$/}).click();
 await p.goto(auth);ok((await p.textContent('main')).includes('Verbinden freigeben')&&await p.locator('form').count()===0,'closed without release');
 await p.goto(base+'/settings.php');await p.getByRole('link',{name:/Claude-Verbindung/}).click();ok(await p.locator('h1').first().textContent()==='Claude-Verbindung','linked from settings');if(shots)await p.screenshot({path:shots+'/1-start.png',fullPage:true});
 await p.locator('[name=owner_password]').fill('falsch');await p.getByRole('button',{name:'Verbinden freigeben'}).click();ok(await p.locator('.error').count()===1,'wrong password refused');
 await p.locator('[name=owner_password]').fill(pass);await p.getByRole('button',{name:'Verbinden freigeben'}).click();ok(await p.locator('input[readonly]').inputValue()===meta.resource,'address shown');if(shots)await p.screenshot({path:shots+'/2-freigegeben.png',fullPage:true});
 for(const w of [390,820,1440]){await p.setViewportSize({width:w,height:900});ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'fits '+w);}await p.setViewportSize({width:390,height:844});
 let landed='';p.on('request',r=>{if(r.url().startsWith('https://claude.ai/'))landed=r.url();}); // Claude selbst ist nicht erreichbar, nur die Weiterleitung zählt
 await p.goto(auth);ok((await p.textContent('main')).includes('claude.ai')&&await p.locator('[name=eintragen]').count()===0,'return address shown, reading only requested: no write box');if(shots)await p.screenshot({path:shots+'/3-verbinden.png',fullPage:true});
 await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill('falsch');await p.getByRole('button',{name:'Verbinden'}).click();ok(await p.locator('.error').count()===1&&!landed,'wrong password stays');
 await p.locator('[name=email]').fill('owner@example.invalid');await p.locator('[name=password]').fill(pass);await p.getByRole('button',{name:'Verbinden'}).click();for(let i=0;i<50&&!landed;i++)await p.waitForTimeout(100);const u=new URL(landed);ok(u.searchParams.get('state')==='st-1'&&u.searchParams.get('iss')===as.issuer&&!landed.includes(pass),'back to Claude');
 const token=await api.post(as.token_endpoint,{form:{grant_type:'authorization_code',code:u.searchParams.get('code'),client_id:client,redirect_uri:cb,code_verifier:verifier,resource:meta.resource}});ok(token.status()===200&&token.headers()['cache-control'].includes('no-store'),'token');const t=await token.json();
 const call=(body,extra={})=>api.post(base+'/mcp.php',{headers:{Authorization:'Bearer '+t.access_token,...extra},data:body});
 ok((await (await call({jsonrpc:'2.0',id:1,method:'initialize',params:{protocolVersion:'2025-11-25'}})).json()).result.serverInfo.name==='gsz-zentrale','initialize');ok((await call({jsonrpc:'2.0',method:'notifications/initialized'})).status()===202,'notification 202');
 const res=await (await call({jsonrpc:'2.0',id:2,method:'tools/call',params:{name:'tagesueberblick',arguments:{}}})).json();const d=res.result.structuredContent;
 ok(d.heute.eintraege.some(x=>x.objekt==='Fröbelstraße 19'&&x.titel==='Treppenhaus reinigen')&&d.heute.eintraege.some(x=>x.titel==='Besichtigung WEG Musterhof'&&x.von==='14:00'),'plan');ok(d.mails.ungelesen===2&&d.mails.eintraege[0].betreff==='Treppenhausreinigung Dezember','mails');ok(!/33330|33378|@example|Eigentümerversammlung/.test(JSON.stringify(d)),'no address or mail text');
 ok((await call({jsonrpc:'2.0',id:3,method:'ping'},{Origin:'https://evil.invalid'})).status()===403,'foreign origin refused');ok((await api.get(base+'/mcp.php',{headers:{Authorization:'Bearer '+t.access_token}})).status()===405,'GET refused');
 await p.goto(d.heute.eintraege.find(x=>x.art==='aufgabe').url);ok(new URL(p.url()).pathname==='/task.php','owner session still alive, link opens task');
 await p.goto(base+'/widget.php');ok((await p.textContent('main')).includes('Zuletzt gelesen'),'last use shown');if(shots)await p.screenshot({path:shots+'/4-verbunden.png',fullPage:true});
 await p.getByRole('button',{name:'Verbindung trennen'}).click();ok((await p.textContent('main')).includes('Verbindung getrennt'),'disconnected');ok((await call({jsonrpc:'2.0',id:4,method:'ping'})).status()===401,'no access after disconnect');
 ok(errors.length===0,'JS errors '+errors.join());console.log(`PASS test_widget_browser :: ${n} checks`);
}finally{await b.close();}})().catch(e=>{console.error(e);process.exit(1)});
