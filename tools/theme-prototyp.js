/*
 * Nur im Prototyp (Testversion): Umschalter hell/dunkel.
 * Standard ist die Browsereinstellung (prefers-color-scheme). Der Knopf setzt
 * data-theme="dark" bzw. "light" auf <html> und merkt sich die Wahl im Browser.
 * Die echte Homepage (WordPress) folgt nur der Browsereinstellung.
 * Wird im <head> ohne defer geladen, damit die Seite nicht kurz im falschen Modus aufblitzt.
 */
(function () {
  var root = document.documentElement;
  var SCHLUESSEL = 'rsr-theme';
  try {
    var gespeichert = localStorage.getItem(SCHLUESSEL);
    if (gespeichert === 'dark' || gespeichert === 'light') root.setAttribute('data-theme', gespeichert);
  } catch (e) { /* Speicher nicht verfügbar: Browsereinstellung gilt */ }

  var systemDunkel = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  function istDunkel() {
    var t = root.getAttribute('data-theme');
    return t ? t === 'dark' : !!(systemDunkel && systemDunkel.matches);
  }

  function knopfAktualisieren(knopf) {
    var dunkel = istDunkel();
    knopf.setAttribute('aria-pressed', String(dunkel));
    knopf.querySelector('.lang').textContent = dunkel ? 'Hell' : 'Dunkel';
  }

  document.addEventListener('DOMContentLoaded', function () {
    var knopf = document.querySelector('[data-rsr-theme-schalter]');
    if (!knopf) return;
    knopf.hidden = false;
    knopfAktualisieren(knopf);
    knopf.addEventListener('click', function () {
      var neu = istDunkel() ? 'light' : 'dark';
      root.setAttribute('data-theme', neu);
      try { localStorage.setItem(SCHLUESSEL, neu); } catch (e) { /* ignorieren */ }
      knopfAktualisieren(knopf);
    });
    if (systemDunkel && systemDunkel.addEventListener) {
      systemDunkel.addEventListener('change', function () { knopfAktualisieren(knopf); });
    }
  });
})();
