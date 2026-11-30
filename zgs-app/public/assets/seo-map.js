/* GSZ 390 Geo-Grid: Karte (Leaflet 1.9.4, lokal) mit farbigen Punkten; Rückfall = Farbraster ohne Kartenkacheln. */
(function(){
 'use strict';
 var el=document.getElementById('seo-data');if(!el)return;var data;try{data=JSON.parse(el.textContent);}catch(e){return;}
 var detail=document.getElementById('seo-detail');
 function esc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
 function cls(r){return r===0?'none':(r<=3?'top':(r<=10?'mid':'low'));}
 function show(i){var p=data.points[i];if(!p||!detail)return;var h='<p class="seo-detail-head"><span class="seo-dot seo-'+cls(p.r)+'">'+(p.r||'–')+'</span><strong>'+(p.r?'Hier stehst du auf Platz '+p.r:'Hier bist du nicht unter den ersten '+data.depth)+'</strong></p>';
  if(p.ahead&&p.ahead.length){h+='<ol class="seo-ahead">';p.ahead.forEach(function(a){h+='<li><span>'+a.rank+'.</span> '+esc(a.name)+'</li>';});h+='</ol>';}else if(p.r===1){h+='<p class="muted">Niemand steht vor dir.</p>';}
  detail.innerHTML=h;document.querySelectorAll('.seo-cell.is-sel').forEach(function(c){c.classList.remove('is-sel');});var c=document.querySelector('.seo-cell[data-i="'+i+'"]');if(c)c.classList.add('is-sel');}
 document.querySelectorAll('.seo-cell').forEach(function(c){c.addEventListener('click',function(){show(+c.getAttribute('data-i'));});});
 var f=document.querySelector('.seo-me-filter');if(f)f.addEventListener('input',function(){var q=f.value.toLowerCase();document.querySelectorAll('.seo-me-list li').forEach(function(li){li.hidden=q!==''&&li.textContent.toLowerCase().indexOf(q)<0;});});
 var box=document.getElementById('seo-map');if(!box||typeof window.L==='undefined'||!data.points.length)return;
 box.hidden=false;var grid=document.querySelector('.seo-fallback');
 var map=L.map(box,{zoomControl:true,attributionControl:true,scrollWheelZoom:false,tap:true});
 var loaded=false,errors=0;
 var tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,referrerPolicy:'strict-origin-when-cross-origin',attribution:'© <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap</a>-Mitwirkende'});
 tiles.on('tileload',function(){if(!loaded){loaded=true;if(grid)grid.hidden=true;}});
 tiles.on('tileerror',function(){errors++;});tiles.addTo(map);
 var bounds=[];data.points.forEach(function(p,i){var r=p.r;var m=L.marker([p.lat,p.lon],{icon:L.divIcon({className:'seo-pin seo-'+cls(r),html:'<span>'+(r||'–')+'</span>',iconSize:[30,30],iconAnchor:[15,15]}),keyboard:true,title:r?('Platz '+r):'nicht gefunden'}).addTo(map);m.on('click',function(){show(i);});bounds.push([p.lat,p.lon]);});
 map.fitBounds(bounds,{padding:[18,18]});
 // Ohne Kacheln (offline, blockiert): nach 8 s zurück zum Farbraster.
 setTimeout(function(){if(!loaded){box.hidden=true;if(grid)grid.hidden=false;map.remove();}},8000);
})();
