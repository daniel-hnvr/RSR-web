/* Suche im Prototyp: durchsucht einen beim Bauen erzeugten Index. In WordPress übernimmt das die eingebaute Suche. */
(function () {
  var form = document.querySelector('[data-rsr-suche]');
  if (!form || !window.RSR_SUCHINDEX) return;
  var info = document.querySelector('[data-rsr-suche-info]');
  var liste = document.querySelector('[data-rsr-treffer]');
  var norm = function (s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  function suchen(q) {
    liste.replaceChildren();
    var w = norm(q).split(/\s+/).filter(Boolean);
    if (!w.length) { info.textContent = ''; return; }
    var treffer = window.RSR_SUCHINDEX.filter(function (e) {
      var t = norm(e.titel + ' ' + e.text);
      return w.every(function (x) { return t.indexOf(x) !== -1; });
    });
    info.textContent = treffer.length === 1 ? '1 Treffer für „' + q + '“' : treffer.length + ' Treffer für „' + q + '“';
    treffer.slice(0, 50).forEach(function (e) {
      var li = document.createElement('li');
      var a = document.createElement('a'); a.href = e.url; a.textContent = e.titel; li.appendChild(a);
      var i = norm(e.text).indexOf(w[0]);
      var p = document.createElement('p'); p.className = 'meta'; p.style.margin = '4px 0 0';
      p.textContent = (i > 60 ? '… ' : '') + e.text.slice(Math.max(0, i - 60), i + 140) + ' …';
      li.appendChild(p); liste.appendChild(li);
    });
  }
  var q = new URLSearchParams(location.search).get('q') || '';
  form.elements.q.value = q; suchen(q);
  form.addEventListener('submit', function (e) { e.preventDefault(); var v = form.elements.q.value; try { history.replaceState(null, '', '?q=' + encodeURIComponent(v)); } catch (err) { /* z. B. in eingebetteten Vorschauen */ } suchen(v); });
})();
