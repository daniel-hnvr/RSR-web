# Skyline Hannover am Footer – Einbau-Notiz

Eigene, frei gezeichnete Silhouette (kein Foto nachgezeichnet, keine fremde Vorlage), nicht maßstäblich.
Datei: `shared/assets/skyline-hannover.svg` (einfarbig `currentColor`, rein dekorativ, `aria-hidden`).
Motive von links nach rechts: Aegidienkirche (Ruine) · Marktkirche · Anzeiger-Hochhaus · Neues Rathaus (Mitte) ·
Ernst-August-Denkmal · Nord/LB · Telemax (höchster Punkt) · HDI-Arena; dazwischen eine dichte, gestufte
Stadtkante aus Blöcken und Hochhäusern. viewBox 0 0 1600 240 (Seitenverhältnis 20:3).

## 1. HTML

Als **erstes Kind** in `<footer class="rsr-footer">` einsetzen (inline, damit `currentColor` greift):

```html
<footer class="rsr-footer">
  <div class="skyline" aria-hidden="true">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 240" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false" fill="currentColor">
      <defs>
        <path id="rsr-skyline-rand" fill="currentColor" d="M0 240V222H60V212H110V218H150V200H176V208H220V216H300V224H360V210H400V202H430V214H520V220H580V208H640V216H720V212H770V222H800V240Z"/>
      </defs>
      <use href="#rsr-skyline-rand" x="-2400"/>
      <use href="#rsr-skyline-rand" x="-1600"/>
      <use href="#rsr-skyline-rand" x="-800"/>
      <use href="#rsr-skyline-rand" x="1600"/>
      <use href="#rsr-skyline-rand" x="2400"/>
      <use href="#rsr-skyline-rand" x="3200"/>
      <rect fill="currentColor" x="-2400" y="226" width="6400" height="15"/>
      <path fill="currentColor" d="M0 240V222H22V208H48V194H80V182H106V192H134V200H600V240Z"/>
      <path fill="currentColor" d="M240 240V154H274V240ZM390 240V122H398V116H432V122H440V240ZM548 240V150H570V136H596V240Z"/>
      <path fill="currentColor" d="M1000 240V204H1300V240ZM1086 240V130H1094V122H1124V240ZM1480 240V188H1506V198H1532V206H1560V214H1600V240Z"/>
      <path fill="currentColor" d="M140 240V100H166V240ZM137 101V95H169V101Z"/>
      <path fill="currentColor" d="M142 96Q152 84 152 70H154Q154 84 164 96ZM150 72V62Q153 57 156 62V72ZM152.3 63L153 50L153.7 63Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M166 240V158L176 154L182 162L192 151L202 159L212 152L222 160L230 155L238 162V240ZM174 196V174a6 6 0 0 1 12 0V196ZM196 196V172a6 6 0 0 1 12 0V196ZM218 196V176a6 6 0 0 1 12 0V196Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M288 240V106H324V240ZM296 128V116a3 3 0 0 1 6 0V128ZM310 128V116a3 3 0 0 1 6 0V128Z"/>
      <path fill="currentColor" d="M285 108L306 84L327 108ZM285 108V94L287.5 86L290 94V108ZM322 108V94L324.5 86L327 94V108Z"/>
      <path fill="currentColor" d="M296 92L306 38L316 92Z"/>
      <path fill="currentColor" d="M324 240V176L340 142H368L384 176V240Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M456 240V116H508V240ZM467 190V126H469.5V190ZM481 190V126H483.5V190ZM494.5 190V126H497V190Z"/>
      <path fill="currentColor" d="M462 118V109H502V118ZM468 110V103H496V110Z"/>
      <path fill="currentColor" d="M465 105A17 17 0 0 1 499 105Z"/>
      <path fill="currentColor" d="M480.5 90V80H483.5V90Z"/>
      <path fill="currentColor" d="M508 240V160H540V240Z"/>
      <path fill="currentColor" d="M600 240V176L610 164H990L1000 176V240Z"/>
      <path fill="currentColor" d="M604 240V150L614 138H650L660 150V240ZM940 240V150L950 138H986L996 150V240Z"/>
      <path fill="currentColor" d="M626 140V128Q632 118 638 128V140ZM631.3 122L632 108L632.7 122ZM962 140V128Q968 118 974 128V140ZM967.3 122L968 108L968.7 122Z"/>
      <path fill="currentColor" d="M690 168V112H710V168ZM687 114V108H713V114ZM691 110L700 68L709 110ZM890 168V112H910V168ZM887 114V108H913V114ZM891 110L900 68L909 110Z"/>
      <path fill="currentColor" d="M736 240V140L800 124L864 140V240Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M768 142V100H832V142ZM776 130V114a4 4 0 0 1 8 0V130ZM796 130V114a4 4 0 0 1 8 0V130ZM816 130V114a4 4 0 0 1 8 0V130Z"/>
      <path fill="currentColor" d="M762 102V95H838V102Z"/>
      <path fill="currentColor" d="M765 97C765 76 776 68 787 63H813C824 68 835 76 835 97Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M790 66V52Q800 44 810 52V66ZM794 63V55H797V63ZM803 63V55H806V63Z"/>
      <path fill="currentColor" d="M797.5 49L800 22L802.5 49Z"/>
      <path fill="currentColor" d="M1016 240V200H1074V240ZM1012 201V194H1078V201ZM1020 195V188H1070V195Z"/>
    <g transform="matrix(1.3 0 0 1.3 -313.5 -56.4)">
      <path fill="currentColor" d="M1029 188L1031 172L1027 165Q1023 170 1022 178Q1021 168 1027 162L1032 160H1050L1054 157L1058 149L1062 147L1067 153L1064 156L1059 155L1058 165L1062 169L1065 175L1062 177L1059 172H1055L1056 188H1052.5L1051 175H1037L1035.5 188Z"/>
      <path fill="currentColor" d="M1038 161L1040 148Q1043 145 1046 148L1048 161ZM1043 168L1041 160H1046L1047 168ZM1040 141a3 3 0 0 1 6 0a3 3 0 0 1 -6 0ZM1038 140H1048L1043 137Z"/>
      </g>
      <path fill="currentColor" d="M1140 240V170H1180V240ZM1160 240V140H1210V240ZM1176 150V118H1222V150ZM1196 128V104H1238V128ZM1212 240V150H1252V240ZM1222 154V132H1256V154Z"/>
      <path fill="currentColor" d="M1268 240L1271 84H1279L1282 240ZM1256 84H1294L1288 90H1262ZM1263 36V30H1287V36ZM1273.5 31V0H1276.5V31ZM1269 14H1281V16H1269ZM1270.5 6H1279.5V7.6H1270.5Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M1267 84V34H1283V84ZM1269.5 40H1280.5V42.4H1269.5ZM1269.5 46H1280.5V48.4H1269.5ZM1269.5 52H1280.5V54.4H1269.5ZM1269.5 58H1280.5V60.4H1269.5ZM1269.5 64H1280.5V66.4H1269.5ZM1269.5 70H1280.5V72.4H1269.5ZM1269.5 76H1280.5V78.4H1269.5Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M1300 240V194Q1390 186 1480 194V240ZM1294 180Q1390 154 1486 180L1480 194Q1390 186 1300 194ZM1303.8 182L1316.2 179.2L1310 192ZM1318 181L1324.4 190.8L1311.6 192ZM1319.8 178.5L1332.2 176.2L1326 190.8ZM1334 178.1L1340.4 189.9L1327.6 190.8ZM1335.8 175.6L1348.2 174L1342 189.9ZM1350 176L1356.4 189.3L1343.6 189.9ZM1351.8 173.6L1364.2 172.4L1358 189.3ZM1366 174.5L1372.4 188.9L1359.6 189.3ZM1367.8 172.2L1380.2 171.6L1374 188.9ZM1382 173.8L1388.4 188.8L1375.6 188.9ZM1383.8 171.6L1396.2 171.6L1390 188.8ZM1398 173.8L1404.4 188.9L1391.6 188.8ZM1399.8 171.6L1412.2 172.2L1406 188.9ZM1414 174.5L1420.4 189.3L1407.6 188.9ZM1415.8 172.4L1428.2 173.6L1422 189.3ZM1430 176L1436.4 189.9L1423.6 189.3ZM1431.8 174L1444.2 175.6L1438 189.9ZM1446 178.1L1452.4 190.8L1439.6 189.9ZM1447.8 176.2L1460.2 178.5L1454 190.8ZM1462 181L1468.4 192L1455.6 190.8ZM1463.8 179.2L1476.2 182L1470 192Z"/>
    </svg>
  </div>
  <div class="wrap">
    …
```

Die SVG enthält `id="rsr-skyline-rand"` (eine niedrige, gestufte Stadtkante, die links und rechts außerhalb der
viewBox wiederholt wird). Pro Seite gibt es nur einen Footer, die ID bleibt also eindeutig.

Fallback ohne Inline-SVG (nicht empfohlen – Farbe dann nicht per CSS steuerbar, keine Fortsetzung an den
Rändern): `<img src="assets/skyline-hannover.svg" alt="">` im `.skyline`-Container.

## 2. CSS

```css
/* Skyline sitzt auf der Oberkante des Footers und ragt in den Inhalt darüber */
.rsr-footer { overflow: visible; }   /* war: overflow: hidden – sonst wird die Skyline abgeschnitten */

.skyline {
  --skyline-h: 120px;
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
  height: 100%; width: auto; aspect-ratio: 20 / 3;
  overflow: visible;                 /* zeigt die Stadtkante links/rechts der viewBox */
  display: block;
}
@media (max-width: 699px) { .skyline { --skyline-h: 72px; } }

/* Platz für die Skyline im letzten Abschnitt vor dem Footer */
main > :last-child { padding-bottom: calc(var(--space-12) + 72px); }
@media (min-width: 700px) { main > :last-child { padding-bottom: calc(var(--space-12) + 120px); } }
@media (min-width: 900px) { main > :last-child { padding-bottom: calc(var(--space-18) + 120px); } }
```

Warum nicht einfach `width: 100%` + `preserveAspectRatio="xMidYMax slice"`: Bei 120px Höhe und breitem Fenster
würde `slice` die SVG auf volle Breite skalieren und oben die Türme (Telemax, Rathauskuppel) abschneiden.
Stattdessen hat die SVG immer das Seitenverhältnis 20:3 (bei 120px = 800px breit, bei 72px = 480px), sitzt
mittig, und die Stadtkante außerhalb der viewBox füllt die Ränder bis ca. 3200px Fensterbreite. Auf dem
Handy (390px) wird seitlich beschnitten – sichtbar bleiben etwa Aegidienkirche bis Telemax. Die Unterkante ist über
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
