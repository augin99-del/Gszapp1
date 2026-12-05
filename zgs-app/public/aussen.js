/* Öffentliche Seiten: Fotovorschau und Schutz vor doppeltem Absenden. Ohne Cookies, ohne Fremdskripte. */
(function () {
  'use strict';
  document.querySelectorAll('[data-photo]').forEach(function (inp) {
    var box = inp.closest('.pub-photo'), label = box.querySelector('[data-photo-label]'), img = box.querySelector('[data-photo-preview]'), url = null;
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      if (url) { URL.revokeObjectURL(url); url = null; }
      if (!f) { img.hidden = true; box.classList.remove('has-photo'); label.lastChild.textContent = ' Foto aufnehmen oder auswählen'; return; }
      if (f.size > 8 * 1024 * 1024) { alert('Das Foto ist größer als 8 MB. Bitte ein kleineres wählen.'); inp.value = ''; return; }
      try { url = URL.createObjectURL(f); img.src = url; img.hidden = false; } catch (e) {}
      box.classList.add('has-photo'); label.lastChild.textContent = ' Foto ändern';
    });
  });
  document.querySelectorAll('[data-report-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var b = form.querySelector('[data-send]'); if (!b) return;
      setTimeout(function () { if (e.defaultPrevented) return; b.disabled = true; b.textContent = 'Wird gesendet …'; }, 0);
    });
  });
  // Ohne Netz: Hinweis zeigen und Senden anhalten – Eingaben bleiben im Formular. Beim Senden: Knopf zeigt, dass er arbeitet, kein Doppel-Senden.
  var off = document.querySelector('[data-offline]');
  function net() { if (off) off.hidden = navigator.onLine !== false; }
  window.addEventListener('online', net); window.addEventListener('offline', net); net();
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented) return;
    if (navigator.onLine === false) { e.preventDefault(); net(); if (off) off.scrollIntoView({block: 'start'}); return; }
    if (f.getAttribute('data-busy')) { e.preventDefault(); return; }
    f.setAttribute('data-busy', '1');
    var b = e.submitter || f.querySelector('button'); if (b) b.setAttribute('aria-busy', 'true');
  });
  window.addEventListener('pageshow', function (e) { if (!e.persisted) return; document.querySelectorAll('form[data-busy]').forEach(function (f) { f.removeAttribute('data-busy'); f.querySelectorAll('[aria-busy]').forEach(function (b) { b.removeAttribute('aria-busy'); }); });
    document.querySelectorAll('[data-send]').forEach(function (b) { b.disabled = false; b.textContent = 'Meldung senden'; }); });
})();
