/*
 * Prototyp-Komponenten des Bereichs „mitmachen“ (Spiegel der PHP-Shortcodes in
 * wordpress/wp-content/plugins/rsr-sync/includes/module/mitmachen.php – Markup gleich halten).
 *   [rsr_veranstaltungen]              W5 Liste der kommenden Veranstaltungen
 *   [rsr_veranstaltung slug="…"]       W5 Eckdaten, Beschreibung und Anmeldeformular
 *   [rsr_newsletter_formular]          W6 Anmeldung mit zwei Listen (Double-Opt-in)
 * Im Prototyp senden die Formulare nichts (data-rsr-mm-demo, siehe shared/js/module/mitmachen.js).
 */
const TAGE = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
const PFLICHT = '<span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span>';

export function komponenten(h) {
  const { esc, datumLang } = h;
  const liste = () => h.json('data/beispiel/mitmachen-veranstaltungen.json').sort((a, b) => a.beginn.localeCompare(b.beginn));

  // „Samstag, 23. Januar 2027, 10:00 bis 16:00 Uhr“
  const wann = (beginn, ende) => {
    const [d, z] = beginn.split('T');
    const [y, m, t] = d.split('-').map(Number);
    const tag = TAGE[new Date(Date.UTC(y, m - 1, t)).getUTCDay()];
    let text = `${tag}, ${datumLang(d)}, ${z} Uhr`;
    if (ende) {
      const [d2, z2] = ende.split('T');
      text = d2 === d ? `${tag}, ${datumLang(d)}, ${z} bis ${z2} Uhr` : `${text} bis ${datumLang(d2)}, ${z2} Uhr`;
    }
    return `<time datetime="${esc(beginn)}">${esc(text)}</time>`;
  };

  const plaetze = (gesamt, belegt) => {
    const frei = Math.max(0, gesamt - belegt);
    const text = frei === 0 ? 'Ausgebucht' : `Noch ${frei} von ${gesamt} ${gesamt === 1 ? 'Platz' : 'Plätzen'} frei`;
    const anteil = gesamt > 0 ? Math.round(Math.min(belegt, gesamt) / gesamt * 100) : 100;
    return `<span class="mm-plaetze${frei === 0 ? ' ist-voll' : ''}"><span class="mm-plaetze__text">${text}</span><span class="mm-plaetze__balken" aria-hidden="true"><span style="width:${anteil}%"></span></span></span>`;
  };

  const eckdaten = (v, kompakt) => `<dl class="mm-eckdaten${kompakt ? ' mm-eckdaten--kompakt' : ''}">
${kompakt ? '' : `  <div><dt>Wann</dt><dd>${wann(v.beginn, v.ende)}</dd></div>\n`}  <div><dt>Wo</dt><dd>${esc(v.ort)}</dd></div>
  <div><dt>Für wen</dt><dd>${esc(v.zielgruppe)}</dd></div>
  <div><dt>Plätze</dt><dd>${plaetze(v.plaetze, v.belegt)}</dd></div>
</dl>`;

  const anmeldeformular = (v) => {
    if (v.plaetze - v.belegt <= 0) {
      return `<div class="hinweis hinweis--info" id="anmeldung-status"><p class="hinweis__titel">Ausgebucht</p><p>Für diese Veranstaltung sind alle Plätze vergeben. Schreib uns an <a href="mailto:${esc(h.config.mail.vorstand)}">${esc(h.config.mail.vorstand)}</a>, dann setzen wir dich auf die Warteliste.</p></div>`;
    }
    return `<form class="formular" data-rsr-formular data-rsr-mm-demo="anmeldung" method="post" action="#" aria-labelledby="anmeldung-titel">
  <div data-rsr-formularstatus hidden aria-live="polite" id="anmeldung-status"></div>
  <div class="feld"><label for="va-name">Vor- und Nachname ${PFLICHT}</label><input type="text" id="va-name" name="name" required autocomplete="name" maxlength="100"></div>
  <div class="feld"><label for="va-schule">Schule ${PFLICHT}</label><input type="text" id="va-schule" name="schule" required autocomplete="organization" maxlength="200"></div>
  <div class="feld"><label for="va-mail">E-Mail ${PFLICHT}</label><p class="hilfe" id="va-mail-hilfe">Dorthin schicken wir die Bestätigung und kurzfristige Änderungen.</p><input type="email" id="va-mail" name="email" required autocomplete="email" maxlength="200" aria-describedby="va-mail-hilfe"></div>
  <div class="feld"><label for="va-essen">Ernährung (freiwillig)</label><select id="va-essen" name="ernaehrung"><option value="">Keine Angabe</option><option>Vegetarisch</option><option>Vegan</option></select></div>
  <div class="hinweis hinweis--info"><p class="hinweis__titel">Unter 16?</p><p>Dann brauchst du das Einverständnis deiner Eltern. Lade die <a href="/dokumente/mitmachen-vorlage-einverstaendnis.pdf">Vorlage für das Einverständnis</a> herunter (PDF), lass sie unterschreiben und gib sie bei der Veranstaltung ab.</p></div>
  <div class="rsr-hp" aria-hidden="true"><label for="va-website">Website</label><input type="text" id="va-website" name="website" tabindex="-1" autocomplete="off"></div>
  <div class="feld"><div class="wahl"><input type="checkbox" id="va-ds" name="datenschutz" value="1" required><label for="va-ds">Ich bin einverstanden, dass der RSR meine Angaben zur Organisation dieser Veranstaltung speichert. Sie werden 30 Tage nach der Veranstaltung gelöscht. Mehr in der <a href="/datenschutz/">Datenschutzerklärung</a>. ${PFLICHT}</label></div></div>
  <button class="btn btn--gelb" type="submit">Verbindlich anmelden</button>
</form>`;
  };

  return {
    rsr_veranstaltungen: () => {
      const l = liste();
      if (!l.length) return '<p data-rsr-veranstaltungen>Zurzeit sind keine Veranstaltungen geplant. Mit dem <a href="/newsletter/">Newsletter</a> erfährst du als Erstes von neuen Terminen.</p>';
      return `<ul class="liste mm-veranstaltungen" data-rsr-veranstaltungen>${l.map((v) => `
<li>
  <p class="meta">${wann(v.beginn, v.ende)} · <span class="tag">${esc(v.art)}</span></p>
  <h3><a href="/veranstaltung-${esc(v.slug)}/">${esc(v.titel)}</a></h3>
  <p>${esc(v.teaser)}</p>
  ${eckdaten(v, true)}
</li>`).join('')}
</ul>`;
    },

    rsr_veranstaltung: ({ slug = '' }) => {
      const v = liste().find((x) => x.slug === slug);
      if (!v) return '<p>Diese Veranstaltung gibt es nicht mehr. <a href="/veranstaltungen/">Alle Veranstaltungen</a></p>';
      return `<div class="mm-veranstaltung">
<h2 class="sr-only">Eckdaten</h2>
${eckdaten(v, false)}
<h2>Über die Veranstaltung</h2>
${v.text}
<h2 id="anmeldung-titel">Anmeldung</h2>
${anmeldeformular(v)}
<p class="mm-zurueck"><a href="/veranstaltungen/">Alle Veranstaltungen</a></p>
</div>`;
    },

    rsr_newsletter_formular: () => `<form class="formular" data-rsr-formular data-rsr-mm-demo="newsletter" data-rsr-newsletter method="post" action="#" aria-labelledby="anmelden">
  <div data-rsr-formularstatus hidden aria-live="polite" id="newsletter-status"></div>
  <fieldset class="feld" aria-describedby="nl-listen-hilfe">
    <legend>Welche Newsletter möchtest du bekommen? ${PFLICHT}</legend>
    <p class="hilfe" id="nl-listen-hilfe">Wähle mindestens einen aus.</p>
    <div class="wahl"><input type="checkbox" id="nl-schulen" name="listen[]" value="schulen"><label for="nl-schulen">Für Schulen (SV-Lehrkräfte, Schulleitungen)</label></div>
    <div class="wahl"><input type="checkbox" id="nl-schueler" name="listen[]" value="schueler"><label for="nl-schueler">Für Schüler*innen</label></div>
  </fieldset>
  <div class="feld"><label for="nl-mail">E-Mail ${PFLICHT}</label><input type="email" id="nl-mail" name="email" required autocomplete="email" maxlength="200"></div>
  <div class="rsr-hp" aria-hidden="true"><label for="nl-website">Website</label><input type="text" id="nl-website" name="website" tabindex="-1" autocomplete="off"></div>
  <div class="feld"><div class="wahl"><input type="checkbox" id="nl-ds" name="datenschutz" value="1" required><label for="nl-ds">Ich bin einverstanden, dass der RSR meine E-Mail-Adresse für den Newsletter speichert. Ich kann mich jederzeit abmelden. Mehr in der <a href="/datenschutz/">Datenschutzerklärung</a>. ${PFLICHT}</label></div></div>
  <button class="btn btn--gelb" type="submit">Newsletter bestellen</button>
</form>`,
  };
}

export function dateien() {
  return {};
}
