// Mattenstation: führt den Kampf ganz im Browser. Der Server wird nur zum Laden und zum Übertragen gebraucht.
import {S, D, $, h, api, handeln, dialog, fragen, toast, kennung, mmss, liste, name, person, klasse, matte, siegart, paar, darf, option, Fehler} from './grund.js';
import {auswerten} from './kern.js';

let neu = () => {}; // Seite neu zeichnen
export const setzen = f => neu = f;
const platz = m => `vits-kampf-${S.pfad}-${m}`, fach = () => `vits-ausgang-${S.pfad}`;
const lies = k => { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } };
// Läuft gleichmäßig weiter, auch wenn jemand die Uhr des Rechners verstellt
const uhr = () => performance.timeOrigin + performance.now();

export const meineMatte = () => S.ich?.matte || (() => { const m = localStorage[`vits-matte-${S.pfad}`]; return S.z?.matten[m] ? m : Object.keys(S.z?.matten || {})[0]; })();
export const kampfLokal = m => lies(platz(m));
const sichern = (m, k) => k ? localStorage.setItem(platz(m), JSON.stringify(k)) : localStorage.removeItem(platz(m));

// ---------- Uhr ----------
const restMs = k => Math.max(0, k.laeuft ? k.rest - (uhr() - k.seit) : k.rest);
const grenze = k => (k.satz.runden - k.runde) * k.satz.rundenzeit * 1000; // Reststand am Ende dieser Runde
export const anzeige = k => mmss(Math.ceil((k.phase === 'pause' ? restMs(k) : Math.max(restMs(k), grenze(k))) / 1000));

let ton;
function gong() {
  try {
    ton ||= new AudioContext(); ton.resume();
    for (const [f, l, d] of [[196, .6, 2.4], [294, .35, 1.8], [440, .2, 1.1]]) {
      const o = ton.createOscillator(), g = ton.createGain();
      o.frequency.value = f; g.gain.setValueAtTime(l, ton.currentTime); g.gain.exponentialRampToValueAtTime(.001, ton.currentTime + d);
      o.connect(g).connect(ton.destination); o.start(); o.stop(ton.currentTime + d);
    }
  } catch {}
}
let wach;
async function wachbleiben() { try { wach = wach?.released === false ? wach : await navigator.wakeLock?.request('screen'); } catch {} }

// Rundenende und Pausenende, auch nach dem Neuladen der Seite richtig
function takt(m) {
  const k = kampfLokal(m);
  if (!k || !k.laeuft) return k;
  if (k.phase === 'pause' && restMs(k) <= 0) { Object.assign(k, {phase: 'kampf', runde: k.runde + 1, laeuft: false}); k.rest = (k.satz.runden - k.runde + 1) * k.satz.rundenzeit * 1000; }
  else if (k.phase === 'kampf' && restMs(k) <= grenze(k)) {
    k.rest = grenze(k); k.laeuft = false;
    if (k.runde < k.satz.runden && k.satz.pause) Object.assign(k, {phase: 'pause', rest: k.satz.pause * 1000, laeuft: true, seit: uhr()});
    else if (k.runde < k.satz.runden) k.runde++;
    else k.phase = 'ende';
  } else return k;
  gong(); sichern(m, k); melden(m, k); neu();
  return k;
}

// Zwischenstand für Zuschauende im Netz. Kommt er nicht an, macht das nichts.
let mt;
function melden(m, k) {
  clearTimeout(mt);
  mt = setTimeout(() => { const a = auswerten(k.verlauf, k.satz); api(`t/${S.pfad}/live`, {matte: m, kampf: k.id, rot: a.rot, blau: a.blau, rot_v: a.verwarnungen.rot, blau_v: a.verwarnungen.blau, rest: Math.round(restMs(k) / 100), runde: k.runde, laeuft: k.laeuft, pause: k.phase === 'pause'}).catch(() => {}); }, 250);
}

// ---------- Ausgang: fertige Kämpfe, die noch zum Server müssen ----------
export const ausgang = () => lies(fach()) || [];
const ausgangSichern = l => localStorage.setItem(fach(), JSON.stringify(l));
let sendet = false;
export async function ausliefern() {
  if (sendet || !S.pfad) return;
  sendet = true;
  try {
    for (const e of ausgang().filter(e => !e.abgelehnt)) {
      try {
        await handeln(`kaempfe/${e.kampf}/ergebnis`, {...e.daten, alter_ms: Math.max(0, Date.now() - e.um)}, {still: true});
        ausgangSichern(ausgang().filter(x => x.daten.aktion !== e.daten.aktion));
        toast(D(`Kampf ${e.nr} ist übertragen.`, `Bout ${e.nr} has been sent.`));
      } catch (f) {
        if (!(f instanceof Fehler) || f.http === 0 || f.http >= 500 || f.http === 401) break; // später noch einmal
        ausgangSichern(ausgang().map(x => x.daten.aktion === e.daten.aktion ? {...x, abgelehnt: f.message} : x));
      }
    }
  } finally { sendet = false; neu(); }
}

// ---------- Ansicht ----------
const ECKE = e => e === 'rot' ? D('Rot', 'Red') : D('Blau', 'Blue');
const eintrag = e => `${ECKE(e.ecke)}: ${e.art === 'punkte' ? D(`${e.wert} ${e.wert === 1 ? 'Punkt' : 'Punkte'}`, `${e.wert} pt`) : e.art === 'verwarnung' ? D('Verwarnung', 'Caution') : D('Passivität', 'Passivity')}`;
export const verlaufTabelle = (v, tun) => v.length ? h`<table class="vl"><tbody>${v.map((e, i) => h`<tr><td class="${e.gestrichen ? 'weg' : ''}">${D('Runde', 'Period')} ${e.runde}, ${mmss(e.rest)}</td><td class="${e.gestrichen ? 'weg' : ''}">${eintrag(e)}</td><td>${e.gestrichen ? h`<small>${D('gestrichen', 'removed')}${e.kommentar ? ': ' + e.kommentar : ''}</small>` : tun ? h`<button class="l k" data-a="mStreichen" data-x="${i}">${D('Streichen', 'Remove')}</button>` : ''}</td></tr>`).reverse()}</tbody></table>` : h`<p class="mut">${D('Noch keine Wertung.', 'No score yet.')}</p>`;

export function ansicht() {
  const m = meineMatte(), k = takt(m), aus = ausgang();
  const wahl = !S.ich.matte && liste(S.z.matten).length > 1 && !k ? h`<label class="f" style="max-width:300px">${D('Diese Station gehört zu', 'This station belongs to')}<select data-c="mMatte">${liste(S.z.matten).filter(x => x.aktiv).map(x => option(x.id, x.name, m))}</select></label>` : '';
  const post = aus.map(e => h`<div class="${e.abgelehnt ? 'netz' : 'hin'}">${e.abgelehnt ? h`${D('Kampf', 'Bout')} ${e.nr}: ${e.abgelehnt} ${D('Endstand auf diesem Gerät', 'Final score on this device')}: ${e.stand}. <button class="l k" data-a="mVerwerfen" data-x="${e.daten.aktion}">${D('Verwerfen', 'Discard')}</button>` : D(`Kampf ${e.nr} wartet auf die Verbindung und wird von selbst übertragen. Dieses Fenster offen lassen.`, `Bout ${e.nr} is waiting for the connection and will be sent automatically. Keep this window open.`)}</div>`);
  if (k) return h`${post}${fuehren(m, k)}`;
  const da = liste(S.z.kaempfe).find(x => x.matte === m && ['aufgerufen', 'laeuft'].includes(x.status) && !aus.some(e => e.kampf === x.id));
  return h`${post}${wahl}<h2>${matte(m)}</h2>${!da ? h`<p class="next">${S.z.pause || S.z.matten[m]?.pause ? D('Pause. Neue Kämpfe starten, sobald die Turnierleitung die Matte freigibt.', 'Break. New bouts start when the tournament office releases the mat.') : D('Frei. Der nächste Kampf erscheint hier, sobald er aufgerufen ist.', 'Free. The next bout appears here once it is called.')}</p>`
    : h`<p><b>${D('Kampf', 'Bout')} ${da.nr}</b>, ${klasse(da.klasse)}, ${D('Runde', 'round')} ${da.runde}</p>${paar(da)}${da.status === 'aufgerufen' ? h`<p>${da.aufruf}. ${D('Aufruf', 'call')}</p><button class="h gross" data-a="mLaden" data-x="${da.id}">${D('Kampf auf diesem Gerät führen', 'Run bout on this device')}</button>` : h`<div class="hin">${D('Dieser Kampf wird auf einem anderen Gerät geführt. Ist es ausgefallen, kann die Turnierleitung ihn freigeben.', 'This bout is run on another device. If that device failed, the tournament office can release it.')}</div>`}`}
    <div class="reihe" style="margin-top:36px"><button class="l" data-a="mTv">${D('Fernsehbild öffnen', 'Open TV display')}</button></div>`;
}

function fuehren(m, k) {
  const a = auswerten(k.verlauf, k.satz), srv = S.z.kaempfe[k.id];
  const fremd = srv && !(srv.status === 'laeuft' && srv.ladung === k.ladung);
  const seite = e => h`<section class="ecke ${e === 'blau' ? 'b' : ''}"><b>${k[e].name}</b><small>${k[e].verein}</small><div class="p">${a[e]}</div><small>${D('Verwarnungen', 'Cautions')}: ${a.verwarnungen[e]}</small><div class="tasten">${k.satz.wertungen.map(w => h`<button data-a="mPunkte" data-x="${e}:${w}" aria-label="${ECKE(e)} ${w} ${D('Punkte', 'points')}">${w}</button>`)}<button class="q" data-a="mArt" data-x="${e}:passiv">${D('Passiv', 'Passive')}</button><button class="q" data-a="mArt" data-x="${e}:verwarnung">${D('Verwarnung', 'Caution')}</button></div></section>`;
  return h`${fremd ? h`<div class="netz">${D('Die Turnierleitung hat diesen Kampf freigegeben oder auf ein anderes Gerät gelegt. Dieses Gerät kann ihn nicht mehr übertragen.', 'The tournament office released this bout or moved it to another device. This device can no longer send it.')} <button class="l k" data-a="mAbbruch">${D('Hier schließen', 'Close here')}</button></div>` : ''}
  <p><b>${D('Kampf', 'Bout')} ${k.nr}</b>, ${k.klasse}, ${matte(m)}</p>
  <div class="uhrz"><div class="uhr" id="uhr">${anzeige(k)}</div><div><h3>${k.phase === 'pause' ? D('Rundenpause', 'Period break') : k.phase === 'ende' ? D('Zeit abgelaufen', 'Time is up') : `${D('Runde', 'Period')} ${k.runde} ${D('von', 'of')} ${k.satz.runden}`}</h3><div class="reihe">
    ${k.phase === 'kampf' ? h`<button class="h gross" data-a="mUhr">${k.laeuft ? D('Stopp', 'Stop') : 'Start'}</button>` : k.phase === 'pause' ? h`<button class="l" data-a="mPauseEnde">${D('Rundenpause beenden', 'End period break')}</button>` : ''}
    ${k.phase !== 'pause' && !k.laeuft ? h`<button class="k" data-a="mStell" data-x="1">+1 s</button><button class="k" data-a="mStell" data-x="-1">−1 s</button>` : ''}
    <button class="l" data-a="mTv">${D('Fernsehbild', 'TV display')}</button></div></div></div>
  ${a.ueberlegen && !k.laeuft ? h`<div class="hin">${D('Technische Überlegenheit für', 'Technical superiority for')} ${k[a.ueberlegen].name}</div>` : a.ueberlegen ? h`<div class="hin">${D('Punkteabstand für technische Überlegenheit erreicht', 'Point gap for technical superiority reached')}</div>` : ''}
  ${['rot', 'blau'].filter(e => a.verwarnungen[e] >= 3).map(e => h`<div class="hin">${D('Dritte Verwarnung für', 'Third caution for')} ${k[e].name}</div>`)}
  <div class="ecken">${seite('rot')}${seite('blau')}</div>
  <div class="reihe" style="margin:22px 0"><button class="h gross" data-a="mSieg" ${k.laeuft || fremd ? h`disabled` : ''}>${D('Sieg erklären', 'Declare winner')}</button>${k.verlauf.some(e => !e.gestrichen) ? h`<button class="l" data-a="mZurueck">${D('Letzten Eintrag zurücknehmen', 'Undo last entry')}</button>` : ''}</div>
  <details ${k.verlauf.length ? h`open` : ''}><summary>${D('Kampfverlauf', 'Bout log')}</summary>${verlaufTabelle(k.verlauf, true)}</details>`;
}

// ---------- Bedienung ----------
const aendern = f => { const m = meineMatte(), k = kampfLokal(m); if (!k) return; takt(m); const g = kampfLokal(m); if (f(g) === false) return; sichern(m, g); melden(m, g); neu(); };
const dazu = e => aendern(k => { k.verlauf.push({...e, runde: k.runde, rest: Math.ceil((k.phase === 'pause' ? grenze(k) : restMs(k)) / 1000)}); });
const ladungen = {};
export const A = {
  mMatte(x) { localStorage[`vits-matte-${S.pfad}`] = x; neu(); },
  mTv() { open(`#tv/${S.pfad}/${meineMatte()}`, `vits-tv-${meineMatte()}`, 'popup,width=960,height=540'); },
  async mLaden(id) {
    const m = meineMatte(), k = S.z.kaempfe[id], l = ladungen[id] ||= {ladung: kennung(), aktion: kennung()};
    const g = S.z.klassen[k.klasse || person(k.rot).klasse], satz = S.z.altersklassen[g.altersklasse].regelsatz;
    await handeln(`kaempfe/${id}/laden`, l);
    const e = x => ({name: name(k[x]), verein: person(k[x]).verein});
    delete ladungen[id];
    const lokal = {id, nr: k.nr, klasse: klasse(k.klasse), rot: e('rot'), blau: e('blau'), satz, ladung: l.ladung, verlauf: [], runde: 1, rest: satz.runden * satz.rundenzeit * 1000, laeuft: false, phase: 'kampf'};
    sichern(m, lokal); melden(m, lokal); wachbleiben(); neu();
  },
  mUhr: () => aendern(k => { if (k.phase !== 'kampf') return false; if (k.laeuft) { k.rest = restMs(k); k.laeuft = false; } else { k.laeuft = true; k.seit = uhr(); ton ||= new AudioContext(); ton.resume(); wachbleiben(); } }),
  mStell: x => aendern(k => { k.rest = Math.min((k.satz.runden - k.runde + 1) * k.satz.rundenzeit * 1000, Math.max(grenze(k), k.rest + x * 1000)); k.phase = k.runde === k.satz.runden && k.rest <= 0 ? 'ende' : 'kampf'; }),
  mPauseEnde: () => aendern(k => { if (k.phase !== 'pause') return false; Object.assign(k, {phase: 'kampf', runde: k.runde + 1, laeuft: false}); k.rest = (k.satz.runden - k.runde + 1) * k.satz.rundenzeit * 1000; }),
  mPunkte(x) { const [ecke, w] = x.split(':'); dazu({art: 'punkte', ecke, wert: +w}); },
  mArt(x) { const [ecke, art] = x.split(':'); dazu({art, ecke}); },
  mZurueck: () => aendern(k => { const e = k.verlauf.findLast(e => !e.gestrichen); if (!e) return false; e.gestrichen = true; e.kommentar = ''; }),
  mStreichen(i) { dialog(D('Eintrag streichen', 'Remove entry'), h`<p>${eintrag(kampfLokal(meineMatte()).verlauf[i])}</p><label class="f">${D('Kommentar (freiwillig)', 'Comment (optional)')}<input name="kommentar" maxlength="200" autofocus></label>`, {knopf: D('Streichen', 'Remove'), tun: d => aendern(k => { k.verlauf[i].gestrichen = true; k.verlauf[i].kommentar = d.kommentar; })}); },
  mSieg() {
    const m = meineMatte(), k = kampfLokal(m), a = auswerten(k.verlauf, k.satz), drei = ['rot', 'blau'].find(e => a.verwarnungen[e] >= 3);
    const art = drei ? 'VCA' : a.ueberlegen ? 'VSU' : k.phase === 'ende' ? 'VPO' : '', sieger = drei ? (drei === 'rot' ? 'blau' : 'rot') : a.fuehrt;
    const grund = {hoechste_wertungen: D('höhere Wertungen', 'higher scores'), wenigste_verwarnungen: D('weniger Verwarnungen', 'fewer cautions'), letzte_wertung: D('letzte Wertung', 'last score')}[a.grund];
    dialog(D('Sieg erklären', 'Declare winner'), h`<p class="next">${a.rot} : ${a.blau}</p>${grund && a.fuehrt ? h`<p>${D('Gleichstand, vorn liegt', 'Tie, ahead is')} ${k[a.fuehrt].name}: ${grund}.</p>` : ''}
      <label class="f">${D('Siegart', 'Type of victory')}<select name="siegart" required><option value="">${D('Bitte wählen', 'Please choose')}</option>${Object.keys(S.z.turnier.regeln.siegarten).map(c => option(c, `${siegart(c)} (${c})`, art))}</select></label>
      <fieldset class="wahl"><legend>${D('Sieger*in', 'Winner')}</legend>${['rot', 'blau'].map(e => h`<label><input type="radio" name="sieger" value="${e}" ${e === sieger ? h`checked` : ''}>${ECKE(e)}: ${k[e].name}</label>`)}</fieldset>
      <p>${D('Mit der Siegerklärung sind Wertungen und Sieg gesperrt.', 'Declaring the winner locks scores and result.')}</p>`, {knopf: D('Sieg erklären', 'Declare winner'), async tun(d) {
      if (!S.z.turnier.regeln.siegarten[d.siegart].beide && !d.sieger) throw new Fehler({de: 'Bitte Rot oder Blau wählen.', en: 'Choose red or blue.'});
      if (d.siegart === 'VPO' && k.phase !== 'ende' && !await fragen(D('Die Kampfzeit ist noch nicht abgelaufen. Trotzdem Punktsieg erklären?', 'Time is not up yet. Declare a win on points anyway?'))) return false;
      const e = {kampf: k.id, nr: k.nr, um: Date.now(), stand: `${a.rot}:${a.blau}, ${siegart(d.siegart)}${d.sieger ? ' ' + ECKE(d.sieger) : ''}`, daten: {aktion: kennung(), ladung: k.ladung, siegart: d.siegart, sieger: d.sieger || null, verlauf: k.verlauf, kampfzeit: Math.round(k.satz.runden * k.satz.rundenzeit - (k.phase === 'pause' ? grenze(k) : restMs(k)) / 1000)}};
      ausgangSichern([...ausgang(), e]); sichern(m, null); neu(); ausliefern();
    }});
  },
  async mVerwerfen(a) { if (await fragen(D('Das Ergebnis auf diesem Gerät endgültig löschen?', 'Permanently delete the result on this device?'))) { ausgangSichern(ausgang().filter(e => e.daten.aktion !== a)); neu(); } },
  async mAbbruch() { if (await fragen(D('Den Kampf auf diesem Gerät schließen? Der Verlauf hier geht verloren.', 'Close the bout on this device? Its log is lost.'))) { sichern(meineMatte(), null); neu(); } },
};

setInterval(() => {
  if (!S.z || !S.rollen.includes('matte')) return;
  const k = takt(meineMatte()), e = $('#uhr');
  if (e && k) e.textContent = anzeige(k);
}, 100);
setInterval(() => { if (S.z && darf('matte') && ausgang().some(e => !e.abgelehnt)) ausliefern(); }, 5000);
addEventListener('beforeunload', e => { if (S.z && S.rollen.includes('matte') && kampfLokal(meineMatte())?.laeuft) e.preventDefault(); });
addEventListener('keydown', e => { if (e.code === 'Space' && $('#uhr') && !$('dialog[open]') && !e.target.closest('button,input,select,textarea,summary,a')) { e.preventDefault(); A.mUhr(); } });

// ---------- Fernsehbild ----------
// Auf dem Rechner der Matte direkt aus dem Browser, also auch ohne Netz. Auf anderen Geräten über den Server.
export function fernseher(m) {
  const z = S.z;
  let k = kampfLokal(m), x;
  if (k) { const a = auswerten(k.verlauf, k.satz); x = {nr: k.nr, klasse: k.klasse, rot: k.rot, blau: k.blau, p: a, v: a.verwarnungen, zeit: anzeige(k), pause: k.phase === 'pause', runde: k.runde}; }
  else if (z) {
    const f = liste(z.kaempfe).find(q => q.matte === m && ['aufgerufen', 'laeuft'].includes(q.status)) || liste(z.kaempfe).filter(q => q.matte === m && q.ergebnis).sort((a, b) => (b.beendet || b.nr) - (a.beendet || a.nr))[0];
    const l = z && S.live[m];
    if (f) { const li = l?.kampf === f.id ? l : null; x = {nr: f.nr, klasse: klasse(f.klasse), rot: {name: name(f.rot), verein: person(f.rot).verein}, blau: {name: name(f.blau), verein: person(f.blau).verein}, p: f.ergebnis || li || {rot: 0, blau: 0}, v: {rot: li?.rot_v || 0, blau: li?.blau_v || 0}, zeit: f.ergebnis ? D('Ende', 'Final') : li ? liveZeit(li) : '', pause: li?.pause, runde: li?.runde, sieger: f.ergebnis?.sieger}; }
  }
  if (!x) return h`<div class="tv"><div class="tk"><span>${z?.turnier.name}</span><span>${z ? matte(m) : ''}</span></div><div style="display:grid;place-items:center"><img src="symbol.svg" alt="" style="height:60vh"></div></div>`;
  const s = e => h`<div class="ecke ${e === 'blau' ? 'b' : ''}"><b>${x[e].name}${x.sieger === e ? ' ✓' : ''}</b><small>${x[e].verein}</small><div class="p">${x.p[e]}</div><div class="vw">${x.v[e] ? `${D('Verwarnungen', 'Cautions')}: ${x.v[e]}` : ''}</div></div>`;
  return h`<div class="tv"><div class="tk"><span>${D('Kampf', 'Bout')} ${x.nr}, ${x.klasse}</span><span>${z ? matte(m) : ''}${x.runde ? `, ${x.pause ? D('Rundenpause', 'Period break') : D('Runde', 'Period') + ' ' + x.runde}` : ''}</span></div><div class="ecken">${s('rot')}${s('blau')}</div><div class="uhr ${x.pause ? 'pa' : 'an'}">${x.zeit}</div></div>`;
}
export const liveZeit = l => mmss(Math.ceil(Math.max(0, l.rest / 10 - (l.laeuft ? (Date.now() + S.versatz - l.zeit) / 1000 : 0))));
