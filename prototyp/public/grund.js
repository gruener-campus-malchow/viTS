// Zustand der Seite und gemeinsame Helfer
// Bei jedem Push erhöhen: kleine Schritte 0.11, 0.12 …, größere Funktionen aus dem Mockup 0.2, 0.3 …
export const VERSION = '0.1';
export const S = {ich: null, turniere: [], pfad: null, z: null, rollen: [], live: {}, naechster: null, versatz: 0, netz: true, lang: localStorage.vitsLang || (navigator.language?.startsWith('de') ? 'de' : 'en')};
export const D = (de, en) => S.lang === 'en' ? en : de;
export const $ = (q, w = document) => w.querySelector(q);

// Vorlage, die alles Eingesetzte maskiert. Nur Ergebnisse von h selbst bleiben HTML.
class Html { constructor(t) { this.t = t; } toString() { return this.t; } }
const masken = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};
const ein = x => x instanceof Html ? x.t : Array.isArray(x) ? x.map(ein).join('') : x === null || x === undefined || x === false ? '' : String(x).replace(/[&<>"']/g, c => masken[c]);
export const h = (s, ...w) => new Html(s.map((t, i) => t + (i < w.length ? ein(w[i]) : '')).join(''));

// randomUUID gibt es nur über HTTPS, im Hallennetz oft nicht
export const kennung = () => [...crypto.getRandomValues(new Uint8Array(16))].map(b => b.toString(16).padStart(2, '0')).join('');
export const liste = o => Object.values(o || {});
export const jetzt = () => Date.now() + S.versatz;
export const mmss = s => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
export const uhrzeit = ms => new Date(ms).toLocaleTimeString(S.lang, {hour: '2-digit', minute: '2-digit'});

let tz;
export function toast(t) { const e = $('#toast'); e.textContent = t; clearTimeout(tz); tz = setTimeout(() => e.textContent = '', 5000); }

export class Fehler extends Error { constructor(f, http) { super(f[S.lang] || f.de); Object.assign(this, f, {http}); } }

export async function api(p, d) {
  let r, x;
  const [w, q] = p.split('?');
  try {
    r = await fetch(`api.php?p=${encodeURIComponent(w)}${q ? '&' + q : ''}`, d === undefined ? {} : {method: 'POST', headers: {'Content-Type': 'application/json', 'X-Vits': '1'}, body: JSON.stringify(d)});
    x = await r.json();
  } catch { throw new Fehler({kennung: 'netz', de: 'Keine Verbindung zum Server. Bitte gleich noch einmal versuchen.', en: 'No connection to the server. Please try again shortly.'}, 0); }
  if (!r.ok) throw new Fehler(x.fehler, r.status);
  return x;
}

// Dialoge. felder: HTML des Formulars, tun(daten) wird beim Absenden gerufen und darf Fehler werfen
export function dialog(titel, inhalt, {knopf, tun, gefahr, breit} = {}) {
  const d = $('#dlg');
  d.style.width = breit ? 'min(94vw,820px)' : '';
  d.innerHTML = h`<h2 id="dlg-t">${titel}</h2><form method="dialog">${inhalt}<p class="fehl" role="alert"></p><div class="reihe">${knopf ? h`<button class="${gefahr ? 'w' : 'h'}" type="submit">${knopf}</button>` : ''}<button type="button" class="l" data-zu>${knopf ? D('Abbrechen', 'Cancel') : D('Schließen', 'Close')}</button></div></form>`;
  $('[data-zu]', d).onclick = () => d.close();
  $('form', d).onsubmit = async e => {
    e.preventDefault();
    const f = new FormData(e.target), daten = {};
    for (const k of new Set(f.keys())) daten[k] = $(`[name="${k}"]`, d).dataset.liste !== undefined ? f.getAll(k) : f.get(k);
    const b = $('[type=submit]', d); if (b) b.disabled = true;
    try { if (await tun?.(daten) !== false && $('form', d) === e.target) d.close(); }
    catch (x) { if (!(x instanceof Fehler)) console.error(x); if ($('.fehl', d)) $('.fehl', d).textContent = x.message; }
    if (b) b.disabled = false;
  };
  if (!d.open) d.showModal();
  return d;
}

// Rückfrage in einem eigenen Dialog über dem offenen
export const fragen = text => new Promise(ok => {
  const d = document.createElement('dialog');
  d.innerHTML = h`<h2>${D('Bitte bestätigen', 'Please confirm')}</h2><p>${text}</p><div class="reihe"><button class="h" value="1">${D('Ja, trotzdem', 'Yes, continue')}</button><button class="l" value="">${D('Abbrechen', 'Cancel')}</button></div>`;
  document.body.append(d);
  let ja = false;
  d.onclick = e => { const b = e.target.closest('button'); if (b) { ja = !!b.value; d.close(); } };
  d.onclose = () => { d.remove(); ok(ja); };
  d.showModal();
});

// Eine Handlung im Turnier. Dieselbe Kennung bei jedem neuen Versuch, so bucht der Server nichts doppelt.
let nachher = async () => {};
export const nachHandlung = f => nachher = f;
export async function handeln(weg, d = {}, {still} = {}) {
  const x = {...d, aktion: d.aktion || kennung(), stand: d.stand ?? S.z?.stand ?? 0, zugestimmt: []};
  for (let i = 0; ; i++) {
    try { const r = await api(`t/${S.pfad}/${weg}`, x); await nachher(); return r; }
    catch (f) {
      if (f.rueckfrage) { if (!await fragen(f.message)) throw new Fehler({kennung: 'abgebrochen', de: 'Nicht übernommen.', en: 'Not applied.'}, 0); x.zugestimmt.push(f.kennung); continue; }
      if (f.kennung === 'netz' && i < 2) { await new Promise(r => setTimeout(r, 700)); continue; }
      if (f.http === 409) await nachher();
      if (!still) toast(f.message);
      throw f;
    }
  }
}

// Namen und Bezeichnungen
export const person = id => S.z.personen?.[id] || {vorname: '?', nachname: '', verein: ''};
export const name = id => { const p = person(id); return `${p.vorname} ${p.nachname}`; };
export const klasse = id => { const k = S.z.klassen[id]; return k ? `${S.z.altersklassen[k.altersklasse].name} ${k.name}` : D('Freundschaft', 'Friendly'); };
export const matte = id => S.z.matten[id]?.name || '';
export const ROLLE = r => ({turnierleitung: D('Turnierleitung', 'Tournament office'), sprecher: D('Hallensprecher*in', 'Announcer'), matte: D('Matte', 'Mat'), kampfgericht: D('Kampfgericht', 'Referees'), zuschauen: D('Zuschauen', 'Spectator')})[r];
export const siegart = c => { const s = S.z.turnier.regeln.siegarten[c]; return s ? s[S.lang] : c; };
export const darf = (...r) => r.some(x => S.rollen.includes(x));
export const paar = k => { const s = k.ergebnis?.sieger; return h`<div class="paar"><div class="r ${s === 'rot' ? 'gewinnt' : ''}"><b>${name(k.rot)}</b><small>${person(k.rot).verein}</small></div><div class="b ${s === 'blau' ? 'gewinnt' : ''}"><b>${name(k.blau)}</b><small>${person(k.blau).verein}</small></div></div>`; };
export const option = (w, t, g) => h`<option value="${w}" ${w === g ? h`selected` : ''}>${t}</option>`;
