/*
 * Prototyp-Komponenten des Bereichs „presse“ (Spiegel der PHP-Shortcodes in
 * wordpress/wp-content/plugins/rsr-sync/includes/module/presse.php).
 * h = { esc, datumLang, config, json, ICONS, fotoHtml, SHARED }; json('data/beispiel/x.json') liest Beispieldaten.
 *
 *   [rsr_pressekit_logos]                 Logo-Downloads (navy/weiß, SVG/PNG)
 *   [rsr_presse_fakten]                   Fakten zum RSR (Mitgliedsschulen aus den Sync-Daten)
 *   [rsr_kurzportraet]Text[/rsr_kurzportraet]  Kurzporträt mit Kopieren-Knopf
 *   [rsr_pressefotos]                     Fotos zur Verwendung mit Bildnachweis und Lizenz
 */
import { statSync } from 'node:fs';
import { join } from 'node:path';

/* Logo-Dateien: Pfad unter shared/ (Prototyp: relativ, WordPress: Theme-URL) */
export const LOGOS = [
  { variante: 'navy', titel: 'Logo navy', hinweis: 'Für helle Hintergründe', svg: 'assets/logo/rsr-logo-navy.svg', png: 'assets/logo/rsr-logo-navy.png' },
  { variante: 'weiss', titel: 'Logo weiß', hinweis: 'Für dunkle Hintergründe und Fotos mit ruhiger Fläche', svg: 'assets/logo/rsr-logo-weiss.svg', png: 'assets/presse/rsr-logo-weiss.png' },
];

const kb = (bytes) => `${Math.max(1, Math.round(bytes / 1024))} KB`;
const lizenzFrei = (lizenz) => /^(cc0|public domain)/i.test(lizenz || '');

export function komponenten(h) {
  const { esc, json, SHARED } = h;
  const groesse = (pfad) => { try { return kb(statSync(join(SHARED, pfad)).size); } catch { return ''; } };

  return {
    rsr_pressekit_logos: () => `<ul class="pressekit-logos">
${LOGOS.map((l) => `  <li class="pressekit-logo pressekit-logo--${l.variante}">
    <div class="pressekit-logo__vorschau"><img src="${esc(l.svg)}" alt="" width="144" height="108"></div>
    <div class="pressekit-logo__text">
      <h3>${esc(l.titel)}</h3>
      <p class="klein">${esc(l.hinweis)}</p>
      <ul class="pressekit-downloads">
        <li><a href="${esc(l.svg)}" download>${esc(l.titel)} als SVG<span class="klein"> (Vektor, ${groesse(l.svg)})</span></a></li>
        <li><a href="${esc(l.png)}" download>${esc(l.titel)} als PNG<span class="klein"> (2000 × 1500 px, transparent, ${groesse(l.png)})</span></a></li>
      </ul>
    </div>
  </li>`).join('\n')}
</ul>`,

    rsr_presse_fakten: () => {
      const schulen = json('data/beispiel/schulen.json');
      const orte = new Set(schulen.map((s) => s.ort)).size;
      return faktenHtml(h, schulen.length, orte);
    },

    rsr_kurzportraet: (_a, inhalt = '') => `<div class="kurzportraet" data-rsr-kopieren>
  <div class="kurzportraet__text" id="kurzportraet-text">${inhalt.trim()}</div>
  <p class="kurzportraet__aktion"><button type="button" class="btn btn--rahmen btn--klein" data-rsr-kopieren-knopf aria-describedby="kurzportraet-text" hidden>Text kopieren</button> <span class="klein" data-rsr-kopieren-status aria-live="polite"></span></p>
</div>`,

    rsr_pressefotos: () => {
      const fotos = json('assets/fotos/fotos.json');
      return `<ul class="pressefotos">
${Object.values(fotos).map((f) => pressefotoHtml(h, {
    klein: `assets/fotos/${f.datei_klein}`,
    gross: `assets/fotos/${f.datei}`,
    breite: f.breite, hoehe: f.hoehe, alt: f.alt, titel: f.titel, autor: f.autor,
    lizenz: f.lizenz, lizenz_url: f.lizenz_url, quelle: f.quelle,
  })).join('\n')}
</ul>`;
    },
  };
}

function faktenHtml({ esc, config }, anzahlSchulen, anzahlOrte) {
  const zeilen = [
    ['Name', `${config.name} (${config.kurzname})`],
    ['Rechtsgrundlage', 'Niedersächsisches Schulgesetz (NSchG), Schülerräte außerhalb der Schule'],
    ['Wer vertreten wird', 'Schülerinnen und Schüler aller weiterführenden Schulen in der Region Hannover'],
    ['Mitgliedsschulen', `${anzahlSchulen} Schulen in ${anzahlOrte} Städten und Gemeinden`],
    ['Gremien', 'Vollversammlung der Delegierten, Vorstand, Arbeitskreise'],
    ['Wahlperiode', config.wahlperiode.bezeichnung],
    ['Arbeitsweise', 'Ehrenamtlich, unabhängig und überparteilich'],
  ];
  return `<dl class="fakten">
${zeilen.map(([k, v]) => `  <div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('\n')}
</dl>`;
}

function pressefotoHtml({ esc }, f) {
  const frei = lizenzFrei(f.lizenz);
  const lizenz = f.lizenz_url ? `<a href="${esc(f.lizenz_url)}" rel="license">${esc(f.lizenz)}</a>` : esc(f.lizenz);
  return `  <li class="pressefoto">
    <img src="${esc(f.klein)}" width="${Number(f.breite)}" height="${Number(f.hoehe)}" alt="${esc(f.alt)}" loading="lazy" decoding="async">
    <div class="pressefoto__text">
      <p class="pressefoto__titel">${esc(f.titel)}</p>
      <p class="klein">Foto: ${esc(f.autor || 'unbekannt')} · ${lizenz}</p>
      <p><span class="tag${frei ? ' tag--grau' : ''}">${frei ? 'Ohne Nennung nutzbar' : 'Nennung Pflicht'}</span></p>
      <p class="klein"><a href="${esc(f.gross)}" download>Herunterladen<span class="sr-only">: ${esc(f.titel)}</span></a> (JPG, ${Number(f.breite)} × ${Number(f.hoehe)} px) · <a href="${esc(f.quelle)}">Original<span class="sr-only"> von ${esc(f.titel)}</span> bei Wikimedia Commons</a></p>
    </div>
  </li>`;
}

export function dateien() {
  return {};
}
