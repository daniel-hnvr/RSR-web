#!/usr/bin/env node
/*
 * Barrierefreiheit: prüft Seiten mit axe-core (WCAG 2.1 A/AA + Best Practices)
 * und auf horizontales Scrollen bei 390 px.
 *   node tools/axe-pruefen.cjs <basis-url> <pfad> [<pfad> …]
 */
const { chromium } = require('playwright');
const fs = require('fs');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

(async () => {
  const [basis, ...pfade] = process.argv.slice(2);
  const browser = await chromium.launch();
  let fehler = 0;
  for (const pfad of pfade) {
    for (const [breite, modus] of [[1280, 'light'], [390, 'light'], [1280, 'dark'], [390, 'dark']]) {
      const seite = await browser.newPage({ viewport: { width: breite, height: 900 }, bypassCSP: true, colorScheme: modus, reducedMotion: 'reduce' }); // bypassCSP nur, damit axe eingefügt werden kann; reduce: Endzustand prüfen
      await seite.goto(basis + pfad);
      await seite.addScriptTag({ content: axe });
      const v = await seite.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'] })).violations);
      for (const x of v) { fehler++; console.log(`✗ ${pfad} @${breite}px ${modus}: ${x.id} – ${x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`); }
      const sw = await seite.evaluate(() => document.documentElement.scrollWidth);
      if (sw > breite) { fehler++; console.log(`✗ ${pfad} @${breite}px: horizontales Scrollen (${sw}px)`); }
      await seite.close();
    }
  }
  await browser.close();
  console.log(fehler ? `${fehler} Barrierefreiheits-Fehler` : `✓ axe: keine Fehler auf ${pfade.length} Seiten (Desktop und Handy, hell und dunkel)`);
  process.exit(fehler ? 1 : 0);
})();
