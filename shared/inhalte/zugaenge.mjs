/*
 * Seiten des Bereichs „zugaenge“. Gleicher slug wie ein Platzhalter in
 * shared/inhalte.mjs ersetzt diesen; neue slugs werden angehängt.
 * Felder wie dort: slug, titel, kicker, lead, layout, inhalt (HTML mit [rsr_…]-Shortcodes), optional foto, klasse, lang.
 *
 * Z7 Schul-Eintragung („Sie“), Z2 Wer vertritt meine Schule? („du“), Z9 Check-in („du“).
 * Codes werden nie auf der Homepage eingegeben; die Buttons führen ins RSR-System.
 */
export const seiten = [
  /* ------------------------------------------------------------------ */
  {
    slug: 'schul-eintragung', titel: 'Schul-Eintragung', kicker: 'Für Schulen', layout: 'standard',
    lead: 'So melden Schulen ihre Delegierten für die Wahlperiode [rsr_wahlperiode]: in vier Schritten, mit dem Schul-Code im RSR-System.',
    beschreibung: 'Schulen in der Region Hannover melden ihre Delegierten für den Regionsschülerrat mit dem Schul-Code im RSR-System. Frist, Ablauf, benötigte Angaben und Fragen.',
    inhalt: `
<h2 class="sr-only">Frist und Einstieg</h2>
<p>Jede weiterführende Schule in der Region Hannover meldet die Delegierten, die ihr Schülerrat gewählt hat, an den Regionsschülerrat Hannover. Die Meldung übernimmt die SV-Lehrkraft oder die Schulleitung. Sie dauert etwa zehn Minuten.</p>
[rsr_zugang_frist pfad="schul-eintragung" text="Zur Schul-Eintragung im RSR-System"]

<h2>So läuft die Meldung</h2>
<ol class="schritte">
  <li><div>
    <h3>Schülerrat wählt die Delegierten</h3>
    <p>Der Schülerrat Ihrer Schule wählt zu Beginn des Schuljahres die Delegierten und ihre Stellvertretungen für den RSR. Wie viele es sind, regelt unsere <a href="/dokumente/geschaeftsordnung.pdf">Geschäftsordnung</a>.</p>
  </div></li>
  <li><div>
    <h3>Schul-Code bereithalten</h3>
    <p>Den Schul-Code hat Ihre Schule per Post vom RSR erhalten, adressiert an die Schulleitung. Er gilt für die ganze Wahlperiode.</p>
  </div></li>
  <li><div>
    <h3>Im RSR-System eintragen</h3>
    <p>Öffnen Sie die Schul-Eintragung im RSR-System, geben Sie dort den Schul-Code ein und tragen Sie die Delegierten ein. Auf dieser Homepage gibt es bewusst kein Feld für den Code.</p>
  </div></li>
  <li><div>
    <h3>Delegierte bekommen eine E-Mail</h3>
    <p>Jede eingetragene Person erhält eine E-Mail mit dem Link zum Selbstservice-Portal. Dort prüft sie ihre Daten und entscheidet, ob ihr Name auf der Homepage erscheinen darf.</p>
  </div></li>
</ol>

<h2>Diese Angaben brauchen Sie</h2>
<ul>
  <li>Vorname und Name jeder und jedes Delegierten</li>
  <li>Klasse oder Jahrgang</li>
  <li>E-Mail-Adresse der oder des Delegierten (für den Portal-Link)</li>
  <li>ob eine Einwilligung zur Veröffentlichung des Vornamens vorliegt; bei Schülerinnen und Schülern unter 16 Jahren zusätzlich die Einwilligung der Eltern</li>
</ul>
<div class="hinweis hinweis--info">
  <p class="hinweis__titel">Nur im RSR-System</p>
  <p>Diese Angaben tragen Sie ausschließlich im RSR-System ein, nicht auf dieser Homepage und nicht per E-Mail. Öffentlich erscheint nur, was die Delegierten freigeben: ohne Einwilligung nur die Rolle, nie Klasse oder E-Mail-Adresse.</p>
</div>
<p><a class="btn btn--rahmen" href="/dokumente/zugaenge-infoblatt-schulen.pdf" download>Infoblatt für Schulen (PDF, 1 Seite)</a></p>

<h2>Häufige Fragen</h2>
<div class="faq">
  <details><summary>Wir finden den Schul-Code nicht mehr.</summary><div><p>Schreiben Sie an [rsr_mail art="schulen"], bitte von der Dienstadresse der Schule. Wir schicken den Code erneut per Post an die Schulleitung. Aus Sicherheitsgründen versenden wir Codes nicht per E-Mail oder Telefon.</p></div></details>
  <details><summary>Wir schaffen die Frist nicht. Gibt es eine Verlängerung?</summary><div><p>Melden Sie sich vor Ablauf der Frist unter [rsr_mail art="schulen"]. Wenn die Wahl im Schülerrat noch aussteht, verlängern wir die Frist für Ihre Schule in der Regel um zwei Wochen. Auch nach der Frist gemeldete Delegierte können an den Sitzungen teilnehmen.</p></div></details>
  <details><summary>Eine Delegierte wechselt die Schule oder tritt zurück. Was tun?</summary><div><p>Tragen Sie die Änderung mit demselben Schul-Code im RSR-System ein. Das geht während der ganzen Wahlperiode. Die bisherige Person wird ausgetragen, die neue erhält eine E-Mail mit dem Portal-Link.</p></div></details>
  <details><summary>Was passiert mit den Daten?</summary><div><p>Der RSR nutzt die Angaben, um zu Sitzungen einzuladen und die Delegierten zu erreichen. Auf der Homepage erscheint der Vorname nur mit Einwilligung, sonst nur die Rolle. Nach Ende der Amtszeit löschen wir die Daten nach den Fristen in unserer <a href="/datenschutz/">Datenschutzerklärung</a>.</p></div></details>
</div>

<h2>Ihre Schule hat schon gemeldet?</h2>
<div class="kachel kachel--link">
  <h3><a class="kachel__ziel" href="/schulen/">Stand im Schulverzeichnis prüfen</a></h3>
  <p>Im Schulverzeichnis sehen Sie für jede Mitgliedsschule, ob für die Wahlperiode [rsr_wahlperiode] schon Delegierte gemeldet sind. Die Angabe aktualisiert sich automatisch nach der Eintragung.</p>
</div>

<h2>Kontakt für Schulen</h2>
<p>Fragen zur Schul-Eintragung beantworten wir unter [rsr_mail art="schulen"], in der Regel innerhalb von zwei Werktagen.</p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'wer-vertritt-meine-schule', titel: 'Wer vertritt meine Schule?', kicker: 'Delegierte', layout: 'standard',
    lead: 'Such deine Schule und sieh, wer sie in der Wahlperiode [rsr_wahlperiode] im Regionsschülerrat Hannover vertritt.',
    beschreibung: 'Die Delegierten jeder Schule im Regionsschülerrat Hannover, mit Rolle und Amtszeit. Namen nur mit Einwilligung.',
    inhalt: `
<h2 class="sr-only">Schule auswählen</h2>
[rsr_wer_vertritt]
<div class="kachel zg-warum">
  <h3>Warum stehen nicht überall Namen?</h3>
  <p>Viele Delegierte sind minderjährig. Ihren Vornamen zeigen wir nur, wenn sie zugestimmt haben, unter 16 Jahren auch ihre Eltern. Ohne Zustimmung siehst du nur die Rolle. Deine Schule fehlt oder es stimmt etwas nicht? Dann hilft dir deine SV weiter.</p>
  <p class="kachel__link"><a href="/schulen/">Alle Schulen im Schulverzeichnis</a></p>
</div>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'check-in', titel: 'Check-in zur Sitzung', kicker: 'Für Delegierte', layout: 'standard',
    lead: 'Bei Vollversammlungen meldest du dich mit deinem persönlichen QR-Code an. Das dauert wenige Sekunden.',
    beschreibung: 'So funktioniert der Check-in zu Sitzungen des Regionsschülerrats Hannover: QR-Code aus der Einladung, Check-in im RSR-System, Anwesenheitsliste ohne Smartphone.',
    inhalt: `
<h2>So funktioniert der Check-in</h2>
<div class="zg-checkin">
  <ol class="schritte">
    <li><div>
      <h3>QR-Code scannen</h3>
      <p>Den QR-Code findest du in deiner Einladung, als E-Mail oder im Selbstservice-Portal. Er hängt auch am Eingang des Sitzungsraums.</p>
    </div></li>
    <li><div>
      <h3>Im RSR-System bestätigen</h3>
      <p>Der Code öffnet den Check-in im RSR-System. Dein Code gehört nur dir. Gib ihn nicht weiter und check nicht für andere ein.</p>
    </div></li>
    <li><div>
      <h3>Fertig</h3>
      <p>Du siehst eine Bestätigung. Damit zählst du für die Beschlussfähigkeit und bekommst später deine Teilnahmebescheinigung.</p>
    </div></li>
  </ol>
  [rsr_zugang_qr]
</div>

<h2>Zum Check-in</h2>
<p>Hast du den QR-Code gerade nicht zur Hand? Dann öffne den Check-in direkt und melde dich dort an.</p>
[rsr_zugang_button pfad="check-in" text="Zum Check-in im RSR-System" hinweis="Der Button öffnet das RSR-System. Deinen Code gibst du nur dort ein, nie auf dieser Homepage."]

<h2>Kein Smartphone dabei?</h2>
<p>Kein Problem. Am Eingang liegt eine Anwesenheitsliste. Trag dich dort ein; das Sitzungsteam überträgt die Liste ins RSR-System. Bring bitte deinen Schülerausweis mit.</p>

<h2>Nächste Vollversammlung</h2>
[rsr_zugang_naechste_sitzung]

<h2>Häufige Fragen</h2>
<div class="faq">
  <details><summary>Mein Code funktioniert nicht.</summary><div><p>Sprich das Sitzungsteam am Eingang an. Es kann dich auch ohne Code einchecken. Vorher kannst du im <a href="/rsr-portal">Selbstservice-Portal</a> prüfen, ob deine Daten stimmen.</p></div></details>
  <details><summary>Ich bin Stellvertretung. Kann ich einchecken?</summary><div><p>Ja. Wenn du für eine Delegierte oder einen Delegierten deiner Schule einspringst, checkst du mit deinem eigenen Code ein. Das RSR-System erkennt, dass du stimmberechtigt bist.</p></div></details>
  <details><summary>Wird gespeichert, wann ich komme und gehe?</summary><div><p>Gespeichert wird nur, dass du an der Sitzung teilgenommen hast. Das brauchen wir für Beschlussfähigkeit, Fahrtkosten und Bescheinigungen. Mehr dazu in der <a href="/datenschutz/">Datenschutzerklärung</a>.</p></div></details>
</div>`,
  },
];
