#!/usr/bin/env node
/*
 * Baut aus shared/ den statischen Prototyp (prototype/) und die Seed-Daten
 * für WordPress (wordpress/seed/). Kopiert außerdem CSS, JS, Schriften und
 * Logos ins WordPress-Theme, damit beide Varianten identisch aussehen.
 *
 *   node tools/build.mjs
 */
import { readFileSync, writeFileSync, mkdirSync, rmSync, cpSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { seiten, navigation, metanavigation, fussnavigation } from '../shared/inhalte.mjs';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const SHARED = join(ROOT, 'shared');
// RSR_OUT: anderer Ausgabeordner (z. B. für parallele Tests); dann werden Theme und Seed nicht angefasst.
const OUT = process.env.RSR_OUT || join(ROOT, 'prototype');
const NUR_PROTOTYP = !!process.env.RSR_OUT;
const THEME = join(ROOT, 'wordpress/wp-content/themes/rsr-hannover');
const SEED = join(ROOT, 'wordpress/seed');

const json = (p) => JSON.parse(readFileSync(join(SHARED, p), 'utf8'));
const config = json('config.json');
const schulen = json('data/beispiel/schulen.json');
const vorstand = json('data/beispiel/vorstand.json');
const fotos = json('assets/fotos/fotos.json');
// Skyline inline (currentColor), ohne XML-Kommentar
const SKYLINE = readFileSync(join(SHARED, 'assets/skyline-hannover.svg'), 'utf8').replace(/<\?xml[^>]*\?>/g, '').replace(/<!--[\s\S]*?-->/g, '').trim();
const karte = json('assets/karte/region-hannover.json');
const meldungen = json('data/beispiel/news.json').sort((a, b) => b.datum.localeCompare(a.datum));

/* ---------- Hilfen ---------- */
const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
const MONATE = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
const datumLang = (iso) => { const [y, m, d] = iso.split('-').map(Number); return `${d}. ${MONATE[m - 1]} ${y}`; };
const ohneTags = (html) => html.replace(/<[^>]+>/g, ' ').replace(/\[[^\]]+\]/g, ' ').replace(/\s+/g, ' ').trim();

export const ICONS = {
  suche: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M15.5 15.5 21 21" stroke="currentColor" stroke-width="2.4" stroke-linecap="square"/></svg>',
  menue: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18M3 12h18M3 18h18" stroke="currentColor" stroke-width="2.4"/></svg>',
  login: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 4h9v16h-9" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M3 12h11M10 8l4 4-4 4" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>',
  instagram: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.4" cy="6.6" r="1.3" fill="currentColor"/></svg>',
  mond: '<svg class="theme-schalter__mond" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z" fill="currentColor"/></svg>',
  sonne: '<svg class="theme-schalter__sonne" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4.5" fill="currentColor"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1" stroke="currentColor" stroke-width="2"/></svg>',
  person: '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><circle cx="24" cy="17" r="9" fill="currentColor"/><path d="M6 46c0-10 8-17 18-17s18 7 18 17z" fill="currentColor"/></svg>',
};

/* ---------- Links: WordPress-Pfade → Prototyp-Dateien ---------- */
function protoHref(href) {
  if (href === '/') return 'index.html';
  if (href === '/rsr-portal') return config.portal_url;
  let m = href.match(/^\/aktuelles\/([a-z0-9-]+)\/$/);
  if (m) return `meldung-${m[1]}.html`;
  m = href.match(/^\/([a-z0-9-]+)\/(#.*)?$/);
  if (m) return `${m[1]}.html${m[2] || ''}`;
  if (href.startsWith('/dokumente/')) return href.slice(1);
  return href;
}
const linksUmschreiben = (html) => html.replace(/href="(\/[^"]*)"/g, (_, h) => `href="${esc(protoHref(h))}"`);
const zuUrl = (slug) => slug === '@portal' ? '/rsr-portal' : slug === '@login' ? config.system_login_url : `/${slug}/`;

/* ---------- Karte der Mitgliedsschulen (Z1) ----------
   Inline-SVG aus shared/assets/karte/region-hannover.json (tools/karte-erzeugen.mjs).
   Spiegel: rsr_karte_svg() in rsr-sync/includes/shortcodes.php. */
const KARTE_R = 11;      // Punktradius in SVG-Einheiten
const KARTE_R_MIN = 7.5; // kleinster Radius, wenn Schulen dicht beieinander liegen
function karteSvg(liste) {
  const { lon0, lat0, skalaX, skalaY } = karte.projektion;
  const punkte = liste.filter((s) => s.lat && s.lng).map((s) => ({ s, x: (s.lng - lon0) * skalaX, y: (lat0 - s.lat) * skalaY }));
  const zahl = (v) => String(Math.round(v * 10) / 10);
  const gemeldet = liste.filter((s) => s.delegierte_gemeldet).length;
  const marker = punkte.map((p) => {
    const naechster = Math.min(...punkte.filter((q) => q !== p).map((q) => Math.hypot(q.x - p.x, q.y - p.y)));
    const r = Math.max(KARTE_R_MIN, Math.min(KARTE_R, naechster * 0.55));
    const { s } = p;
    const titel = `${s.name} – ${s.schulform}, ${s.ort}: ${s.delegierte_gemeldet ? 'Delegierte gemeldet' : 'Delegierte noch nicht gemeldet'}`;
    return `<a href="#schule-${esc(s.rsr_id)}" class="karte__schule${s.delegierte_gemeldet ? ' ist-gemeldet' : ''}" data-rsr-karte-schule data-ort="${esc(s.ort)}" data-schulform="${esc(s.schulform)}" data-suche="${esc([s.name, s.ort, s.ortsteil, s.schulform].filter(Boolean).join(' '))}"><title>${esc(titel)}</title><circle cx="${zahl(p.x)}" cy="${zahl(p.y)}" r="${zahl(r)}"/></a>`;
  });
  return `<figure class="karte" data-rsr-karte>
<svg class="karte__svg" viewBox="${esc(karte.viewBox)}" role="group" aria-labelledby="karte-titel" aria-describedby="karte-beschr">
<title id="karte-titel">Karte der Mitgliedsschulen in der Region Hannover</title>
<desc id="karte-beschr">${liste.length} Schulen, ${gemeldet} davon mit gemeldeten Delegierten. Jeder Punkt führt zur Zeile der Schule in der Tabelle. Die Tabelle unten enthält dieselben Angaben.</desc>
<g aria-hidden="true">
<path class="karte__flaeche" d="${esc(karte.umriss)}"/>
${karte.gemeinden.map((g) => `<path class="karte__gemeinde" d="${esc(g.d)}"><title>${esc(g.name)}</title></path>`).join('\n')}
<path class="karte__umriss" d="${esc(karte.umriss)}"/>
${(karte.beschriftungen || []).map((b) => `<text class="karte__beschriftung" x="${zahl(b.x)}" y="${zahl(b.y)}">${esc(b.text)}</text>`).join('')}
</g>
<g class="karte__schulen">
${marker.join('\n')}
</g>
</svg>
<figcaption class="karte__legende klein"><span class="karte__legende-eintrag"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><circle class="karte__punkt-ja" cx="10" cy="10" r="7"/></svg>Delegierte gemeldet</span> <span class="karte__legende-eintrag"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><circle class="karte__punkt-nein" cx="10" cy="10" r="6"/></svg>Noch nicht gemeldet</span> <span class="karte__quelle">Kartengrundlage: ${esc(karte.quellenangabe)}, <a href="${esc(karte.lizenzUrl)}">${esc(karte.lizenz)}</a></span></figcaption>
</figure>`;
}

/* ---------- Komponenten (Spiegel der PHP-Shortcodes in rsr-sync) ---------- */
const komponenten = {
  rsr_logo: ({ variante = 'navy', klasse = '', alt = 'Regionsschülerrat Hannover' }) =>
    `<img class="${esc(klasse)}" src="assets/logo/rsr-logo-${variante === 'weiss' ? 'weiss' : 'navy'}.svg" alt="${esc(alt)}">`,

  rsr_wahlperiode: () => esc(config.wahlperiode.bezeichnung),

  rsr_mail: ({ art = 'allgemein' }) => { const m = config.mail[art] || config.mail.allgemein; return `<a href="mailto:${esc(m)}">${esc(m)}</a>`; },

  rsr_anschrift: () => config.anschrift.map(esc).join('<br>'),

  rsr_portal_button: ({ text = 'Zum Selbstservice-Portal' }) =>
    `<a class="btn" href="/rsr-portal">${ICONS.login}${esc(text)}</a>`,

  rsr_zahlen: () => {
    const gemeldet = schulen.filter((s) => s.delegierte_gemeldet).length;
    const orte = new Set(schulen.map((s) => s.ort)).size;
    const z = [[schulen.length, 'Mitgliedsschulen'], [gemeldet, 'Schulen mit gemeldeten Delegierten'], [orte, 'Städte und Gemeinden'], [vorstand.length, 'Mitglieder im Vorstand']];
    return `<div class="zahlen">${z.map(([n, t]) => `<p class="zahl"><strong>${n}</strong><span>${t}</span></p>`).join('')}</div>`;
  },

  rsr_vorstand: () => {
    const liste = [...vorstand].sort((a, b) => a.reihenfolge - b.reihenfolge);
    return `<ul class="personen">${liste.map((p) => {
      const name = p.einwilligung_name === true ? p.anzeigename : null; // Ohne Einwilligung: nur Rolle
      const bild = p.einwilligung_foto === true && p.foto_url
        ? `<img src="${esc(p.foto_url)}" alt="${esc(name ? `Foto: ${name}` : '')}">`
        : ICONS.person;
      return `<li><article class="person">
  <div class="person__bild">${bild}</div>
  <div class="person__text">
    <span class="label person__rolle">${esc(p.rolle)}</span>
    ${name ? `<h3 class="person__name">${esc(name)}</h3>` : `<h3 class="person__name person__name--anonym">Ohne Namensnennung</h3>`}
    <a class="person__mail" href="mailto:${esc(p.funktions_email)}">${esc(p.funktions_email)}</a>
  </div>
</article></li>`;
    }).join('\n')}</ul>`;
  },

  rsr_schulverzeichnis: () => {
    const orte = [...new Set(schulen.map((s) => s.ort))].sort((a, b) => a.localeCompare(b, 'de'));
    const formen = [...new Set(schulen.map((s) => s.schulform))].sort((a, b) => a.localeCompare(b, 'de'));
    const sortiert = [...schulen].sort((a, b) => a.ort.localeCompare(b.ort, 'de') || a.name.localeCompare(b.name, 'de'));
    return `<form class="filter" data-rsr-schulfilter method="get" role="search" aria-label="Schulen filtern">
  <div class="feld"><label for="sv-q">Schule oder Ort suchen</label><input type="search" id="sv-q" name="q" autocomplete="off"></div>
  <div class="feld"><label for="sv-ort">Ort</label><select id="sv-ort" name="ort"><option value="">Alle Orte</option>${orte.map((o) => `<option>${esc(o)}</option>`).join('')}</select></div>
  <div class="feld"><label for="sv-form">Schulform</label><select id="sv-form" name="schulform"><option value="">Alle Schulformen</option>${formen.map((f) => `<option>${esc(f)}</option>`).join('')}</select></div>
  <div class="btn-reihe"><button class="btn" type="submit">Filtern</button><button class="btn btn--rahmen" type="reset">Zurücksetzen</button></div>
</form>
${karteSvg(sortiert)}
<p class="ergebnis-info" data-rsr-ergebnis aria-live="polite">${schulen.length} Schulen gefunden</p>
<div class="tabelle-scroll" tabindex="0" role="region" aria-label="Tabelle der Mitgliedsschulen">
<table class="tabelle--stapel">
  <caption class="sr-only">Mitgliedsschulen des Regionsschülerrats Hannover</caption>
  <thead><tr><th scope="col">Schule</th><th scope="col">Schulform</th><th scope="col">Ort</th><th scope="col">Delegierte ${esc(config.wahlperiode.bezeichnung)}</th></tr></thead>
  <tbody>
${sortiert.map((s) => `  <tr id="schule-${esc(s.rsr_id)}" data-rsr-schule data-ort="${esc(s.ort)}" data-schulform="${esc(s.schulform)}" data-suche="${esc([s.name, s.ort, s.ortsteil, s.schulform].filter(Boolean).join(' '))}">
    <th scope="row">${esc(s.name)}</th><td data-label="Schulform">${esc(s.schulform)}</td><td data-label="Ort">${esc(s.ort)}${s.ortsteil ? `<br><span class="klein">${esc(s.ortsteil)}</span>` : ''}</td>
    <td data-label="Delegierte">${s.delegierte_gemeldet ? '<span class="status status--ja">Gemeldet</span>' : '<span class="status status--nein">Noch nicht gemeldet</span>'}</td>
  </tr>`).join('\n')}
  </tbody>
</table>
</div>`;
  },

  rsr_news: ({ anzahl = '3', typ = '' }) => {
    const liste = meldungen.filter((m) => !typ || m.typ === typ).slice(0, Number(anzahl));
    if (!liste.length) return '<p>Noch keine Meldungen.</p>';
    return `<ul class="liste">${liste.map((m) => `<li>
  <p class="meta"><time datetime="${m.datum}">${datumLang(m.datum)}</time>${m.typ === 'presse' ? ' · <span class="tag">Pressemitteilung</span>' : ''}</p>
  <h3><a href="/aktuelles/${m.slug}/">${esc(m.titel)}</a></h3>
  <p>${esc(m.teaser)}</p>
</li>`).join('')}</ul>`;
  },

  rsr_foto: ({ name = '', klasse = '', laden = 'lazy' }) => fotoHtml(name, klasse, laden),

  rsr_bildnachweise: () => `<ul class="bildnachweise">${Object.values(fotos).map((f) => `<li><strong>${esc(f.titel)}</strong><br>Foto: ${esc(f.autor || 'unbekannt')} · ${f.lizenz_url ? `<a href="${esc(f.lizenz_url)}">${esc(f.lizenz)}</a>` : esc(f.lizenz)} · <a href="${esc(f.quelle)}">Quelle: Wikimedia Commons</a></li>`).join('')}</ul>`,

  rsr_folgt: ({ feature = '', titel = '', stufe = '2' }, inhalt = '') => `<div class="folgt">
  <div class="folgt__kopf">
    <div><span class="label">Ausbaustufe ${esc(stufe)} · ${esc(feature)}</span><h2>${esc(titel)}</h2></div>
    <span class="stoerer" aria-hidden="true">Folgt</span>
  </div>
  <p>${inhalt}</p>
</div>`,

  rsr_anliegen_formular: () => `<form class="formular" data-rsr-formular data-rsr-demo method="post" action="#">
  <div data-rsr-formularstatus hidden aria-live="polite"></div>
  <div class="feld">
    <label for="an-thema">Worum geht es?</label>
    <select id="an-thema" name="thema">
      <option>Meine Schule</option><option>Schülerbeförderung</option><option>Digitalisierung</option><option>Gebäude und Ausstattung</option><option>Unterricht und Prüfungen</option><option>Etwas anderes</option>
    </select>
  </div>
  <div class="feld">
    <label for="an-schule">Schule (freiwillig)</label>
    <input type="text" id="an-schule" name="schule" autocomplete="off">
  </div>
  <div class="feld">
    <label for="an-text">Dein Anliegen <span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span></label>
    <p class="hilfe" id="an-text-hilfe">Beschreib kurz, was passiert ist und was sich ändern sollte. Bitte keine Namen anderer Personen.</p>
    <textarea id="an-text" name="nachricht" required aria-describedby="an-text-hilfe" maxlength="5000"></textarea>
  </div>
  <div class="feld">
    <div class="wahl"><input type="checkbox" id="an-anonym" name="anonym" value="1"><label for="an-anonym">Ich möchte anonym bleiben</label></div>
  </div>
  <div data-rsr-kontaktfelder>
    <div class="feld"><label for="an-name">Vorname (freiwillig)</label><input type="text" id="an-name" name="name" autocomplete="given-name"></div>
    <div class="feld"><label for="an-mail">E-Mail für eine Antwort (freiwillig)</label><input type="email" id="an-mail" name="email" autocomplete="email"></div>
  </div>
  <div class="rsr-hp" aria-hidden="true"><label for="an-website">Website</label><input type="text" id="an-website" name="website" tabindex="-1" autocomplete="off"></div>
  <div class="feld">
    <div class="wahl"><input type="checkbox" id="an-ds" name="datenschutz" value="1" required><label for="an-ds">Ich habe die <a href="/datenschutz/">Datenschutzerklärung</a> gelesen. <span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span></label></div>
  </div>
  <button class="btn btn--gelb" type="submit">Anliegen absenden</button>
</form>`,

  rsr_kontakt_formular: () => `<form class="formular" data-rsr-formular data-rsr-demo method="post" action="#">
  <div data-rsr-formularstatus hidden aria-live="polite"></div>
  <div class="feld"><label for="ko-name">Name <span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span></label><input type="text" id="ko-name" name="name" required autocomplete="name"></div>
  <div class="feld"><label for="ko-mail">E-Mail <span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span></label><input type="email" id="ko-mail" name="email" required autocomplete="email"></div>
  <div class="feld"><label for="ko-betreff">Betreff</label><input type="text" id="ko-betreff" name="betreff"></div>
  <div class="feld"><label for="ko-text">Nachricht <span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span></label><textarea id="ko-text" name="nachricht" required maxlength="5000"></textarea></div>
  <div class="rsr-hp" aria-hidden="true"><label for="ko-website">Website</label><input type="text" id="ko-website" name="website" tabindex="-1" autocomplete="off"></div>
  <div class="feld"><div class="wahl"><input type="checkbox" id="ko-ds" name="datenschutz" value="1" required><label for="ko-ds">Ich habe die <a href="/datenschutz/">Datenschutzerklärung</a> gelesen. <span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span></label></div></div>
  <button class="btn" type="submit">Nachricht senden</button>
</form>`,

  rsr_suche: () => `<form class="suchfeld" role="search" action="suche.html" method="get" data-rsr-suche>
  <label class="sr-only" for="suche-q">Suchbegriff</label>
  <input type="search" id="suche-q" name="q" required>
  <button class="btn" type="submit">${ICONS.suche}Suchen</button>
</form>
<p data-rsr-suche-info aria-live="polite"></p>
<ul class="treffer" data-rsr-treffer></ul>
<script src="suchindex.js"></script>
<script src="js/suche-prototyp.js"></script>`,
};

/* Bereichs-Module (tools/komponenten/*.mjs): export function komponenten(h) → {rsr_name: (attrs, inhalt) => html},
   optional export function dateien(h) → {"datei.ics": "inhalt"} (werden in prototype/ geschrieben). */
const HILFEN = { esc, datumLang, config, json, ICONS, fotoHtml, SHARED };
const MODULE = [];
for (const name of ['termine', 'zugaenge', 'mitmachen', 'presse']) {
  const pfad = join(ROOT, 'tools/komponenten', name + '.mjs');
  if (existsSync(pfad)) MODULE.push(await import(pfad));
}
for (const m of MODULE) if (m.komponenten) Object.assign(komponenten, m.komponenten(HILFEN));

function shortcodes(html) {
  const attrs = (s) => Object.fromEntries([...s.matchAll(/(\w+)="([^"]*)"/g)].map((m) => [m[1], m[2]]));
  // umschließende Shortcodes zuerst
  html = html.replace(/\[(rsr_\w+)([^\]]*)\]([\s\S]*?)\[\/\1\]/g, (_, n, a, inner) => komponenten[n](attrs(a), shortcodes(inner)));
  return html.replace(/\[(rsr_\w+)([^\]]*)\]/g, (all, n, a) => (komponenten[n] ? komponenten[n](attrs(a)) : all));
}

/* ---------- Layout ---------- */
function layout({ titel, beschreibung, slug, lang = 'de', main }) {
  const aktiv = (s) => (s === slug ? ' aria-current="page"' : '');
  const seitentitel = slug === 'startseite' ? `${config.name} – Wir reden mit.` : `${titel} – ${config.name}`;
  return `<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${esc(seitentitel)}</title>
<meta name="description" content="${esc(beschreibung || '')}">
<link rel="icon" href="assets/logo/rsr-logo-navy.svg" type="image/svg+xml">
<link rel="stylesheet" href="css/rsr.css">
<script src="js/theme-prototyp.js"></script>
<script src="js/rsr.js" defer></script>
</head>
<body>
<a class="skip-link" href="#inhalt">Zum Inhalt springen</a>
<header class="rsr-header">
  <div class="prototyp-hinweis"><div class="wrap"><strong>Prototyp mit Beispieldaten.</strong> Schulen, Personen und Meldungen sind erfunden. In WordPress kommen die Daten aus dem RSR-System.</div></div>
  <div class="rsr-header__meta"><div class="wrap">
    <nav aria-label="Schnellzugriff" class="rsr-meta-nav"><ul>${metanavigation.map((m) => `<li><a href="${protoHref(zuUrl(m.slug))}"${m.lang && m.lang !== 'de' ? ` lang="${m.lang}" hreflang="${m.lang}"` : ''}${aktiv(m.slug)}>${esc(m.titel)}</a></li>`).join('')}</ul></nav>
  </div></div>
  <div class="wrap rsr-header__bar">
    <a class="rsr-brand" href="index.html"${slug === 'startseite' ? ' aria-current="page"' : ''}>
      <img class="nur-hell" src="assets/logo/rsr-logo-navy.svg" alt="" width="80" height="60">
      <img class="nur-dunkel" src="assets/logo/rsr-logo-weiss.svg" alt="" width="80" height="60">
      <span>Regionsschülerrat<small>Hannover</small></span>
      <span class="sr-only">Regionsschülerrat Hannover, zur Startseite</span>
    </a>
    <nav class="rsr-nav" id="rsr-hauptnavigation" aria-label="Hauptmenü">
      <ul>${navigation.map((n) => `<li><a href="${protoHref(zuUrl(n.slug))}"${aktiv(n.slug)}>${esc(n.titel)}</a></li>`).join('')}</ul>
    </nav>
    <div class="rsr-header__actions">
      <button class="btn btn--rahmen btn--klein theme-schalter" type="button" data-rsr-theme-schalter aria-pressed="false" hidden title="Testversion: Dunkelmodus an oder aus">${ICONS.mond}${ICONS.sonne}<span class="lang">Dunkel</span><span class="sr-only"> (Dunkelmodus, nur Testversion)</span></button>
      <a class="btn btn--rahmen btn--klein btn--suche" href="suche.html">${ICONS.suche}<span class="lang">Suche</span><span class="sr-only">Suche</span></a>
      <a class="btn btn--klein btn--portal" href="${esc(config.system_login_url)}">${ICONS.login}<span class="lang">Für Delegierte</span><span class="sr-only">Login für Delegierte (RSR-System)</span></a>
      <button class="btn btn--rahmen btn--klein rsr-nav-toggle" type="button" aria-expanded="false" aria-controls="rsr-hauptnavigation">${ICONS.menue}<span>Menü</span></button>
    </div>
  </div>
</header>
<main id="inhalt" tabindex="-1"${lang !== 'de' ? ` lang="${lang}"` : ''}>
${main}
</main>
${fuss()}
</body>
</html>
`;
}

function fuss() {
  return `<footer class="rsr-footer">
  <div class="skyline" aria-hidden="true">${SKYLINE}</div>
  <div class="wrap">
    <div class="rsr-footer__grid">
      <div>
        <img class="rsr-footer__logo" src="assets/logo/rsr-logo-weiss.svg" alt="Regionsschülerrat Hannover" width="120" height="90">
        <p>${config.anschrift.map(esc).join('<br>')}</p>
        <p><a href="mailto:${config.mail.allgemein}">${config.mail.allgemein}</a></p>
        <div class="social">${config.social.map((s) => `<a href="${esc(s.url)}" rel="me noopener">${ICONS[s.icon] || ''}<span class="sr-only">${esc(s.name)}</span></a>`).join('')}</div>
      </div>
      ${fussnavigation.map((g) => `<nav aria-label="${esc(g.titel)}"><h2>${esc(g.titel)}</h2><ul>${g.links.map(([s, t]) => `<li><a href="${esc(protoHref(zuUrl(s)))}">${esc(t)}</a></li>`).join('')}</ul></nav>`).join('\n      ')}
    </div>
    <div class="rsr-footer__unten">
      <p>© ${new Date().getFullYear()} ${esc(config.name)} · Ohne Tracking, ohne Cookies.</p>
      <a href="impressum.html">Impressum</a><a href="datenschutz.html">Datenschutz</a><a href="barrierefreiheit.html">Barrierefreiheit</a>
    </div>
  </div>
</footer>`;
}

/* Foto mit Bildrechte-Knopf („©“). Der Nachweis ist Pflicht bei CC BY / CC BY-SA;
   bei CC0 / Public Domain entfällt der Knopf. Markup identisch mit dem WordPress-Theme. */
let bildrechteNr = 0; // laufende Nummer je Seite, wird in seiteRendern/meldungRendern zurückgesetzt
function bildrechteHtml(f) {
  if (/^(cc0|public domain)/i.test(f.lizenz || '')) return '';
  const id = `bildrechte-${++bildrechteNr}`;
  const lizenz = f.lizenz_url ? `<a href="${esc(f.lizenz_url)}" rel="license">${esc(f.lizenz)}</a>` : esc(f.lizenz);
  return `<div class="bildrechte">
  <button type="button" class="bildrechte__knopf" aria-expanded="false" aria-controls="${id}"><span aria-hidden="true">©</span><span class="sr-only">Bildrechte anzeigen</span></button>
  <div class="bildrechte__text" id="${id}"><p>Foto: <a href="${esc(f.quelle)}">${esc(f.titel)}</a> · ${esc(f.autor)} · ${lizenz}</p></div>
</div>`;
}

function fotoHtml(name, klasse = '', laden = 'lazy') {
  const f = fotos[name];
  if (!f) return '';
  const voll = /\bhero__foto\b/.test(klasse);
  return `<figure class="foto${klasse ? ' ' + esc(klasse) : ''}">
  <img src="assets/fotos/${f.datei}" srcset="assets/fotos/${f.datei_klein} 800w, assets/fotos/${f.datei} 1600w" sizes="${voll ? '100vw' : '(min-width: 900px) 50vw, 100vw'}" width="${f.breite}" height="${f.hoehe}" alt="${esc(f.alt)}" loading="${laden}" decoding="async" style="object-position:${esc(f.fokus)}">
  ${bildrechteHtml(f)}
</figure>`;
}

function seitenkopf({ titel, kicker, lead, foto, lang = 'de', brotkrumen = [] }) {
  return `<div class="seitenkopf${foto ? ' mit-foto' : ''}">${foto ? fotoHtml(foto, '', 'eager') : ''}<div class="wrap">
  <nav class="brotkrumen" aria-label="${lang === 'en' ? 'Breadcrumb' : 'Brotkrumen'}"><ol><li><a href="/">${lang === 'en' ? 'Home' : 'Startseite'}</a></li>${brotkrumen.map(([h, t]) => `<li><a href="${h}">${esc(t)}</a></li>`).join('')}<li><span aria-current="page">${esc(titel)}</span></li></ol></nav>
  ${kicker ? `<p class="kicker">${esc(kicker)}</p>` : ''}
  <h1>${esc(titel)}</h1>
  ${lead ? `<p class="lead">${lead}</p>` : ''}
</div></div>`;
}

function seiteRendern(s) {
  bildrechteNr = 0;
  const lead = s.lead ? shortcodes(s.lead) : '';
  let main;
  if (s.layout === 'voll') main = shortcodes(s.inhalt);
  else {
    const innen = s.layout === 'breit' ? shortcodes(s.inhalt) : `<div class="prose${s.klasse ? ' ' + s.klasse : ''}">${shortcodes(s.inhalt)}</div>`;
    main = `${seitenkopf({ ...s, lead })}\n<div class="section"><div class="wrap">\n${innen}\n</div></div>`;
  }
  return linksUmschreiben(layout({ titel: s.titel, beschreibung: s.beschreibung || ohneTags(lead), slug: s.slug, lang: s.lang, main }));
}

function meldungRendern(m) {
  bildrechteNr = 0;
  const main = `${seitenkopf({ titel: m.titel, kicker: m.typ === 'presse' ? 'Pressemitteilung' : 'Aktuelles', brotkrumen: [[m.typ === 'presse' ? '/presse/' : '/aktuelles/', m.typ === 'presse' ? 'Presse' : 'Aktuelles']] })}
<div class="section"><div class="wrap"><article class="prose">
  <p class="meta meldung__meta"><time datetime="${m.datum}">${datumLang(m.datum)}</time></p>
  <p class="lead">${esc(m.teaser)}</p>
  ${m.text}
  <p><a href="${m.typ === 'presse' ? '/presse/' : '/aktuelles/'}">Zurück zur Übersicht</a></p>
</article></div></div>`;
  return linksUmschreiben(layout({ titel: m.titel, beschreibung: m.teaser, slug: m.typ === 'presse' ? 'presse' : 'aktuelles', main }));
}

/* ---------- Prototyp schreiben ---------- */
rmSync(OUT, { recursive: true, force: true });
mkdirSync(OUT, { recursive: true });
for (const d of ['css', 'js', 'assets']) cpSync(join(SHARED, d), join(OUT, d), { recursive: true });
cpSync(join(ROOT, 'tools/suche-prototyp.js'), join(OUT, 'js/suche-prototyp.js'));
cpSync(join(ROOT, 'tools/theme-prototyp.js'), join(OUT, 'js/theme-prototyp.js'));
mkdirSync(join(OUT, 'dokumente'), { recursive: true });
cpSync(join(SHARED, 'dokumente'), join(OUT, 'dokumente'), { recursive: true });

/* CSS/JS der Bereichs-Module an rsr.css / rsr.js anhängen (Prototyp und Theme gleich) */
function zusammenfuehren(ziel) {
  for (const [art, datei] of [['css', 'rsr.css'], ['js', 'rsr.js']]) {
    const ordner = join(SHARED, art, 'module');
    let text = readFileSync(join(SHARED, art, datei), 'utf8');
    for (const name of ['termine', 'zugaenge', 'mitmachen', 'presse']) {
      const p = join(ordner, `${name}.${art}`);
      if (existsSync(p)) text += `\n/* ===== Modul ${name} ===== */\n` + readFileSync(p, 'utf8');
    }
    writeFileSync(join(ziel, art, datei), text);
    rmSync(join(ziel, art, 'module'), { recursive: true, force: true });
  }
}
zusammenfuehren(OUT);
for (const m of MODULE) if (m.dateien) for (const [n, inhalt] of Object.entries(m.dateien(HILFEN))) writeFileSync(join(OUT, n), inhalt);

const index = [];
for (const s of seiten) {
  const datei = s.startseite ? 'index.html' : `${s.slug}.html`;
  writeFileSync(join(OUT, datei), seiteRendern(s));
  if (s.slug !== 'suche') index.push({ url: datei, titel: s.titel, text: ohneTags(`${s.lead || ''} ${s.inhalt}`).slice(0, 4000) });
}
for (const m of meldungen) {
  writeFileSync(join(OUT, `meldung-${m.slug}.html`), meldungRendern(m));
  index.push({ url: `meldung-${m.slug}.html`, titel: m.titel, text: ohneTags(`${m.teaser} ${m.text}`) });
}
for (const s of schulen) index.push({ url: 'schulen.html', titel: s.name, text: `${s.schulform} ${s.ort} ${s.ortsteil || ''}` });
writeFileSync(join(OUT, 'suchindex.js'), `window.RSR_SUCHINDEX = ${JSON.stringify(index)};\n`);
// Weiterleitung /rsr-portal wie in WordPress
writeFileSync(join(OUT, 'rsr-portal.html'), `<!doctype html><html lang="de"><meta charset="utf-8"><title>Weiterleitung zum Selbstservice-Portal</title><meta http-equiv="refresh" content="0; url=${esc(config.portal_url)}"><p><a href="${esc(config.portal_url)}">Weiter zum Selbstservice-Portal</a></p></html>\n`);

/* ---------- WordPress: Theme-Dateien und Seed ---------- */
if (NUR_PROTOTYP) { console.log(`Prototyp in ${OUT} (Theme und Seed unverändert)`); process.exit(0); }
if (existsSync(THEME)) {
  for (const d of ['css', 'js', 'assets']) {
    rmSync(join(THEME, 'shared', d), { recursive: true, force: true });
    cpSync(join(SHARED, d), join(THEME, 'shared', d), { recursive: true });
  }
  zusammenfuehren(join(THEME, 'shared'));
  writeFileSync(join(THEME, 'navigation.json'), JSON.stringify({ navigation, metanavigation, fussnavigation }, null, 2));
}
const PLUGIN = join(ROOT, 'wordpress/wp-content/plugins/rsr-sync');
if (existsSync(PLUGIN)) cpSync(join(SHARED, 'config.json'), join(PLUGIN, 'config.json'));
mkdirSync(SEED, { recursive: true });
const wpBlock = (html) => `<!-- wp:html -->\n${html.trim()}\n<!-- /wp:html -->`;
writeFileSync(join(SEED, 'seiten.json'), JSON.stringify(seiten.filter((s) => !s.nur_prototyp && !s.nurPrototyp).map((s) => ({
  slug: s.slug, titel: s.titel, kicker: s.kicker || '', lead: s.lead || '', layout: s.layout,
  klasse: s.klasse || '', lang: s.lang || 'de', foto: s.foto || '', brotkrumen: s.brotkrumen || [], startseite: !!s.startseite, inhalt: wpBlock(s.inhalt),
})), null, 2));
writeFileSync(join(SEED, 'meldungen.json'), JSON.stringify(meldungen, null, 2));
writeFileSync(join(SEED, 'navigation.json'), JSON.stringify({ navigation, metanavigation, fussnavigation }, null, 2));
cpSync(join(SHARED, 'data/beispiel'), join(SEED, 'sync'), { recursive: true });
cpSync(join(SHARED, 'config.json'), join(SEED, 'config.json'));
cpSync(join(SHARED, 'dokumente'), join(SEED, 'dokumente'), { recursive: true });

console.log(`Prototyp: ${seiten.length + meldungen.length} Seiten in prototype/ · Seed in wordpress/seed/`);
