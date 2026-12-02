/*
 * Seiten des Bereichs „presse“. Gleicher slug wie ein Platzhalter in
 * shared/inhalte.mjs ersetzt diesen; neue slugs werden angehängt.
 * Felder wie dort: slug, titel, kicker, lead, layout, inhalt (HTML mit [rsr_…]-Shortcodes), optional foto, klasse, lang.
 *
 * W9 Pressebereich (/presse/), W8 englische Kernseiten (/en/, /en-about/,
 * /en-get-involved/, /en-contact/), Mitmachen in Leichter Sprache.
 */

/* ---------- Englische Seiten: Sprachwahl und Unternavigation ---------- */
const EN_SEITEN = [
  ['en', 'Overview'],
  ['en-about', 'About us'],
  ['en-get-involved', 'Get involved'],
  ['en-contact', 'Contact'],
];

/** Sprachwahl oben auf jeder englischen Seite: Unterseiten + Link zur deutschen Fassung. */
const sprachwahl = (slug, deHref, deTitel) => `<nav class="sprachwahl" aria-label="English pages">
  <ul class="sprachwahl__seiten">${EN_SEITEN.map(([s, t]) => `<li><a href="/${s}/"${s === slug ? ' aria-current="page"' : ''}>${t}</a></li>`).join('')}</ul>
  <p class="sprachwahl__de" lang="de">Auf Deutsch: <a href="${deHref}" hreflang="de">${deTitel}</a></p>
</nav>`;

/** Weitere Sprachen der Region (folgen), jeweils mit eigenem lang/dir. */
const weitereSprachen = `<h2>More languages coming soon</h2>
<p>We are preparing information in other languages spoken in the Hanover Region:</p>
<ul class="sprachen-bald">
  <li><span lang="tr">Türkçe</span> <span class="klein">(Turkish)</span></li>
  <li><span lang="ar" dir="rtl">العربية</span> <span class="klein">(Arabic)</span></li>
  <li><span lang="uk">Українська</span> <span class="klein">(Ukrainian)</span></li>
</ul>`;

export const seiten = [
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

<h2 id="pressekit" style="margin-top:48px">Pressekit</h2>
<p>Logo, Kurzporträt, Fakten und Fotos für Ihre Berichterstattung über den Regionsschülerrat Hannover. Alles auf dieser Seite dürfen Sie für redaktionelle Zwecke verwenden.</p>

<h3>Logo</h3>
<p>Bitte verwenden Sie das Logo unverändert aus diesen Dateien: nicht verzerren, umfärben oder nachbauen, und rundherum eine Schutzzone von mindestens einem Viertel der Logobreite frei lassen.</p>
[rsr_pressekit_logos]

<h3>Kurzporträt</h3>
<p>Diesen Text können Sie übernehmen und kürzen.</p>
[rsr_kurzportraet]<p>Der Regionsschülerrat Hannover (RSR) ist die gewählte Vertretung der Schülerinnen und Schüler aller weiterführenden Schulen in der Region Hannover. Grundlage ist das Niedersächsische Schulgesetz. Jede Schule entsendet Delegierte in die Vollversammlung. Sie fasst Beschlüsse und wählt den Vorstand. Der RSR vertritt die Interessen der Schülerinnen und Schüler gegenüber der Region Hannover, der Landeshauptstadt und den Kommunen als Schulträgern, etwa bei Schülerbeförderung, Digitalisierung und Schulbau. Er arbeitet ehrenamtlich, unabhängig und überparteilich. Mehr unter regionsschuelerrat.de.</p>[/rsr_kurzportraet]

<h3>Fakten</h3>
[rsr_presse_fakten]

<h3>Fotos zur Verwendung</h3>
<p>Diese Fotos aus Hannover und der Region stehen unter freien Lizenzen. Bei CC BY und CC BY-SA ist die Nennung von Urheberin oder Urheber und Lizenz Pflicht, zum Beispiel „Foto: Spreng Ben, CC BY 2.0“. Fotos unter CC0 oder gemeinfreie Fotos können Sie ohne Nennung verwenden. Fotos von Vorstandsmitgliedern geben wir nur mit deren Einwilligung heraus, bitte fragen Sie an.</p>
[rsr_pressefotos]

<h3>Ansprechpartner</h3>
<div class="kachel">
  <p><strong>Vorstand, Ressort Öffentlichkeitsarbeit</strong></p>
  <p>[rsr_mail art="presse"]</p>
  <p class="klein">Bitte schreiben Sie an die Funktionsadresse. Persönliche Kontaktdaten von Vorstandsmitgliedern geben wir nicht heraus, viele sind minderjährig.</p>
</div>

<h3>Akkreditierung und Anfragen</h3>
<p>Sie möchten über eine Vollversammlung berichten, ein Interview führen oder Fotos bei einer Sitzung machen? Melden Sie sich bitte spätestens drei Werktage vorher an. Fotos und Aufnahmen von Schülerinnen und Schülern sind nur mit deren Einwilligung möglich.</p>
<p><a class="btn" href="/kontakt/">Anfrage stellen</a></p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'en', titel: 'English', kicker: 'Regional Student Council Hanover', layout: 'standard', lang: 'en',
    lead: 'The Regional Student Council (Regionsschülerrat) represents all students at secondary schools in the Hanover Region.',
    inhalt: `
${sprachwahl('en', '/', 'Startseite')}
<h2>Who we are</h2>
<p>The Regionsschülerrat Hannover (RSR) is the elected student council for the whole Hanover Region. Every secondary school sends delegates. Together they form the general assembly, which takes decisions and elects a board. We speak for students towards the Hanover Region, the city of Hanover and the other municipalities that run the schools.</p>

<h2>In English</h2>
<ul class="grid grid--3 einstiege-en">
  <li class="kachel kachel--link"><h3><a class="kachel__ziel" href="/en-about/">About us</a></h3><p>What the RSR does and how it is organised.</p></li>
  <li class="kachel kachel--link"><h3><a class="kachel__ziel" href="/en-get-involved/">Get involved</a></h3><p>Become a delegate, join a working group or raise an issue.</p></li>
  <li class="kachel kachel--link"><h3><a class="kachel__ziel" href="/en-contact/">Contact</a></h3><p>How to reach us. You can write to us in English.</p></li>
</ul>

${weitereSprachen}`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'en-about', titel: 'About us', kicker: 'Who we are', layout: 'standard', lang: 'en',
    lead: 'The Regional Student Council Hanover is the elected representation of students at all secondary schools in the Hanover Region.',
    inhalt: `
${sprachwahl('en-about', '/ueber-uns/', 'Über uns')}
<h2>What we do</h2>
<p>The Lower Saxony Education Act (Niedersächsisches Schulgesetz, NSchG) provides for student councils beyond the individual school. In the Hanover Region, this is the Regionsschülerrat.</p>
<ul>
  <li>We represent students towards the Hanover Region, the city of Hanover and the municipalities that run the schools.</li>
  <li>We are consulted on issues that affect many schools, such as school planning, school transport and equipment.</li>
  <li>We elect representatives for the Lower Saxony State Student Council.</li>
  <li>We support student councils at schools with knowledge, templates and exchange.</li>
</ul>

<h2>How we are organised</h2>
<h3>General assembly</h3>
<p>The student council of every secondary school elects delegates. All delegates together form the general assembly. It is the highest body of the RSR, debates motions and takes decisions. It meets several times per school year.</p>
<h3>Board</h3>
<p>At the start of each term, the general assembly elects the board. The board runs day-to-day business, prepares the meetings and represents the RSR in public.</p>
<h3>Working groups</h3>
<p>In working groups, delegates and other interested students prepare topics such as transport, digital learning or climate protection.</p>

<h2>Independent and non-partisan</h2>
<p>The RSR is not tied to any political party. We speak for students, not for organisations. Our rules of procedure are available in German: <a href="/dokumente/geschaeftsordnung.pdf" hreflang="de">Geschäftsordnung (PDF, German)</a>.</p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'en-get-involved', titel: 'Get involved', kicker: 'Your way into the RSR', layout: 'standard', lang: 'en',
    lead: 'You want things to change at schools in the region? Here are three ways to get involved.',
    inhalt: `
${sprachwahl('en-get-involved', '/mitmachen/', 'Mitmachen')}
<h2>Three ways</h2>
<ol class="schritte">
  <li>
    <div>
      <h3>Become a delegate</h3>
      <p>Every school sends delegates to the RSR. They are elected by the student council of your school, usually at the start of the school year. Talk to your head students or the teacher who supports the student council.</p>
      <p><span class="frist">Registration deadline: 15 January 2027</span></p>
    </div>
  </li>
  <li>
    <div>
      <h3>Join a working group</h3>
      <p>Working groups prepare topics such as transport, digital learning or climate protection. You do not need to be a delegate. Tell us which topic interests you and we will invite you to the next meeting.</p>
    </div>
  </li>
  <li>
    <div>
      <h3>Run for the board</h3>
      <p>The board is elected by the general assembly at the start of each term. If you are a delegate, you can stand as a candidate.</p>
    </div>
  </li>
</ol>

<h2>Just want to raise an issue?</h2>
<p>You do not have to be part of the RSR. Send us your issue, anonymously if you like. The form is in German, but you can also write to us in English by email: [rsr_mail art="allgemein"]</p>
<p><a class="btn" href="/anliegen/" hreflang="de">Raise an issue (form in German)</a></p>

<h2>Frequently asked questions</h2>
<div class="faq">
  <details><summary>Does it cost anything?</summary><div><p>No. Working in the RSR is voluntary and free of charge.</p></div></details>
  <details><summary>Will my name appear online?</summary><div><p>Only if you agree. If you are under 16, your parents must agree as well. You can withdraw your consent at any time.</p></div></details>
  <details><summary>Do I need to speak German well?</summary><div><p>Meetings are held in German, but nobody expects perfect German. Ask us if you need support.</p></div></details>
</div>

${weitereSprachen}`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'en-contact', titel: 'Contact', kicker: 'Write to us', layout: 'standard', lang: 'en',
    lead: 'Questions for the RSR? Write to us by email. You are welcome to write in English.',
    inhalt: `
${sprachwahl('en-contact', '/kontakt/', 'Kontakt')}
<h2 class="sr-only">Ways to contact us</h2>
<div class="grid grid--2">
  <div class="kachel">
    <h3>Email</h3>
    <p>General: [rsr_mail art="allgemein"]<br>Board: [rsr_mail art="vorstand"]<br>Schools: [rsr_mail art="schulen"]<br>Press: [rsr_mail art="presse"]</p>
  </div>
  <div class="kachel">
    <h3>Post</h3>
    <p>[rsr_anschrift]</p>
  </div>
</div>
<p style="margin-top:32px">We reply within two weeks. Our <a href="/kontakt/" hreflang="de">contact form</a> and our <a href="/datenschutz/" hreflang="de">privacy policy</a> are in German.</p>`,
  },

  /* ------------------------------------------------------------------ */
  {
    slug: 'leichte-sprache-mitmachen', titel: 'Mitmachen in Leichter Sprache', kicker: 'Mitmachen', layout: 'standard',
    lead: 'Hier erklären wir in Leichter Sprache: Wie kannst du beim Regions·schüler·rat mit·machen?',
    klasse: 'leichte-sprache',
    inhalt: `
<h2>Du kannst mit·machen</h2>
<p>Der Regions·schüler·rat ist für alle Schülerinnen und Schüler da.</p>
<p>Die Abkürzung ist: RSR.</p>
<p>Du kannst beim RSR mit·machen.</p>
<p>Es gibt 3 Wege.</p>

<h2>Weg 1: Delegierte oder Delegierter werden</h2>
<p>Jede Schule schickt Schülerinnen und Schüler in den RSR.</p>
<p>Diese Personen heißen: Delegierte.</p>
<p>Der Schüler·rat an deiner Schule wählt die Delegierten.</p>
<p>Die Wahl ist meistens am Anfang vom Schul·jahr.</p>
<p>Sprich mit den Schul·sprechern an deiner Schule.</p>
<p>Sag: Ich will Delegierte oder Delegierter werden.</p>

<h2>Weg 2: In einer Arbeits·gruppe mit·machen</h2>
<p>Im RSR gibt es Arbeits·gruppen.</p>
<p>Eine Arbeits·gruppe redet über ein Thema.</p>
<p>Zum Beispiel über Busse zur Schule.</p>
<p>Dafür musst du nicht Delegierte oder Delegierter sein.</p>
<p>Schreib uns eine E-Mail.</p>
<p>Schreib: Welches Thema findest du wichtig?</p>
<p>Dann laden wir dich ein.</p>

<h2>Weg 3: Im Vorstand mit·machen</h2>
<p>Der Vorstand ist eine kleine Gruppe.</p>
<p>Der Vorstand kümmert sich um die Arbeit vom RSR.</p>
<p>Die Delegierten wählen den Vorstand.</p>
<p>Du kannst in den Vorstand.</p>
<p>Dafür musst du Delegierte oder Delegierter sein.</p>

<h2>Du willst nur etwas sagen?</h2>
<p>Das geht auch.</p>
<p>Schick uns eine Nachricht.</p>
<p>Zum Beispiel: Das stört mich an meiner Schule.</p>
<p>Du musst dafür nicht im RSR sein.</p>
<p>Du musst nicht deinen Namen sagen.</p>
<p><a class="btn" href="/anliegen/">Nachricht schicken</a></p>

<h2>Kostet das Geld?</h2>
<p>Nein.</p>
<p>Mit·machen im RSR kostet kein Geld.</p>

<h2>Steht mein Name im Internet?</h2>
<p>Nur wenn du Ja sagst.</p>
<p>Bist du jünger als 16 Jahre?</p>
<p>Dann müssen auch deine Eltern Ja sagen.</p>

<h2>Wie erreiche ich den RSR?</h2>
<p>Schreib eine E-Mail an: [rsr_mail art="allgemein"]</p>

<h2>Mehr lesen</h2>
<p>Was ist der RSR?</p>
<p>Das steht auf der Seite: <a href="/leichte-sprache/">Leichte Sprache</a>.</p>
<p>Diese Seite gibt es auch in Alltags·sprache: <a href="/mitmachen/">Mitmachen</a>.</p>`,
  },
];
