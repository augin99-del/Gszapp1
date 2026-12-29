/* GSZ-Zentrale: Abhaken ohne Neuladen, „Rechnung merken?“ nach erledigter Einzelarbeit und „+ Schnell notieren“.
   Ohne JavaScript funktioniert alles wie bisher (normale Formulare, „+“ führt zur Merkliste).
   Der Server prüft wie immer (Anmeldung, CSRF, Bearbeitungsstand); bei jeder Unklarheit wird das Formular normal gesendet. */
(function(){
  'use strict';
  var TOGGLES={toggle:1,note_done:1,material_done:1,item_done:1};
  var toastTimer=null;
  var still=window.matchMedia?window.matchMedia('(prefers-reduced-motion: reduce)'):{matches:false};
  /* Bewegung 1: Haken zeichnen bzw. zurücknehmen. Rein optisch; der Zustand steht sofort in der Klasse is-done. */
  function tick(btn,on){
    if(!btn||still.matches)return;
    btn.classList.remove('is-ticking','is-unticking');void btn.offsetWidth;btn.classList.add(on?'is-ticking':'is-unticking');
    clearTimeout(btn._tick);btn._tick=setTimeout(function(){btn.classList.remove('is-ticking','is-unticking');},300);
  }
  /* Bewegung 2: Zahl im Text austauschen; geänderte Ziffern rollen versetzt um. Vorlesehilfen hören nur den fertigen Satz. */
  function rollText(el,text){
    var old=el.getAttribute('data-text')||el.textContent;if(old===text)return;el.setAttribute('data-text',text);
    var on=old.match(/\d+/g)||[],nn=text.match(/\d+/g)||[];clearTimeout(el._roll);
    if(still.matches){el.textContent=text;return;}
    if(on.length!==nn.length||!nn.length){el.textContent=text;el.classList.remove('is-swap');void el.offsetWidth;el.classList.add('is-swap');return;}
    var sr=document.createElement('span');sr.className='sr-only';sr.textContent=text;
    var vis=document.createElement('span');vis.setAttribute('aria-hidden','true');
    text.split(/(\d+)/).forEach(function(part,i){
      if(i%2===0){if(part)vis.appendChild(document.createTextNode(part));return;}
      var was=on[(i-1)/2],up=Number(part)>Number(was),len=Math.max(part.length,was.length);
      var a=was.padStart(len,' '),b=part.padStart(len,' '),step=0;
      for(var k=0;k<len;k++){
        if(a[k]===b[k]){if(b[k]!==' ')vis.appendChild(document.createTextNode(b[k]));continue;}
        var box=document.createElement('span');box.className='roll';var col=document.createElement('span');col.className='roll-col'+(up?'':' roll-down');
        col.style.setProperty('--d',Math.min(step++*30,60)+'ms');
        var x=document.createElement('span'),y=document.createElement('span');x.textContent=(up?a[k]:b[k]).trim()||'\u00a0';y.textContent=(up?b[k]:a[k]).trim()||'\u00a0';
        col.appendChild(x);col.appendChild(y);box.appendChild(col);vis.appendChild(box);
      }
    });
    el.textContent='';el.appendChild(sr);el.appendChild(vis);
    el._roll=setTimeout(function(){el.textContent=text;},340);
  }
  /* Kachel „Heute“ nach eigenem Abhaken auf „Heute“ nachziehen (gleiche Sätze wie index.php). */
  function todayTile(delta){
    var t=document.querySelector('.tile.t-today[data-open]');if(!t)return;
    var o=Math.max(0,Number(t.getAttribute('data-open'))-delta),d=Math.max(0,Number(t.getAttribute('data-done'))+delta),kt=o+d;
    t.setAttribute('data-open',String(o));t.setAttribute('data-done',String(d));
    var sum=kt===0?'Für heute ist nichts geplant.':(o===0?'Alles erledigt für heute.':(o===1?'Noch 1 Aufgabe offen':'Noch '+o+' Aufgaben offen')+(d?', '+d+' erledigt.':'.'));
    var txt=t.querySelector('.tile-text');if(txt)rollText(txt,sum);
    var pr=t.querySelector('progress');if(pr){pr.max=kt;pr.value=d;pr.setAttribute('aria-label',d+' von '+kt+' erledigt');}
  }
  function toast(text,actions){
    var t=document.getElementById('gsz-toast');
    if(!t){t=document.createElement('div');t.id='gsz-toast';t.className='toast';t.setAttribute('role','status');t.setAttribute('aria-live','polite');document.body.appendChild(t);}
    t.textContent='';var span=document.createElement('span');span.textContent=text;t.appendChild(span);
    (actions||[]).forEach(function(a){var b=document.createElement('button');b.type='button';b.textContent=a.label;b.addEventListener('click',function(){hide();a.run();});t.appendChild(b);});
    t.classList.toggle('two',!!(actions&&actions.length>1));t.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(hide,actions&&actions.length?(actions.length>1?9000:6000):4000);
    function hide(){t.classList.remove('show');}
  }
  function post(url,data){
    return fetch(url,{method:'POST',body:data,credentials:'same-origin',headers:{'X-GSZ-Fetch':'1','Accept':'application/json'}})
      .then(function(r){var ct=r.headers.get('Content-Type')||'';if(!r.ok||ct.indexOf('application/json')<0)throw new Error('fallback');return r.json();});
  }
  function itemOf(form){return form.closest('.take-item')||form.closest('.block');}
  function itemName(form){var item=itemOf(form);var o=item&&(item.querySelector('.take-title')||item.querySelector('.obj'));return o?o.textContent.trim():'';}
  function setState(form,done){
    var block=itemOf(form);if(block){var was=block.classList.contains('is-done');block.classList.toggle('is-done',done);if(was!==done)tick(form.querySelector('button.check'),done);}
    var input=form.querySelector('input[name=done]');if(input)input.value=done?'0':'1';
    var btn=form.querySelector('button.check');var kind=form.querySelector('input[name=action]').value;
    if(btn){var invoice=block&&block.classList.contains('is-invoice');
      var label=kind==='material_done'?(done?'Doch noch nicht besorgt':'Besorgt'):invoice?(done?'Wieder offen':'Rechnung geschrieben'):(done?'Wieder öffnen':'Erledigt');
      btn.setAttribute('aria-label',label+': '+itemName(form));btn.title=label;}
    var move=block&&block.querySelector('details.move');if(move){move.hidden=done;move.open=false;}
  }
  function doneText(kind,block,done){
    if(kind==='material_done')return done?' besorgt':' wieder auf der Einkaufsliste';
    if(block&&block.classList.contains('is-invoice'))return done?': Rechnung geschrieben':' wieder offen';
    return done?' erledigt':' wieder offen';
  }
  function rememberInvoice(form,offer){
    var data=new FormData();data.set('csrf',form.querySelector('input[name=csrf]').value);data.set('action','invoice_from');data.set('source',offer.source);data.set('id',String(offer.id));
    post('notes.php',data).then(function(j){toast(j.ok?j.message:(j.error||'Das hat nicht geklappt.'));}).catch(function(){toast('Das hat nicht geklappt. Bitte unter Merkliste eintragen.');});
  }
  function send(form,done,fromUndo){
    var btn=form.querySelector('button.check');if(btn)btn.disabled=true;
    var kind=form.querySelector('input[name=action]').value;
    var before=!!(itemOf(form)&&itemOf(form).classList.contains('is-done'));
    setState(form,done);
    var data=new FormData(form);data.set('done',done?'1':'0');
    return post(form.getAttribute('action')||location.href,data)
      .then(function(j){
        if(btn)btn.disabled=false;
        if(!j.ok){setState(form,!done);toast(j.error||'Das hat nicht geklappt.');return;}
        var rv=form.querySelector('input[name=row_version]');if(rv)rv.value=String(j.row_version);
        setState(form,j.done);
        if(kind==='toggle'&&form.closest('#tag')&&!!j.done!==before)todayTile(j.done?1:-1);
        if(fromUndo)return;
        var block=itemOf(form);var actions=[{label:'Rückgängig',run:function(){send(form,!j.done,true);}}];
        if(j.done&&j.invoice)actions.unshift({label:'Rechnung merken',run:function(){rememberInvoice(form,j.invoice);}});
        toast((itemName(form)||'Aufgabe')+doneText(kind,block,j.done)+(j.done&&j.invoice?'. Rechnung nötig?':''),actions);
      })
      .catch(function(){if(btn)btn.disabled=false;setState(form,!done);form.submit();});
  }
  document.addEventListener('submit',function(ev){
    var form=ev.target;
    if(!(form instanceof HTMLFormElement)||!window.fetch||!window.FormData)return;
    var action=form.querySelector('input[name=action]');
    if(!action||!TOGGLES[action.value]||!form.querySelector('button.check'))return;
    ev.preventDefault();
    var input=form.querySelector('input[name=done]');
    send(form,input?input.value==='1':true,false);
  });
  // „+ Schnell notieren“ als Dialog
  document.addEventListener('click',function(ev){
    var open=ev.target.closest&&ev.target.closest('[data-quick-note]');var dlg=document.getElementById('quick-note');
    if(open&&dlg&&typeof dlg.showModal==='function'){ev.preventDefault();var body=dlg.querySelector('.quick-body'),tpl=document.getElementById('quick-note-form');if(body&&tpl&&!body.firstElementChild)body.appendChild(tpl.content.cloneNode(true));dlg.showModal();var f=dlg.querySelector('input[name=title]');if(f)f.focus();return;}
    if(ev.target.closest&&ev.target.closest('[data-close]')&&dlg){dlg.close();return;}
    if(dlg&&ev.target===dlg)dlg.close();
  });
  // Datum gewählt → „Wann“-Knöpfe abwählen; Knopf gewählt → Datum leeren
  document.addEventListener('change',function(ev){
    var el=ev.target;var fs=el.closest&&el.closest('fieldset.when');if(!fs)return;
    if(el.name==='due_date'&&el.value){fs.querySelectorAll('input[name=due]').forEach(function(r){r.checked=false;});}
    if(el.name==='due'){var d=fs.querySelector('input[name=due_date]');if(d)d.value='';}
  });
})();
/* Globale Suche (⌘K / Strg+K): Objekte, Kunden, Anfragen, Aufgaben, Meldungen, Einsätze und Aktionen. Ohne JS: Ergebnisseite suche.php. */
(function(){
  'use strict';
  var dlg=document.getElementById('cmdk');if(!dlg||typeof dlg.showModal!=='function')return;
  var input=dlg.querySelector('input'),list=dlg.querySelector('.cmdk-list'),items=[],sel=0,timer=null,seq=0;
  function esc(s){var d=document.createElement('div');d.textContent=s==null?'':String(s);return d.innerHTML;}
  function render(res){
    items=res;sel=0;var html='',last='';
    if(!res.length){list.innerHTML='<p class="cmdk-empty">Nichts gefunden – anders schreiben oder Enter für die Ergebnisseite.</p>';return;}
    res.forEach(function(r,i){if(r.group!==last){html+='<p class="cmdk-group">'+esc(r.group)+'</p>';last=r.group;}
      html+='<a class="cmdk-item" role="option" href="'+esc(r.url)+'" data-i="'+i+'"><span class="t">'+esc(r.title)+'</span>'+(r.sub?'<span class="s">'+esc(r.sub)+'</span>':'')+'</a>';});
    list.innerHTML=html;mark();
  }
  function mark(){var els=list.querySelectorAll('.cmdk-item');els.forEach(function(el,i){el.setAttribute('aria-selected',i===sel?'true':'false');});if(els[sel])els[sel].scrollIntoView({block:'nearest'});}
  var skel='<div class="skel"><span class="skel-line mid"></span><span class="skel-line short"></span></div>',wait=null;
  function busy(on){clearTimeout(wait);if(on)list.setAttribute('aria-busy','true');else list.removeAttribute('aria-busy');}
  function load(){var my=++seq,q=input.value;clearTimeout(wait);
    // Platzhalter (graue Zeilen) erst, wenn die Antwort länger als 200 ms braucht
    wait=setTimeout(function(){if(my!==seq)return;list.setAttribute('aria-busy','true');list.innerHTML=skel+skel+skel+skel;},200);
    fetch('suche.php?q='+encodeURIComponent(q),{headers:{'Accept':'application/json'},credentials:'same-origin'}).then(function(r){return r.ok?r.json():{results:[]};}).then(function(j){if(my===seq){busy(false);render(j.results||[]);}}).catch(function(){if(my===seq){busy(false);list.innerHTML='<p class="cmdk-empty">Suche gerade nicht erreichbar – Enter öffnet die Ergebnisseite.</p>';}});}
  function open(text){if(!dlg.open)dlg.showModal();input.value=text||'';input.focus();load();}
  document.addEventListener('keydown',function(e){if((e.metaKey||e.ctrlKey)&&(e.key==='k'||e.key==='K')){e.preventDefault();open('');}});
  document.querySelectorAll('[data-cmdk]').forEach(function(b){b.addEventListener('click',function(e){e.preventDefault();open('');});});
  document.querySelectorAll('[data-cmdk-input]').forEach(function(i){i.addEventListener('focus',function(){var v=i.value;i.blur();open(v);});});
  input.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(load,120);});
  input.addEventListener('keydown',function(e){
    if(e.key==='ArrowDown'){e.preventDefault();if(sel<items.length-1){sel++;mark();}}
    else if(e.key==='ArrowUp'){e.preventDefault();if(sel>0){sel--;mark();}}
    else if(e.key==='Enter'&&items[sel]){e.preventDefault();location.href=items[sel].url;}
  });
  dlg.addEventListener('click',function(e){if(e.target===dlg)dlg.close();});
})();
/* Bewegung 4–6: Knopftext beim Absenden, Fehler im Formular, Platzhalter beim Mail-Abruf. Ohne JavaScript bleibt alles wie bisher
   (Browser-Prüfung der Pflichtfelder, normales Absenden). Nur Darstellung; der Server prüft und bestätigt wie immer. */
(function(){
  'use strict';
  var still=window.matchMedia?window.matchMedia('(prefers-reduced-motion: reduce)'):{matches:false};
  function again(el,cls,ms){el.classList.remove(cls);if(still.matches)return;void el.offsetWidth;el.classList.add(cls);clearTimeout(el['_'+cls]);el['_'+cls]=setTimeout(function(){el.classList.remove(cls);},ms);}
  // 4 „Senden“ → „Wird gesendet …“; „Gesendet“ meldet der Server auf der nächsten Seite (grüner Hinweis), nicht der Knopf vorab.
  function label(btn,text){var s=btn.querySelector('.send-lbl');if(!s){s=document.createElement('span');s.className='send-lbl';s.textContent=btn.textContent.trim();btn.textContent='';btn.appendChild(s);}
    if(!btn.hasAttribute('data-label'))btn.setAttribute('data-label',s.textContent);s.textContent=text;again(s,'is-swap',200);}
  document.addEventListener('submit',function(ev){
    var form=ev.target,b=ev.submitter;if(!(form instanceof HTMLFormElement)||!b||!b.hasAttribute||!b.hasAttribute('data-send'))return;
    if(form.getAttribute('data-sending')==='1'){ev.preventDefault();return;}// zweites Tippen sendet nicht ein zweites Mal
    if(ev.defaultPrevented)return;
    form.setAttribute('data-sending','1');label(b,b.getAttribute('data-sending')||'Wird gesendet …');b.setAttribute('aria-busy','true');b.setAttribute('aria-disabled','true');
    try{sessionStorage.setItem('gsz-send',String(Date.now()));}catch(e){}
  });
  function resetSend(){document.querySelectorAll('form[data-sending]').forEach(function(f){f.removeAttribute('data-sending');});
    document.querySelectorAll('button[data-send][data-label]').forEach(function(b){label(b,b.getAttribute('data-label'));b.removeAttribute('aria-busy');b.removeAttribute('aria-disabled');});}
  window.addEventListener('pageshow',function(e){if(e.persisted){resetSend();unskel();}});
  try{var sent=Number(sessionStorage.getItem('gsz-send')||0);sessionStorage.removeItem('gsz-send');
    var ok=document.querySelector('p.notice.flash');if(sent&&Date.now()-sent<180000&&ok&&!document.querySelector('p.error.flash'))again(ok,'is-swap',200);}catch(e){}
  // 5 Fehler im Formular: Satz unter dem Feld, roter Rand, das erste Feld wackelt einmal und bekommt den Fokus.
  var fid=0;
  function labelOf(f){var t='',l=f.labels&&f.labels[0];if(l){var c=l.cloneNode(true);c.querySelectorAll('input,select,textarea,.field-error,.sr-hint').forEach(function(x){x.remove();});t=c.textContent;}
    if(!t.trim()&&f.type==='radio'){var lg=f.closest('fieldset')&&f.closest('fieldset').querySelector('legend');if(lg)t=lg.textContent;}
    return (t.trim()?t:(f.getAttribute('aria-label')||'')).replace(/\s+/g,' ').trim().replace(/[\s?:*]+$/,'');}
  function day(v){var m=/^(\d{4})-(\d{2})-(\d{2})$/.exec(v||'');return m?m[3]+'.'+m[2]+'.'+m[1]:v;}
  function sentence(f){var v=f.validity,l=labelOf(f),q=l?'„'+l+'“':'dieses Feld',tag=f.tagName;
    if(v.valueMissing&&f.getAttribute('data-error'))return f.getAttribute('data-error');
    if(/\?\s*$/.test(f.labels&&f.labels[0]?f.labels[0].textContent:''))q='dieses Feld';
    if(v.valueMissing){if(f.type==='checkbox')return 'Bitte '+q+' ankreuzen.';if(tag==='SELECT'||f.type==='radio')return 'Bitte bei '+q+' etwas auswählen.';if(f.type==='file')return 'Bitte eine Datei auswählen.';return 'Bitte '+q+' ausfüllen.';}
    if(v.typeMismatch&&f.type==='email')return 'Bitte eine vollständige E-Mail-Adresse eingeben, z. B. name@beispiel.de.';
    if(v.typeMismatch&&f.type==='url')return 'Bitte eine vollständige Adresse mit https:// eingeben.';
    if(v.tooLong)return 'Bitte höchstens '+f.maxLength+' Zeichen eingeben.';
    if(v.tooShort)return 'Bitte mindestens '+f.minLength+' Zeichen eingeben.';
    if(v.rangeUnderflow)return 'Bitte einen Wert ab '+day(f.min)+' eingeben.';
    if(v.rangeOverflow)return 'Bitte einen Wert bis '+day(f.max)+' eingeben.';
    if(v.badInput)return f.type==='number'?'Bitte nur eine Zahl eingeben.':'Bitte einen gültigen Wert eingeben.';
    if(v.stepMismatch)return f.type==='number'?'Bitte einen passenden Wert eingeben, z. B. ohne weitere Nachkommastellen.':'Bitte einen passenden Wert wählen.';
    if(v.patternMismatch)return f.title||'Bitte im angegebenen Format eingeben.';
    return f.validationMessage||'Bitte diese Angabe prüfen.';}
  function anchorOf(f){if(f.type==='radio'){var fs=f.closest('fieldset');if(fs)return {box:fs,end:true};}var l=f.closest('label');return {box:l||f,end:false};}
  function group(f){return f.type==='radio'&&f.name&&f.form?Array.prototype.filter.call(f.form.elements,function(x){return x.type==='radio'&&x.name===f.name;}):[f];}
  function mark(f){
    var msg=f._gszErr;if(!msg){msg=document.createElement('p');msg.className='field-error';msg.id='feld-fehler-'+(++fid);var a=anchorOf(f);if(a.end)a.box.appendChild(msg);else a.box.insertAdjacentElement('afterend',msg);f._gszErr=msg;}
    msg.textContent=sentence(f);
    group(f).forEach(function(x){x.setAttribute('aria-invalid','true');var d=(x.getAttribute('aria-describedby')||'').split(/\s+/).filter(Boolean);if(d.indexOf(msg.id)<0){d.push(msg.id);x.setAttribute('aria-describedby',d.join(' '));}x._gszErr=msg;});
  }
  function unmark(f){var msg=f._gszErr;if(!msg)return;group(f).forEach(function(x){x.removeAttribute('aria-invalid');var d=(x.getAttribute('aria-describedby')||'').split(/\s+/).filter(function(i){return i&&i!==msg.id;});if(d.length)x.setAttribute('aria-describedby',d.join(' '));else x.removeAttribute('aria-describedby');x._gszErr=null;});msg.remove();}
  function recheck(ev){var f=ev.target;if(f&&f._gszErr){if(f.validity.valid)unmark(f);else f._gszErr.textContent=sentence(f);}}
  document.addEventListener('input',recheck);document.addEventListener('change',recheck);
  document.addEventListener('click',function(ev){
    var b=ev.target.closest&&ev.target.closest('button,input[type=submit],input[type=image]');if(!b||!b.form||b.type!=='submit'&&b.type!=='image')return;
    var form=b.form;if(form.noValidate||b.formNoValidate||(form.getAttribute('method')||'').toLowerCase()==='dialog')return;
    var bad=[],seen={};Array.prototype.forEach.call(form.elements,function(f){if(!f.willValidate||f.validity.valid)return;if(f.type==='radio'){if(seen[f.name])return;seen[f.name]=1;}bad.push(f);});
    if(!bad.length)return;
    ev.preventDefault();ev.stopPropagation();
    bad.forEach(mark);
    var first=bad[0],det=first.closest('details');while(det){det.open=true;det=det.parentElement&&det.parentElement.closest('details');}
    first.focus({preventScroll:false});
    var shake=first.type==='checkbox'||first.type==='radio'?(anchorOf(first).box):first;again(shake,'field-shake',300);
  },true);
  // 6 Mail abrufen oder durchsuchen: graue Zeilen statt der alten Liste, erst ab 200 ms Wartezeit
  var skelWait=null;
  function unskel(){clearTimeout(skelWait);var pane=document.querySelector('.mail-pane-list');if(!pane)return;pane.removeAttribute('aria-busy');pane.querySelectorAll('.mail-skel').forEach(function(x){x.remove();});pane.querySelectorAll('[data-skel-hidden]').forEach(function(x){x.hidden=false;x.removeAttribute('data-skel-hidden');});}
  document.addEventListener('submit',function(ev){
    var form=ev.target,pane=document.querySelector('.mail-pane-list');if(!pane||!(form instanceof HTMLFormElement)||!pane.contains(form))return;
    var act=form.querySelector('input[name=action]');if(!(form.classList.contains('search')||act&&act.value==='sync'))return;
    clearTimeout(skelWait);skelWait=setTimeout(function(){if(ev.defaultPrevented)return;var list=pane.querySelector('.mail-list')||pane.querySelector('.empty');if(!list)return;
      var box=document.createElement('div');box.className='mail-skel';box.setAttribute('aria-hidden','true');var row='<div class="skel"><span class="skel-line mid"></span><span class="skel-line"></span><span class="skel-line short"></span></div>';box.innerHTML=row+row+row+row+row;
      list.hidden=true;list.setAttribute('data-skel-hidden','1');list.insertAdjacentElement('beforebegin',box);pane.setAttribute('aria-busy','true');},200);
  });
})();
/* Unterschrift per Finger/Maus (Türöffnung): canvas[data-sign-for=ID] füllt beim Absenden das versteckte Feld #ID als PNG. */
(function(){
  document.querySelectorAll('canvas[data-sign-for]').forEach(function(cv){
    var target=document.getElementById(cv.getAttribute('data-sign-for'));if(!target)return;var ctx=cv.getContext('2d'),drawing=false,drawn=false,last=null;
    function prep(){ctx.lineWidth=3;ctx.lineCap='round';ctx.lineJoin='round';ctx.strokeStyle='#101113';}
    function clear(){ctx.fillStyle='#ffffff';ctx.fillRect(0,0,cv.width,cv.height);prep();drawn=false;target.value='';}
    function pos(e){var r=cv.getBoundingClientRect();return {x:(e.clientX-r.left)*cv.width/r.width,y:(e.clientY-r.top)*cv.height/r.height};}
    clear();
    cv.addEventListener('pointerdown',function(e){e.preventDefault();drawing=true;last=pos(e);try{cv.setPointerCapture(e.pointerId);}catch(x){}});
    cv.addEventListener('pointermove',function(e){if(!drawing)return;e.preventDefault();var p=pos(e);ctx.beginPath();ctx.moveTo(last.x,last.y);ctx.lineTo(p.x,p.y);ctx.stroke();last=p;drawn=true;});
    ['pointerup','pointercancel','pointerleave'].forEach(function(t){cv.addEventListener(t,function(){if(drawing&&drawn)target.value=cv.toDataURL('image/png');drawing=false;});});
    var btn=document.querySelector('[data-sign-clear="'+cv.getAttribute('data-sign-for')+'"]');if(btn)btn.addEventListener('click',clear);
    var form=cv.closest('form');if(form)form.addEventListener('submit',function(e){if(!drawn){e.preventDefault();e.stopImmediatePropagation();alert('Bitte den Kunden im Feld unterschreiben lassen.');return;}target.value=cv.toDataURL('image/png');},true);
  });
})();
