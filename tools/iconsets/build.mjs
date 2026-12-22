// Erzeugt die Icon-Sätze für Rentalot Plus unter media/iconsets/<stil>/<name>.png
//
// Aufruf (im Ordner tools/iconsets):
//   npm install
//   node build.mjs
//
// Quellen:
//   ms:  Material Symbols, Google, Apache License 2.0
//   mdi: Material Design Icons, Pictogrammers, Apache License 2.0
//   cu:  eigene Zeichnungen für Rentalot Plus, GPL v2 oder später
//
// Neue Motive: Eintrag in ICONS ergänzen und das Skript erneut ausführen.
// Zum Ausprobieren ohne die Dateien im Repo zu ändern: ICON_OUT=/tmp/test ICON_INNER=96 ICON_FILL=lines node build.mjs

import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { Resvg } from '@resvg/resvg-js';

const require = createRequire(import.meta.url);
const MS = require('@iconify-json/material-symbols/icons.json');
const MDI = require('@iconify-json/mdi/icons.json');

const OUT = process.env.ICON_OUT || path.resolve(import.meta.dirname, '../../media/iconsets');
const SIZE = 128;
const INNER = 104;              // size of the symbol on the tile (out of 128)
const RADIUS = 18;              // rounded corners of the tile
const BORDER = 2;               // border of the tile

// ---------------------------------------------------------------- Motive
// [Dateiname, deutscher Name, Gruppe, Quelle]
const ICONS = [
  // Ausstattung
  ['parking', 'Parkplatz', 'equipment', 'ms:local-parking'],
  ['ev-charger', 'Wallbox / E-Auto laden', 'equipment', 'ms:ev-charger'],
  ['garage', 'Garage', 'equipment', 'ms:garage-home'],
  ['motorhome', 'Wohnmobil / Stellplatz', 'equipment', 'mdi:rv-truck'],
  ['wifi', 'WLAN', 'equipment', 'ms:wifi'],
  ['lan', 'Internet LAN (RJ45)', 'equipment', 'mdi:ethernet'],
  ['router', 'Router / Netzwerk', 'equipment', 'mdi:router-network'],
  ['tv', 'Fernseher', 'equipment', 'ms:tv'],
  ['fireplace', 'Kamin', 'equipment', 'ms:fireplace'],
  ['air-conditioning', 'Klimaanlage', 'equipment', 'ms:mode-fan'],
  ['underfloor-heating', 'Fußbodenheizung', 'equipment', 'ms:heat'],
  ['heating', 'Heizung', 'equipment', 'mdi:radiator'],
  ['sauna', 'Sauna', 'equipment', 'ms:sauna'],
  ['hot-tub', 'Whirlpool', 'equipment', 'ms:hot-tub'],
  ['pool', 'Pool', 'equipment', 'ms:pool'],
  ['bathtub', 'Badewanne', 'equipment', 'ms:bathtub'],
  ['shower', 'Dusche', 'equipment', 'ms:shower'],
  ['washing-machine', 'Waschmaschine', 'equipment', 'ms:local-laundry-service'],
  ['dryer', 'Trockner', 'equipment', 'ms:laundry'],
  ['iron', 'Bügeleisen', 'equipment', 'ms:iron'],
  ['hair-dryer', 'Föhn', 'equipment', 'mdi:hair-dryer'],
  ['safe', 'Safe', 'equipment', 'ms:lock'],
  ['code-lock', 'Codeschloss', 'equipment', 'ms:password'],
  ['self-check-in', 'Self-Check-in / Schlüssel', 'equipment', 'ms:key'],
  // Küche
  ['kitchen', 'Küche', 'kitchen', 'ms:countertops'],
  ['dishwasher', 'Geschirrspüler', 'kitchen', 'ms:dishwasher-gen'],
  ['oven', 'Backofen', 'kitchen', 'ms:oven-gen'],
  ['microwave', 'Mikrowelle', 'kitchen', 'ms:microwave-gen'],
  ['coffee-machine', 'Kaffeemaschine', 'kitchen', 'ms:coffee-maker'],
  ['fridge', 'Kühlschrank', 'kitchen', 'ms:kitchen'],
  ['kettle', 'Wasserkocher', 'kitchen', 'ms:kettle'],
  ['toaster', 'Toaster', 'kitchen', 'mdi:toaster'],
  ['egg-cooker', 'Eierkocher', 'kitchen', 'cu:egg-cooker'],
  ['grill', 'Grill', 'kitchen', 'ms:outdoor-grill'],
  ['brick-bbq', 'Gemauerter Grillkamin', 'kitchen', 'cu:brick-bbq'],
  // Schlafen und Kinder
  ['bedroom', 'Schlafzimmer', 'family', 'ms:bed'],
  ['cot', 'Kinderbett', 'family', 'ms:crib'],
  ['high-chair', 'Hochstuhl', 'family', 'ms:high-chair'],
  ['stroller', 'Kinderwagen', 'family', 'ms:stroller'],
  ['playground', 'Spielplatz', 'family', 'ms:playground'],
  ['games', 'Spiele', 'family', 'ms:toys-and-games'],
  // Außen und Freizeit
  ['garden', 'Garten', 'outdoor', 'ms:yard'],
  ['terrace', 'Terrasse', 'outdoor', 'ms:deck'],
  ['balcony', 'Balkon', 'outdoor', 'ms:balcony'],
  ['sun-lounger', 'Liegen', 'outdoor', 'cu:sun-lounger'],
  ['garden-shed', 'Gartenhaus', 'outdoor', 'ms:cottage'],
  ['fence', 'Eingezäunt', 'outdoor', 'ms:fence'],
  ['lake-view', 'Seeblick / Wasser', 'outdoor', 'ms:water'],
  ['beach', 'Strand', 'outdoor', 'ms:beach-access'],
  ['dog-beach', 'Hundestrand', 'outdoor', 'cu:dog-beach'],
  ['jetty', 'Bootsanleger', 'outdoor', 'mdi:pier'],
  ['motorboat', 'Boot', 'outdoor', 'ms:directions-boat'],
  ['rowing-boat', 'Ruderboot', 'outdoor', 'ms:rowing'],
  ['sailing', 'Segeln', 'outdoor', 'ms:sailing'],
  ['canoe', 'Kanu / Kajak', 'outdoor', 'ms:kayaking'],
  ['stand-up-paddle', 'Stand-up-Paddling', 'outdoor', 'cu:stand-up-paddle'],
  ['bicycle', 'Fahrrad', 'outdoor', 'ms:pedal-bike'],
  ['fishing', 'Angeln', 'outdoor', 'ms:phishing'],
  ['golf', 'Golf', 'outdoor', 'ms:golf-course'],
  ['hiking', 'Wandern', 'outdoor', 'ms:hiking'],
  ['skiing', 'Ski', 'outdoor', 'ms:downhill-skiing'],
  ['horse-riding', 'Reiten', 'outdoor', 'mdi:horse-human'],
  // Hausregeln
  ['pets', 'Haustiere erlaubt', 'rules', 'ms:pets'],
  ['dog', 'Hund', 'rules', 'mdi:dog-side'],
  ['no-smoking', 'Nichtraucher', 'rules', 'ms:smoke-free'],
  ['accessible', 'Barrierefrei', 'rules', 'ms:accessible'],
  // Sicherheit
  ['smoke-detector', 'Rauchmelder', 'safety', 'ms:detector-smoke'],
  ['fire-extinguisher', 'Feuerlöscher', 'safety', 'ms:fire-extinguisher'],
  ['first-aid', 'Erste Hilfe', 'safety', 'ms:medical-services'],
  // Extras
  ['cleaning', 'Endreinigung', 'extras', 'ms:cleaning-services'],
  ['bed-linen', 'Bettwäsche', 'extras', 'cu:bed-linen'],
  ['towels', 'Handtücher', 'extras', 'cu:towels'],
  ['bathrobe', 'Bademantel', 'extras', 'ms:checkroom'],
  ['energy', 'Energiepauschale / Strom', 'extras', 'cu:energy'],
  ['tourist-tax', 'Kurtaxe', 'extras', 'ms:receipt-long'],
  ['breakfast', 'Brötchenservice', 'extras', 'ms:bakery-dining'],
  ['deposit', 'Kaution', 'extras', 'ms:savings'],
  ['late-checkout', 'Später Check-out', 'extras', 'ms:more-time'],
];

const GROUP_COLOURS = {
  equipment: '#2e6da4', kitchen: '#d9822b', family: '#8e5bb5', outdoor: '#3a9a5b',
  rules: '#4a5a6a', safety: '#c0392b', extras: '#16a0a0',
};

// ---------------------------------------------------------------- Stile
// tile: Hintergrund, border: Rahmen, glyph: Symbolfarbe, fill: gefüllte Variante
// Gefüllte Symbole sind bei kleiner Anzeige (24-32 Pixel) besser zu erkennen als Linien.
const STYLES = {
  grey:   g => ({ tile: '#e9ecef', border: '#c9ced3', glyph: '#4b5560', fill: true }),
  white:  g => ({ tile: '#ffffff', border: '#d5d9dd', glyph: '#222222', fill: true }),
  colour: g => ({ tile: GROUP_COLOURS[g], border: GROUP_COLOURS[g], glyph: '#ffffff', fill: true }),
  pastel: g => ({ tile: mix(GROUP_COLOURS[g], 0.12), border: mix(GROUP_COLOURS[g], 0.33), glyph: GROUP_COLOURS[g], fill: true }),
  dark:   g => ({ tile: '#2b3540', border: '#2b3540', glyph: '#f1f3f5', fill: true }),
};

function mix(hex, a) {           // Farbe mit Weiß mischen (a = Anteil der Farbe)
  const c = [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));
  return '#' + c.map(v => Math.round(255 - (255 - v) * a).toString(16).padStart(2, '0')).join('');
}

// ---------------------------------------------------------------- eigene Zeichnungen (24er Raster)
const S = 'fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"';
const WAVE = 'M2 21c1.5 0 1.5-1.2 3-1.2s1.5 1.2 3 1.2 1.5-1.2 3-1.2 1.5 1.2 3 1.2 1.5-1.2 3-1.2 1.5 1.2 3 1.2 1.5-1.2 3-1.2';
// abgerundetes Rechteck als Pfad (für Aussparungen mit fill-rule="evenodd")
const rr = (x, y, w, h, r) => `M${x + r} ${y}h${w - 2 * r}a${r} ${r} 0 0 1 ${r} ${r}v${h - 2 * r}a${r} ${r} 0 0 1 -${r} ${r}h-${w - 2 * r}a${r} ${r} 0 0 1 -${r} -${r}v-${h - 2 * r}a${r} ${r} 0 0 1 ${r} -${r}z`;
const CUSTOM = {
  // Schuko-Steckdose mit Stecker (Symbole aus Material Design Icons, zusammengesetzt)
  'energy': () => `<g transform="scale(.72)">${get(MDI, 'power-socket-de').body}</g><g transform="translate(10.5 9) scale(.6) rotate(-45 12 12)">${get(MDI, 'power-plug').body}</g>`,
  // zwei Handtücher an einer Stange
  'towels': `<path d="M2.5 4.2h19" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/><path fill-rule="evenodd" d="M4.2 4.2h7.3v15.3a1.4 1.4 0 0 1-1.4 1.4H5.6a1.4 1.4 0 0 1-1.4-1.4z M4.2 15.4h7.3v1.3H4.2z M12.9 4.2h6.9v11.3a1.4 1.4 0 0 1-1.4 1.4h-4.1a1.4 1.4 0 0 1-1.4-1.4z M12.9 11.8h6.9v1.3h-6.9z"/>`,
  // zwei Kopfkissen und Bettdecke
  'bed-linen': `<path d="${rr(2, 3.5, 9.2, 5.5, 2.4)} ${rr(12.8, 3.5, 9.2, 5.5, 2.4)}"/><path fill-rule="evenodd" d="${rr(2, 10.5, 20, 10, 1.6)} M2 13.6h20v1.2H2z"/>`,
  'egg-cooker': `<g ${S} stroke-width="1.9"><path d="M3 15.5h18l-1.6 4H4.6z"/><ellipse cx="7.3" cy="11.6" rx="2.1" ry="2.8"/><ellipse cx="12" cy="11.1" rx="2.1" ry="2.8"/><ellipse cx="16.7" cy="11.6" rx="2.1" ry="2.8"/><path d="M9.5 3.5c-.8 1 .8 1.6 0 2.6M12 3c-.8 1 .8 1.6 0 2.6M14.5 3.5c-.8 1 .8 1.6 0 2.6" stroke-width="1.4"/></g>`,
  'sun-lounger': `<g ${S} stroke-width="1.9"><circle cx="17.5" cy="5.5" r="2.2"/><path d="M4.5 9.5l4 6H20"/><path d="M8 15.5l-1.5 4M18.5 15.5l1.2 4"/></g>`,
  'stand-up-paddle': `<g ${S} stroke-width="1.9"><circle cx="9.5" cy="3.4" r="1.8" fill="currentColor" stroke="none"/><path d="M9.5 6.3v5.4l-2 4.6M9.5 11.7l2 4.6M9.5 7.6l4.2 2.1"/><path d="M15.5 2.8l-1.6 12.4"/><path d="M13.9 15.2l-.5 2.4" stroke-width="3"/><path d="M3.5 17.3h15" stroke-width="2.3"/><path d="${WAVE}" stroke-width="1.5"/></g>`,
  'dog-beach': () => `<g transform="translate(3.6 -1.2) scale(.7)" fill="currentColor">${get(MDI, 'dog-side').body}</g><path d="${WAVE}" ${S} stroke-width="1.5"/><path d="M2 17.2h20" ${S} stroke-width="1.2" stroke-dasharray=".1 2.6"/>`,
  'brick-bbq': `<g ${S} stroke-width="1.9"><path d="M10.5 6.2V2.5h3v3.7"/><path d="M5 10.2l3.6-4h6.8l3.6 4"/><path d="M4 10.2h16V21H4z"/><path d="M7.3 21v-6.6a1 1 0 0 1 1-1h7.4a1 1 0 0 1 1 1V21"/><path d="M7.3 16.6h9.4" stroke-width="1.5"/><path d="M4 13.3h3.3M16.7 13.3H20" stroke-width="1.3"/></g>`,
};

// ---------------------------------------------------------------- Helfer
function get(set, name) {
  const aliases = set.aliases || {};
  let n = name;
  while (!set.icons[n] && aliases[n]) n = aliases[n].parent;
  const i = set.icons[n];
  return i ? { body: i.body, w: i.width || set.width || 24, h: i.height || set.height || 24 } : null;
}

function glyph(ref, filled) {
  const [src, name] = ref.split(':');
  if (src === 'cu') {
    const c = CUSTOM[name];
    return { body: typeof c === 'function' ? c() : c, w: 24, h: 24 };
  }
  const set = src === 'ms' ? MS : MDI;
  const tries = src === 'ms'
    ? (filled ? [name + '-rounded', name] : [name + '-outline-rounded', name + '-rounded', name + '-outline', name])
    : (filled ? [name] : [name + '-outline', name]);
  for (const t of tries) { const g = get(set, t); if (g) return g; }
  throw new Error('Motiv nicht gefunden: ' + ref);
}

function svg(ref, st) {
  const g = glyph(ref, process.env.ICON_FILL === 'lines' ? false : st.fill);
  const inner = +(process.env.ICON_INNER || INNER), off = (SIZE - inner) / 2, sc = inner / g.w;
  return `<svg xmlns="http://www.w3.org/2000/svg" width="${SIZE}" height="${SIZE}" viewBox="0 0 ${SIZE} ${SIZE}">` +
    `<rect x="1.5" y="1.5" width="${SIZE - 3}" height="${SIZE - 3}" rx="${process.env.ICON_RX || RADIUS}" fill="${st.tile}" stroke="${st.border}" stroke-width="${process.env.ICON_BORDER || BORDER}"/>` +
    `<g transform="translate(${off} ${off}) scale(${sc})" color="${st.glyph}" fill="${st.glyph}">` +
    g.body.replaceAll('currentColor', st.glyph) + '</g></svg>';
}

// ---------------------------------------------------------------- erzeugen
let count = 0;
for (const [style, fn] of Object.entries(STYLES)) {
  const dir = path.join(OUT, style);
  fs.rmSync(dir, { recursive: true, force: true });
  fs.mkdirSync(dir, { recursive: true });
  for (const [file, , group, ref] of ICONS) {
    const png = new Resvg(svg(ref, fn(group)), { fitTo: { mode: 'width', value: SIZE } }).render().asPng();
    fs.writeFileSync(path.join(dir, file + '.png'), png);
    count++;
  }
}

// Übersicht der Dateinamen
const list = ['Rentalot Plus - Icon-Sätze', '', 'Stile (Ordner): grey, white, colour, pastel, dark', '',
  'Datei                      Motiv', '-------------------------  ------------------------------',
  ...ICONS.map(([f, de]) => (f + '.png').padEnd(27) + de)].join('\n') + '\n';
fs.writeFileSync(path.join(OUT, 'ICONS.txt'), list);

console.log(`${count} Bilder in ${OUT} erzeugt (${ICONS.length} Motive x ${Object.keys(STYLES).length} Stile)`);
