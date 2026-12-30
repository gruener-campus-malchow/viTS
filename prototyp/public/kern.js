// Gleiche Regeln wie src/Kern/Wertung.php. Nötig, weil die Matte auch ohne Server weiterrechnen muss.
// tests/kern.php prüft, dass beide immer dasselbe liefern.
export function auswerten(verlauf, satz) {
  const p = {rot: 0, blau: 0}, v = {rot: 0, blau: 0}, h = {rot: [], blau: []};
  let letzte = null;
  for (const e of verlauf) {
    if (e.gestrichen || !(e.ecke in p)) continue;
    if (e.art === 'punkte') { p[e.ecke] += e.wert; h[e.ecke].push(e.wert); letzte = e.ecke; }
    else if (e.art === 'verwarnung') v[e.ecke]++;
  }
  let fuehrt = null, grund = null;
  if (p.rot !== p.blau) { fuehrt = p.rot > p.blau ? 'rot' : 'blau'; grund = 'punkte'; }
  else for (const k of satz.gleichstand) {
    const x = k === 'hoechste_wertungen' ? hoehere(h.rot, h.blau) : k === 'wenigste_verwarnungen' ? Math.sign(v.blau - v.rot) : k === 'letzte_wertung' && letzte ? (letzte === 'rot' ? 1 : -1) : 0;
    if (x) { fuehrt = x > 0 ? 'rot' : 'blau'; grund = k; break; }
  }
  return {rot: p.rot, blau: p.blau, verwarnungen: v, fuehrt, grund, ueberlegen: Math.abs(p.rot - p.blau) >= satz.ueberlegenheit ? fuehrt : null};
}
function hoehere(a, b) {
  a = [...a].sort((x, y) => y - x); b = [...b].sort((x, y) => y - x);
  for (let i = 0; i < Math.max(a.length, b.length); i++) { const x = Math.sign((a[i] ?? 0) - (b[i] ?? 0)); if (x) return x; }
  return 0;
}
