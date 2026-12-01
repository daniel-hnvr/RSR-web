#!/usr/bin/env node
/*
 * Erzeugt die Kartengrundlage für das Schulverzeichnis (Z1):
 * shared/assets/karte/region-hannover.json mit Umriss der Region Hannover und
 * den Grenzen ihrer 21 Städte und Gemeinden als SVG-Pfade. Die Karte braucht
 * damit keinen fremden Server; build.mjs und der Shortcode rsr_schulverzeichnis
 * zeichnen daraus ein Inline-SVG und setzen die Schulen per Projektion darauf.
 *
 * Quelle: Overture Maps Foundation, Thema „divisions“, Typ „division_area“
 * (Release 2026-11-18.0). Die Verwaltungsgrenzen dort stammen aus OpenStreetMap.
 * Lizenz: Open Database License (ODbL) 1.0,
 *   © OpenStreetMap-Mitwirkende, Overture Maps Foundation.
 * Das erzeugte JSON ist eine abgeleitete Datenbank und steht damit ebenfalls
 * unter der ODbL; die Quellenangabe steht in der Datei (Felder quelle, lizenz)
 * und wird unter der Karte und im Impressum angezeigt.
 *
 * Neu erzeugen (Quelldaten bleiben außerhalb des Repos):
 *   1. Ausschnitt als GeoJSON laden, z. B. mit dem offiziellen Werkzeug
 *        pip install overturemaps
 *        overturemaps download --bbox=9.0,52.0,10.5,52.95 -f geojson \
 *          --type=division_area -o /tmp/division_area.geojson
 *      (gleichwertig: die Parquet-Dateien unter
 *       s3://overturemaps-us-west-2/release/<release>/theme=divisions/type=division_area/
 *       per HTTP-Range lesen und auf dieselbe Box filtern).
 *   2. node tools/karte-erzeugen.mjs /tmp/division_area.geojson
 *   3. node tools/build.mjs
 *
 * Verfahren: gemeinsame Grenzen werden an Knotenpunkten in Bögen zerlegt und
 * jeder Bogen nur einmal vereinfacht (Douglas-Peucker), damit benachbarte
 * Gemeinden exakt dieselbe Linie bekommen. Projektion: abstandstreue
 * Zylinderprojektion, Längengrade mit cos(52,4°) gestaucht:
 *   x = (lon − lon0) · skalaX,   y = (lat0 − lat) · skalaY
 */
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const ZIEL = join(ROOT, 'shared/assets/karte/region-hannover.json');
const QUELLE = process.argv[2];
if (!QUELLE) {
  console.error('Aufruf: node tools/karte-erzeugen.mjs <division_area.geojson>\nSiehe Kommentar am Anfang dieser Datei.');
  process.exit(1);
}

const BREITE = 1000;      // SVG-Breite
const RAND = 12;          // Rand um die Region in SVG-Einheiten
const TOLERANZ = 1.1;     // Vereinfachung in SVG-Einheiten
const BREITENGRAD = 52.4; // Bezugsbreite für die Stauchung
const BESCHRIFTUNG_HANNOVER = [9.69, 52.338]; // lon, lat
const GEMEINDEN = [
  'Hannover', 'Barsinghausen', 'Burgdorf', 'Burgwedel', 'Garbsen', 'Gehrden', 'Hemmingen',
  'Isernhagen', 'Laatzen', 'Langenhagen', 'Lehrte', 'Neustadt am Rübenberge', 'Pattensen',
  'Ronnenberg', 'Seelze', 'Sehnde', 'Springe', 'Uetze', 'Wedemark', 'Wennigsen (Deister)', 'Wunstorf',
];

/* ---------- Quelldaten lesen ---------- */
const name = (p) => {
  if (p.name) return p.name;
  const n = typeof p.names === 'string' ? JSON.parse(p.names) : p.names;
  return n?.primary;
};
const polygone = (g) => (g.type === 'Polygon' ? [g.coordinates] : g.type === 'MultiPolygon' ? g.coordinates : []);
const ringFlaeche = (r) => { let a = 0; for (let i = 0, j = r.length - 1; i < r.length; j = i++) a += (r[j][0] + r[i][0]) * (r[j][1] - r[i][1]); return Math.abs(a / 2); };
const flaeche = (g) => polygone(g).reduce((s, p) => s + ringFlaeche(p[0]) - p.slice(1).reduce((t, r) => t + ringFlaeche(r), 0), 0);

const features = JSON.parse(readFileSync(QUELLE, 'utf8')).features
  .filter((f) => f.geometry && (f.properties.country ?? 'DE') === 'DE');
const region = features.find((f) => f.properties.subtype === 'county' && name(f.properties) === 'Region Hannover');
if (!region) throw new Error('Region Hannover nicht in den Quelldaten gefunden');
const gemeinden = GEMEINDEN.map((n) => {
  const kandidaten = features.filter((f) => f.properties.subtype === 'locality' && name(f.properties) === n);
  if (!kandidaten.length) throw new Error(`Gemeinde nicht gefunden: ${n}`);
  return { name: n, geometry: kandidaten.sort((a, b) => flaeche(b.geometry) - flaeche(a.geometry))[0].geometry };
});
const summe = gemeinden.reduce((s, g) => s + flaeche(g.geometry), 0);
const abdeckung = summe / flaeche(region.geometry);
if (Math.abs(abdeckung - 1) > 0.01) throw new Error(`Gemeinden decken ${(abdeckung * 100).toFixed(1)} % der Region ab`);

/* ---------- Projektion ---------- */
let [minLon, minLat, maxLon, maxLat] = [Infinity, Infinity, -Infinity, -Infinity];
for (const p of polygone(region.geometry)) for (const [lon, lat] of p[0]) {
  minLon = Math.min(minLon, lon); maxLon = Math.max(maxLon, lon);
  minLat = Math.min(minLat, lat); maxLat = Math.max(maxLat, lat);
}
const cos = Math.cos((BREITENGRAD * Math.PI) / 180);
const skalaY = (BREITE - 2 * RAND) / ((maxLon - minLon) * cos);
const skalaX = skalaY * cos;
const lon0 = minLon - RAND / skalaX;
const lat0 = maxLat + RAND / skalaY;
const hoehe = Math.ceil((maxLat - minLat) * skalaY + 2 * RAND);
const proj = ([lon, lat]) => [(lon - lon0) * skalaX, (lat0 - lat) * skalaY];

/* ---------- Bögen bilden und vereinfachen ---------- */
const schluessel = (c) => `${c[0]},${c[1]}`;
const ringe = []; // { besitzer, punkte: [[lon,lat], …] } ohne doppelten Schlusspunkt
const alle = [{ name: '@umriss', geometry: region.geometry }, ...gemeinden];
alle.forEach((g, i) => polygone(g.geometry).forEach((p) => p.forEach((r) => {
  const punkte = r.slice(0, r.length - (schluessel(r[0]) === schluessel(r[r.length - 1]) ? 1 : 0));
  ringe.push({ besitzer: i, punkte });
})));
const nachbarn = new Map();
for (const { punkte } of ringe) punkte.forEach((c, i) => {
  const k = schluessel(c);
  if (!nachbarn.has(k)) nachbarn.set(k, new Set());
  nachbarn.get(k).add(schluessel(punkte[(i + 1) % punkte.length]));
  nachbarn.get(k).add(schluessel(punkte[(i - 1 + punkte.length) % punkte.length]));
});
const istKnoten = (c) => nachbarn.get(schluessel(c)).size !== 2;

function dp(pts) {
  const behalten = new Uint8Array(pts.length); behalten[0] = behalten[pts.length - 1] = 1;
  const stapel = [[0, pts.length - 1]];
  while (stapel.length) {
    const [a, b] = stapel.pop();
    const [ax, ay] = pts[a], [bx, by] = pts[b];
    const dx = bx - ax, dy = by - ay, l = Math.hypot(dx, dy);
    let max = 0, idx = -1;
    for (let i = a + 1; i < b; i++) {
      const d = l ? Math.abs(dy * pts[i][0] - dx * pts[i][1] + bx * ay - by * ax) / l : Math.hypot(pts[i][0] - ax, pts[i][1] - ay);
      if (d > max) { max = d; idx = i; }
    }
    if (max > TOLERANZ) { behalten[idx] = 1; stapel.push([a, idx], [idx, b]); }
  }
  return pts.filter((_, i) => behalten[i]);
}
// Kanonisch vereinfachen: gleicher Bogen in Gegenrichtung ergibt dieselben Punkte.
const cache = new Map();
function bogen(geo) {
  const vor = geo.map(schluessel).join(';');
  const rueck = [...geo].reverse().map(schluessel).join(';');
  const umgekehrt = rueck < vor;
  const k = umgekehrt ? rueck : vor;
  if (!cache.has(k)) cache.set(k, dp((umgekehrt ? [...geo].reverse() : geo).map(proj)));
  const e = cache.get(k);
  return umgekehrt ? [...e].reverse() : e;
}

function ringVereinfachen(punkte) {
  let start = punkte.findIndex(istKnoten);
  let knoten;
  if (start === -1) { // Ring ohne Knoten (z. B. Enklave): an zwei weit entfernten Punkten teilen
    start = punkte.reduce((m, c, i) => (schluessel(c) < schluessel(punkte[m]) ? i : m), 0);
    const gedreht = [...punkte.slice(start), ...punkte.slice(0, start)];
    knoten = new Set([0, Math.floor(gedreht.length / 2)]);
    punkte = gedreht;
  } else {
    punkte = [...punkte.slice(start), ...punkte.slice(0, start)];
    knoten = new Set(punkte.map((c, i) => (istKnoten(c) ? i : -1)).filter((i) => i >= 0));
  }
  const geschlossen = [...punkte, punkte[0]];
  const idx = [...knoten].sort((a, b) => a - b).concat(punkte.length);
  const ergebnis = [];
  for (let j = 0; j < idx.length - 1; j++) {
    const teil = bogen(geschlossen.slice(idx[j], idx[j + 1] + 1));
    ergebnis.push(...(j ? teil.slice(1) : teil));
  }
  ergebnis.pop(); // Schlusspunkt = Anfangspunkt
  return ergebnis;
}

/* ---------- Pfade schreiben (relativ, eine Nachkommastelle) ---------- */
const r1 = (v) => Math.round(v * 10) / 10;
const zahl = (v) => String(r1(v)).replace(/^(-?)0\./, '$1.');
function pfad(geometry) {
  let d = '';
  for (const p of polygone(geometry)) for (const r of p) {
    const pts = ringVereinfachen(r.slice(0, -1).length && schluessel(r[0]) === schluessel(r[r.length - 1]) ? r.slice(0, -1) : r)
      .map(([x, y]) => [r1(x), r1(y)]);
    if (pts.length < 3) continue;
    let [px, py] = pts[0];
    d += `M${zahl(px)} ${zahl(py)}l`;
    const teile = [];
    for (const [x, y] of pts.slice(1)) {
      if (x === px && y === py) continue;
      const dx = zahl(x - px), dy = zahl(y - py);
      teile.push(`${dx}${dy.startsWith('-') ? '' : ' '}${dy}`);
      px = x; py = y;
    }
    d += `${teile.join(' ').replace(/ -/g, '-')}z`;
  }
  return d;
}

const ausgabe = {
  quelle: 'Overture Maps Foundation, Release 2026-11-18.0 (Verwaltungsgrenzen aus OpenStreetMap)',
  lizenz: 'ODbL 1.0',
  quellenangabe: '© OpenStreetMap-Mitwirkende, Overture Maps Foundation',
  lizenzUrl: 'https://opendatacommons.org/licenses/odbl/1-0/',
  viewBox: `0 0 ${BREITE} ${hoehe}`,
  projektion: { lon0: +lon0.toFixed(6), lat0: +lat0.toFixed(6), skalaX: +skalaX.toFixed(4), skalaY: +skalaY.toFixed(4) },
  umriss: pfad(region.geometry),
  gemeinden: gemeinden.map((g) => ({ name: g.name, d: pfad(g.geometry) })),
  // Beschriftung der Landeshauptstadt, etwas unterhalb der Schulen im Stadtgebiet
  beschriftungen: [{ text: 'Hannover', x: r1(proj(BESCHRIFTUNG_HANNOVER)[0]), y: r1(proj(BESCHRIFTUNG_HANNOVER)[1]) }],
};
mkdirSync(dirname(ZIEL), { recursive: true });
const text = `${JSON.stringify(ausgabe, null, 1)}\n`;
writeFileSync(ZIEL, text);
console.log(`${ZIEL}: ${(text.length / 1024).toFixed(1)} KB, Abdeckung ${(abdeckung * 100).toFixed(2)} %`);
