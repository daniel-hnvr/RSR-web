/*
 * Seiteninhalte der Homepage — eine Quelle für Prototyp und WordPress.
 *
 * layout:  "standard" = Seitenkopf + Fließtext (schmal)
 *          "breit"    = Seitenkopf + volle Breite (Tabellen, Raster)
 *          "voll"     = Inhalt bringt eigene Abschnitte mit (Startseite)
 * Dynamische Teile sind Shortcodes ([rsr_…]). Der Prototyp rendert sie mit
 * Beispieldaten, in WordPress rendert sie das Plugin rsr-sync mit Sync-Daten.
 * Ansprache: Seiten für Schülerinnen und Schüler „du“, Seiten für Schulen,
 * Presse und Rechtliches „Sie“. Nie innerhalb einer Seite wechseln.
 */

import * as termine from './inhalte/termine.mjs';
import * as zugaenge from './inhalte/zugaenge.mjs';
import * as mitmachen from './inhalte/mitmachen.mjs';
import * as presse from './inhalte/presse.mjs';

export const navigation = [
  { slug: 'ueber-uns', titel: 'Über uns' },
  { slug: 'vorstand', titel: 'Vorstand' },
  { slug: 'schulen', titel: 'Schulen' },
  { slug: 'mitmachen', titel: 'Mitmachen' },
  { slug: 'sitzungen', titel: 'Termine' },
  { slug: 'aktuelles', titel: 'Aktuelles' },
  { slug: 'kontakt', titel: 'Kontakt' },
];

export const metanavigation = [
  { slug: 'leichte-sprache', titel: 'Leichte Sprache', lang: 'de' },
  { slug: 'en', titel: 'English', lang: 'en' },
  { slug: 'presse', titel: 'Presse' },
  { slug: 'schul-eintragung', titel: 'Für Schulen' },
];

export const fussnavigation = [
  { titel: 'Mitmachen', links: [
    ['mitmachen', 'Wege in den RSR'],
    ['anliegen', 'Anliegen einreichen'],
    ['veranstaltungen', 'Veranstaltungen'],
    ['newsletter', 'Newsletter'],
    ['wissen', 'Wissen für SVen'],
  ] },
  { titel: 'Service', links: [
    ['@portal', 'Selbstservice-Portal'],
    ['schul-eintragung', 'Schul-Eintragung'],
    ['check-in', 'Check-in zur Sitzung'],
    ['abstimmungen', 'Abstimmungen'],
    ['@login', 'Login für Delegierte'],
  ] },
  { titel: 'Rechtliches', links: [
    ['impressum', 'Impressum'],
    ['datenschutz', 'Datenschutz'],
    ['barrierefreiheit', 'Barrierefreiheit'],
    ['leichte-sprache', 'Leichte Sprache'],
    ['suche', 'Suche'],
  ] },
];

const folgt = (feature, titel, stufe, text) =>
  `[rsr_folgt feature="${feature}" titel="${titel}" stufe="${stufe}"]${text}[/rsr_folgt]`;

const basisSeiten = [
  /* ------------------------------------------------------------------ */
  {
    slug: 'startseite', titel: 'Startseite', layout: 'voll', startseite: true,
    beschreibung: 'Der Regionsschülerrat Hannover vertritt die Schülerinnen und Schüler aller weiterführenden Schulen in der Region Hannover.',
    inhalt: `
<section class="hero hero--foto bg-navy" aria-labelledby="hero-titel">[rsr_foto name="haus-der-region" klasse="hero__foto" laden="eager" beitragsbild="1"]<div class="wrap">
    <p class="kicker">Regionsschülerrat Hannover</p>
    <h1 id="hero-titel">Wir reden <span class="markierung">mit.</span></h1>
    <p class="lead">Wir vertreten die Schülerinnen und Schüler aller weiterführenden Schulen in der Region Hannover: gegenüber Region, Schulträgern und Landesschülerrat.</p>
    <div class="btn-reihe">
      <a class="btn btn--weiss" href="/mitmachen/">So machst du mit</a>
      <a class="btn btn--rahmen" href="/ueber-uns/">Was wir tun</a>
    </div>
  </div>
</section>

<section class="section--hinweis bg-gelb-hell" aria-label="Aktueller Hinweis">
  <div class="wrap" style="padding-top:16px;padding-bottom:16px">
    <p style="margin:0"><strong>Schulen melden jetzt ihre Delegierten.</strong> Frist für die Wahlperiode 2026/2027: Freitag, 15. Januar 2027. <a href="/schul-eintragung/">Zur Schul-Eintragung</a></p>
  </div>
</section>

<section class="section" aria-labelledby="einstiege-titel">
  <div class="wrap">
    <h2 id="einstiege-titel" class="sr-only">Direkt zu</h2>
    <div class="einstiege">
      <div class="kachel kachel--link">
        <span class="label">Für Schüler*innen</span>
        <h3><a class="kachel__ziel" href="/anliegen/">Anliegen einreichen</a></h3>
        <p>Was läuft an deiner Schule schief? Schick uns dein Thema, auch anonym.</p>
      </div>
      <div class="kachel kachel--link">
        <span class="label">Mitgliedsschulen</span>
        <h3><a class="kachel__ziel" href="/schulen/">Schulverzeichnis</a></h3>
        <p>Alle Schulen im RSR, mit Filter nach Ort und Schulform.</p>
      </div>
      <div class="kachel kachel--link">
        <span class="label">Für Delegierte</span>
        <h3><a class="kachel__ziel" href="/rsr-portal">Selbstservice-Portal</a></h3>
        <p>Deine Daten prüfen und Änderungen beantragen.</p>
      </div>
      <div class="kachel kachel--link">
        <span class="label">Für Schulen</span>
        <h3><a class="kachel__ziel" href="/schul-eintragung/">Delegierte melden</a></h3>
        <p>Mit dem Schul-Code im RSR-System, innerhalb der Frist.</p>
      </div>
    </div>
  </div>
</section>

<section class="section bg-flaeche" aria-labelledby="zahlen-titel">
  <div class="wrap">
    <p class="kicker">Wahlperiode [rsr_wahlperiode]</p>
    <h2 id="zahlen-titel">Der RSR in Zahlen</h2>
    [rsr_zahlen]
  </div>
</section>

<section class="section" aria-labelledby="news-titel">
  <div class="wrap split">
    <div>
      <p class="kicker">Aktuelles</p>
      <h2 id="news-titel">Neues aus dem RSR</h2>
      [rsr_news anzahl="3"]
      <p style="margin-top:24px"><a href="/aktuelles/">Alle Meldungen</a></p>
    </div>
    <div>
      <p class="kicker">Termine</p>
      <h2 id="termin-titel">Nächste Sitzung</h2>
      <div class="kachel">
        <p>Der Sitzungskalender kommt mit Ausbaustufe 2 direkt aus dem RSR-System, mit iCal-Abo.</p>
        <p class="kachel__link"><a href="/sitzungen/">Zum Sitzungskalender</a></p>
      </div>
    </div>
  </div>
</section>

<section class="fotoband" aria-labelledby="region-titel">
  [rsr_foto name="steinhuder-meer"]
  <div class="fotoband__wrap"><div class="wrap">
    <div class="fotoband__feld bg-navy">
      <p class="kicker">Region Hannover</p>
      <h2 id="region-titel">Von Neustadt bis Springe</h2>
      <p>21 Städte und Gemeinden gehören zur Region Hannover. Wir vertreten die Schülerinnen und Schüler überall dort, in der Landeshauptstadt genauso wie am Steinhuder Meer.</p>
      <a class="btn btn--weiss" href="/schulen/">Zum Schulverzeichnis</a>
    </div>
  </div></div>
</section>

<section class="section bg-himmel" aria-labelledby="vorstand-titel">
  <div class="wrap">
    <p class="kicker">Ansprechpersonen</p>
    <h2 id="vorstand-titel">Unser Vorstand</h2>
    <p class="lead" style="max-width:720px">Der Vorstand führt die Geschäfte zwischen den Vollversammlungen und vertritt den RSR nach außen.</p>
    [rsr_vorstand]
  </div>
</section>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'ueber-uns', titel: 'Über uns', kicker: 'Wer wir sind', foto: 'leineschloss', layout: 'standard',
    lead: 'Der Regionsschülerrat Hannover ist die gewählte Vertretung der Schülerinnen und Schüler aller weiterführenden Schulen in der Region Hannover.',
    inhalt: `
<p class="hinweis hinweis--info">Beispieltext für den Prototyp. Vor der Veröffentlichung bitte die Rechtsgrundlagen mit dem aktuellen NSchG abgleichen.</p>

<h2>Unsere Aufgaben</h2>
<p>Das Niedersächsische Schulgesetz (NSchG) sieht Schülerräte auch außerhalb der einzelnen Schule vor. In der Region Hannover ist das der Regionsschülerrat. Er nimmt die Interessen der Schülerinnen und Schüler gegenüber den Schulträgern wahr.</p>
<ul>
  <li>Wir vertreten die Schülerinnen und Schüler gegenüber der Region Hannover, der Landeshauptstadt und den Kommunen als Schulträgern.</li>
  <li>Wir werden zu Fragen gehört, die viele Schulen betreffen, zum Beispiel Schulentwicklungsplanung, Schülerbeförderung und Ausstattung.</li>
  <li>Wir arbeiten in den Schulausschüssen der Schulträger mit.</li>
  <li>Wir wählen Vertreterinnen und Vertreter für den Landesschülerrat Niedersachsen.</li>
  <li>Wir unterstützen die Schülervertretungen an den Schulen mit Wissen, Vorlagen und Austausch.</li>
</ul>

<h2>So sind wir aufgebaut</h2>
<h3>Vollversammlung</h3>
<p>Jeder Schülerrat einer weiterführenden Schule wählt Delegierte. Die Delegierten aller Schulen bilden die Vollversammlung. Sie ist das höchste Gremium des RSR, berät über Anträge und fasst Beschlüsse. Sie tagt mehrmals im Schuljahr.</p>
<h3>Vorstand</h3>
<p>Die Vollversammlung wählt zu Beginn jeder Wahlperiode den <a href="/vorstand/">Vorstand</a>. Er führt die Geschäfte zwischen den Sitzungen, bereitet die Vollversammlungen vor und vertritt den RSR nach außen.</p>
<h3>Arbeitskreise</h3>
<p>In Arbeitskreisen bereiten Delegierte und interessierte Schülerinnen und Schüler Themen vor, etwa Mobilität, Digitalisierung oder Klimaschutz an Schulen.</p>

<h2>Geschäftsordnung</h2>
<p>Wie wir arbeiten, wählen und abstimmen, regelt unsere Geschäftsordnung.</p>
<p><a class="btn btn--rahmen" href="/dokumente/geschaeftsordnung.pdf">Geschäftsordnung (PDF)</a></p>

<h2>Unabhängig und überparteilich</h2>
<p>Der RSR ist an keine Partei gebunden. Wir sprechen für die Schülerinnen und Schüler, nicht für Organisationen. Diese Seite gibt es auch in <a href="/leichte-sprache/" lang="de">Leichter Sprache</a>.</p>
<p lang="en">This page in English: <a href="/en-about/" hreflang="en">About us</a></p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'leichte-sprache', titel: 'Leichte Sprache', kicker: 'Über uns', layout: 'standard',
    lead: 'Hier erklären wir in Leichter Sprache: Was ist der Regions·schüler·rat? Und wie kannst du mit·machen?',
    klasse: 'leichte-sprache',
    inhalt: `
<h2>Was ist der Regions·schüler·rat?</h2>
<p>Der Regions·schüler·rat ist eine Gruppe von Schülerinnen und Schülern.</p>
<p>Die Gruppe spricht für alle Schülerinnen und Schüler in der Region Hannover.</p>
<p>Die Region Hannover ist die Stadt Hannover und die Orte drum herum.</p>
<p>Die Abkürzung ist: RSR.</p>

<h2>Was macht der RSR?</h2>
<p>Der RSR redet mit der Politik.</p>
<p>Zum Beispiel über Busse zur Schule.</p>
<p>Oder über Computer in der Schule.</p>
<p>Der RSR sagt: Das ist den Schülerinnen und Schülern wichtig.</p>

<h2>Wer ist im RSR?</h2>
<p>Jede Schule schickt Schülerinnen und Schüler in den RSR.</p>
<p>Diese Personen heißen: Delegierte.</p>
<p>Die Delegierten treffen sich mehrmals im Jahr.</p>
<p>Das Treffen heißt: Voll·versammlung.</p>
<p>Die Delegierten wählen einen Vorstand.</p>
<p>Der Vorstand ist eine kleine Gruppe.</p>
<p>Der Vorstand kümmert sich um die Arbeit zwischen den Treffen.</p>

<h2>Wie kann ich mit·machen?</h2>
<p>Du kannst Delegierte oder Delegierter werden.</p>
<p>Dafür sprichst du mit dem Schüler·rat an deiner Schule.</p>
<p>Du kannst uns auch eine Nachricht schicken.</p>
<p>Zum Beispiel: Das stört mich an meiner Schule.</p>
<p>Du musst dafür nicht deinen Namen sagen.</p>
<p><a class="btn" href="/anliegen/">Nachricht schicken</a></p>

<h2>Wie erreiche ich den RSR?</h2>
<p>Schreib eine E-Mail an: [rsr_mail art="allgemein"]</p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'vorstand', titel: 'Vorstand', kicker: 'Ansprechpersonen', layout: 'breit',
    lead: 'Der Vorstand der Wahlperiode [rsr_wahlperiode] führt die Geschäfte des RSR und ist Ansprechpartner für Schulen, Presse und Politik.',
    inhalt: `
<h2 class="sr-only">Mitglieder des Vorstands</h2>
[rsr_vorstand]
<div class="grid grid--2" style="margin-top:48px">
  <div class="kachel">
    <h3>So erreichen Sie den Vorstand</h3>
    <p>Bitte schreiben Sie an die Funktionsadressen. Persönliche Kontaktdaten veröffentlichen wir nicht.</p>
    <p>Allgemein: [rsr_mail art="vorstand"]<br>Presse: [rsr_mail art="presse"]</p>
  </div>
  <div class="kachel">
    <h3>Warum stehen nicht überall Namen?</h3>
    <p>Viele Vorstandsmitglieder sind minderjährig. Namen und Fotos erscheinen nur mit dokumentierter Einwilligung, unter 16 Jahren auch der Eltern. Ohne Einwilligung zeigen wir nur die Rolle.</p>
  </div>
</div>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'schulen', titel: 'Schulverzeichnis', kicker: 'Mitgliedsschulen', foto: 'stadtblick', layout: 'breit',
    lead: 'Alle weiterführenden Schulen in der Region Hannover sind Mitglied im RSR. Hier sehen Sie, welche Schulen für die laufende Wahlperiode schon Delegierte gemeldet haben.',
    inhalt: `
[rsr_schulverzeichnis]
<p class="klein" style="margin-top:24px">Die Angaben kommen automatisch aus dem RSR-System und werden bei jeder Änderung aktualisiert. Fehlt Ihre Schule oder stimmt etwas nicht? Schreiben Sie an [rsr_mail art="schulen"].</p>
<p style="margin-top:24px"><a href="/wer-vertritt-meine-schule/">Wer vertritt meine Schule?</a> Hier sehen Sie die Delegierten jeder Schule.</p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'mitmachen', titel: 'Mitmachen', kicker: 'Dein Weg in den RSR', foto: 'drachenboote', layout: 'standard',
    lead: 'Du willst, dass sich an Schulen in der Region etwas ändert? Hier sind drei Wege, wie du beim RSR mitmachen kannst.',
    inhalt: `
<h2>Drei Wege</h2>
<ol class="schritte">
  <li>
    <div>
      <h3>Delegierte*r werden</h3>
      <p>Jede Schule schickt Delegierte in den RSR. Gewählt werden sie vom Schülerrat deiner Schule, meist zu Beginn des Schuljahres.</p>
      <p><strong>So geht’s:</strong> Sprich mit deinen Schulsprecherinnen und Schulsprechern oder der SV-Lehrkraft. Lass dich im Schülerrat aufstellen. Nach der Wahl meldet dich deine Schule an uns.</p>
      <p><span class="frist">Meldefrist: 15. Januar 2027</span></p>
    </div>
  </li>
  <li>
    <div>
      <h3>In einem Arbeitskreis mitarbeiten</h3>
      <p>In Arbeitskreisen bereiten wir Themen vor, zum Beispiel Mobilität, Digitalisierung oder Klimaschutz. Dafür musst du nicht Delegierte*r sein.</p>
      <p><strong>So geht’s:</strong> Schreib uns, welches Thema dich interessiert. Wir laden dich zum nächsten Treffen ein.</p>
    </div>
  </li>
  <li>
    <div>
      <h3>Für den Vorstand kandidieren</h3>
      <p>Der Vorstand wird zu Beginn jeder Wahlperiode von der Vollversammlung gewählt. Kandidieren kannst du, wenn du Delegierte*r bist.</p>
      <p><strong>So geht’s:</strong> Termine und Fristen stehen rechtzeitig unter <a href="/wahlen/">Wahlen</a>. Die Kandidatur reichst du beim Wahlausschuss ein.</p>
    </div>
  </li>
</ol>

<h2>Du willst erst mal nur ein Thema loswerden?</h2>
<p>Kein Problem. Schick uns dein Anliegen. Du musst dafür nicht im RSR sein und kannst auch anonym schreiben.</p>
<p><a class="btn btn--gelb" href="/anliegen/">Anliegen einreichen</a></p>

<h2>Schon Delegierte*r?</h2>
<p>Im Selbstservice-Portal prüfst du deine Daten, entscheidest, ob dein Name auf der Homepage erscheinen darf, und beantragst Änderungen.</p>
<p>[rsr_portal_button]</p>

<h2>Häufige Fragen</h2>
<div class="faq">
  <details><summary>Kostet das etwas?</summary><div><p>Nein. Die Mitarbeit im RSR ist ehrenamtlich und kostenlos. Fahrtkosten zu Sitzungen erstatten wir nach unserer Geschäftsordnung.</p></div></details>
  <details><summary>Bekomme ich dafür frei?</summary><div><p>Sitzungen des RSR sind schulische Veranstaltungen der Schülervertretung. Sprich vorher mit deiner Schule. Auf Wunsch stellen wir eine Bescheinigung aus.</p></div></details>
  <details><summary>Erscheint mein Name im Internet?</summary><div><p>Nur, wenn du zustimmst. Bist du unter 16, müssen auch deine Eltern zustimmen. Du kannst die Zustimmung jederzeit im Portal widerrufen.</p></div></details>
  <details><summary>Muss ich gut reden können?</summary><div><p>Nein. Viele fangen ganz ohne Erfahrung an. Wir bieten Seminare an, in denen du Sitzungsleitung, Anträge und Reden übst.</p></div></details>
</div>
<p style="margin-top:24px">Diese Seite gibt es auch in <a href="/leichte-sprache-mitmachen/">Leichter Sprache</a>.</p>
<p lang="en">This page in English: <a href="/en-get-involved/" hreflang="en">Get involved</a></p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'anliegen', titel: 'Anliegen einreichen', kicker: 'Dein Thema', layout: 'standard',
    lead: 'Was läuft an deiner Schule oder in der Region nicht gut? Schick uns dein Anliegen. Der Vorstand liest jede Nachricht.',
    inhalt: `
<div class="hinweis hinweis--info">
  <p class="hinweis__titel">Auch anonym möglich</p>
  <p>Wenn du anonym schreibst, speichern wir keinen Namen und keine E-Mail-Adresse. Wir können dir dann allerdings nicht antworten.</p>
</div>
[rsr_anliegen_formular]
<h2>Was passiert mit meinem Anliegen?</h2>
<ol>
  <li>Der Vorstand liest dein Anliegen innerhalb von zwei Wochen.</li>
  <li>Betrifft es viele Schulen, bringen wir es in die nächste Vollversammlung oder einen Arbeitskreis.</li>
  <li>Betrifft es nur deine Schule, verweisen wir dich an deine Schülervertretung oder helfen mit Informationen.</li>
</ol>
<p>Wir löschen Anliegen nach 12 Monaten. Mehr dazu in der <a href="/datenschutz/">Datenschutzerklärung</a>.</p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'aktuelles', titel: 'Aktuelles', kicker: 'News', layout: 'standard',
    lead: 'Berichte aus den Vollversammlungen, Termine und Neuigkeiten aus dem RSR.',
    inhalt: `<h2 class="sr-only">Meldungen</h2>\n[rsr_news anzahl="20" typ="news"]`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'presse', titel: 'Presse', kicker: 'Für Medien', foto: 'rathaus-nacht', layout: 'standard',
    lead: 'Pressemitteilungen und Ansprechpersonen für Medien, Politik und Verwaltung.',
    inhalt: `
<div class="kachel" style="margin-bottom:32px">
  <h2 style="margin:0">Pressekontakt</h2>
  <p>Vorstand des Regionsschülerrats Hannover<br>[rsr_mail art="presse"]</p>
  <p class="klein">Wir antworten in der Regel innerhalb von zwei Werktagen. Interviews mit Vorstandsmitgliedern vermitteln wir gern.</p>
</div>
<h2>Pressemitteilungen</h2>
[rsr_news anzahl="20" typ="presse"]
<h2 style="margin-top:48px">Pressekit</h2>
${folgt('W9', 'Pressekit mit Logo und Fotos', 3, 'Logo, Fotos zur freien Verwendung und ein Kurzporträt des RSR stellen wir hier bereit. Bis dahin senden wir Ihnen alles auf Anfrage an die Presseadresse.')}`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'kontakt', titel: 'Kontakt', kicker: 'Schreiben Sie uns', foto: 'innenstadt', layout: 'standard',
    lead: 'Fragen an den RSR? Schreiben Sie uns über das Formular oder per E-Mail.',
    inhalt: `
<h2 class="sr-only">Kontaktwege</h2>
<div class="grid grid--2" style="margin-bottom:48px">
  <div class="kachel">
    <h3>E-Mail</h3>
    <p>Allgemein: [rsr_mail art="allgemein"]<br>Vorstand: [rsr_mail art="vorstand"]<br>Schulen: [rsr_mail art="schulen"]<br>Presse: [rsr_mail art="presse"]</p>
  </div>
  <div class="kachel">
    <h3>Post</h3>
    <p>[rsr_anschrift]</p>
  </div>
</div>
<p lang="en">This page in English: <a href="/en-contact/" hreflang="en">Contact</a></p>
<p>Sie sind Schülerin oder Schüler und möchten ein Thema an den RSR geben? Nutzen Sie dafür das Formular <a href="/anliegen/">Anliegen einreichen</a>, dort geht es auch anonym.</p>
[rsr_kontakt_formular]`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'sitzungen', titel: 'Sitzungskalender', kicker: 'Termine', layout: 'standard',
    lead: 'Alle Vollversammlungen und Vorstandssitzungen mit Datum, Ort und Tagesordnung.',
    inhalt: folgt('Z4', 'Sitzungskalender mit iCal-Abo', 2, 'Die kommenden Sitzungen erscheinen hier automatisch aus dem RSR-System, mit Tagesordnung und einem Kalender-Abo für dein Handy. Bis dahin findest du Termine unter <a href="/aktuelles/">Aktuelles</a>.'),
  },
  {
    slug: 'beschluesse', titel: 'Beschlussarchiv', kicker: 'Beschlüsse und Protokolle', layout: 'standard',
    lead: 'Öffentliche Beschlüsse und Protokolle des RSR, durchsuchbar nach Jahr und Thema.',
    inhalt: folgt('Z5', 'Beschlussarchiv', 3, 'Beschlüsse und freigegebene Protokolle kommen automatisch aus dem RSR-System, auf Wunsch mit signiertem PDF.'),
  },
  {
    slug: 'wahlen', titel: 'Wahlen', kicker: 'Wahlen und Ergebnisse', layout: 'standard',
    lead: 'Wahltermine, Fristen, Kandidierende und Ergebnisse der Wahlen im RSR.',
    inhalt: folgt('Z6', 'Wahlen und Ergebnisse', 3, 'Termine, Fristen und Kandidierende (mit Einwilligung) erscheinen hier automatisch. Ergebnisse veröffentlichen wir nach Freigabe durch den Wahlausschuss.'),
  },
  {
    slug: 'schul-eintragung', titel: 'Schul-Eintragung', kicker: 'Für Schulen', layout: 'standard',
    lead: 'So melden Schulen ihre Delegierten für die Wahlperiode [rsr_wahlperiode].',
    inhalt: `
<p>Jede weiterführende Schule in der Region Hannover meldet die vom Schülerrat gewählten Delegierten an den RSR. Die Meldung erfolgt durch die SV-Lehrkraft oder die Schulleitung mit dem Schul-Code, den die Schule per Post erhalten hat.</p>
<p><span class="frist">Frist: Freitag, 15. Januar 2027 · <span data-rsr-countdown="2027-01-15T23:59:00+01:00">bis 15. Januar 2027</span></span></p>
<h2>Ablauf</h2>
<ol>
  <li>Der Schülerrat Ihrer Schule wählt die Delegierten.</li>
  <li>Sie öffnen die Schul-Eintragung im RSR-System und geben den Schul-Code ein.</li>
  <li>Sie tragen die Delegierten ein. Die Delegierten erhalten danach eine E-Mail mit dem Link zum Selbstservice-Portal.</li>
</ol>
${folgt('Z7', 'Schul-Eintragung im RSR-System', 2, 'Der Einstieg zur Schul-Eintragung mit Schul-Code wird hier freigeschaltet, sobald die Funktion im RSR-System bereitsteht. Den Code geben Sie dann nur im RSR-System ein, nicht auf dieser Homepage. Fragen bis dahin an [rsr_mail art="schulen"].')}`,
  },
  {
    slug: 'check-in', titel: 'Check-in zur Sitzung', kicker: 'Für Delegierte', layout: 'standard',
    lead: 'Bei Vollversammlungen checkst du mit dem QR-Code oder Link aus der Einladung ein.',
    inhalt: folgt('Z9', 'Check-in zur Sitzung', 2, 'Hier findest du künftig den Einstieg zum Check-in im RSR-System. Den Code gibst du dort ein, nicht auf der Homepage.'),
  },
  {
    slug: 'abstimmungen', titel: 'Abstimmungen', kicker: 'Für Delegierte', layout: 'standard',
    lead: 'Laufende Abstimmungen mit Abstimmungs-Code und Ergebnisse abgeschlossener Abstimmungen.',
    inhalt: folgt('Z10', 'Code-Abstimmungen', 3, 'Der Einstieg zu laufenden Abstimmungen führt ins RSR-System. Ergebnisse erscheinen hier nach Abschluss.'),
  },
  {
    slug: 'wer-vertritt-meine-schule', titel: 'Wer vertritt meine Schule?', kicker: 'Delegierte', layout: 'standard',
    lead: 'Such deine Schule und sieh, wer sie im RSR vertritt.',
    inhalt: folgt('Z2', 'Suche nach Delegierten', 2, 'Hier erscheinen die Delegierten jeder Schule mit Vornamen, Rolle und Amtszeit, aber nur mit Einwilligung. Ohne Einwilligung zeigen wir nur die Rolle. Welche Schulen Delegierte gemeldet haben, siehst du schon jetzt im <a href="/schulen/">Schulverzeichnis</a>.'),
  },
  {
    slug: 'wissen', titel: 'Wissen für SVen', kicker: 'Leitfäden und Vorlagen', layout: 'standard',
    lead: 'Leitfäden, Vorlagen und Antworten zu Schülerrechten für Schulsprecherinnen und Schulsprecher.',
    inhalt: folgt('W3', 'Wissensbereich für Schülervertretungen', 2, 'Leitfäden zu NSchG und SchülerWO, Vorlagen für Einladungen und Protokolle und eine FAQ zu Schülerrechten kommen hierher.'),
  },
  {
    slug: 'positionen', titel: 'Positionen', kicker: 'Wofür wir stehen', layout: 'standard',
    lead: 'Unsere Positionen und Kampagnen, jeweils mit Beschlusslage und Stand.',
    inhalt: folgt('W4', 'Positionen und Kampagnen', 3, 'Je Thema eine Seite mit Beschlusslage, Status und Verweis auf den Beschluss im Archiv.'),
  },
  {
    slug: 'veranstaltungen', titel: 'Veranstaltungen', kicker: 'Seminare und Aktionen', layout: 'standard',
    lead: 'Seminare, Workshops und Aktionen des RSR außerhalb der Sitzungen.',
    inhalt: folgt('W5', 'Veranstaltungen mit Anmeldung', 3, 'Hier kannst du dich künftig direkt zu Seminaren und Aktionen anmelden.'),
  },
  {
    slug: 'newsletter', titel: 'Newsletter', kicker: 'Immer informiert', layout: 'standard',
    lead: 'Neuigkeiten aus dem RSR per E-Mail, getrennt für Schulen und für Schülerinnen und Schüler.',
    inhalt: folgt('W6', 'Newsletter mit Double-Opt-in', 2, 'Die Anmeldung folgt. Bis dahin findest du alle Neuigkeiten unter <a href="/aktuelles/">Aktuelles</a>.'),
  },
  {
    slug: 'en', titel: 'English', kicker: 'Regional Student Council Hanover', layout: 'standard', lang: 'en',
    lead: 'The Regional Student Council (Regionsschülerrat) represents all students at secondary schools in the Hanover Region.',
    inhalt: `
<p>We speak for students towards the Hanover Region, the school authorities and the Lower Saxony State Student Council. Every secondary school sends delegates. Together they form the general assembly, which elects a board.</p>
<p>Contact: [rsr_mail art="allgemein"]</p>
${folgt('W8', 'More pages in English', 3, 'Core pages will be available in English, later also in other languages spoken in the region, such as Turkish, Arabic and Ukrainian.')}`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'suche', titel: 'Suche', kicker: 'Suche', layout: 'standard',
    lead: 'Durchsuchen Sie alle Seiten und Meldungen der Homepage.',
    inhalt: `[rsr_suche]`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'impressum', titel: 'Impressum', kicker: 'Rechtliches', layout: 'standard',
    inhalt: `
<p class="hinweis">Entwurf mit Platzhaltern. Vor Veröffentlichung rechtlich prüfen und Angaben in eckigen Klammern ersetzen.</p>
<h2>Angaben nach § 5 DDG</h2>
<p>[rsr_anschrift]</p>
<p>Vertreten durch den Vorstand, vertretungsberechtigt: [Name der vertretungsberechtigten Person]</p>
<h2>Kontakt</h2>
<p>E-Mail: [rsr_mail art="allgemein"]</p>
<h2>Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV</h2>
<p>[Name, Anschrift]</p>
<h2>Haftung für Links</h2>
<p>Unsere Seiten enthalten Links zu Websites Dritter. Für deren Inhalte sind ausschließlich deren Betreiber verantwortlich.</p>
<h2>Logo, Schrift und Karte</h2>
<p>Logo: Regionsschülerrat Hannover. Schrift: Barlow von Jeremy Tribby, SIL Open Font License.</p>
<p>Karte im Schulverzeichnis: Grenzen der Region Hannover und ihrer Städte und Gemeinden aus den Verwaltungsgrenzen der Overture Maps Foundation, die auf OpenStreetMap beruhen. © OpenStreetMap-Mitwirkende, Overture Maps Foundation, Lizenz: <a href="https://opendatacommons.org/licenses/odbl/1-0/">Open Database License (ODbL) 1.0</a>. Wir haben die Grenzen vereinfacht und als Grafik aufbereitet.</p>
<h2>Bildnachweise</h2>
<p>Die Fotos stammen von Wikimedia Commons. Sie stehen unter freien Lizenzen; bei Creative-Commons-Lizenzen mit „BY“ nennen wir die Urheberinnen und Urheber.</p>
[rsr_bildnachweise]`,
  },
  {
    slug: 'datenschutz', titel: 'Datenschutzerklärung', kicker: 'Rechtliches', layout: 'standard',
    inhalt: `
<p class="hinweis">Entwurf. Vor Veröffentlichung von der oder dem Datenschutzbeauftragten prüfen lassen.</p>
<h2>Das Wichtigste in Kürze</h2>
<ul>
  <li>Diese Homepage setzt keine Cookies zu Werbe- oder Analysezwecken und nutzt kein Tracking.</li>
  <li>Schriften liegen auf unserem Server. Es werden keine Daten an Google oder andere Anbieter übertragen.</li>
  <li>Die Karte im Schulverzeichnis ist eine Grafik von unserem eigenen Server. Sie lädt nichts von anderen Anbietern.</li>
  <li>Personen erscheinen nur mit dokumentierter Einwilligung, unter 16 Jahren zusätzlich der Erziehungsberechtigten.</li>
</ul>
<h2>Verantwortliche Stelle</h2>
<p>[rsr_anschrift]<br>E-Mail: [rsr_mail art="datenschutz"]</p>
<h2>Aufruf der Website</h2>
<p>Beim Aufruf verarbeitet der Webserver technisch notwendige Daten (IP-Adresse, Zeitpunkt, aufgerufene Seite, Browser). Rechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO. Die Server-Protokolle werden nach [7] Tagen gelöscht.</p>
<h2>Karte im Schulverzeichnis</h2>
<p>Die Karte der Mitgliedsschulen erzeugen wir auf unserem eigenen Server als Grafik. Beim Anzeigen werden keine Daten an Kartendienste oder andere Dritte übertragen. Die Kartengrundlage stammt aus OpenStreetMap-Daten (siehe Impressum).</p>
<h2>Personen auf dieser Website</h2>
<p>Namen und Fotos von Delegierten und Vorstandsmitgliedern stammen aus dem RSR-System. Sie erscheinen nur mit dokumentierter Einwilligung. Ohne Einwilligung zeigen wir nur die Rolle. Eine Einwilligung lässt sich jederzeit im Selbstservice-Portal widerrufen; die Daten verschwinden dann bei der nächsten Aktualisierung von dieser Website. Nach Ende der Amtszeit löschen wir Namen nach [Frist].</p>
<h2>Kontaktformular und Anliegen</h2>
<p>Wenn Sie uns über ein Formular schreiben, speichern wir Ihre Angaben, um das Anliegen zu bearbeiten (Art. 6 Abs. 1 lit. e DSGVO bzw. lit. a). Anonyme Anliegen enthalten keinen Namen und keine E-Mail-Adresse. Wir löschen Nachrichten nach 12 Monaten. Zum Schutz vor Spam nutzen wir ein unsichtbares Feld und eine Zeitprüfung, keinen Dienst von Dritten.</p>
<h2>Ihre Rechte</h2>
<p>Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch sowie das Recht, eine Einwilligung zu widerrufen. Sie können sich bei der Landesbeauftragten für den Datenschutz Niedersachsen beschweren.</p>`,
  },
  {
    slug: 'barrierefreiheit', titel: 'Erklärung zur Barrierefreiheit', kicker: 'Rechtliches', layout: 'standard',
    inhalt: `
<p class="hinweis">Entwurf. Stand und Prüfergebnis nach dem Test vor Veröffentlichung eintragen.</p>
<p>Der Regionsschülerrat Hannover ist bemüht, seine Website barrierefrei zugänglich zu machen. Grundlage sind die Barrierefreie-Informationstechnik-Verordnung (BITV 2.0) und die WCAG 2.1 auf Stufe AA.</p>
<h2>Stand der Vereinbarkeit</h2>
<p>Diese Website ist [vollständig / teilweise] mit den Anforderungen vereinbar. Geprüft wurde am [Datum] mit automatischen Tests (axe) sowie mit Tastatur und Screenreader.</p>
<h2>Was wir umgesetzt haben</h2>
<ul>
  <li>Alle Funktionen sind mit der Tastatur bedienbar, der Fokus ist sichtbar.</li>
  <li>Texte erreichen mindestens ein Kontrastverhältnis von 4,5:1.</li>
  <li>Die Karte im Schulverzeichnis hat eine gleichwertige Tabelle. Jeder Punkt auf der Karte ist ein Link zur Zeile der Schule in der Tabelle; gemeldete und nicht gemeldete Schulen unterscheiden sich in der Form, nicht nur in der Farbe.</li>
  <li>Über uns und Mitmachen gibt es in <a href="/leichte-sprache/">Leichter Sprache</a>.</li>
</ul>
<h2>Nicht barrierefreie Inhalte</h2>
<p>[Ältere PDF-Dokumente sind möglicherweise nicht vollständig barrierefrei.]</p>
<h2>Barriere melden</h2>
<p>Ist Ihnen eine Barriere aufgefallen? Schreiben Sie an [rsr_mail art="allgemein"]. Wir antworten innerhalb von zwei Wochen.</p>
<h2>Schlichtungsverfahren</h2>
<p>Erhalten Sie keine zufriedenstellende Antwort, können Sie sich an die Schlichtungsstelle nach dem Niedersächsischen Behindertengleichstellungsgesetz wenden. [Kontaktdaten der Schlichtungsstelle]</p>`,
  },
];

/* Bereichs-Module (shared/inhalte/*.mjs): Seiten mit gleichem slug ersetzen die
   Platzhalter oben, neue slugs werden angehängt. */
const modulSeiten = [termine, zugaenge, mitmachen, presse].flatMap((m) => m.seiten || []);
const ersatz = new Map(modulSeiten.map((x) => [x.slug, x]));
export const seiten = [
  ...basisSeiten.map((x) => ersatz.get(x.slug) ?? x),
  ...modulSeiten.filter((x) => !basisSeiten.some((b) => b.slug === x.slug)),
];
