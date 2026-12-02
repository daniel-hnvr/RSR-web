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
