/*
 * Regionsschülerrat Hannover — Web-Skript
 * Gemeinsam genutzt von Prototyp und WordPress-Theme.
 * Alles funktioniert auch ohne JavaScript (Formulare senden per GET/POST,
 * Navigation ist im Fußbereich vollständig verlinkt). Das Skript verbessert nur.
 * Lädt nichts von fremden Servern (auch die Karte ist ein eigenes Inline-SVG).
 */
(function () {
  'use strict';

  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  /* ---------- Mobile Navigation ---------- */
  function initNav() {
    var btn = $('.rsr-nav-toggle');
    var nav = $('#rsr-hauptnavigation');
    if (!btn || !nav) return;
    btn.addEventListener('click', function () {
      var offen = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', String(!offen));
      nav.classList.toggle('ist-offen', !offen);
      if (!offen) { var erster = $('a', nav); if (erster) erster.focus(); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
        btn.setAttribute('aria-expanded', 'false');
        nav.classList.remove('ist-offen');
        btn.focus();
      }
    });
  }

  /* ---------- Schulverzeichnis (Z1): Filter ---------- */
  function normal(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

  function initSchulfilter() {
    var form = $('[data-rsr-schulfilter]');
    if (!form) return;
    var zeilen = $$('[data-rsr-schule]');
    var punkte = $$('[data-rsr-karte-schule]'); /* Schulen auf der Karte, gleiche Daten-Attribute */
    var info = $('[data-rsr-ergebnis]');
    function anwenden() {
      var q = normal(form.elements.q.value);
      var ort = form.elements.ort.value;
      var form_ = form.elements.schulform.value;
      var passt = function (el) {
        return (!q || normal(el.getAttribute('data-suche')).indexOf(q) !== -1) &&
               (!ort || el.getAttribute('data-ort') === ort) &&
               (!form_ || el.getAttribute('data-schulform') === form_);
      };
      var n = 0;
      zeilen.forEach(function (z) {
        var ok = passt(z);
        if (ok && z.hidden) { z.classList.toggle('ist-neu', false); void z.offsetWidth; z.classList.toggle('ist-neu', true); }
        z.hidden = !ok;
        if (ok) n++;
      });
      /* SVG-Elemente kennen die Eigenschaft hidden nicht, daher das Attribut */
      punkte.forEach(function (p) { if (passt(p)) p.removeAttribute('hidden'); else p.setAttribute('hidden', ''); });
      if (info) info.textContent = n === 1 ? '1 Schule gefunden' : n + ' Schulen gefunden';
      document.dispatchEvent(new CustomEvent('rsr:schulfilter', { detail: { q: q, ort: ort, schulform: form_ } }));
    }
    form.addEventListener('input', anwenden);
    form.addEventListener('change', anwenden);
    form.addEventListener('submit', function (e) { e.preventDefault(); anwenden(); });
    form.addEventListener('reset', function () { setTimeout(anwenden, 0); });
    anwenden();
  }

  /* ---------- Formulare: Prüfung vor dem Absenden ---------- */
  function initFormulare() {
    $$('form[data-rsr-formular]').forEach(function (form) {
      form.setAttribute('novalidate', '');
      var anonym = form.elements.anonym;
      var kontakt = $('[data-rsr-kontaktfelder]', form);
      if (anonym && kontakt) {
        var umschalten = function () {
          kontakt.hidden = anonym.checked;
          $$('input', kontakt).forEach(function (i) { i.disabled = anonym.checked; });
        };
        anonym.addEventListener('change', umschalten);
        umschalten();
      }
      form.addEventListener('submit', function (e) {
        var fehler = [];
        $$('[data-fehler]', form).forEach(function (el) { el.remove(); });
        $$('[aria-invalid]', form).forEach(function (el) { el.removeAttribute('aria-invalid'); });
        $$('[required]', form).forEach(function (el) {
          if (el.disabled) return;
          var leer = el.type === 'checkbox' ? !el.checked : !el.value.trim();
          var falsch = !leer && el.type === 'email' && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(el.value.trim());
          if (leer || falsch) {
            var label = form.querySelector('label[for="' + el.id + '"]');
            var name = label ? label.textContent.replace('*', '').replace('(Pflichtfeld)', '').trim() : el.name;
            var text = falsch ? 'Bitte eine gültige E-Mail-Adresse eingeben.'
              : el.type === 'checkbox' ? 'Bitte ankreuzen, um fortzufahren.'
              : 'Bitte ausfüllen: ' + name.replace(/[.:]+$/, '') + '.';
            el.setAttribute('aria-invalid', 'true');
            var p = document.createElement('p');
            p.className = 'fehlertext'; p.id = el.id + '-fehler'; p.setAttribute('data-fehler', '');
            p.textContent = text;
            el.setAttribute('aria-describedby', ((el.getAttribute('aria-describedby') || '').replace(el.id + '-fehler', '') + ' ' + p.id).trim());
            (el.closest('.feld') || el.parentNode).appendChild(p);
            fehler.push({ el: el, text: text });
          }
        });
        var box = $('[data-rsr-formularstatus]', form);
        if (fehler.length) {
          e.preventDefault();
          if (box) {
            box.hidden = false;
            box.className = 'hinweis hinweis--fehler';
            box.innerHTML = '';
            var t = document.createElement('p'); t.innerHTML = '<strong>Das Formular enthält ' + (fehler.length === 1 ? 'einen Fehler' : fehler.length + ' Fehler') + '.</strong>';
            box.appendChild(t);
            box.setAttribute('tabindex', '-1'); box.focus();
          } else { fehler[0].el.focus(); }
          return;
        }
        if (form.hasAttribute('data-rsr-demo')) {
          e.preventDefault();
          if (box) {
            box.hidden = false;
            box.className = 'hinweis hinweis--info';
            box.innerHTML = '<p class="hinweis__titel">Vielen Dank.</p><p>Im Prototyp wird nichts gesendet. In WordPress landet die Nachricht beim Vorstand.</p>';
            box.setAttribute('tabindex', '-1'); box.focus();
          }
          form.reset();
        }
      });
    });
  }

  /* ---------- Countdown für Fristen (Z7, später) ---------- */
  function initCountdown() {
    $$('[data-rsr-countdown]').forEach(function (el) {
      var ziel = new Date(el.getAttribute('data-rsr-countdown'));
      if (isNaN(ziel)) return;
      var tage = Math.ceil((ziel - new Date()) / 86400000);
      el.textContent = tage > 1 ? 'noch ' + tage + ' Tage' : tage === 1 ? 'noch 1 Tag' : tage === 0 ? 'endet heute' : 'abgelaufen';
    });
  }

  /* ---------- Animationen (nur ohne „Bewegung reduzieren“) ---------- */
  var BEWEGUNG = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) && 'IntersectionObserver' in window;

  function initAnimationen() {
    if (!BEWEGUNG) return;
    document.documentElement.classList.add('rsr-anim');
    var ziele = $$('.hero, .seitenkopf, .section, .folgt, .fotoband, .rsr-footer');
    ziele.forEach(function (el) { el.setAttribute('data-rsr-anim', ''); });
    var io = new IntersectionObserver(function (eintraege) {
      eintraege.forEach(function (e) {
        if (!e.isIntersecting) return;
        e.target.classList.add('ist-sichtbar');
        io.unobserve(e.target);
        $$('.zahl strong', e.target).forEach(zaehlen);
      });
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.15 });
    ziele.forEach(function (el) { io.observe(el); });
  }

  /* Zahlen zählen hoch; Screenreader hören nur den Endwert */
  function zaehlen(el) {
    var ziel = parseInt(el.textContent, 10);
    if (!(ziel > 1) || el.hasAttribute('data-gezaehlt')) return;
    el.setAttribute('data-gezaehlt', '');
    var sr = document.createElement('span');
    sr.className = 'sr-only';
    sr.textContent = String(ziel);
    el.parentNode.insertBefore(sr, el);
    el.setAttribute('aria-hidden', 'true');
    el.style.minWidth = String(ziel).length + 'ch';
    var dauer = 900, t0 = null;
    function schritt(t) {
      if (t0 === null) t0 = t;
      var p = Math.min(1, (t - t0) / dauer);
      el.textContent = String(Math.round(ziel * (1 - Math.pow(1 - p, 3))));
      if (p < 1) requestAnimationFrame(schritt);
    }
    el.textContent = '0';
    requestAnimationFrame(schritt);
  }

  /* ---------- Bildrechte („©“ am Foto) ----------
     Ohne JS zeigt CSS den Nachweis bei Hover und Fokus. Das Skript ergänzt:
     Klick schaltet dauerhaft um, Esc schließt (Fokus zurück auf den Knopf),
     Klick außerhalb schließt. */
  function initBildrechte() {
    var boxen = $$('.bildrechte');
    if (!boxen.length) return;
    function setzen(box, offen) {
      var knopf = $('.bildrechte__knopf', box);
      box.classList.toggle('ist-offen', offen);
      if (offen) box.classList.remove('ist-zu');
      if (knopf) knopf.setAttribute('aria-expanded', String(offen));
    }
    boxen.forEach(function (box) {
      var knopf = $('.bildrechte__knopf', box);
      if (!knopf) return;
      knopf.addEventListener('click', function () {
        var offen = !box.classList.contains('ist-offen');
        boxen.forEach(function (b) { if (b !== box) setzen(b, false); });
        setzen(box, offen);
        // Per Klick geschlossen: auch die Hover-/Fokus-Anzeige unterdrücken
        box.classList.toggle('ist-zu', !offen);
      });
      // Sperre nach Esc/Schließen aufheben, sobald Maus und Fokus das Element verlassen
      box.addEventListener('mouseleave', function () { if (!box.contains(document.activeElement)) box.classList.remove('ist-zu'); });
      box.addEventListener('focusout', function (e) { if (!box.contains(e.relatedTarget)) box.classList.remove('ist-zu'); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      boxen.forEach(function (box) {
        var sichtbar = box.classList.contains('ist-offen') || box.contains(document.activeElement) || box.matches(':hover');
        if (!sichtbar) return;
        var zurueck = box.classList.contains('ist-offen') || box.contains(document.activeElement);
        setzen(box, false);
        box.classList.add('ist-zu');
        if (zurueck) $('.bildrechte__knopf', box).focus();
      });
    });
    document.addEventListener('click', function (e) {
      boxen.forEach(function (box) { if (box.classList.contains('ist-offen') && !box.contains(e.target)) setzen(box, false); });
    });
  }

  function start() { initAnimationen(); initBildrechte(); initNav(); initSchulfilter(); initFormulare(); initCountdown(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

/* ===== Modul termine ===== */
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

/* ===== Modul zugaenge ===== */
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

/* ===== Modul mitmachen ===== */
/* Skript des Bereichs „mitmachen“ (wird an rsr.js angehängt). Eigene IIFE, nichts global.
 * - Newsletter: mindestens eine Liste muss gewählt sein (zusätzlich zur Pflichtfeld-Prüfung in rsr.js).
 * - Prototyp (data-rsr-mm-demo): zeigt den Zustand nach dem Absenden, ohne etwas zu senden.
 * Läuft nach initFormulare() aus rsr.js, die Submit-Handler dort kommen also zuerst. */
(function () {
  'use strict';
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  function boxZeigen(form, klasse, html) {
    var box = form.querySelector('[data-rsr-formularstatus]');
    if (!box) return;
    box.hidden = false;
    box.className = 'hinweis ' + klasse;
    box.innerHTML = html;
    box.setAttribute('tabindex', '-1');
    box.focus();
  }

  function listenPruefen(form, e) {
    var boxen = $$('input[name="listen[]"]', form);
    if (!boxen.length) return;
    var feld = boxen[0].closest('fieldset');
    boxen.forEach(function (b) { b.removeAttribute('aria-invalid'); });
    if (boxen.some(function (b) { return b.checked; })) return;
    e.preventDefault();
    boxen.forEach(function (b) { b.setAttribute('aria-invalid', 'true'); });
    var p = document.createElement('p');
    p.className = 'fehlertext'; p.id = 'nl-listen-fehler'; p.setAttribute('data-fehler', '');
    p.textContent = 'Bitte wähle mindestens einen Newsletter aus.';
    feld.appendChild(p);
    feld.setAttribute('aria-describedby', 'nl-listen-hilfe nl-listen-fehler');
    var n = $$('[data-fehler]', form).length;
    boxZeigen(form, 'hinweis--fehler', '<p><strong>Das Formular enthält ' + (n === 1 ? 'einen Fehler' : n + ' Fehler') + '.</strong></p>');
  }

  var DEMO = {
    anmeldung: function () {
      return '<p class="hinweis__titel">Du bist angemeldet.</p><p>Wir haben dir eine Bestätigung per E-Mail geschickt. Bist du unter 16, bring bitte das unterschriebene Einverständnis deiner Eltern zur Veranstaltung mit.</p><p class="klein">Prototyp: Es wird nichts gesendet. In WordPress wird die Anmeldung gespeichert und 30 Tage nach der Veranstaltung gelöscht.</p>';
    },
    newsletter: function (form) {
      var mail = form.elements.email ? form.elements.email.value.trim() : '';
      var t = document.createElement('span'); t.textContent = mail;
      return '<p class="hinweis__titel">Bitte bestätige deine Anmeldung.</p><p>Wir haben eine E-Mail an <strong>' + t.innerHTML + '</strong> geschickt. Klick auf den Link darin, erst dann bist du angemeldet. Der Link gilt 7 Tage. Kommt nichts an, schau im Spam-Ordner nach.</p><p class="klein">Prototyp: Es wird nichts gesendet.</p>';
    },
  };

  function start() {
    $$('form[data-rsr-formular]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        listenPruefen(form, e);
        var art = form.getAttribute('data-rsr-mm-demo');
        if (!art || e.defaultPrevented || !DEMO[art]) return;
        e.preventDefault();
        boxZeigen(form, 'hinweis--info', DEMO[art](form));
        form.reset();
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

/* ===== Modul presse ===== */
/* Skript des Bereichs „presse“ (wird an rsr.js angehängt). Eigene IIFE, nichts global. */
/* Kurzporträt kopieren: Knopf erscheint nur mit JavaScript und Zwischenablage. */
(function () {
  'use strict';
  function init() {
    var boxen = document.querySelectorAll('[data-rsr-kopieren]');
    Array.prototype.forEach.call(boxen, function (box) {
      var knopf = box.querySelector('[data-rsr-kopieren-knopf]');
      var status = box.querySelector('[data-rsr-kopieren-status]');
      var text = box.querySelector('.kurzportraet__text');
      if (!knopf || !text || !navigator.clipboard || !navigator.clipboard.writeText) return;
      knopf.hidden = false;
      knopf.addEventListener('click', function () {
        var inhalt = (text.innerText || text.textContent || '').replace(/\s+\n/g, '\n').trim();
        navigator.clipboard.writeText(inhalt).then(function () {
          if (status) status.textContent = 'Text kopiert.';
        }, function () {
          if (status) status.textContent = 'Kopieren nicht möglich. Bitte markieren Sie den Text.';
        });
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
