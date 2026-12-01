# Skyline Hannover am Footer – Einbau-Notiz

Eigene, frei gezeichnete Silhouette (kein Foto nachgezeichnet, keine fremde Vorlage), nicht maßstäblich.
Datei: `shared/assets/skyline-hannover.svg` (einfarbig `currentColor`, rein dekorativ, `aria-hidden`).
Motive von links nach rechts: Expo-Dach · Neues Rathaus · Marktkirche · Aegidienkirche (Ruine) ·
Anzeiger-Hochhaus · Telemax · Nord/LB · Große Fontäne Herrenhausen; dazwischen Dächer und Bäume.

## 1. HTML

Als **erstes Kind** in `<footer class="rsr-footer">` einsetzen (inline, damit `currentColor` greift):

```html
<footer class="rsr-footer">
  <div class="skyline" aria-hidden="true">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 160" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false" fill="currentColor">
      <defs>
        <g id="rsr-skyline-rand">
          <path fill="currentColor" d="M0 160V132H36V118L56 104L76 118V128H120V112H168V126L186 114L204 126V136H246V120L262 108L278 120V130H330V116H380V132H420V122L440 110L460 122V128H520V106H548V118H600V130L620 116L640 130H700V120H760V134H800V160Z"/>
          <path fill="currentColor" d="M86 160V132a14 14 0 0 1 28 0V160ZM284 160V128a16 16 0 0 1 32 0V160ZM478 160V130a13 13 0 0 1 26 0V160ZM666 160V128a15 15 0 0 1 30 0V160ZM768 160V132a12 12 0 0 1 24 0V160Z"/>
        </g>
      </defs>
      <use href="#rsr-skyline-rand" x="-2400"/>
      <use href="#rsr-skyline-rand" x="-1600"/>
      <use href="#rsr-skyline-rand" x="-800"/>
      <use href="#rsr-skyline-rand" x="1600"/>
      <use href="#rsr-skyline-rand" x="2400"/>
      <use href="#rsr-skyline-rand" x="3200"/>
      <rect fill="currentColor" x="-2400" y="146" width="6400" height="15"/>
      <path fill="currentColor" d="M20 112Q40 100 60 108Q80 100 100 112V116Q70 118 64 134V160H56V134Q50 118 20 116Z"/>
      <path fill="currentColor" d="M104 112Q122 101 140 108Q158 101 176 112V116Q150 118 144 134V160H136V134Q130 118 104 116Z"/>
      <path fill="currentColor" d="M0 160V136H14V128H20V160ZM178 160V134a13 13 0 0 1 26 0V160Z"/>
      <path fill="currentColor" d="M212 160V112L222 104H548L558 112V160Z"/>
      <path fill="currentColor" d="M216 160V98L226 90H256L266 98V160ZM504 160V98L514 90H544L554 98V160Z"/>
      <path fill="currentColor" d="M235 92V78L241 64L247 78V92ZM523 92V78L529 64L535 78V92Z"/>
      <path fill="currentColor" d="M338 160V98L385 84L432 98V160Z"/>
      <path fill="currentColor" d="M361 160V72H409V160ZM354 74V67H416V74Z"/>
      <path fill="currentColor" d="M357 68C357 50 367 41 379 36H391C403 41 413 50 413 68Z"/>
      <path fill="currentColor" d="M379 38V25Q385 18 391 25V38ZM383.5 22L385 7L386.5 22Z"/>
      <path fill="currentColor" d="M562 160V138a14 14 0 0 1 28 0V160ZM594 160V132L611 118L628 132V160Z"/>
      <path fill="currentColor" d="M640 160V60H670V160Z"/>
      <path fill="currentColor" d="M637 62L655 44L673 62Z"/>
      <path fill="currentColor" d="M646 50L655 4L664 50Z"/>
      <path fill="currentColor" d="M637 62V50H641V62ZM669 62V50H673V62Z"/>
      <path fill="currentColor" d="M668 160V118L686 92H730L748 118V160Z"/>
      <path fill="currentColor" d="M748 160V128H788V160Z"/>
      <path fill="currentColor" d="M790 160V76H812V160ZM787 77V71H815V77Z"/>
      <path fill="currentColor" d="M792 72Q800 62 800 52H802Q802 62 810 72ZM799 54V47Q801 44 803 47V54ZM800.4 48L801 36L801.6 48Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M812 160V102L822 98L828 105L837 97L846 104L854 99L862 107L870 104V160ZM822 142V124a6 6 0 0 1 12 0V142ZM846 142V124a6 6 0 0 1 12 0V142Z"/>
      <path fill="currentColor" d="M874 160V132a15 15 0 0 1 30 0V160Z"/>
      <path fill="currentColor" d="M906 160V58H964V160ZM912 60V51H958V60ZM919 52V45H951V52Z"/>
      <path fill="currentColor" d="M917 47A18 18 0 0 1 953 47Z"/>
      <path fill="currentColor" d="M933.5 31V22H936.5V31Z"/>
      <path fill="currentColor" d="M964 160V100H1000V160Z"/>
      <path fill="currentColor" d="M1000 160V120L1016 108L1032 120V126H1060V114H1090V128L1104 118L1118 128V160Z"/>
      <path fill="currentColor" d="M1112 160V136a12 12 0 0 1 24 0V160Z"/>
      <path fill="currentColor" d="M1142 160L1146 44H1154L1158 160Z"/>
      <path fill="currentColor" d="M1130 46H1170L1165 51H1135Z"/>
      <path fill="currentColor" d="M1137 46V31Q1137 27 1141 27H1159Q1163 27 1163 31V46Z"/>
      <path fill="currentColor" d="M1133 29H1167V25H1133Z"/>
      <path fill="currentColor" d="M1146 26V14H1154V26ZM1149 15V0H1151V15Z"/>
      <path fill="currentColor" d="M1162 160V134a14 14 0 0 1 28 0V160ZM1192 160V124H1250V160Z"/>
      <path fill="currentColor" d="M1256 160V118H1306V160Z"/>
      <path fill="currentColor" d="M1290 160V96H1350V160Z"/>
      <path fill="currentColor" d="M1318 96V70H1374V96Z"/>
      <path fill="currentColor" d="M1350 104V48H1392V104Z"/>
      <path fill="currentColor" d="M1368 160V104H1422V160Z"/>
      <path fill="currentColor" d="M1382 106V84H1428V106Z"/>
      <path fill="currentColor" d="M1340 160V100H1380V160Z"/>
      <path fill="currentColor" d="M1428 160V132a14 14 0 0 1 28 0V160ZM1452 160V136a12 12 0 0 1 24 0V160Z"/>
      <path fill="currentColor" d="M1488 160L1497 124L1506 160ZM1550 160L1559 124L1568 160Z"/>
      <path fill="currentColor" d="M1506 158Q1517 146 1525 145L1526.2 82C1520 78 1521 62 1528 48C1535 62 1536 78 1529.8 82L1531 145Q1539 146 1550 158Z"/>
      <path fill="currentColor" d="M1476 160V142H1488V160ZM1568 160V140H1600V160Z"/>
    </svg>
  </div>
  <div class="wrap">
    …
```

Die SVG enthält `id="rsr-skyline-rand"` (eine niedrige Dachlandschaft, die links und rechts außerhalb der
viewBox wiederholt wird). Pro Seite gibt es nur einen Footer, die ID bleibt also eindeutig.

Fallback ohne Inline-SVG (nicht empfohlen – Farbe dann nicht per CSS steuerbar, keine Fortsetzung an den
Rändern): `<img src="assets/skyline-hannover.svg" alt="">` im `.skyline`-Container.

## 2. CSS

```css
/* Skyline sitzt auf der Oberkante des Footers und ragt in den Inhalt darüber */
.rsr-footer { overflow: visible; }   /* war: overflow: hidden – sonst wird die Skyline abgeschnitten */

.skyline {
  --skyline-h: 90px;
  position: absolute; left: 0; right: 0;
  bottom: calc(100% - 1px);          /* 1px Überlappung gegen Haarlinien beim Runden */
  height: var(--skyline-h);
  overflow: hidden;                  /* die .skyline schneidet die Ränder ab, nicht der Footer */
  color: var(--navy-tief);           /* = Footer-Hintergrund: die Skyline wird zur Oberkante */
  pointer-events: none;
}
.skyline svg {
  position: absolute; bottom: 0; left: 50%;
  translate: -50% 0;                 /* zentriert; transform bleibt frei für die Animation */
  height: 100%; width: auto; aspect-ratio: 10 / 1;
  overflow: visible;                 /* zeigt die Dachlandschaft links/rechts der viewBox */
  display: block;
}
@media (max-width: 699px) { .skyline { --skyline-h: 56px; } }

/* Platz für die Skyline im letzten Abschnitt vor dem Footer */
main > :last-child { padding-bottom: calc(var(--space-12) + 56px); }
@media (min-width: 700px) { main > :last-child { padding-bottom: calc(var(--space-12) + 90px); } }
@media (min-width: 900px) { main > :last-child { padding-bottom: calc(var(--space-18) + 90px); } }
```

Warum nicht einfach `width: 100%` + `preserveAspectRatio="xMidYMax slice"`: Bei 90px Höhe und breitem Fenster
würde `slice` die SVG auf volle Breite skalieren und oben die Türme (Telemax, Rathauskuppel) abschneiden.
Stattdessen hat die SVG immer das Seitenverhältnis 10:1 (bei 90px = 900px breit, bei 56px = 560px), sitzt
mittig, und die Dachlandschaft außerhalb der viewBox füllt die Ränder bis ca. 3600px Fensterbreite. Auf dem
Handy (390px) wird seitlich beschnitten – sichtbar bleiben etwa Rathaus bis Telemax. Die Unterkante ist über
die ganze Breite geschlossen (durchgehender Sockel), der Übergang zum Footer ist nahtlos.

Abstand darüber: `.section` hat unten nur 48px (ab 900px: 72px) – weniger als die Skyline hoch ist. Ohne
Zusatz-Padding würden Kuppel, Telemax usw. über den letzten Inhalt (Buttons, Karten) ragen; daher die Regel für
`main > :last-child` (Skyline-Höhe wird zum normalen Abstand addiert). Hat der letzte Abschnitt eine eigene
Hintergrundfarbe (z. B. `.bg-flaeche`), steht die Skyline auf dieser Fläche. Der Footer selbst braucht kein
zusätzliches Padding – die Skyline liegt komplett oberhalb seiner Box.

## 3. Animation (optional, dezent)

Die Skyline steigt 12px auf und blendet ein, wenn der Footer sichtbar wird. Ruhezustand = fertiger Zustand;
versteckt wird nur unter `html.rsr-anim` und solange der Footer noch nicht `ist-sichtbar` hat. Ohne JS oder
mit „Bewegung reduzieren“ ist die Skyline einfach da.

In `shared/js/rsr.js` (und den Kopien in `prototype/js/` und im WP-Theme) `.rsr-footer` in die Ziel-Liste
aufnehmen:

```js
var ziele = $$('.hero, .seitenkopf, .section, .folgt, .fotoband, .rsr-footer');
```

```css
@keyframes rsr-skyline { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
.rsr-anim .rsr-footer[data-rsr-anim]:not(.ist-sichtbar) .skyline svg { opacity: 0; transform: translateY(12px); }
.rsr-anim .rsr-footer.ist-sichtbar .skyline svg { animation: rsr-skyline .8s cubic-bezier(.2, .7, .2, 1) both; }
```

Beim Aufsteigen schneidet das `overflow: hidden` der `.skyline` die Unterkante ab – die Skyline „wächst“ aus der
Footer-Kante, es entsteht keine Lücke. Hinweis: Der IntersectionObserver löst erst aus, wenn 15 % des Footers
sichtbar sind; die Skyline ist also einen Moment unsichtbar, während die Footer-Oberkante schon im Bild ist.
Wer das früher möchte, beobachtet `.rsr-footer` mit eigenem Observer und `threshold: 0`.
