/*
 * Prototyp-Komponenten des Bereichs „termine“ (Spiegel der PHP-Shortcodes in
 * wordpress/wp-content/plugins/rsr-sync/includes/module/termine.php – Markup bitte gleich halten).
 * h = { esc, datumLang, config, json, ICONS, fotoHtml, SHARED }; json('data/beispiel/x.json') liest Beispieldaten.
 *
 *   [rsr_sitzungen]          Z4 Sitzungskalender: kommende/vergangene Sitzungen, Kalender-Abo
 *   [rsr_beschluesse]        Z5 Beschlussarchiv: Suche/Filter (GET, mit JS sofort) und Liste
 *   [rsr_beschluss id="…"]   Z5 Detail eines Beschlusses (Prototyp: eigene Seite beschluss-<id>,
 *                            WordPress: /beschluesse/?beschluss=<id>)
 *   [rsr_wahlen]             Z6 Wahlen: Zeitplan, Kandidierende (nur mit Einwilligung), Ergebnisse nach Freigabe
 *   [rsr_abstimmungen]       Z10 Abstimmungen: Einstieg ins RSR-System, laufende, Ergebnisse
 * dateien(): sitzungen.ics (RFC 5545, Europe/Berlin)
 *
 * Zeitangaben aus dem RSR-System sind Ortszeit Berlin („2026-12-08T17:30“).
 */

const WOCHENTAGE = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
const MONATE = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
const MONATE_KURZ = ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];

/* ---------- Zeit ---------- */
export function teile(iso) {
  const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
  if (!m) return null;
  return { y: +m[1], mo: +m[2], d: +m[3], H: m[4] ? +m[4] : null, M: m[5] ? +m[5] : 0 };
}
const zwei = (n) => String(n).padStart(2, '0');
export const datumTag = (iso) => { const t = teile(iso); return t ? `${WOCHENTAGE[new Date(Date.UTC(t.y, t.mo - 1, t.d)).getUTCDay()]}, ${t.d}. ${MONATE[t.mo - 1]} ${t.y}` : ''; };
export const uhrzeit = (iso) => { const t = teile(iso); return t && t.H !== null ? `${zwei(t.H)}:${zwei(t.M)} Uhr` : ''; };
export const datumZeit = (iso) => [datumTag(iso), uhrzeit(iso)].filter(Boolean).join(', ');
const datetimeAttr = (iso) => { const t = teile(iso); return t ? `${t.y}-${zwei(t.mo)}-${zwei(t.d)}${t.H !== null ? `T${zwei(t.H)}:${zwei(t.M)}` : ''}` : ''; };
/* Jetzt in Berliner Ortszeit als „YYYY-MM-DDTHH:MM“ (vergleichbar mit den Daten) */
const jetztBerlin = () => new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/Berlin', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date()).replace(' ', 'T');
/* UTC-Versatz Berlin an einem Tag (MESZ vom letzten Sonntag im März bis letzten Sonntag im Oktober) */
function versatzBerlin(t) {
  const letzterSonntag = (mo) => { const d = new Date(Date.UTC(t.y, mo, 0)); return d.getUTCDate() - d.getUTCDay(); };
  const sommer = (t.mo > 3 && t.mo < 10) || (t.mo === 3 && t.d >= letzterSonntag(3)) || (t.mo === 10 && t.d < letzterSonntag(10));
  return sommer ? '+02:00' : '+01:00';
}

/* ---------- Links (Prototyp und WordPress müssen zusammenpassen) ----------
   Prototyp: eigene Seite /beschluss-<id>/ (→ beschluss-<id>.html).
   WordPress: rsr_beschluss_link() → /beschluesse/?beschluss=<id>; /beschluss-<id>/ leitet dorthin um. */
export const beschlussLink = (id) => `/beschluss-${id}/`;
export const sitzungLink = (id) => `/sitzungen/#sitzung-${id}`;

/* ---------- ICS (RFC 5545) ---------- */
const icsText = (s) => String(s ?? '').replace(/\\/g, '\\\\').replace(/;/g, '\\;').replace(/,/g, '\\,').replace(/\r?\n/g, '\\n');
function icsFalten(zeile) {
  // Zeilen höchstens 75 Oktette, Fortsetzung mit Leerzeichen; UTF-8-Zeichen nicht zerteilen.
  const teileListe = [];
  let rest = zeile, grenze = 75;
  while (Buffer.byteLength(rest, 'utf8') > grenze) {
    let i = 0, b = 0;
    for (const z of rest) { const l = Buffer.byteLength(z, 'utf8'); if (b + l > grenze) break; b += l; i += z.length; }
    teileListe.push(rest.slice(0, i));
    rest = rest.slice(i);
    grenze = 74;
  }
  teileListe.push(rest);
  return teileListe.join('\r\n ');
}
const icsZeit = (iso) => { const t = teile(iso); return `${t.y}${zwei(t.mo)}${zwei(t.d)}T${zwei(t.H ?? 0)}${zwei(t.M)}00`; };
function plusStunden(iso, std) {
  const t = teile(iso);
  const d = new Date(Date.UTC(t.y, t.mo - 1, t.d, (t.H ?? 0) + std, t.M));
  return `${d.getUTCFullYear()}-${zwei(d.getUTCMonth() + 1)}-${zwei(d.getUTCDate())}T${zwei(d.getUTCHours())}:${zwei(d.getUTCMinutes())}`;
}
export function sitzungenIcs(sitzungen, { homepage, domain, jetztUtc }) {
  const z = [
    'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Regionsschuelerrat Hannover//Sitzungskalender//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
    'X-WR-CALNAME:Sitzungen des Regionsschülerrats Hannover', 'X-WR-TIMEZONE:Europe/Berlin',
    'REFRESH-INTERVAL;VALUE=DURATION:PT12H', 'X-PUBLISHED-TTL:PT12H',
    'BEGIN:VTIMEZONE', 'TZID:Europe/Berlin',
    'BEGIN:DAYLIGHT', 'TZOFFSETFROM:+0100', 'TZOFFSETTO:+0200', 'TZNAME:CEST', 'DTSTART:19700329T020000', 'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU', 'END:DAYLIGHT',
    'BEGIN:STANDARD', 'TZOFFSETFROM:+0200', 'TZOFFSETTO:+0100', 'TZNAME:CET', 'DTSTART:19701025T030000', 'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU', 'END:STANDARD',
    'END:VTIMEZONE',
  ];
  for (const s of [...sitzungen].sort((a, b) => a.beginn.localeCompare(b.beginn))) {
    if (!teile(s.beginn)) continue;
    const to = String(s.tagesordnung || '').split('\n').map((x) => x.trim()).filter(Boolean);
    const beschr = [`${s.art || 'Sitzung'} (${s.oeffentlich ? 'öffentlich' : 'nicht öffentlich'})`];
    if (to.length) beschr.push('', 'Tagesordnung:', ...to.map((x, i) => `${i + 1}. ${x}`));
    z.push('BEGIN:VEVENT',
      `UID:${s.rsr_id}@${domain}`,
      `DTSTAMP:${jetztUtc}`,
      `DTSTART;TZID=Europe/Berlin:${icsZeit(s.beginn)}`,
      `DTEND;TZID=Europe/Berlin:${icsZeit(s.ende && teile(s.ende)?.H !== null ? s.ende : plusStunden(s.beginn, 2))}`,
      `SUMMARY:${icsText(s.titel)}`,
      ...(s.ort || s.adresse ? [`LOCATION:${icsText([s.ort, s.adresse].filter(Boolean).join(', '))}`] : []),
      `DESCRIPTION:${icsText(beschr.join('\n'))}`,
      `CATEGORIES:${icsText(s.art || 'Sitzung')}`,
      'CLASS:PUBLIC', 'TRANSP:OPAQUE',
      `URL:${homepage}/sitzungen/#sitzung-${s.rsr_id}`,
      'END:VEVENT');
  }
  z.push('END:VCALENDAR');
  return z.map(icsFalten).join('\r\n') + '\r\n';
}

export function komponenten(h) {
  const { esc, config, json } = h;
  const sitzungen = json('data/beispiel/sync-sitzung.json');
  const beschluesse = json('data/beispiel/sync-beschluss.json');
  const wahlen = json('data/beispiel/sync-wahl.json');
  const kandidaturen = json('data/beispiel/sync-kandidatur.json');
  const abstimmungen = json('data/beispiel/sync-abstimmung.json');

  /* Prototyp: Dokumente aus dem RSR-System zeigen auf ein lokales Platzhalter-PDF. In WordPress die echte URL. */
  const dokUrl = (url) => (url ? '/dokumente/termine-platzhalter.pdf' : '');
  const absaetze = (text) => String(text || '').split('\n').map((x) => x.trim()).filter(Boolean).map((x) => `<p>${esc(x)}</p>`).join('');
  const balken = (anteil) => `<span class="balken" aria-hidden="true"><span class="balken__wert" style="width:${anteil}%"></span></span><span class="balken__zahl">${anteil} %</span>`;
  const anteil = (n, summe) => (summe > 0 ? Math.round((n / summe) * 100) : 0);
  const systemUrl = (pfad) => config.system_login_url.replace(/\/$/, '') + '/' + pfad;
  const prototypHinweis = '<p class="klein termine-system-hinweis">Prototyp: Ab hier übernimmt das RSR-System.</p>';

  /* ---------- Z4 Sitzungen ---------- */
  function sitzungHtml(s, vergangen) {
    const t = teile(s.beginn);
    const to = String(s.tagesordnung || '').split('\n').map((x) => x.trim()).filter(Boolean);
    const ende = s.ende && teile(s.ende)?.H !== null ? ` bis <time datetime="${esc(datetimeAttr(s.ende))}">${esc(uhrzeit(s.ende))}</time>` : '';
    let protokoll = '';
    if (vergangen) {
      protokoll = s.protokoll_freigegeben && s.protokoll_url
        ? `<p class="sitzung__protokoll"><a href="${esc(dokUrl(s.protokoll_url))}">Protokoll herunterladen<span class="sr-only"> (${esc(s.titel)})</span></a> <span class="klein">(PDF)</span></p>`
        : '<p class="sitzung__protokoll klein">Das Protokoll wird nach der Freigabe veröffentlicht.</p>';
    }
    return `<li class="sitzung" id="sitzung-${esc(s.rsr_id)}">
  <p class="sitzung__datum" aria-hidden="true"><strong>${t.d}</strong><span>${MONATE_KURZ[t.mo - 1]}</span></p>
  <div class="sitzung__text">
    <p class="meta"><span class="tag">${esc(s.art || 'Sitzung')}</span> ${s.oeffentlich ? '<span class="tag">öffentlich</span>' : '<span class="tag tag--grau">nicht öffentlich</span>'}</p>
    <h3>${esc(s.titel)}</h3>
    <p class="sitzung__zeit"><time datetime="${esc(datetimeAttr(s.beginn))}">${esc(datumZeit(s.beginn))}</time>${ende}</p>
    ${s.ort || s.adresse ? `<p class="sitzung__ort">${[s.ort, s.adresse].filter(Boolean).map(esc).join('<br>')}</p>` : ''}
    ${to.length ? `<details class="sitzung__to"><summary>Tagesordnung<span class="sr-only"> ${esc(s.titel)}</span></summary><ol>${to.map((x) => `<li>${esc(x)}</li>`).join('')}</ol></details>` : ''}
    ${protokoll}
  </div>
</li>`;
  }

  function sitzungenHtml(liste, { icsUrl, webcalUrl, aboUrl, jetzt }) {
    const istVergangen = (s) => (s.ende && teile(s.ende)?.H !== null ? datetimeAttr(s.ende) : datetimeAttr(s.beginn)) < jetzt;
    const kommend = liste.filter((s) => teile(s.beginn) && !istVergangen(s)).sort((a, b) => a.beginn.localeCompare(b.beginn));
    const vergangen = liste.filter((s) => teile(s.beginn) && istVergangen(s)).sort((a, b) => b.beginn.localeCompare(a.beginn));
    return `<h2>Kommende Sitzungen</h2>
${kommend.length ? `<ul class="sitzungen">\n${kommend.map((s) => sitzungHtml(s, false)).join('\n')}\n</ul>` : '<p>Zurzeit sind keine Sitzungen geplant.</p>'}
<h2 id="kalender-abo">Kalender abonnieren</h2>
<p>Mit dem Kalender-Abo stehen alle Sitzungen automatisch in deinem Kalender auf dem Handy oder Computer. Verschiebt sich ein Termin, aktualisiert sich dein Kalender von selbst.</p>
<div class="btn-reihe"><a class="btn" href="${esc(webcalUrl)}">Kalender abonnieren</a><a class="btn btn--rahmen" href="${esc(icsUrl)}" download="sitzungen.ics">Kalenderdatei herunterladen<span class="sr-only"> (ICS)</span></a></div>
<div class="feld termine-abo">
  <label for="termine-abo-adresse">Adresse zum Abonnieren</label>
  <p class="hilfe" id="termine-abo-hilfe">Diese Adresse fügst du in deiner Kalender-App ein, wenn der Knopf nicht funktioniert.</p>
  <div class="termine-abo__zeile"><input type="text" id="termine-abo-adresse" value="${esc(aboUrl)}" readonly aria-describedby="termine-abo-hilfe"><button class="btn btn--rahmen" type="button" data-rsr-kopieren="termine-abo-adresse" hidden>Adresse kopieren</button></div>
</div>
<ul>
  <li><strong>iPhone, iPad und Mac:</strong> Tipp auf „Kalender abonnieren“ und bestätige das Abo.</li>
  <li><strong>Android und Google Kalender:</strong> Öffne Google Kalender im Browser, wähl bei „Weitere Kalender“ das Plus und dann „Per URL“. Füg dort die Adresse ein.</li>
  <li><strong>Outlook:</strong> Kalender hinzufügen, „Aus dem Internet abonnieren“ wählen und die Adresse einfügen.</li>
</ul>
<p class="klein">Der Kalender enthält nur Termine, Orte und Tagesordnungen, keine Namen oder andere persönliche Daten. Er wird alle zwölf Stunden aktualisiert.</p>
<h2>Vergangene Sitzungen</h2>
${vergangen.length ? `<ul class="sitzungen sitzungen--vergangen">\n${vergangen.map((s) => sitzungHtml(s, true)).join('\n')}\n</ul>` : '<p>Noch keine vergangenen Sitzungen.</p>'}
<p>Alle Beschlüsse findest du im <a href="/beschluesse/">Beschlussarchiv</a>.</p>`;
  }

  /* ---------- Z5 Beschlüsse ---------- */
  const sortiertBeschluesse = () => [...beschluesse].sort((a, b) => b.datum.localeCompare(a.datum) || String(b.nummer).localeCompare(String(a.nummer)));
  const sucheText = (b) => [b.titel, b.nummer, b.thema, b.text, b.begruendung].filter(Boolean).join(' ');

  function beschluesseHtml() {
    const liste = sortiertBeschluesse();
    const jahre = [...new Set(liste.map((b) => b.datum.slice(0, 4)))].sort().reverse();
    const themen = [...new Set(liste.map((b) => b.thema).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'de'));
    return `<form class="filter termine-filter" data-rsr-beschlussfilter method="get" role="search" aria-label="Beschlüsse durchsuchen">
  <div class="feld"><label for="bf-q">Stichwort</label><input type="search" id="bf-q" name="q" autocomplete="off" value=""></div>
  <div class="feld"><label for="bf-jahr">Jahr</label><select id="bf-jahr" name="jahr"><option value="">Alle Jahre</option>${jahre.map((j) => `<option>${esc(j)}</option>`).join('')}</select></div>
  <div class="feld"><label for="bf-thema">Thema</label><select id="bf-thema" name="thema"><option value="">Alle Themen</option>${themen.map((t) => `<option>${esc(t)}</option>`).join('')}</select></div>
  <div class="btn-reihe"><button class="btn" type="submit">Suchen</button><a class="btn btn--rahmen" href="/beschluesse/">Zurücksetzen</a></div>
</form>
<h2 class="sr-only">Beschlüsse</h2>
<p class="ergebnis-info" data-rsr-beschluss-ergebnis aria-live="polite">${liste.length === 1 ? '1 Beschluss gefunden' : `${liste.length} Beschlüsse gefunden`}</p>
<ul class="liste beschluesse">
${liste.map((b) => `<li data-rsr-beschluss data-jahr="${esc(b.datum.slice(0, 4))}" data-thema="${esc(b.thema || '')}" data-suche="${esc(sucheText(b))}">
  <p class="meta">Nr. ${esc(b.nummer || '–')} · <time datetime="${esc(b.datum)}">${esc(h.datumLang(b.datum))}</time>${b.thema ? ` · <span class="tag">${esc(b.thema)}</span>` : ''}</p>
  <h3><a href="${esc(beschlussLink(b.rsr_id))}">${esc(b.titel)}</a></h3>
  ${b.ergebnis ? `<p class="beschluss__ergebnis">${esc(b.ergebnis)}</p>` : ''}
</li>`).join('\n')}
</ul>`;
  }

  function beschlussHtml(b) {
    if (!b) return '<p>Diesen Beschluss gibt es nicht oder er ist nicht öffentlich. <a href="/beschluesse/">Zum Beschlussarchiv</a></p>';
    const s = sitzungen.find((x) => x.rsr_id === b.sitzung_rsr_id);
    const pdf = b.pdf_url ? `<h3>Dokument</h3>
  <p class="beschluss__pdf"><a class="btn btn--rahmen" href="${esc(dokUrl(b.pdf_url))}">Beschluss als PDF herunterladen</a>${b.signiert ? ' <span class="tag beschluss__signiert">PAdES-signiertes PDF</span>' : ''}</p>
  ${b.signiert ? '<p class="klein">Das PDF ist elektronisch signiert (PAdES). Die Signatur belegt, dass das Dokument seit der Unterzeichnung nicht verändert wurde. Sie können sie zum Beispiel im Adobe Acrobat Reader prüfen.</p>' : ''}` : '';
    return `<article class="beschluss" id="beschluss-${esc(b.rsr_id)}">
  <p class="meta">Beschluss Nr. ${esc(b.nummer || '–')} · <time datetime="${esc(b.datum)}">${esc(datumTag(b.datum))}</time>${b.thema ? ` · <span class="tag">${esc(b.thema)}</span>` : ''}</p>
  <h2 class="beschluss__titel">${esc(b.titel)}</h2>
  <h3>Beschlusstext</h3>
  ${absaetze(b.text) || '<p>Der Wortlaut folgt.</p>'}
  ${b.begruendung ? `<h3>Begründung</h3>\n  ${absaetze(b.begruendung)}` : ''}
  ${b.ergebnis ? `<h3>Abstimmungsergebnis</h3>\n  <p>${esc(b.ergebnis)}</p>` : ''}
  ${s ? `<h3>Sitzung</h3>\n  <p><a href="${esc(sitzungLink(s.rsr_id))}">${esc(s.titel)}</a>, ${esc(datumTag(s.beginn))}</p>` : ''}
  ${pdf}
  <p class="beschluss__zurueck"><a href="/beschluesse/">Zurück zum Beschlussarchiv</a></p>
</article>`;
  }

  /* ---------- Z6 Wahlen ---------- */
  const nameOderRolle = (k) => (k.einwilligung_name === true && k.anzeigename ? esc(k.anzeigename) : '<span class="nebentext">Ohne Namensnennung</span>');
  const nachAmt = (liste) => { const m = new Map(); for (const k of liste) { if (!m.has(k.amt)) m.set(k.amt, []); m.get(k.amt).push(k); } return m; };

  function wahlenHtml() {
    const sortKand = (w) => kandidaturen.filter((k) => k.wahl_rsr_id === w.rsr_id).sort((a, b) => (a.reihenfolge ?? 0) - (b.reihenfolge ?? 0));
    const kommend = wahlen.filter((w) => w.status !== 'abgeschlossen').sort((a, b) => String(a.datum).localeCompare(String(b.datum)));
    const fertig = wahlen.filter((w) => w.status === 'abgeschlossen').sort((a, b) => String(b.datum).localeCompare(String(a.datum)));
    const teilKommend = (w) => {
      const kand = sortKand(w);
      const frist = teile(w.frist) ? `<li><span class="label">Kandidatur-Frist</span><strong><time datetime="${esc(datetimeAttr(w.frist))}">${esc(datumTag(w.frist))}</time></strong><span class="frist"><span data-rsr-countdown="${esc(`${datetimeAttr(w.frist).slice(0, 10)}T23:59:00${versatzBerlin(teile(w.frist))}`)}">bis ${esc(h.datumLang(w.frist.slice(0, 10)))}</span></span></li>` : '';
      const tag = teile(w.datum) ? `<li><span class="label">Wahltag</span><strong><time datetime="${esc(datetimeAttr(w.datum))}">${esc(datumTag(w.datum))}</time></strong>${w.gremium ? `<span>${esc(w.gremium)}</span>` : ''}</li>` : '';
      return `<h2>${esc(w.titel)}</h2>
${w.beschreibung ? absaetze(w.beschreibung) : ''}
<h3>Zeitplan</h3>
<ol class="zeitleiste">${frist}${tag}<li><span class="label">Ergebnis</span><strong>Nach Freigabe durch den Wahlausschuss</strong><span>auf dieser Seite</span></li></ol>
<h3>So kandidierst du</h3>
<p>Kandidieren können alle Delegierten der Mitgliedsschulen. Deine Kandidatur meldest du bis zur Frist im RSR-System an, über den Login für Delegierte. Noch nicht Delegierte*r? Wie du in den RSR kommst, steht unter <a href="/mitmachen/">Mitmachen</a>.</p>
<h3>Kandidierende</h3>
${kand.length ? `${[...nachAmt(kand)].map(([amt, ks]) => `<h4>${esc(amt)}</h4>\n<ul class="kandidaturen">${ks.map((k) => `<li>${nameOderRolle(k)}${k.einwilligung_name === true && k.schule ? `<span class="klein">${esc(k.schule)}</span>` : ''}</li>`).join('')}</ul>`).join('\n')}
<p class="klein">Die Liste ist vorläufig, bis die Frist endet. Namen zeigen wir nur, wenn die Kandidierenden eingewilligt haben.</p>` : '<p>Bisher gibt es noch keine Kandidaturen.</p>'}`;
    };
    const teilFertig = (w) => {
      const kopf = `<h3>${esc(w.titel)}</h3>\n<p class="meta">${teile(w.datum) ? `<time datetime="${esc(datetimeAttr(w.datum))}">${esc(datumTag(w.datum))}</time>` : ''}${w.gremium ? ` · ${esc(w.gremium)}` : ''}</p>`;
      if (w.ergebnis_freigegeben !== true) return `${kopf}\n<p class="hinweis hinweis--info">Ergebnis wird nach Freigabe durch den Wahlausschuss veröffentlicht.</p>`;
      const tabellen = [...nachAmt(sortKand(w))].map(([amt, ks]) => {
        const summe = ks.reduce((n, k) => n + (Number(k.stimmen) || 0), 0);
        const reihen = [...ks].sort((a, b) => (Number(b.stimmen) || 0) - (Number(a.stimmen) || 0));
        return `<div class="tabelle-scroll" tabindex="0" role="region" aria-label="${esc(`Ergebnis ${w.titel}: ${amt}`)}"><table class="ergebnis-tabelle">
  <caption>${esc(amt)}</caption>
  <thead><tr><th scope="col">Kandidatur</th><th scope="col">Stimmen</th><th scope="col">Anteil</th><th scope="col">Ergebnis</th></tr></thead>
  <tbody>
${reihen.map((k) => `  <tr${k.gewaehlt === true ? ' class="ist-gewaehlt"' : ''}><th scope="row">${nameOderRolle(k)}</th><td>${Number(k.stimmen) || 0}</td><td class="ergebnis-tabelle__anteil">${balken(anteil(Number(k.stimmen) || 0, summe))}</td><td>${k.gewaehlt === true ? '<strong>gewählt</strong>' : 'nicht gewählt'}</td></tr>`).join('\n')}
  </tbody>
</table></div>`;
      }).join('\n');
      return `${kopf}\n${w.ergebnis ? `<p>${esc(w.ergebnis)}</p>` : ''}\n${tabellen}`;
    };
    return `${kommend.length ? kommend.map(teilKommend).join('\n') : '<h2>Nächste Wahl</h2>\n<p>Zurzeit ist keine Wahl angesetzt.</p>'}
<h2>Ergebnisse vergangener Wahlen</h2>
${fertig.length ? fertig.map(teilFertig).join('\n') : '<p>Noch keine Ergebnisse.</p>'}`;
  }

  /* ---------- Z10 Abstimmungen ---------- */
  function abstimmungenHtml({ einstiegUrl, hinweis }) {
    const laufend = abstimmungen.filter((a) => a.status === 'laufend').sort((a, b) => String(a.ende).localeCompare(String(b.ende)));
    const fertig = abstimmungen.filter((a) => a.status === 'abgeschlossen').sort((a, b) => String(b.ende || b.beginn).localeCompare(String(a.ende || a.beginn)));
    const ergebnis = (a) => {
      const z = [['Ja', Number(a.ja) || 0], ['Nein', Number(a.nein) || 0], ['Enthaltung', Number(a.enthaltung) || 0]];
      const summe = z.reduce((n, [, v]) => n + v, 0);
      const b = beschluesse.find((x) => x.rsr_id === a.beschluss_rsr_id);
      return `<li>
  <p class="meta">${teile(a.ende || a.beginn) ? `<time datetime="${esc(datetimeAttr(a.ende || a.beginn))}">${esc(datumTag(a.ende || a.beginn))}</time>` : ''}${a.gremium ? ` · ${esc(a.gremium)}` : ''}</p>
  <h3>${esc(a.titel)}</h3>
  ${a.frage ? `<p>${esc(a.frage)}</p>` : ''}
  <div class="tabelle-scroll" tabindex="0" role="region" aria-label="${esc(`Ergebnis: ${a.titel}`)}"><table class="ergebnis-tabelle">
    <caption class="sr-only">Ergebnis: ${esc(a.titel)}</caption>
    <thead><tr><th scope="col">Antwort</th><th scope="col">Stimmen</th><th scope="col">Anteil</th></tr></thead>
    <tbody>${z.map(([t, v]) => `<tr><th scope="row">${t}</th><td>${v}</td><td class="ergebnis-tabelle__anteil">${balken(anteil(v, summe))}</td></tr>`).join('')}</tbody>
  </table></div>
  ${b ? `<p><a href="${esc(beschlussLink(b.rsr_id))}">Zum Beschluss Nr. ${esc(b.nummer || '')}<span class="sr-only">: ${esc(b.titel)}</span></a></p>` : ''}
</li>`;
    };
    return `<h2>So stimmst du ab</h2>
<ol class="schritte">
  <li><div><h3>Code bekommen</h3><p>Deinen Abstimmungs-Code bekommst du in der Sitzung oder mit der Einladung zur Abstimmung. Gib ihn nicht weiter.</p></div></li>
  <li><div><h3>Im RSR-System abstimmen</h3><p>Öffne die Abstimmung im RSR-System und gib dort deinen Code ein. Auf dieser Homepage gibst du keinen Code ein.</p></div></li>
  <li><div><h3>Anonym bleiben</h3><p>Deine Stimme wird ohne deinen Namen gespeichert. Der Code zeigt nur, dass du abstimmen darfst, nicht wie du abgestimmt hast.</p></div></li>
</ol>
<p class="termine-einstieg"><a class="btn btn--gelb" href="${esc(einstiegUrl)}">${h.ICONS.login}Zur Abstimmung im RSR-System</a></p>
${hinweis}
<h2>Laufende Abstimmungen</h2>
${laufend.length ? `<ul class="liste">${laufend.map((a) => `<li>
  ${a.gremium ? `<p class="meta">${esc(a.gremium)}</p>` : ''}
  <h3>${esc(a.titel)}</h3>
  ${a.frage ? `<p>${esc(a.frage)}</p>` : ''}
  ${teile(a.ende) ? `<p class="abstimmung__ende">Abstimmen bis <time datetime="${esc(datetimeAttr(a.ende))}">${esc(datumZeit(a.ende))}</time></p>` : ''}
</li>`).join('')}</ul>` : '<p>Gerade läuft keine Abstimmung.</p>'}
<h2>Ergebnisse</h2>
${fertig.length ? `<ul class="liste">${fertig.map(ergebnis).join('')}</ul>` : '<p>Noch keine abgeschlossenen Abstimmungen.</p>'}`;
  }

  const home = config.homepage_url.replace(/\/$/, '');
  return {
    rsr_sitzungen: () => sitzungenHtml(sitzungen, {
      icsUrl: 'sitzungen.ics', // Prototyp: Datei neben den Seiten (dateien())
      webcalUrl: home.replace(/^https?:/, 'webcal:') + '/sitzungen.ics',
      aboUrl: home + '/sitzungen.ics',
      jetzt: jetztBerlin(),
    }),
    rsr_beschluesse: () => beschluesseHtml(),
    rsr_beschluss: ({ id = '' }) => beschlussHtml(beschluesse.find((b) => b.rsr_id === id)),
    rsr_wahlen: () => wahlenHtml(),
    rsr_abstimmungen: () => abstimmungenHtml({ einstiegUrl: systemUrl('abstimmung'), hinweis: prototypHinweis }),
  };
}

export function dateien(h) {
  const jetztUtc = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
  return {
    'sitzungen.ics': sitzungenIcs(h.json('data/beispiel/sync-sitzung.json'), { homepage: h.config.homepage_url.replace(/\/$/, ''), domain: h.config.domain, jetztUtc }),
  };
}
