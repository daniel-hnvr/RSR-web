# Skyline Hannover am Footer – Einbau-Notiz

Eigene, frei gezeichnete Silhouette (kein Foto nachgezeichnet, keine fremde Vorlage), nicht maßstäblich.
Datei: `shared/assets/skyline-hannover.svg` (einfarbig `currentColor`, rein dekorativ, `aria-hidden`).
Motive von links nach rechts: Aegidienkirche (Ruine) · Marktkirche · Anzeiger-Hochhaus · Neues Rathaus (Mitte) ·
Ernst-August-Denkmal · Nord/LB · Telemax (höchster Punkt) · HDI-Arena; dazwischen eine dichte, gestufte
Stadtkante aus Blöcken und Hochhäusern. viewBox 0 0 1600 300 (Seitenverhältnis 16:3).
Das Neue Rathaus ist nach eigenen Proportions-Messungen an Fotos der Südfassade gezeichnet (eigene Pfade):
Kuppel auf Uhrturm mit Fenstern und Uhr, Laterne mit Öffnungen, Flankentürme mit Glockengeschoss und
geschweiftem Helm, Eckpavillons mit Schweifgiebeln, Gauben und Dachreitern.

## 1. HTML

Als **erstes Kind** in `<footer class="rsr-footer">` einsetzen (inline, damit `currentColor` greift):

```html
<footer class="rsr-footer">
  <div class="skyline" aria-hidden="true">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 300" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false" fill="currentColor">
      <defs>
        <path id="rsr-skyline-rand" fill="currentColor" d="M0 240V222H60V212H110V218H150V200H176V208H220V216H300V224H360V210H400V202H430V214H520V220H580V208H640V216H720V212H770V222H800V240Z"/>
      </defs>
      <g transform="translate(0 60)">
      <use href="#rsr-skyline-rand" x="-2400"/>
      <use href="#rsr-skyline-rand" x="-1600"/>
      <use href="#rsr-skyline-rand" x="-800"/>
      <use href="#rsr-skyline-rand" x="1600"/>
      <use href="#rsr-skyline-rand" x="2400"/>
      <use href="#rsr-skyline-rand" x="3200"/>
      <rect fill="currentColor" x="-2400" y="236" width="6400" height="5"/>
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
      <path fill="currentColor" d="M1016 240V200H1074V240ZM1012 201V194H1078V201ZM1020 195V188H1070V195Z"/>
    <g transform="matrix(1.3 0 0 1.3 -313.5 -56.4)">
      <path fill="currentColor" d="M1029 188L1031 172L1027 165Q1023 170 1022 178Q1021 168 1027 162L1032 160H1050L1054 157L1058 149L1062 147L1067 153L1064 156L1059 155L1058 165L1062 169L1065 175L1062 177L1059 172H1055L1056 188H1052.5L1051 175H1037L1035.5 188Z"/>
      <path fill="currentColor" d="M1038 161L1040 148Q1043 145 1046 148L1048 161ZM1043 168L1041 160H1046L1047 168ZM1040 141a3 3 0 0 1 6 0a3 3 0 0 1 -6 0ZM1038 140H1048L1043 137Z"/>
      </g>
      <path fill="currentColor" d="M1140 240V170H1180V240ZM1160 240V140H1210V240ZM1176 150V118H1222V150ZM1196 128V104H1238V128ZM1212 240V150H1252V240ZM1222 154V132H1256V154Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M1300 240V194Q1390 186 1480 194V240ZM1294 180Q1390 154 1486 180L1480 194Q1390 186 1300 194ZM1303.8 182L1316.2 179.2L1310 192ZM1318 181L1324.4 190.8L1311.6 192ZM1319.8 178.5L1332.2 176.2L1326 190.8ZM1334 178.1L1340.4 189.9L1327.6 190.8ZM1335.8 175.6L1348.2 174L1342 189.9ZM1350 176L1356.4 189.3L1343.6 189.9ZM1351.8 173.6L1364.2 172.4L1358 189.3ZM1366 174.5L1372.4 188.9L1359.6 189.3ZM1367.8 172.2L1380.2 171.6L1374 188.9ZM1382 173.8L1388.4 188.8L1375.6 188.9ZM1383.8 171.6L1396.2 171.6L1390 188.8ZM1398 173.8L1404.4 188.9L1391.6 188.8ZM1399.8 171.6L1412.2 172.2L1406 188.9ZM1414 174.5L1420.4 189.3L1407.6 188.9ZM1415.8 172.4L1428.2 173.6L1422 189.3ZM1430 176L1436.4 189.9L1423.6 189.3ZM1431.8 174L1444.2 175.6L1438 189.9ZM1446 178.1L1452.4 190.8L1439.6 189.9ZM1447.8 176.2L1460.2 178.5L1454 190.8ZM1462 181L1468.4 192L1455.6 190.8ZM1463.8 179.2L1476.2 182L1470 192Z"/>
      </g>
      <path fill="currentColor" d="M600.8 237.6L608.1 213.2H649.7L652.8 237.6ZM602.9 238.1V224.6L606.6 222.5V215.8L611.8 213.7Q615.4 206.9 617.5 201.7H619.6Q621.6 206.9 625.3 213.7L630.5 215.8V222.5L634.1 224.6V238.1ZM618 202.8L618.5 195.5L619 202.8ZM600.3 238.1V219.4L601.6 214.2L602.9 219.4V238.1ZM644.5 223.6V209Q647.1 202.8 649.7 209V223.6ZM646.6 205.4L647.1 188.2L647.6 205.4ZM652.8 300V190.3H686.6V300ZM650.8 191.8V187.2H688.7V191.8ZM650.8 188.2V180.9L651.8 177.8L652.8 180.9V188.2ZM686.6 188.2V180.9L687.7 177.8L688.7 180.9V188.2ZM654.9 176.8Q662.2 172.6 665.3 158L666.4 152.3H673.6L674.7 158Q677.8 172.6 685.1 176.8ZM664.8 138.8V135.7H675.2V138.8ZM666.4 136.2Q670 127.4 673.6 136.2ZM669.2 131L670 112.3L670.8 131ZM668.7 111.2A1.3 1.3 0 1 1 671.3 111.2A1.3 1.3 0 1 1 668.7 111.2ZM686.6 237.6L692.4 204.8H743.3V237.6ZM685.6 237.6V226.2L689.8 219.4L693.9 226.2V237.6ZM706.4 237.6V226.2L710.6 219.4L714.7 226.2V237.6ZM727.2 237.6V226.2L731.4 219.4L735.5 226.2V237.6ZM713.2 206.9V197.6Q714.7 193.9 716.3 197.6V206.9ZM714.4 196.5L714.7 187.2L715.1 196.5ZM744.4 230.8L749 192.4H800V230.8ZM741.8 238.6V229.8H800V238.6ZM748.5 230.8V209L752.7 206.9V201.2Q757.9 198.1 761 193.9L764.1 189.2L767.2 193.9Q770.4 198.1 775.6 201.2V206.9L779.7 209V230.8ZM784.9 230.8V209L789.1 206.9V201.2Q794.3 198.1 797.4 193.9L800 189.2V230.8ZM742.8 230.8V175.7L744.4 168.4L745.9 175.7V230.8ZM762 194.4V184Q767.8 174.7 773.5 184V194.4ZM767.3 177.8L767.8 170.5L768.2 177.8ZM765.7 157V142.4Q770.1 135.7 774.5 142.4V157ZM769.7 137.2L770.1 129.4L770.5 137.2ZM768.8 153.4C768.8 131 779.7 117.5 790.6 111.8H800V153.4ZM765.2 155.4V151.3H800V155.4ZM789.1 97.2V94.1H800V97.2ZM789.6 97.7V91.5L790.4 88.4L791.2 91.5V97.7ZM794.8 83.2C794.8 76.9 798.4 74.3 800 72.8V83.2ZM799 74.3L800 56.6V74.3Z"/>
      <path fill="currentColor" d="M999.2 237.6L991.9 213.2H950.3L947.2 237.6ZM997.1 238.1V224.6L993.4 222.5V215.8L988.2 213.7Q984.6 206.9 982.5 201.7H980.4Q978.4 206.9 974.7 213.7L969.5 215.8V222.5L965.9 224.6V238.1ZM982 202.8L981.5 195.5L981 202.8ZM999.7 238.1V219.4L998.4 214.2L997.1 219.4V238.1ZM955.5 223.6V209Q952.9 202.8 950.3 209V223.6ZM953.4 205.4L952.9 188.2L952.4 205.4ZM947.2 300V190.3H913.4V300ZM949.2 191.8V187.2H911.3V191.8ZM949.2 188.2V180.9L948.2 177.8L947.2 180.9V188.2ZM913.4 188.2V180.9L912.3 177.8L911.3 180.9V188.2ZM945.1 176.8Q937.8 172.6 934.7 158L933.6 152.3H926.4L925.3 158Q922.2 172.6 914.9 176.8ZM935.2 138.8V135.7H924.8V138.8ZM933.6 136.2Q930 127.4 926.4 136.2ZM930.8 131L930 112.3L929.2 131ZM931.3 111.2A1.3 1.3 0 1 0 928.7 111.2A1.3 1.3 0 1 0 931.3 111.2ZM913.4 237.6L907.6 204.8H856.7V237.6ZM914.4 237.6V226.2L910.2 219.4L906.1 226.2V237.6ZM893.6 237.6V226.2L889.4 219.4L885.3 226.2V237.6ZM872.8 237.6V226.2L868.6 219.4L864.5 226.2V237.6ZM886.8 206.9V197.6Q885.3 193.9 883.7 197.6V206.9ZM885.6 196.5L885.3 187.2L884.9 196.5ZM855.6 230.8L851 192.4H800V230.8ZM858.2 238.6V229.8H800V238.6ZM851.5 230.8V209L847.3 206.9V201.2Q842.1 198.1 839 193.9L835.9 189.2L832.8 193.9Q829.6 198.1 824.4 201.2V206.9L820.3 209V230.8ZM815.1 230.8V209L810.9 206.9V201.2Q805.7 198.1 802.6 193.9L800 189.2V230.8ZM857.2 230.8V175.7L855.6 168.4L854.1 175.7V230.8ZM838 194.4V184Q832.2 174.7 826.5 184V194.4ZM832.7 177.8L832.2 170.5L831.8 177.8ZM834.3 157V142.4Q829.9 135.7 825.5 142.4V157ZM830.3 137.2L829.9 129.4L829.5 137.2ZM831.2 153.4C831.2 131 820.3 117.5 809.4 111.8H800V153.4ZM834.8 155.4V151.3H800V155.4ZM810.9 97.2V94.1H800V97.2ZM810.4 97.7V91.5L809.6 88.4L808.8 91.5V97.7ZM805.2 83.2C805.2 76.9 801.6 74.3 800 72.8V83.2ZM801 74.3L800 56.6V74.3Z"/>
      <path fill="currentColor" d="M786 153.4L800 137.2L814 153.4ZM799.2 56.1A1.3 1.3 0 1 1 801.8 56.1A1.3 1.3 0 1 1 799.2 56.1Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M598.8 300V235.5H1001.2V300Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M766.2 194.4V152.3H834.8V194.4ZM771.4 172.6V165.3A3.1 3.1 0 0 1 777.6 165.3V172.6ZM823.4 172.6V165.3A3.1 3.1 0 0 1 829.6 165.3V172.6ZM793.8 189.2V177.8A6.8 6.8 0 0 1 807.3 177.8V189.2ZM795.3 160.1A5.2 5.2 0 1 1 805.7 160.1A5.2 5.2 0 1 1 795.3 160.1Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M791.2 112.8V95.6H809.9V112.8ZM793.2 110.2V102.9A1.8 1.8 0 0 1 796.9 102.9V110.2ZM798.7 110.2V102.9A1.8 1.8 0 0 1 802.3 102.9V110.2ZM804.2 110.2V102.9A1.8 1.8 0 0 1 807.8 102.9V110.2Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M793.8 95.1V82.6H807.3V95.1ZM798.4 92.5V87.3A2.1 2.1 0 0 1 802.6 87.3V92.5Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M657 189.2V174.7H683V189.2ZM666.4 187.2V181.4A3.6 3.6 0 0 1 673.6 181.4V187.2ZM943 189.2V174.7H917V189.2ZM933.6 187.2V181.4A3.6 3.6 0 0 0 926.4 181.4V187.2Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M665.8 153.4V137.2H674.2V153.4ZM668.2 150.8V144A1.8 1.8 0 0 1 671.8 144V150.8ZM934.2 153.4V137.2H925.8V153.4ZM931.8 150.8V144A1.8 1.8 0 0 0 928.2 144V150.8Z"/>
      <path fill="currentColor" d="M1268 300L1272 98H1278L1282 300ZM1255 98H1295L1289 104H1261ZM1263 42V36H1287V42ZM1273.5 37V0H1276.5V37ZM1269 16H1281V18H1269ZM1270.5 6H1279.5V7.6H1270.5Z"/>
      <path fill="currentColor" fill-rule="evenodd" d="M1267 98V40H1283V98ZM1269.5 46H1280.5V48.4H1269.5ZM1269.5 52H1280.5V54.4H1269.5ZM1269.5 58H1280.5V60.4H1269.5ZM1269.5 64H1280.5V66.4H1269.5ZM1269.5 70H1280.5V72.4H1269.5ZM1269.5 76H1280.5V78.4H1269.5ZM1269.5 82H1280.5V84.4H1269.5ZM1269.5 88H1280.5V90.4H1269.5Z"/>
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
  --skyline-h: 150px;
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
  height: 100%; width: auto; aspect-ratio: 16 / 3;
  overflow: visible;                 /* zeigt die Stadtkante links/rechts der viewBox */
  display: block;
}
@media (max-width: 699px) { .skyline { --skyline-h: 88px; } }

/* Platz für die Skyline im letzten Abschnitt vor dem Footer.
   Die Bildhöhe ist 150/88px, das untere Fünftel ist aber nur niedrige Stadtkante; wer weniger Luft will,
   kann hier ca. 30px abziehen. */
main > :last-child { padding-bottom: calc(var(--space-12) + 88px); }
@media (min-width: 700px) { main > :last-child { padding-bottom: calc(var(--space-12) + 150px); } }
@media (min-width: 900px) { main > :last-child { padding-bottom: calc(var(--space-18) + 150px); } }
```

Warum nicht einfach `width: 100%` + `preserveAspectRatio="xMidYMax slice"`: Bei 150px Höhe und breitem Fenster
würde `slice` die SVG auf volle Breite skalieren und oben die Türme (Telemax, Rathauskuppel) abschneiden.
Stattdessen hat die SVG immer das Seitenverhältnis 16:3 (bei 150px = 800px breit, bei 88px = 469px), sitzt
mittig, und die Stadtkante außerhalb der viewBox füllt die Ränder bis ca. 3200px Fensterbreite. Auf dem
Handy (390px) wird seitlich beschnitten – sichtbar bleiben etwa Aegidienkirche bis HDI-Arena. Die Unterkante ist über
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
