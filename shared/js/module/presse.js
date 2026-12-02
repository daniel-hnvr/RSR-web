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
