/* Skript des Bereichs „termine“ (wird an rsr.js angehängt). Eigene IIFE, nichts global. */
(function () {
  'use strict';
  function normal(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

  /* ---------- Z5 Beschlussarchiv: Filter sofort (ohne JS filtert der Server per GET) ---------- */
  function initBeschlussfilter() {
    var form = document.querySelector('[data-rsr-beschlussfilter]');
    if (!form) return;
    var eintraege = Array.prototype.slice.call(document.querySelectorAll('[data-rsr-beschluss]'));
    var info = document.querySelector('[data-rsr-beschluss-ergebnis]');
    var el = form.elements;
    /* Prototyp: GET-Parameter aus der Adresse übernehmen (in WordPress setzt sie der Server schon) */
    try {
      var p = new URLSearchParams(window.location.search);
      ['q', 'jahr', 'thema'].forEach(function (n) { if (p.get(n) && el[n] && !el[n].value) el[n].value = p.get(n); });
    } catch (e) { /* ältere Browser: ohne Vorbelegung */ }
    function anwenden() {
      var q = normal(el.q.value.trim());
      var jahr = el.jahr.value;
      var thema = el.thema.value;
      var n = 0;
      eintraege.forEach(function (li) {
        var ok = (!q || normal(li.getAttribute('data-suche')).indexOf(q) !== -1) &&
                 (!jahr || li.getAttribute('data-jahr') === jahr) &&
                 (!thema || li.getAttribute('data-thema') === thema);
        li.hidden = !ok;
        if (ok) n++;
      });
      if (info) info.textContent = n === 1 ? '1 Beschluss gefunden' : n + ' Beschlüsse gefunden';
    }
    form.addEventListener('input', anwenden);
    form.addEventListener('change', anwenden);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      anwenden();
      /* Filter in der Adresse merken (teilbarer Link), ohne neu zu laden */
      try {
        var p = new URLSearchParams();
        ['q', 'jahr', 'thema'].forEach(function (n) { if (el[n].value) p.set(n, el[n].value); });
        var s = p.toString();
        history.replaceState(null, '', window.location.pathname + (s ? '?' + s : '') + window.location.hash);
      } catch (e2) { /* egal */ }
    });
    anwenden();
  }

  /* ---------- Z4 Kalender-Abo: Adresse kopieren ---------- */
  function initKopieren() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-rsr-kopieren]'), function (btn) {
      var feld = document.getElementById(btn.getAttribute('data-rsr-kopieren'));
      if (!feld || !navigator.clipboard) return;
      var text = btn.textContent;
      btn.hidden = false;
      btn.addEventListener('click', function () {
        navigator.clipboard.writeText(feld.value).then(function () {
          btn.textContent = 'Adresse kopiert';
          setTimeout(function () { btn.textContent = text; }, 2500);
        }, function () { feld.select(); });
      });
    });
  }

  function start() { initBeschlussfilter(); initKopieren(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
