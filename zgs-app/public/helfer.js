// Helfer-App: Ladezustand beim Senden, kein Doppel-Senden, Hinweis ohne Netz, Foto mit einem Tipp. Ohne JavaScript geht alles weiter wie bisher.
(()=>{
 const off=document.querySelector('[data-offline]');
 const sync=()=>{const o=navigator.onLine===false;if(off)off.hidden=!o;document.querySelectorAll('main button').forEach(b=>{if(o){if(!b.disabled){b.disabled=true;b.dataset.offlock='1';}}else if(b.dataset.offlock){b.disabled=false;delete b.dataset.offlock;}});};
 addEventListener('online',sync);addEventListener('offline',sync);sync();
 document.addEventListener('submit',e=>{const f=e.target;if(navigator.onLine===false){e.preventDefault();sync();return;}
  if(f.dataset.busy){e.preventDefault();return;}f.dataset.busy='1';
  const b=e.submitter||f.querySelector('button');if(b)b.setAttribute('aria-busy','true');
  const shot=f.querySelector('.hf-shot');if(shot){shot.classList.add('is-loading');const s=shot.querySelector('[data-shot-state]');if(s)s.textContent='Wird hochgeladen …';}});
 document.querySelectorAll('form[data-autosubmit]').forEach(f=>{const i=f.querySelector('input[type=file]');const up=f.querySelector('.hf-upload');if(!i)return;if(up)up.hidden=true;
  i.addEventListener('change',()=>{if(!i.files||!i.files.length)return;if(f.requestSubmit)f.requestSubmit();else f.submit();});});
 // Zurück-Taste (Seiten-Cache): Ladezustand wieder lösen
 addEventListener('pageshow',e=>{if(!e.persisted)return;document.querySelectorAll('form[data-busy]').forEach(f=>{delete f.dataset.busy;f.querySelectorAll('[aria-busy]').forEach(b=>b.removeAttribute('aria-busy'));f.querySelectorAll('.is-loading').forEach(x=>x.classList.remove('is-loading'));});});
})();
