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
            var text = falsch ? 'Bitte eine gültige E-Mail-Adresse eingeben.' : 'Bitte ausfüllen: ' + name + '.';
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

/* ===== Modul zugaenge ===== */
/* Skript des Bereichs „zugaenge“ (wird an rsr.js angehängt). Eigene IIFE, nichts global. */

/* ===== Modul mitmachen ===== */
/* Skript des Bereichs „mitmachen“ (wird an rsr.js angehängt). Eigene IIFE, nichts global. */

/* ===== Modul presse ===== */
/* Skript des Bereichs „presse“ (wird an rsr.js angehängt). Eigene IIFE, nichts global. */
