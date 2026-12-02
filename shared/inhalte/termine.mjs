/*
 * Seiten des Bereichs „termine“. Gleicher slug wie ein Platzhalter in
 * shared/inhalte.mjs ersetzt diesen; neue slugs werden angehängt.
 * Felder wie dort: slug, titel, kicker, lead, layout, inhalt (HTML mit [rsr_…]-Shortcodes), optional foto, klasse, lang.
 *
 * Beschluss-Detailseiten (beschluss-<id>) gibt es nur im Prototyp (nur_prototyp: true).
 * In WordPress zeigt /beschluesse/?beschluss=<id> denselben Block; /beschluss-<id>/ leitet dorthin um.
 */
import { readFileSync } from 'node:fs';

const beschluesse = JSON.parse(readFileSync(new URL('../data/beispiel/sync-beschluss.json', import.meta.url), 'utf8'));

export const seiten = [
  {
    slug: 'sitzungen', titel: 'Sitzungskalender', kicker: 'Termine', layout: 'standard',
    lead: 'Alle Vollversammlungen, Vorstandssitzungen und Arbeitskreise mit Datum, Ort und Tagesordnung. Mit dem Kalender-Abo hast du sie immer auf dem Handy.',
    inhalt: `
<p>Vollversammlungen und Arbeitskreise sind öffentlich: Du kannst als Gast zuhören, auch wenn du keine Delegierte oder kein Delegierter bist. Vorstandssitzungen sind nicht öffentlich. Anliegen für den Vorstand kannst du jederzeit über <a href="/anliegen/">Anliegen einreichen</a> schicken.</p>
[rsr_sitzungen]`,
  },
  {
    slug: 'beschluesse', titel: 'Beschlussarchiv', kicker: 'Beschlüsse und Protokolle', layout: 'standard',
    lead: 'Öffentliche Beschlüsse des Regionsschülerrats Hannover, durchsuchbar nach Stichwort, Jahr und Thema.',
    inhalt: `
<p>Hier finden Sie alle öffentlichen Beschlüsse der Vollversammlung des RSR mit Wortlaut, Begründung und Abstimmungsergebnis. Viele Beschlüsse stehen zusätzlich als elektronisch signiertes PDF bereit. Protokolle der Sitzungen finden Sie im <a href="/sitzungen/">Sitzungskalender</a>.</p>
[rsr_beschluesse]`,
  },
  ...beschluesse.map((b) => ({
    slug: `beschluss-${b.rsr_id}`, titel: `Beschluss ${b.nummer}`, kicker: 'Beschlussarchiv', layout: 'standard',
    brotkrumen: [['/beschluesse/', 'Beschlussarchiv']],
    beschreibung: `${b.titel}: Beschluss des Regionsschülerrats Hannover vom ${b.datum.split('-').reverse().join('.')}.`,
    nur_prototyp: true,
    inhalt: `[rsr_beschluss id="${b.rsr_id}"]`,
  })),
  {
    slug: 'wahlen', titel: 'Wahlen', kicker: 'Wahlen und Ergebnisse', layout: 'standard',
    lead: 'Wahltermine, Fristen, Kandidierende und Ergebnisse der Wahlen im RSR.',
    inhalt: `
<p>Im RSR wählt die Vollversammlung den Vorstand und die Delegierten für den Landesschülerrat. Die Wahlen leitet ein Wahlausschuss. Er prüft die Kandidaturen und gibt das Ergebnis frei.</p>
[rsr_wahlen]`,
  },
  {
    slug: 'abstimmungen', titel: 'Abstimmungen', kicker: 'Für Delegierte', layout: 'standard',
    lead: 'Laufende Abstimmungen mit Abstimmungs-Code und Ergebnisse abgeschlossener Abstimmungen.',
    inhalt: `
<p>In Sitzungen und zwischen den Sitzungen stimmen die Delegierten mit einem Abstimmungs-Code ab. Abgestimmt wird im RSR-System, nicht auf dieser Homepage. Hier siehst du, was gerade läuft und wie abgeschlossene Abstimmungen ausgegangen sind.</p>
[rsr_abstimmungen]`,
  },
];
