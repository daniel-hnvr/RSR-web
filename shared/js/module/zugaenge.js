/* Skript des Bereichs „zugaenge“ (wird an rsr.js angehängt). Eigene IIFE, nichts global. */
(function () {
  'use strict';
  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
  function normal(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

  /* ---------- Live-Countdown der Meldefrist (Z7) ----------
     rsr.js schreibt beim Laden „noch N Tage“. Hier wird es genauer und läuft mit.
     Kein aria-live: Screenreader sollen nicht jede Minute unterbrochen werden. */
  function countdownText(ziel) {
    var ms = ziel - new Date();
    if (ms <= 0) return 'Frist abgelaufen';
    var tage = Math.floor(ms / 86400000);
    var std = Math.floor((ms % 86400000) / 3600000);
    var min = Math.floor((ms % 3600000) / 60000);
    var e = function (n, ein, mehr) { return n + ' ' + (n === 1 ? ein : mehr); };
    if (tage >= 1) return 'noch ' + e(tage, 'Tag', 'Tage') + ', ' + e(std, 'Stunde', 'Stunden');
    return 'noch ' + e(std, 'Stunde', 'Stunden') + ', ' + e(min, 'Minute', 'Minuten');
  }
  function initCountdownLive() {
    var els = $$('[data-rsr-countdown-live]');
    if (!els.length) return;
    function aktualisieren() {
      els.forEach(function (el) {
        var ziel = new Date(el.getAttribute('data-rsr-countdown'));
        if (!isNaN(ziel)) el.textContent = countdownText(ziel);
      });
    }
    aktualisieren();
    setInterval(aktualisieren, 30000);
  }

  /* ---------- Wer vertritt meine Schule? (Z2) ----------
     Ohne JS: Auswahlliste + „Anzeigen“ (GET ?schule=…). Mit JS: Suchfeld, das die
     Schulen beim Tippen filtert; jede Schule ist ein Link auf ?schule=…. */
  function initSchulwahl() {
    var form = $('[data-rsr-schulwahl]');
    if (!form) return;
    var select = form.elements.schule;
    var gewaehlt = new URLSearchParams(location.search).get('schule') || '';
    var bloecke = $$('[data-rsr-vertretung]');
    var unbekannt = $('[data-rsr-vertretung-unbekannt]');
    var treffer = false;
    bloecke.forEach(function (b) {
      var passt = b.getAttribute('data-rsr-vertretung') === gewaehlt;
      b.hidden = !passt;
      if (passt) treffer = true;
    });
    if (unbekannt && gewaehlt && !treffer && bloecke.length) unbekannt.hidden = false;

    var schulen = Array.prototype.slice.call(select.options).filter(function (o) { return o.value; })
      .map(function (o) { return { id: o.value, text: o.textContent }; });
    if (gewaehlt) select.value = gewaehlt;

    // Suchfeld und Trefferliste statt Auswahlliste
    var feld = document.createElement('div');
    feld.className = 'feld';
    feld.innerHTML = '<label for="zg-suche">Schule oder Ort suchen</label><input type="search" id="zg-suche" autocomplete="off" aria-describedby="zg-suche-info">';
    var info = document.createElement('p');
    info.className = 'ergebnis-info';
    info.id = 'zg-suche-info';
    info.setAttribute('aria-live', 'polite');
    var liste = document.createElement('ul');
    liste.className = 'zg-schulliste';
    liste.setAttribute('aria-label', 'Schulen');
    schulen.forEach(function (s) {
      var li = document.createElement('li');
      var a = document.createElement('a');
      a.href = '?schule=' + encodeURIComponent(s.id) + '#vertretung-' + encodeURIComponent(s.id);
      a.textContent = s.text;
      if (s.id === gewaehlt) a.setAttribute('aria-current', 'true');
      li.appendChild(a);
      li.setAttribute('data-suche', normal(s.text));
      liste.appendChild(li);
    });
    $$('.feld, .btn-reihe', form).forEach(function (el) { el.hidden = true; });
    form.insertBefore(feld, form.firstChild);
    form.appendChild(info);
    form.appendChild(liste);
    var input = $('#zg-suche', form);

    function filtern() {
      var q = normal(input.value.trim());
      var n = 0;
      $$('li', liste).forEach(function (li) {
        var passt = !q || li.getAttribute('data-suche').indexOf(q) !== -1;
        li.hidden = !passt;
        if (passt) n++;
      });
      // Mit gewählter Schule bleibt die Liste zu, bis jemand tippt
      liste.hidden = !!gewaehlt && !q;
      info.textContent = liste.hidden ? '' : (n === 1 ? '1 Schule gefunden' : n + ' Schulen gefunden');
    }
    input.addEventListener('input', filtern);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var erster = $('li:not([hidden]) a', liste);
      if (erster) location.href = erster.href;
    });
    filtern();
  }

  function start() { initCountdownLive(); initSchulwahl(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
