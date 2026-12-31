// Rahmen: Anmeldung, Navigation, Abfragen beim Server
import {VERSION, S, D, $, h, api, dialog, toast, Fehler, nachHandlung, darf, mmss, jetzt, ROLLE, option, liste} from './grund.js';
import * as V from './ansichten.js';
import * as M from './matte.js';

const SEITEN = {
  ablauf: [() => D('Ablauf', 'Schedule'), V.ablauf, ['turnierleitung', 'sprecher']],
  teilnahme: [() => D('Teilnahme', 'Entries'), V.teilnahme, ['turnierleitung']],
  matte: [() => D('Matte', 'Mat'), M.ansicht, ['matte']],
  gericht: [() => D('Kampfgericht', 'Referees'), V.gericht, ['kampfgericht']],
  halle: [() => D('Halle', 'Venue'), V.halle, null],
  ergebnisse: [() => D('Platzierung', 'Rankings'), V.ergebnisse, null],
  team: [() => 'Team', V.teamSeite, ['turnierleitung'], V.teamLaden],
  einstellungen: [() => D('Turnier', 'Settings'), V.einstellungen, ['turnierleitung']],
};
// Admin-Modus: blendet Seltenes und Folgenreiches ein. Schützt vor Versehen, die Rechte prüft der Server. Endet nach 30 Minuten.
const admin = () => !!S.ich && darfAdmin() && Date.now() < +(sessionStorage.vitsAdmin || 0);
const darfAdmin = () => S.ich.admin || darf('turnierleitung');
const adminHaken = () => gast || !darfAdmin() ? '' : h`<label class="adm"><input type="checkbox" data-c="admin" ${admin() ? h`checked` : ''}>${D('Admin-Modus', 'Admin mode')}</label>`;
let seite = null, koppel = null, abfrage = null, gast = false;
const app = $('#app');

// ---------- Rahmen ----------
function zeichnen() {
  const [a, b, c] = location.hash.slice(1).split('/');
  if (a === 'tv') return zeige(M.fernseher(c));
  if (gast) return zeige(rahmen(SEITEN[seite] || SEITEN.halle, ['halle', 'ergebnisse']));
  if (!S.ich) return;
  if (a === 'server' && darfAdmin()) return zeige(rahmen([() => 'Server', V.serverSeite], sichtbar()));
  if (a === 'geraete') return zeige(rahmen([() => D('Geräte', 'Devices'), geraeteSeite], sichtbar()));
  if (!S.z) return zeige(turnierWahl());
  zeige(rahmen(SEITEN[seite], sichtbar()));
}
const sichtbar = () => S.z ? Object.keys(SEITEN).filter(s => !SEITEN[s][2] || darf(...SEITEN[s][2])) : [];
function zeige(x) {
  const t = String(x);
  if (app.letztes === t) return;
  // Wer gerade in einem Feld ist, wird nicht unterbrochen
  if (app.contains(document.activeElement) && document.activeElement.matches('select,input,textarea') && app.letztes) return void (app.spaeter = true);
  const f = document.activeElement?.closest?.('[data-a]'), q = f && app.contains(f) ? `[data-a="${f.dataset.a}"][data-x="${CSS.escape(f.dataset.x ?? '')}"]` : null;
  const offen = [...app.querySelectorAll('details')].map(d => d.open), scroll = $('nav')?.scrollLeft;
  app.innerHTML = app.letztes = t;
  [...app.querySelectorAll('details')].forEach((d, i) => { if (offen[i] !== undefined && offen.length === app.querySelectorAll('details').length) d.open = offen[i]; });
  if (scroll) $('nav').scrollLeft = scroll;
  if (q) app.querySelector(q)?.focus({preventScroll: true});
}
function rahmen([titel, inhalt], menue) {
  const hier = location.hash.slice(1), z = {gericht: S.z && !gast ? liste(S.z.kaempfe).filter(k => k.status === 'uebertragen').length : 0};
  document.title = `${titel()} · ${S.z?.turnier.name || 'viTS'}`; document.documentElement.lang = S.lang;
  return h`<div class="rahmen"><div class="seite"><div class="kopf"><img src="symbol.svg" alt=""><div><b>${S.z?.turnier.name || 'viTS'}</b><small>${gast ? D('Zuschauen', 'Spectator') : S.ich.name + (S.ich.rolle ? `, ${ROLLE(S.ich.rolle)}` : '')}</small>${adminHaken()}</div></div>
  <nav aria-label="${D('Seiten', 'Pages')}">${menue.map(s => h`<a href="#${gast ? `t/${S.pfad}/${s}` : s}" ${hier === s || (gast && (seite || 'halle') === s) || (!gast && !['server', 'geraete'].includes(hier) && seite === s) ? h`aria-current="page"` : ''}>${SEITEN[s][0]()}${z[s] ? h`<span class="zahl">${z[s]}</span>` : ''}</a>`)}${gast ? '' : h`<a class="t" href="#geraete" ${hier === 'geraete' ? h`aria-current="page"` : ''}>${D('Geräte', 'Devices')}</a>${admin() ? h`<a class="t" href="#server" ${hier === 'server' ? h`aria-current="page"` : ''}>Server</a>` : ''}${admin() || S.turniere.length > 1 ? h`<a class="t" href="#turniere">${D('Turniere', 'Tournaments')}</a>` : ''}`}</nav>
  <div class="fuss"><button class="k" data-a="sprache">${S.lang === 'de' ? 'English' : 'Deutsch'}</button>${gast ? h`<a class="btn k" href="#">${D('Anmelden', 'Sign in')}</a>` : h`<button class="k" data-a="abmelden">${D('Abmelden', 'Sign out')}</button>`}<small>Version ${VERSION}</small></div></div>
  <main>${S.netz ? '' : h`<div class="netz">${D('Keine Verbindung zum Server. Angezeigt wird der letzte bekannte Stand.', 'No connection to the server. Showing the last known state.')}</div>`}${!gast && admin() ? h`<div class="hin">${D('Der Admin-Modus ist an. Du kannst jetzt neue Turniere anlegen und unter „Server“ Adresse und Postfach ändern, das gilt für alle Turniere. Er endet nach 30 Minuten von selbst.', 'Admin mode is on. You can now create tournaments and change address and mailbox under "Server", which affects all tournaments. It ends by itself after 30 minutes.')}</div>` : ''}<h1>${titel()}</h1>${inhalt()}</main></div>`;
}
const start = x => zeige(h`<div class="start"><div class="marke"><img src="symbol.svg" alt=""><b>viTS</b><span style="margin-left:auto"><button class="l k" data-a="sprache">${S.lang === 'de' ? 'English' : 'Deutsch'}</button></span></div>${x}</div>`);

// Adresse ändern, ohne dass die Seite sofort darauf reagiert
const still = a => history.replaceState(null, '', location.pathname + location.search + a);

// ---------- Anmelden ----------
async function anmeldeSeite() {
  clearInterval(abfrage);
  start(h`<h2>${D('Diesen Laptop anmelden', 'Sign in this laptop')}</h2><div class="paarung"><div><ol><li>${D('Auf dem Smartphone den Link aus deiner Einladung öffnen und anmelden.', 'Open the link from your invitation on your phone and sign in.')}</li><li>${D('Diesen Code mit der Kamera des Smartphones scannen.', 'Scan this code with your phone camera.')}</li><li>${D('Auf dem Smartphone Rolle wählen und bestätigen.', 'Choose a role on the phone and confirm.')}</li></ol><p>${D('Ohne Kamera: Auf dem Smartphone unter „Geräte“ diesen Code eintippen.', 'Without a camera: enter this code on your phone under "Devices".')}</p><p class="code" id="code">…</p><p class="mut">${D('Der Code gilt fünf Minuten und erneuert sich von selbst.', 'The code is valid for five minutes and renews itself.')}</p></div><div id="qr" style="min-height:340px"></div></div>
  <h2>${D('Du bist am Smartphone?', 'On a phone?')}</h2><p>${D('Dann brauchst du keinen Code. Öffne einfach den Link aus deiner Einladung.', 'You do not need a code. Just open the link from your invitation.')}</p>`);
  let k;
  const hole = async () => { try { k = await api('kopplung/anfordern', {}); if (!$('#code')) return; $('#code').textContent = k.code.slice(0, 4) + ' ' + k.code.slice(4); $('#qr').innerHTML = h`<img class="qr" src="${k.qr}" alt="QR-Code">`; } catch (e) { k = null; if ($('#qr')) $('#qr').textContent = e.message; } };
  await hole();
  if (!$('#code') || S.ich) return; // inzwischen woanders
  const uhr = abfrage = setInterval(async () => {
    if (!$('#code')) return clearInterval(uhr);
    if (document.hidden) return;
    if (!k) return hole();
    try {
      const r = await api('kopplung/abfragen', {geheim: k.geheim});
      if (abfrage !== uhr) return;
      if (r.zustand === 'abgelaufen') await hole();
      if (r.zustand === 'angemeldet') { clearInterval(uhr); if (r.turnier) localStorage.vitsTurnier = r.turnier; still(''); await los(); }
    } catch {}
  }, 2000);
}
function einrichtenSeite() {
  start(h`<h2>${D('viTS einrichten', 'Set up viTS')}</h2><p>${D('Auf dem Server liegt im Datenordner die Datei „einrichtung.txt“. Den Code darin hier eintragen. So kann nur anfangen, wer Zugriff auf den Server hat.', 'The data folder on the server contains the file "einrichtung.txt". Enter its code here. This way only someone with server access can begin.')}</p><p><a href="pruefung.php">${D('Vorher prüfen, ob der Webspace passt', 'Check the web space first')}</a></p><form id="ein" style="max-width:520px"><label class="f">Code<input name="code" required autocomplete="off"></label><label class="f">${D('Dein Name', 'Your name')}<input name="name" required maxlength="80"></label><label class="f">${D('Deine E-Mail', 'Your email')}<input name="email" type="email" required></label><p class="fehl" role="alert"></p><div><button class="h">${D('Einrichten', 'Set up')}</button></div></form>`);
  $('#ein').onsubmit = async e => { e.preventDefault(); try { await api('einrichten', Object.fromEntries(new FormData(e.target))); document.activeElement?.blur(); still(''); await los(); } catch (x) { $('.fehl').textContent = x.message; } };
}
async function einladungSeite(code) {
  try {
    const e = await api('einladung/ansehen', {code});
    start(h`<h2>${D('Hallo', 'Hello')} ${e.name}</h2><p class="next">${e.turnier}<br><small>${e.rollen.map(ROLLE).join(', ')}</small></p>${S.ich && S.ich.name !== e.name ? h`<div class="hin">${D(`In diesem Browser ist gerade ${S.ich.name} angemeldet und wird dann abgemeldet.`, `${S.ich.name} is signed in on this browser and will be signed out.`)}</div>` : ''}<button class="h gross" id="an">${D('Auf diesem Gerät anmelden', 'Sign in on this device')}</button>`);
    $('#an').onclick = async () => { try { const r = await api('einladung/annehmen', {code}); localStorage.vitsTurnier = r.turnier; S.pfad = S.z = null; still(sessionStorage.vitsKoppeln ? `#koppeln/${sessionStorage.vitsKoppeln}` : ''); await los(); } catch (x) { toast(x.message); } };
  } catch (x) { start(h`<h2>${D('Einladung', 'Invitation')}</h2><p>${x.message}</p><a class="btn" href="#">${D('Zur Startseite', 'To the start page')}</a>`); }
}

// Smartphone bestätigt den Laptop
async function koppelSeite(code) {
  if (!S.ich) {
    sessionStorage.vitsKoppeln = code;
    return start(h`<h2>${D('Dieser Browser ist noch nicht angemeldet', 'This browser is not signed in yet')}</h2><p>${D('Öffne zuerst den Link aus deiner Einladung in genau diesem Browser. Danach geht es hier weiter.', 'First open the link from your invitation in this same browser. Then you can continue here.')}</p><p>${D('Schon in der Mail-App angemeldet? Dann tippe dort unter „Geräte“ diesen Code ein:', 'Already signed in inside your mail app? Enter this code there under "Devices":')}</p><p class="code">${code.slice(0, 4)} ${code.slice(4)}</p>`);
  }
  delete sessionStorage.vitsKoppeln;
  try {
    const k = await api('kopplung/ansehen', {code}), T = S.turniere;
    const rollen = t => (S.ich.rolle ? [] : [['', D('Alle meine Rollen', 'All my roles')]]).concat(t.rollen.map(r => [r, ROLLE(r)]));
    const zeig = async pf => {
      const t = T.find(x => x.pfad === pf) || T[0], z = t && t.rollen.includes('matte') ? (await api(`t/${t.pfad}/stand`)).zustand : null;
      start(h`<h2>${D('Laptop anmelden', 'Sign in a laptop')}</h2><p class="code">${k.code.slice(0, 4)} ${k.code.slice(4)}</p><p>${k.geraet}. ${D('Steht derselbe Code auf dem Gerät vor dir? Bestätige nur dann.', 'Does the device in front of you show the same code? Confirm only then.')}</p><form id="kop" style="max-width:480px">${T.length > 1 || S.ich.verwaltung ? h`<label class="f">${D('Turnier', 'Tournament')}<select name="turnier">${T.map(x => option(x.pfad, x.name, t?.pfad))}${S.ich.verwaltung ? option('', D('Alles, auch Serververwaltung', 'Everything, including server administration'), t ? undefined : '') : ''}</select></label>` : ''}<div id="rw">${t ? h`<label class="f">${D('Rolle auf dem Laptop', 'Role on the laptop')}<select name="rolle">${rollen(t).map(([w, n]) => option(w, n, t.rollen.length === 1 ? t.rollen[0] : ''))}</select></label><label class="f" id="mw" hidden>${D('Matte', 'Mat')}<select name="matte">${liste(z?.matten).filter(m => m.aktiv && (!S.ich.matte || m.id === S.ich.matte)).map(m => option(m.id, m.name))}</select></label>` : ''}</div><p class="fehl" role="alert"></p><div><button class="h gross">${D('Bestätigen', 'Confirm')}</button></div></form>`);
      const f = $('#kop'), mat = () => { if (f.rolle) $('#mw').hidden = f.rolle.value !== 'matte'; };
      mat(); if (f.rolle) f.rolle.onchange = mat;
      if (f.turnier) f.turnier.onchange = () => { const w = f.turnier.value; f.turnier.blur(); if (w) zeig(w); else $('#rw').innerHTML = ''; };
      f.onsubmit = async e => { e.preventDefault(); const tp = f.turnier ? f.turnier.value || null : t?.pfad, ro = tp && f.rolle?.value || null; try { await api('kopplung/bestaetigen', {code, turnier: tp, rolle: ro, matte: ro === 'matte' ? f.matte.value : null}); document.activeElement?.blur(); start(h`<h2>${D('Der Laptop ist angemeldet', 'The laptop is signed in')}</h2><p>${D('Du kannst das Smartphone weglegen oder hier weitermachen.', 'You can put the phone away or continue here.')}</p><a class="btn" href="#geraete">${D('Weiter', 'Continue')}</a>`); } catch (x) { $('.fehl').textContent = x.message; } };
    };
    await zeig(S.pfad);
  } catch (x) { start(h`<h2>${D('Laptop anmelden', 'Sign in a laptop')}</h2><p>${x.message}</p><a class="btn" href="#geraete">${D('Code eintippen', 'Enter code')}</a>`); }
}

let geraete = [];
function geraeteSeite() {
  return h`<h2>${D('Laptop mit diesem Gerät anmelden', 'Sign in a laptop with this device')}</h2><p>${D('viTS auf dem Laptop öffnen und den Code dort mit der Kamera scannen. Oder hier eintippen:', 'Open viTS on the laptop and scan the code with your camera. Or enter it here:')}</p><form id="ck" class="reihe" style="display:flex"><input name="code" aria-label="Code" placeholder="ABCD 2345" autocapitalize="characters" autocomplete="off" style="max-width:220px"><button class="h">${D('Weiter', 'Continue')}</button></form>
  <h2>${D('Deine angemeldeten Geräte', 'Your signed-in devices')}</h2><table class="stapel"><tbody>${geraete.map(g => h`<tr><td>${g.geraet}</td><td>${g.dieses ? D('Dieses Gerät', 'This device') : D('Zuletzt aktiv', 'Last active') + ' ' + new Date(g.gesehen * 1000).toLocaleString(S.lang, {dateStyle: 'short', timeStyle: 'short'})}</td><td>${g.rolle ? ROLLE(g.rolle) : D('Alle Rollen', 'All roles')}${g.matte && S.z?.matten[g.matte] ? `, ${S.z.matten[g.matte].name}` : ''}</td><td>${g.dieses || S.ich.rolle ? '' : h`<button class="l k" data-a="geraetAb" data-x="${g.id}">${D('Abmelden', 'Sign out')}</button>`}</td></tr>`)}</tbody></table>`;
}
function turnierWahl() {
  return h`<div class="start"><div class="marke"><img src="symbol.svg" alt=""><b>viTS</b></div><div class="reihe">${adminHaken()}</div><h2>${D('Turniere', 'Tournaments')}</h2>${S.turniere.map(t => h`<div class="reihe"><button data-a="turnier" data-x="${t.pfad}">${t.name}</button><small>${t.datum}, ${t.rollen.map(ROLLE).join(', ')}</small></div>`)}${S.turniere.length ? '' : h`<p>${S.ich.verwaltung ? D('Noch kein Turnier. Leg eins an, auf Wunsch mit erfundenen Beispieldaten zum Durchspielen.', 'No tournament yet. Create one, with fictional sample data if you like.') : D('Du hast gerade in keinem Turnier eine Rolle.', 'You currently have no role in any tournament.')}</p>`}<div class="reihe" style="margin-top:30px">${admin() || (S.ich.verwaltung && !S.turniere.length) ? h`<button class="h" data-a="turnierNeu">${D('Turnier anlegen', 'Create tournament')}</button><a class="btn" href="#server">Server</a>` : ''}<a class="btn" href="#geraete">${D('Geräte', 'Devices')}</a><button class="l" data-a="abmelden">${D('Abmelden', 'Sign out')}</button></div></div>`;
}

// ---------- Aktionen ----------
const A = {...V.A, ...M.A,
  sprache() { S.lang = localStorage.vitsLang = S.lang === 'de' ? 'en' : 'de'; if (S.ich) api('sprache', {sprache: S.lang}).catch(() => {}); app.letztes = null; weg(); },
  admin() {
    if (admin()) delete sessionStorage.vitsAdmin; else sessionStorage.vitsAdmin = Date.now() + 18e5;
    if (!admin() && location.hash === '#server') location.hash = ''; else zeichnen();
  },
  async abmelden() { if (M.ausgang().length && !confirm2()) return; await api('abmelden', {}); delete sessionStorage.vitsAdmin; S.ich = S.z = S.pfad = null; still(''); await los(); },
  turnier(p) { localStorage.vitsTurnier = p; S.pfad = p; S.z = null; seite = null; location.hash = ''; holen(); },
  async geraetAb(id) { await api('geraete/abmelden', {id}); await geraeteLaden(); },
  turnierNeu() { dialog(D('Turnier anlegen', 'Create tournament'), h`<label class="f">Name<input name="name" required maxlength="80" value="${D('Testturnier', 'Test tournament')}"></label><div class="zwei"><label class="f">${D('Ort', 'Place')}<input name="ort" maxlength="80"></label><label class="f">${D('Datum', 'Date')}<input name="datum" type="date" required value="${new Date().toLocaleDateString('sv')}"></label><label class="f">${D('Matten', 'Mats')}<input name="matten" type="number" min="1" max="12" value="2"></label></div><fieldset class="wahl"><label><input type="checkbox" name="beispiel" value="1" checked>${D('Erfundene Teilnehmende eintragen (U14, drei Gewichtsklassen)', 'Add fictional wrestlers (U14, three weight classes)')}</label></fieldset>`, {knopf: D('Anlegen', 'Create'), async tun(d) { const r = await api('turniere', {...d, matten: +d.matten}); await ichHolen(); A.turnier(r.pfad); }}); },
};
const confirm2 = () => { toast(D('Hier wartet noch ein Ergebnis auf die Übertragung. Bitte erst übertragen lassen.', 'A result is still waiting to be sent. Please let it finish first.')); return false; };
document.addEventListener('click', async e => {
  const b = e.target.closest('[data-a]');
  if (!b || b.disabled || !A[b.dataset.a]) return;
  b.disabled = true;
  try { await A[b.dataset.a](b.dataset.x ?? ''); } catch (x) { if (!(x instanceof Fehler)) console.error(x); else if (x.kennung !== 'abgebrochen') toast(x.message); }
  b.disabled = false;
});
document.addEventListener('change', e => { const c = e.target.dataset?.c; if (c) { e.target.blur(); A[c](e.target.value); } });
app.addEventListener('focusout', () => setTimeout(() => { if (app.spaeter) { app.spaeter = false; zeichnen(); } }, 50));
app.addEventListener('submit', e => { if (e.target.id === 'ck') { e.preventDefault(); const c = e.target.code.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase(); document.activeElement.blur(); if (c) location.hash = `koppeln/${c}`; } });
// Zeilen ziehen
let zieh = null;
app.addEventListener('dragstart', e => { zieh = e.target.closest?.('tr[data-k]')?.dataset.k; e.dataTransfer?.setData('text/plain', zieh || ''); });
app.addEventListener('dragover', e => { const t = e.target.closest('tr[data-k]'); if (!zieh || !t) return; e.preventDefault(); app.querySelectorAll('.ziel').forEach(x => x.classList.remove('ziel')); t.classList.add('ziel'); });
app.addEventListener('drop', e => { const t = e.target.closest('tr[data-k]'); if (zieh && t) { e.preventDefault(); A.ziehen(`${zieh}:${t.dataset.k}`); } });
app.addEventListener('dragend', () => { zieh = null; app.querySelectorAll('.ziel').forEach(x => x.classList.remove('ziel')); zeichnen(); });

// ---------- Daten ----------
async function ichHolen() { const x = await api('ich'); S.ich = x.ich; S.turniere = x.turniere || []; S.regeln = x.regeln; if (x.ich && !localStorage.vitsLang) S.lang = x.ich.sprache; return x; }
async function geraeteLaden() { geraete = (await api('geraete')).geraete; zeichnen(); }
let holt = false;
async function holen() {
  if (!S.pfad || holt) return;
  holt = true;
  const pfad = S.pfad;
  try {
    const x = await api(`t/${pfad}/${gast ? 'oeffentlich' : 'stand'}?seit=${S.z?.stand ?? -1}`);
    if (pfad !== S.pfad) return;
    S.netz = true; S.versatz = x.jetzt - Date.now(); S.live = x.live; S.naechster = x.naechster;
    if (x.zustand) { S.z = x.zustand; S.rollen = x.rollen || []; }
    if (!gast && !sichtbar().includes(seite)) weg(); else if (!zieh) zeichnen();
  } catch (e) {
    if (e.http === 401) { S.ich = null; if (!M.ausgang().length) { S.z = null; await los(); } else toast(e.message); }
    else if (e.http === 403 || e.http === 404) { S.pfad = S.z = null; delete localStorage.vitsTurnier; if (!gast) await ichHolen(); zeichnen(); toast(e.message); }
    else { S.netz = false; zeichnen(); }
  } finally { holt = false; }
}
S.zeichnen = zeichnen; S.holen = holen;
M.setzen(zeichnen);
nachHandlung(async () => { while (holt) await new Promise(r => setTimeout(r, 40)); await holen(); });

// ---------- Wege ----------
async function weg() {
  const [a, b, c] = location.hash.slice(1).split('/');
  clearInterval(abfrage);
  gast = false;
  if (a === 'einladung') { return einladungSeite(b); }
  if (a === 't' || (a === 'tv' && !(S.ich && S.turniere.some(t => t.pfad === b)))) { if (S.pfad !== b || !S.gast) S.z = null; S.pfad = b; gast = S.gast = true; seite = c && SEITEN[c] ? c : 'halle'; return holen(); }
  if (S.gast) { S.gast = false; S.pfad = S.z = null; }
  if (a === 'koppeln' && b) return koppelSeite(b);
  if (!S.ich) return S.einrichten ? einrichtenSeite() : anmeldeSeite();
  if (a === 'tv') { if (S.pfad !== b) { S.pfad = b; S.z = null; } return S.z ? zeichnen() : holen(); }
  if (a === 'turniere') { S.pfad = S.z = seite = null; delete localStorage.vitsTurnier; await ichHolen(); return zeichnen(); }
  if (!S.pfad) { S.pfad = S.turniere.find(t => t.pfad === localStorage.vitsTurnier)?.pfad || (S.turniere.length === 1 && !S.ich.verwaltung ? S.turniere[0].pfad : null); if (S.pfad) await holen(); }
  if (a === 'geraete') { zeichnen(); return geraeteLaden(); }
  if (a === 'server' && darfAdmin()) { if (!admin()) sessionStorage.vitsAdmin = Date.now() + 18e5; zeichnen(); await V.serverLaden(); return zeichnen(); }
  if (S.z) {
    const s = sichtbar();
    seite = s.includes(a) ? a : s.includes(seite) && !a ? seite : s[0];
    zeichnen();
    if (SEITEN[seite][3]) { await SEITEN[seite][3](); zeichnen(); }
  } else zeichnen();
}
async function los() {
  try { const x = await ichHolen(); S.einrichten = x.einrichten; await weg(); }
  catch (e) { start(h`<h2>${D('Keine Verbindung', 'No connection')}</h2><p>${e.message}</p>`); setTimeout(los, 5000); }
}
addEventListener('hashchange', () => { app.scrollIntoView(); weg(); });
let n = 0;
setInterval(() => { n++; if (S.pfad && !$('.start') && (!document.hidden || n % 5 === 0)) holen(); }, 2000);
// Laufende Uhren
setInterval(() => {
  for (const e of document.querySelectorAll('[data-bis]')) e.textContent = mmss(Math.max(0, Math.ceil((e.dataset.bis - jetzt()) / 1000)));
  for (const e of document.querySelectorAll('[data-live]')) if (S.live[e.dataset.live]) e.textContent = M.liveZeit(S.live[e.dataset.live]);
  if (location.hash.startsWith('#tv/')) zeichnen();
}, 200);
los();
