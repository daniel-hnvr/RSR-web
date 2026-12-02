/*
 * Seiten des Bereichs „mitmachen“: W3 Wissen für SVen, W4 Positionen,
 * W5 Veranstaltungen, W6 Newsletter. Reine WordPress-Funktionen (kein Sync).
 * Gleicher slug wie ein Platzhalter in shared/inhalte.mjs ersetzt diesen; neue slugs werden angehängt.
 *
 * Ansprache: wissen, veranstaltungen, newsletter „du“; positionen und position-* „Sie“.
 * brotkrumen: [[href, text]] für Unterseiten mit flachem slug (nur Prototyp; WordPress nutzt Elternseiten).
 * nurPrototyp: Detailseiten der Beispiel-Veranstaltungen. In WordPress sind Veranstaltungen ein
 *   eigener Inhaltstyp (rsr_veranstaltung) mit derselben Adresse /veranstaltung-<slug>/.
 */
import { readFileSync } from 'node:fs';

const veranstaltungen = JSON.parse(readFileSync(new URL('../data/beispiel/mitmachen-veranstaltungen.json', import.meta.url), 'utf8'));

/* Positionen: eine Quelle für Übersicht und Themenseiten */
const positionen = [
  {
    slug: 'position-schuelerbefoerderung', thema: 'Mobilität', titel: 'Schülerbeförderung',
    status: 'beschlossen', beschluss: 'b-2026-07', beschlussTitel: 'Busverbindungen nach der 8. Stunde', datum: '27. November 2026',
    kurz: 'Busse auch nach der 8. Stunde, damit Ganztag und AGs nicht am Fahrplan scheitern.',
    lead: 'Wer bis zur 8. oder 9. Stunde Unterricht hat, muss auch danach nach Hause kommen. Der Regionsschülerrat Hannover fordert passende Busverbindungen in der ganzen Region.',
    lage: 'Die Vollversammlung des RSR hat am 27. November 2026 beschlossen, sich für Busverbindungen nach der 8. Unterrichtsstunde an allen weiterführenden Schulen der Region einzusetzen. Anlass waren zahlreiche Anliegen aus Schulen im Umland, an denen nach 15 Uhr über eine Stunde lang kein Bus fährt.',
    forderungen: [
      'An jedem Schultag mindestens eine Abfahrt innerhalb von 20 Minuten nach Ende der 8. Stunde an jeder weiterführenden Schule.',
      'Fahrpläne werden mit den Schulen abgestimmt, bevor sie sich ändern, nicht danach.',
      'Schülervertretungen können Lücken im Fahrplan an einer festen Stelle bei der Region melden.',
    ],
    zeitleiste: [
      ['September 2026', 'Umfrage unter den Delegierten: Fahrplanlücken an 23 Schulen gemeldet (Beispielzahl).'],
      ['27. November 2026', 'Beschluss der Vollversammlung.'],
      ['Dezember 2026', 'Übergabe der Forderungen an die Region Hannover als Aufgabenträger des Nahverkehrs.', true],
      ['Frühjahr 2027', 'Gespräch mit der Region zum Fahrplanwechsel.'],
    ],
  },
  {
    slug: 'position-wlan', thema: 'Digitalisierung', titel: 'WLAN in allen Klassenräumen',
    status: 'in Beratung', beschluss: 'b-2026-03', beschlussTitel: 'WLAN in allen Klassenräumen bis 2028', datum: '3. Juni 2026',
    kurz: 'Stabiles WLAN in jedem Klassenraum bis 2028, nicht nur im Lehrerzimmer.',
    lead: 'Digitale Bildung braucht ein Netz, das im Unterricht funktioniert. Der Regionsschülerrat Hannover fordert WLAN in allen Klassenräumen bis 2028.',
    lage: 'Die Vollversammlung hat am 3. Juni 2026 beschlossen, dass sich der RSR bei den Schulträgern in der Region für leistungsfähiges WLAN in allen Klassenräumen bis Ende 2028 einsetzt. Die Schulträger beraten derzeit über ihre Haushalte und Förderanträge.',
    forderungen: [
      'WLAN in jedem Klassen- und Fachraum, ausgelegt auf eine ganze Klasse gleichzeitig.',
      'Ein verbindlicher Zeitplan je Schulträger, öffentlich einsehbar.',
      'Ansprechpersonen für Störungen an jeder Schule, damit Probleme nicht wochenlang liegen bleiben.',
    ],
    zeitleiste: [
      ['3. Juni 2026', 'Beschluss der Vollversammlung.'],
      ['Herbst 2026', 'Schreiben an alle Schulträger in der Region, Antworten von 14 Trägern (Beispielzahl).'],
      ['Winter 2026/2027', 'Beratung in den Haushalten der Schulträger.', true],
      ['Ende 2028', 'Ziel: WLAN in allen Klassenräumen.'],
    ],
  },
  {
    slug: 'position-klimaschutz', thema: 'Klima', titel: 'Klimaschutz an Schulen',
    status: 'umgesetzt', beschluss: 'b-2025-11', beschlussTitel: 'Klimaschutz-Schulgipfel jährlich', datum: '20. November 2025',
    kurz: 'Ein jährlicher Klimaschutz-Schulgipfel mit Region und Schulträgern.',
    lead: 'Schulen in der Region haben viele gute Klimaschutz-Ideen. Der Regionsschülerrat Hannover bringt sie einmal im Jahr mit Region und Schulträgern an einen Tisch.',
    lage: 'Die Vollversammlung hat am 20. November 2025 beschlossen, jährlich einen Klimaschutz-Schulgipfel zu veranstalten. Der erste Gipfel hat im Frühjahr 2026 stattgefunden, der nächste ist geplant.',
    forderungen: [
      'Ein fester jährlicher Termin, zu dem Region und Schulträger Rückmeldung zu den Vorschlägen der Schulen geben.',
      'Energiedaten der Schulgebäude werden den Schulen zugänglich gemacht.',
      'Schulen, die Klimaschutz-Projekte umsetzen, werden dabei unterstützt.',
    ],
    zeitleiste: [
      ['20. November 2025', 'Beschluss der Vollversammlung.'],
      ['Frühjahr 2026', 'Erster Klimaschutz-Schulgipfel.'],
      ['18. März 2027', 'Zweiter Klimaschutz-Schulgipfel, Anmeldung unter Veranstaltungen.', true],
    ],
  },
];

const statusHtml = (s) => `<span class="mm-status mm-status--${s.toLowerCase().replace(/\s+/g, '-')}"><span class="sr-only">Status: </span>${s}</span>`;

const positionSeite = (p) => ({
  slug: p.slug, titel: p.titel, kicker: `Position · ${p.thema}`, layout: 'standard',
  brotkrumen: [['/positionen/', 'Positionen']],
  lead: p.lead,
  inhalt: `
<p class="mm-positionskopf">${statusHtml(p.status)} <span class="meta">Thema: ${p.thema}</span></p>
<h2>Beschlusslage</h2>
<p>${p.lage}</p>
<p><a href="/beschluss-${p.beschluss}/">Zum Beschluss „${p.beschlussTitel}“ vom ${p.datum}</a></p>
<h2>Was wir fordern</h2>
<ul>
${p.forderungen.map((f) => `  <li>${f}</li>`).join('\n')}
</ul>
<h2>Stand und Zeitplan</h2>
<p>Aktueller Stand: <strong>${p.status}</strong>.</p>
<ol class="mm-zeitleiste">
${p.zeitleiste.map(([w, t, jetzt]) => `  <li${jetzt ? ' class="ist-aktuell"' : ''}><p class="mm-zeitleiste__wann">${w}${jetzt ? ' <span class="tag">Aktueller Schritt</span>' : ''}</p><p>${t}</p></li>`).join('\n')}
</ol>
<h2>Kontakt</h2>
<p>Fragen zu dieser Position beantwortet der Vorstand unter [rsr_mail art="vorstand"]. Für Medienanfragen nutzen Sie bitte [rsr_mail art="presse"].</p>
<p><a href="/positionen/">Alle Positionen</a></p>`,
});

const leitfadenKopf = [['/wissen/', 'Wissen für SVen']];

export const seiten = [
  /* ------------------------------------------------------------ W3 */
  {
    slug: 'wissen', titel: 'Wissen für SVen', kicker: 'Leitfäden und Vorlagen', layout: 'standard',
    lead: 'Leitfäden, Vorlagen und Antworten zu deinen Rechten: für Schulsprecherinnen und Schulsprecher und alle, die in der Schülervertretung mitmachen.',
    inhalt: `
<h2>Leitfäden</h2>
<p>Schritt für Schritt erklärt, aus der Praxis von Schülervertretungen in der Region.</p>
<div class="grid grid--2 mm-kacheln">
  <div class="kachel kachel--link">
    <span class="label">Leitfaden</span>
    <h3><a class="kachel__ziel" href="/wissen-erste-sitzung/">Deine erste Schülerratssitzung</a></h3>
    <p>Von der Einladung über die Tagesordnung bis zum Protokoll.</p>
  </div>
  <div class="kachel kachel--link">
    <span class="label">Leitfaden</span>
    <h3><a class="kachel__ziel" href="/wissen-antraege/">Anträge schreiben</a></h3>
    <p>Wie aus einer Idee ein Antrag wird, dem andere zustimmen können.</p>
  </div>
  <div class="kachel">
    <span class="label">Leitfaden folgt</span>
    <h3>Mitwirkung in der Gesamtkonferenz</h3>
    <p>Schülervertreterinnen und Schülervertreter sind Mitglieder der Gesamtkonferenz. Bereitet euch vorher im Schülerrat vor: Lest die Tagesordnung, sprecht eure Position ab und stellt eigene Anträge rechtzeitig. Ein ausführlicher Leitfaden folgt.</p>
  </div>
</div>

<h2>Vorlagen zum Herunterladen</h2>
<p>Die Vorlagen sind Platzhalter im PDF-Format. Pass sie an deine Schule und eure Geschäftsordnung an.</p>
<ul class="liste mm-downloads">
  <li><h3><a href="/dokumente/mitmachen-vorlage-einladung.pdf">Einladung zur Schülerratssitzung</a></h3><p class="meta">PDF, 1 Seite, Vorlage (Platzhalter)</p><p>Mit vorläufiger Tagesordnung und Antragsfrist.</p></li>
  <li><h3><a href="/dokumente/mitmachen-vorlage-protokoll.pdf">Protokoll</a></h3><p class="meta">PDF, 1 Seite, Vorlage (Platzhalter)</p><p>Mit Anwesenheit, Beschlüssen, Abstimmungsergebnissen und Aufgaben.</p></li>
  <li><h3><a href="/dokumente/mitmachen-vorlage-antrag.pdf">Antrag</a></h3><p class="meta">PDF, 1 Seite, Vorlage (Platzhalter)</p><p>Mit Antragstext, Begründung und weiterem Vorgehen.</p></li>
</ul>

<h2>Häufige Fragen zu Schülerrechten</h2>
<div class="hinweis">
  <p class="hinweis__titel">Beispieltext, vor Veröffentlichung prüfen</p>
  <p>Die Antworten sind allgemein gehalten und ersetzen keine Rechtsberatung. Maßgeblich sind das Niedersächsische Schulgesetz (NSchG), die Wahlordnung für Schülervertretungen und die Geschäftsordnung deiner Schule. Im Zweifel frag deine SV-Lehrkraft, die Schulleitung oder uns.</p>
</div>
<div class="faq">
  <details><summary>Was darf die Schülervertretung?</summary><div><p>Die Schülervertretung vertritt die Interessen der Schülerinnen und Schüler gegenüber Schulleitung, Lehrkräften und Konferenzen. Sie kann sich eigene Themen setzen, Veranstaltungen planen und eigene Vorschläge in die Gremien der Schule einbringen. Grundlage ist das Niedersächsische Schulgesetz.</p></div></details>
  <details><summary>Wer sitzt im Schülerrat?</summary><div><p>In der Regel die Klassensprecherinnen und Klassensprecher und in der Oberstufe die gewählten Vertretungen der Jahrgänge. Der Schülerrat wählt die Schulsprecherin oder den Schulsprecher. Wie genau gewählt wird, regelt die Wahlordnung für Schülervertretungen.</p></div></details>
  <details><summary>Dürfen wir uns während der Unterrichtszeit treffen?</summary><div><p>Sitzungen der Schülervertretung sind in einem gewissen Umfang auch während der Unterrichtszeit möglich. Die Einzelheiten sprecht ihr am besten mit der Schulleitung ab und haltet sie fest, zum Beispiel in eurer Geschäftsordnung.</p></div></details>
  <details><summary>Haben wir eine Stimme in der Gesamtkonferenz?</summary><div><p>Ja. Schülervertreterinnen und Schülervertreter sind stimmberechtigte Mitglieder der Gesamtkonferenz und weiterer Gremien wie Fachkonferenzen und Schulvorstand. Wie viele Sitze es gibt, hängt von der Größe der Schule ab. Bei einzelnen Themen, etwa Zeugnis- und Versetzungsfragen, gelten Ausnahmen.</p></div></details>
  <details><summary>Muss uns die Schulleitung informieren?</summary><div><p>Die Schülervertretung hat ein Recht auf Information über Angelegenheiten der Schule, die die Schülerinnen und Schüler betreffen. Fragt konkret nach und bittet um Unterlagen rechtzeitig vor Konferenzen.</p></div></details>
  <details><summary>Wer unterstützt uns?</summary><div><p>Ihr könnt eine Lehrkraft eures Vertrauens als Beratung wählen, oft SV-Lehrkraft genannt. Außerdem helfen der Regionsschülerrat Hannover und der Landesschülerrat Niedersachsen mit Informationen und Seminaren.</p></div></details>
</div>

<h2>Frage nicht dabei?</h2>
<p>Schreib uns an [rsr_mail art="vorstand"] oder komm zu einem unserer <a href="/veranstaltungen/">Seminare</a>.</p>`,
  },
  {
    slug: 'wissen-erste-sitzung', titel: 'Deine erste Schülerratssitzung', kicker: 'Leitfaden', layout: 'standard',
    brotkrumen: leitfadenKopf,
    lead: 'So bereitest du die erste Sitzung des Schülerrats vor, leitest sie und sorgst dafür, dass danach etwas passiert.',
    inhalt: `
<h2>Vor der Sitzung</h2>
<ol class="schritte">
  <li><div><h3>Termin und Raum klären</h3><p>Sprich den Termin mit der Schulleitung und deiner SV-Lehrkraft ab. Such einen Raum, in den alle passen.</p></div></li>
  <li><div><h3>Tagesordnung aufstellen</h3><p>Sammle Themen: Was liegt an, was haben Klassen gemeldet? Am Anfang stehen Begrüßung, Beschlussfähigkeit und Tagesordnung, am Ende Verschiedenes.</p></div></li>
  <li><div><h3>Rechtzeitig einladen</h3><p>Schick die Einladung mit Tagesordnung an alle Mitglieder des Schülerrats. Welche Frist gilt, steht in eurer Geschäftsordnung. Unsere <a href="/dokumente/mitmachen-vorlage-einladung.pdf">Vorlage für die Einladung</a> hilft dir dabei.</p></div></li>
  <li><div><h3>Aufgaben verteilen</h3><p>Lege fest, wer die Sitzung leitet, wer Protokoll schreibt und wer die Redeliste führt.</p></div></li>
</ol>

<h2>In der Sitzung</h2>
<ol class="schritte">
  <li><div><h3>Eröffnen</h3><p>Begrüße alle, stelle fest, wie viele stimmberechtigte Mitglieder da sind, und lass die Tagesordnung bestätigen.</p></div></li>
  <li><div><h3>Redeliste führen</h3><p>Wer etwas sagen will, meldet sich und kommt der Reihe nach dran. Achte darauf, dass nicht immer dieselben reden.</p></div></li>
  <li><div><h3>Klar abstimmen</h3><p>Lies vor jeder Abstimmung den genauen Text vor. Zähle Ja, Nein und Enthaltungen und sag das Ergebnis laut.</p></div></li>
  <li><div><h3>Pünktlich schließen</h3><p>Fasse am Ende zusammen, wer bis wann was erledigt.</p></div></li>
</ol>

<h2>Nach der Sitzung</h2>
<ol class="schritte">
  <li><div><h3>Protokoll verschicken</h3><p>Das Protokoll geht innerhalb einer Woche an alle. Nutze unsere <a href="/dokumente/mitmachen-vorlage-protokoll.pdf">Vorlage für das Protokoll</a>.</p></div></li>
  <li><div><h3>Ergebnisse in die Klassen bringen</h3><p>Die Klassensprecherinnen und Klassensprecher berichten in ihren Klassen. Häng die Beschlüsse am SV-Brett aus.</p></div></li>
  <li><div><h3>Dranbleiben</h3><p>Prüf vor der nächsten Sitzung, ob die Aufgaben erledigt sind, und setz offene Punkte wieder auf die Tagesordnung.</p></div></li>
</ol>
<p><a href="/wissen/">Zurück zu Wissen für SVen</a></p>`,
  },
  {
    slug: 'wissen-antraege', titel: 'Anträge schreiben', kicker: 'Leitfaden', layout: 'standard',
    brotkrumen: leitfadenKopf,
    lead: 'Ein guter Antrag sagt genau, was passieren soll, und erklärt, warum. So schreibst du einen, dem andere zustimmen können.',
    inhalt: `
<h2>Schritt für Schritt</h2>
<ol class="schritte">
  <li><div><h3>Ziel klären</h3><p>Was genau soll sich ändern? Schreib es in einem Satz auf. „Mehr Mülleimer“ ist zu ungenau, „Zwei zusätzliche Mülleimer auf dem Schulhof bis zu den Osterferien“ ist klar.</p></div></li>
  <li><div><h3>Das richtige Gremium finden</h3><p>Manches entscheidet der Schülerrat selbst, anderes die Gesamtkonferenz, der Schulvorstand oder der Schulträger. Frag im Zweifel deine SV-Lehrkraft.</p></div></li>
  <li><div><h3>Antragstext schreiben</h3><p>Beginne mit „Der Schülerrat möge beschließen:“ und schreib dann, was passieren soll, wer handeln soll und bis wann.</p></div></li>
  <li><div><h3>Begründen</h3><p>Erkläre kurz, warum der Antrag nötig ist. Fakten helfen: Wie viele sind betroffen? Was kostet es, wer könnte es bezahlen?</p></div></li>
  <li><div><h3>Unterstützung suchen</h3><p>Sprich vorher mit anderen. Wer schon vor der Sitzung überzeugt ist, stimmt eher zu und hilft bei Fragen.</p></div></li>
  <li><div><h3>Rechtzeitig einreichen</h3><p>Reich den Antrag vor der Antragsfrist ein, damit er auf die Tagesordnung kommt. Unsere <a href="/dokumente/mitmachen-vorlage-antrag.pdf">Vorlage für Anträge</a> hat alle Teile schon drin.</p></div></li>
</ol>

<h2>In der Sitzung</h2>
<ul>
  <li>Stell den Antrag kurz vor, in höchstens zwei Minuten.</li>
  <li>Hör dir Gegenargumente an. Änderungsanträge sind normal und oft eine Chance, mehr Zustimmung zu bekommen.</li>
  <li>Achte darauf, dass vor der Abstimmung der endgültige Text vorgelesen wird.</li>
</ul>

<h2>Nach dem Beschluss</h2>
<p>Ein Beschluss ist erst der Anfang. Schreib auf, wer ihn weitergibt, zum Beispiel an die Gesamtkonferenz oder die Schulleitung, und frag nach einigen Wochen nach dem Stand.</p>
<p>Betrifft dein Thema viele Schulen in der Region? Dann schick es als <a href="/anliegen/">Anliegen an den RSR</a>.</p>
<p><a href="/wissen/">Zurück zu Wissen für SVen</a></p>`,
  },

  /* ------------------------------------------------------------ W4 */
  {
    slug: 'positionen', titel: 'Positionen', kicker: 'Wofür wir stehen', layout: 'standard',
    lead: 'Die Positionen des Regionsschülerrats Hannover beruhen auf Beschlüssen der Vollversammlung. Hier sehen Sie je Thema, was wir fordern und wie weit die Umsetzung ist.',
    inhalt: `
<h2 class="sr-only">Themen</h2>
<p>Jede Position verweist auf den zugrunde liegenden Beschluss im <a href="/beschluesse/">Beschlussarchiv</a>. Der Status zeigt, wie weit ein Thema ist:</p>
<ul class="mm-legende">
  <li>${statusHtml('beschlossen')} Die Vollversammlung hat die Position beschlossen, Gespräche beginnen.</li>
  <li>${statusHtml('in Beratung')} Zuständige Stellen beraten über unsere Forderungen.</li>
  <li>${statusHtml('umgesetzt')} Die Forderung ist umgesetzt, wir verfolgen die Wirkung.</li>
</ul>
<div class="grid grid--2 mm-kacheln mm-positionen">
${positionen.map((p) => `  <div class="kachel kachel--link">
    <span class="label">${p.thema}</span>
    <h3><a class="kachel__ziel" href="/${p.slug}/">${p.titel}</a></h3>
    <p>${p.kurz}</p>
    <p class="mm-kachelfuss">${statusHtml(p.status)} <span class="meta">Beschluss vom ${p.datum}</span></p>
  </div>`).join('\n')}
</div>
<h2>Direkt zu den Beschlüssen</h2>
<ul>
${positionen.map((p) => `  <li><a href="/beschluss-${p.beschluss}/">${p.beschlussTitel}</a> (${p.datum})</li>`).join('\n')}
</ul>
<h2>Kontakt</h2>
<p>Für Gespräche über unsere Positionen erreichen Sie den Vorstand unter [rsr_mail art="vorstand"], Medien wenden sich an [rsr_mail art="presse"].</p>`,
  },
  ...positionen.map(positionSeite),

  /* ------------------------------------------------------------ W5 */
  {
    slug: 'veranstaltungen', titel: 'Veranstaltungen', kicker: 'Seminare und Aktionen', layout: 'standard',
    lead: 'Seminare, Workshops und Aktionen des RSR außerhalb der Sitzungen. Melde dich direkt hier an.',
    inhalt: `
<h2>Nächste Termine</h2>
[rsr_veranstaltungen]
<h2>Gut zu wissen</h2>
<div class="faq">
  <details><summary>Kostet die Teilnahme etwas?</summary><div><p>Nein. Unsere Veranstaltungen sind kostenlos. Fahrtkosten erstatten wir nach unserer Geschäftsordnung.</p></div></details>
  <details><summary>Ich bin unter 16. Darf ich mitmachen?</summary><div><p>Ja. Du brauchst dafür das Einverständnis deiner Eltern. Die <a href="/dokumente/mitmachen-vorlage-einverstaendnis.pdf">Vorlage für das Einverständnis</a> (PDF) lässt du unterschreiben und gibst sie bei der Veranstaltung ab.</p></div></details>
  <details><summary>Bekomme ich dafür frei?</summary><div><p>Liegt eine Veranstaltung in der Unterrichtszeit, sprich vorher mit deiner Schule. Wir stellen dir gern eine Teilnahmebescheinigung aus.</p></div></details>
  <details><summary>Was passiert mit meinen Angaben?</summary><div><p>Wir nutzen sie nur, um die Veranstaltung zu organisieren, und löschen sie 30 Tage danach. Mehr in der <a href="/datenschutz/">Datenschutzerklärung</a>.</p></div></details>
</div>
<p style="margin-top:24px">Keine Veranstaltung mehr verpassen: <a href="/newsletter/">Newsletter abonnieren</a>.</p>`,
  },
  ...veranstaltungen.map((v) => ({
    slug: `veranstaltung-${v.slug}`, titel: v.titel, kicker: v.art, layout: 'standard', nurPrototyp: true,
    brotkrumen: [['/veranstaltungen/', 'Veranstaltungen']],
    lead: v.teaser,
    inhalt: `[rsr_veranstaltung slug="${v.slug}"]`,
  })),

  /* ------------------------------------------------------------ W6 */
  {
    slug: 'newsletter', titel: 'Newsletter', kicker: 'Immer informiert', layout: 'standard',
    lead: 'Neuigkeiten aus dem Regionsschülerrat Hannover per E-Mail, getrennt für Schulen und für Schülerinnen und Schüler. Etwa einmal im Monat, jederzeit abbestellbar.',
    inhalt: `
<h2>Zwei Newsletter zur Auswahl</h2>
<div class="grid grid--2 mm-kacheln">
  <div class="kachel">
    <span class="label">Für Schulen</span>
    <h3>SV-Lehrkräfte und Schulleitungen</h3>
    <p>Fristen für die Schul-Eintragung, Sitzungstermine, Beschlüsse mit Bedeutung für Schulen und Angebote für SV-Lehrkräfte.</p>
  </div>
  <div class="kachel">
    <span class="label">Für Schüler*innen</span>
    <h3>Schülerinnen und Schüler</h3>
    <p>Seminare und Aktionen, neue Leitfäden, Ergebnisse aus den Vollversammlungen und Wege zum Mitmachen.</p>
  </div>
</div>

<h2 id="anmelden">Anmelden</h2>
[rsr_newsletter_formular]

<h2>So funktioniert die Anmeldung</h2>
<p>Wir verwenden das Double-Opt-in-Verfahren. So stellen wir sicher, dass niemand eine fremde Adresse eintragen kann.</p>
<ol class="schritte">
  <li><div><h3>Formular absenden</h3><p>Du wählst einen oder beide Newsletter und gibst deine E-Mail-Adresse an.</p></div></li>
  <li><div><h3>Bestätigungsmail öffnen</h3><p>Du bekommst eine E-Mail mit einem Bestätigungslink. Erst wenn du darauf klickst, bist du angemeldet. Bestätigst du nicht innerhalb von 7 Tagen, löschen wir deine Adresse wieder.</p></div></li>
  <li><div><h3>Newsletter lesen, jederzeit abmelden</h3><p>In jeder Ausgabe steht ein Abmeldelink. Ein Klick genügt, dann löschen wir deine Adresse.</p></div></li>
</ol>

<h2>Datenschutz</h2>
<p>Wir speichern nur deine E-Mail-Adresse, die gewählten Newsletter und den Zeitpunkt der Bestätigung. Wir geben nichts weiter und messen nicht, ob du Mails öffnest. Mehr in der <a href="/datenschutz/">Datenschutzerklärung</a>.</p>
<p>Lieber ohne E-Mail? Alle Neuigkeiten stehen auch unter <a href="/aktuelles/">Aktuelles</a>.</p>`,
  },
];
