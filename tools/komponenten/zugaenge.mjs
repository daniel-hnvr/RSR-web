/*
 * Prototyp-Komponenten des Bereichs „zugaenge“ (Spiegel der PHP-Shortcodes in
 * wordpress/wp-content/plugins/rsr-sync/includes/module/zugaenge.php).
 * h = { esc, datumLang, config, json, ICONS, fotoHtml, SHARED }; json('data/beispiel/x.json') liest Beispieldaten.
 *
 *   [rsr_zugang_frist pfad="schul-eintragung" text="…"]  Meldefrist mit Countdown und Einstieg ins RSR-System (Z7)
 *   [rsr_zugang_button pfad="check-in" text="…" hinweis="…"]  Einstiegs-Button ins RSR-System (Z7, Z9)
 *   [rsr_zugang_qr]                                       dekoratives Beispielbild eines QR-Codes (Z9)
 *   [rsr_zugang_naechste_sitzung]                         nächste Sitzung aus sync-sitzung.json, falls vorhanden (Z9)
 *   [rsr_wer_vertritt]                                    Delegierte je Schule, Namen nur mit Einwilligung (Z2)
 *   [rsr_zahlen]                                          Kennzahlen der Wahlperiode (Z11, ersetzt die Basisfassung)
 */
import { existsSync, readFileSync } from 'node:fs';
import { join } from 'node:path';

export const STANDARD_FRIST = '2027-01-15T23:59:00+01:00'; // gleich ZG_STANDARD_FRIST in zugaenge.php
const WOCHENTAGE = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];

export function komponenten(h) {
  const { esc, datumLang, config, json, ICONS, SHARED } = h;
  const wp = config.wahlperiode || {};
  const vielleicht = (p) => (existsSync(join(SHARED, p)) ? json(p) : null);
  const schulen = json('data/beispiel/schulen.json');
  const delegierte = (vielleicht('data/beispiel/sync-delegierter.json') || []).filter((d) => !wp.id || d.wahlperiode === wp.id);
  const sitzungen = vielleicht('data/beispiel/sync-sitzung.json');
  const beschluesse = vielleicht('data/beispiel/sync-beschluss.json');

  const systemUrl = (pfad) => config.system_login_url.replace(/\/+$/, '') + '/' + String(pfad).replace(/^\/+/, '');
  const systemHost = config.system_login_url.replace(/^https?:\/\//, '').replace(/\/.*$/, '');
  // „Freitag, 15. Januar 2027, 23:59 Uhr“ – liest die Ortszeit direkt aus dem ISO-Text
  const datumZeit = (iso) => {
    const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
    if (!m) return '';
    const tag = WOCHENTAGE[new Date(Date.UTC(+m[1], +m[2] - 1, +m[3])).getUTCDay()];
    return `${tag}, ${datumLang(`${m[1]}-${m[2]}-${m[3]}`)}${m[4] ? `, ${m[4]}:${m[5]} Uhr` : ''}`;
  };
  const imZeitraum = (iso) => { const d = String(iso || '').slice(0, 10); return d && (!wp.von || d >= wp.von) && (!wp.bis || d <= wp.bis); };

  const button = ({ pfad = '', text = 'Zum RSR-System', hinweis = '', farbe = 'gelb' }) => `<p class="zg-einstieg"><a class="btn${farbe === 'gelb' ? ' btn--gelb' : ''}" href="${esc(systemUrl(pfad))}">${ICONS.login}${esc(text)}</a></p>
<p class="klein zg-einstieg__hinweis">${hinweis ? esc(hinweis) + ' ' : ''}Adresse: ${esc(systemHost)}. <span class="zg-prototyp">Prototyp: Ab hier übernimmt das RSR-System.</span></p>`;

  return {
    rsr_zugang_button: (a) => button(a),

    rsr_zugang_frist: ({ frist = '', pfad = 'schul-eintragung', text = 'Zur Schul-Eintragung im RSR-System' }) => {
      const ziel = wp.meldefrist || frist || STANDARD_FRIST;
      const vorbei = new Date(ziel) < new Date();
      return `<div class="zg-frist bg-navy">
  <p class="kicker">Meldefrist Wahlperiode ${esc(wp.bezeichnung || '')}</p>
  <p class="zg-frist__datum"><time datetime="${esc(ziel)}">${esc(datumZeit(ziel))}</time></p>
  <p class="zg-frist__countdown"><span data-rsr-countdown="${esc(ziel)}" data-rsr-countdown-live>${vorbei ? 'Frist abgelaufen' : `bis ${esc(datumZeit(ziel).replace(/, \d\d:\d\d Uhr$/, ''))}`}</span></p>
  ${vorbei ? `<p>Die Meldefrist ist abgelaufen. Nachmeldungen sind nach Absprache möglich: <a href="mailto:${esc(config.mail.schulen)}">${esc(config.mail.schulen)}</a></p>\n  ` : ''}${button({ pfad, text, hinweis: 'Der Button öffnet das RSR-System. Den Schul-Code geben Sie nur dort ein, nie auf dieser Homepage.' })}
</div>`;
    },

    rsr_zugang_qr: () => `<figure class="zg-qr">
  ${readFileSync(join(SHARED, 'assets/zugaenge/qr-beispiel.svg'), 'utf8').trim()}
  <figcaption class="klein">Beispielbild, kein echter Code. Deinen persönlichen QR-Code findest du in der Einladung.</figcaption>
</figure>`,

    rsr_zugang_naechste_sitzung: () => {
      const jetzt = new Date();
      // Check-in gibt es bei Vollversammlungen
      const naechste = (sitzungen || []).filter((s) => s.art === 'Vollversammlung' && s.beginn && new Date(s.beginn) >= jetzt).sort((a, b) => new Date(a.beginn) - new Date(b.beginn))[0];
      if (!naechste) {
        return `<div class="kachel zg-sitzung"><p>Den nächsten Termin und die Einladung findest du im Sitzungskalender.</p><p class="kachel__link"><a href="/sitzungen/">Zum Sitzungskalender</a></p></div>`;
      }
      return `<div class="kachel zg-sitzung"><span class="label">${esc(naechste.art)}</span>
  <h3>${esc(naechste.titel)}</h3>
  <p class="meta"><time datetime="${esc(naechste.beginn)}">${esc(datumZeit(naechste.beginn))}</time>${naechste.ort ? ` · ${esc(naechste.ort)}` : ''}</p>
  <p>Der Check-in öffnet am Sitzungstag. Bring dein Handy mit der Einladung mit.</p>
  <p class="kachel__link"><a href="/sitzungen/">Zum Sitzungskalender</a></p>
</div>`;
    },

    rsr_wer_vertritt: () => {
      const sortiert = [...schulen].sort((a, b) => a.name.localeCompare(b.name, 'de'));
      const form = `<form class="filter zg-schulwahl" method="get" role="search" aria-label="Schule auswählen" data-rsr-schulwahl>
  <div class="feld"><label for="zg-schule">Deine Schule</label><select id="zg-schule" name="schule"><option value="">Bitte wählen</option>${sortiert.map((s) => `<option value="${esc(s.rsr_id)}">${esc(s.name)} (${esc(s.ort)})</option>`).join('')}</select></div>
  <div class="btn-reihe"><button class="btn" type="submit">Anzeigen</button></div>
</form>`;
      // Prototyp: alle Schulen vorrendern, rsr.js zeigt die gewählte (?schule=…). WordPress rendert nur die gewählte.
      return `${form}
<div class="zg-vertretungen" data-rsr-vertretungen>
<p class="hinweis" data-rsr-vertretung-unbekannt hidden>Diese Schule haben wir nicht gefunden. Bitte wähle sie aus der Liste.</p>
${sortiert.map((s) => vertretung(s, delegierte.filter((d) => d.schule_rsr_id === s.rsr_id))).join('\n')}
</div>`;
    },

    rsr_zahlen: () => {
      const gemeldet = schulen.filter((s) => s.delegierte_gemeldet).length;
      const prozent = schulen.length ? Math.round((gemeldet / schulen.length) * 100) : 0;
      const kacheln = [
        `<p class="zahl"><strong>${schulen.length}</strong><span>Mitgliedsschulen</span></p>`,
        `<div class="zahl zg-zahl--anteil"><strong>${gemeldet}</strong><span>Schulen mit gemeldeten Delegierten</span>
  <div class="zg-balken" aria-hidden="true"><div class="zg-balken__wert" style="width:${prozent}%"></div></div>
  <p class="klein">${gemeldet} von ${schulen.length} Schulen, das sind ${prozent} %</p></div>`,
        `<p class="zahl"><strong>${delegierte.length}</strong><span>Delegierte</span></p>`,
      ];
      if (sitzungen) kacheln.push(`<p class="zahl"><strong>${sitzungen.filter((s) => imZeitraum(s.beginn) && new Date(s.beginn) <= new Date()).length}</strong><span>Sitzungen bisher in der Wahlperiode</span></p>`);
      if (beschluesse) kacheln.push(`<p class="zahl"><strong>${beschluesse.filter((b) => imZeitraum(b.datum)).length}</strong><span>Beschlüsse bisher in der Wahlperiode</span></p>`);
      return `<div class="zahlen zg-zahlen">${kacheln.join('\n')}</div>`;
    },
  };

  function vertretung(s, liste) {
    const id = `vertretung-${esc(s.rsr_id)}`;
    liste = [...liste].sort((a, b) => (a.reihenfolge ?? 99) - (b.reihenfolge ?? 99));
    const amtszeit = (d) => (d.amtszeit_von ? `Amtszeit: ${datumLang(d.amtszeit_von)}${d.amtszeit_bis ? ` bis ${datumLang(d.amtszeit_bis)}` : ''}` : '');
    let innen;
    if (!liste.length) {
      innen = `<div class="hinweis">
    <p class="hinweis__titel">Noch keine Delegierten gemeldet</p>
    <p>Für diese Schule sind für die Wahlperiode ${esc(wp.bezeichnung || '')} noch keine Delegierten eingetragen. Bist du in der SV? Sprich deine SV-Lehrkraft oder die Schulleitung an. Die Meldung läuft über die <a href="/schul-eintragung/">Schul-Eintragung</a>.</p>
    <p>Du willst selbst Delegierte*r werden? So geht’s: <a href="/mitmachen/">Mitmachen</a></p>
  </div>`;
    } else {
      innen = `<ul class="zg-delegierte">
${liste.map((d) => {
        const name = d.einwilligung_name === true ? d.anzeigename : null; // Ohne Einwilligung: nur Rolle
        return `    <li class="zg-delegierte__eintrag"><span class="label">${esc(d.rolle)}</span>${name ? `<h3>${esc(name)}</h3>` : `<h3 class="zg-delegierte__anonym">Ohne Namensnennung</h3>`}<p class="meta">${esc(amtszeit(d))}</p></li>`;
      }).join('\n')}
  </ul>
  <p class="klein">Namen zeigen wir nur, wenn die Person zugestimmt hat, unter 16 Jahren auch die Eltern. Sonst steht hier nur die Rolle.</p>`;
    }
    return `<section class="zg-vertretung" id="${id}" data-rsr-vertretung="${esc(s.rsr_id)}" aria-labelledby="${id}-titel">
  <h2 id="${id}-titel">${esc(s.name)}</h2>
  <p class="meta">${esc(s.schulform)} · ${esc(s.ort)} · Wahlperiode ${esc(wp.bezeichnung || '')}</p>
  ${innen}
</section>`;
  }
}

export function dateien(h) {
  return {};
}
