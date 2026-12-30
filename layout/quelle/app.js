// Seite: id, Farbgruppe, Name, Symbol, Abschnitte
const SEITEN=[['ueberblick',0,'Überblick','layout-dashboard','todo lage heute'],['team',0,'Team','message-square','nachrichten checkliste team'],['turnier',1,'Turnier','trophy','turnier zeitplan ausschreibung'],['regeln',1,'Regeln','sliders-horizontal','regeln altersklassen klassen'],['teilnahme',1,'Teilnahme','users','vereine sportler'],['halle',1,'Halle','monitor-cog','matten werbung'],['einlass',2,'Check-in','user-check','checkin kasse waage'],['auslosung',2,'Auslosung','shuffle','gruppen auslosung'],['kaempfe',2,'Kämpfe','circle-dot','einteilung kreinsatz pausenmodus punktezettel'],['protest',2,'Protest','gavel','protest korrektur'],['ehrung',3,'Ehrung','award','platzierung urkunde urkunden siegerehrung'],['abschluss',3,'Abschluss','archive','abrechnung auswertung archiv']];
const ROLLEN={'Turnierleitung':null,'Wettkampfbüro':'todo heute nachrichten checkliste vereine sportler checkin punktezettel urkunden siegerehrung','Kasse':'heute nachrichten checkliste kasse abrechnung','Hauptkampfrichter':'todo lage heute nachrichten waage einteilung kreinsatz protest korrektur','Aufbau und Technik':'heute nachrichten checkliste zeitplan matten'};
const DESIGNS={modern:['m','Modern'],barrierearm:['b','Barrierearm'],traditionell:['t','Traditionell']};
const PERSON='Runa Dierks';
const Z={design:'modern',rolle:'Turnierleitung',an:true,seite:'ueberblick',ab:'todo',format:'auto',groesse:1,farbe:'hell',einzeln:false,hilfe:false,f:{}};
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)],esc=s=>String(s).replace(/[&<>"]/g,c=>`&#${c.charCodeAt(0)};`);
const ic=n=>`<svg class="i" viewBox="0 0 24 24" aria-hidden="true">${IC[n]}</svg>`,von=id=>M.find(m=>m[0]===id);
const app=$('#app'),b=()=>Z.design==='barrierearm',ruhig=matchMedia('(prefers-reduced-motion:reduce)');
const darf=x=>!ROLLEN[Z.rolle]||ROLLEN[Z.rolle].split(' ').includes(x);
const teile=s=>s[4].split(' ').filter(darf).map(von),seiten=()=>SEITEN.filter(s=>teile(s).length),jetzt=()=>SEITEN.find(s=>s[0]===Z.seite);
const todos=()=>TODO.filter(t=>darf(t[0])),zahl=m=>m[0]==='todo'?todos().length:m[9]||0;
const z=n=>n?`<span class="z" aria-hidden="true">${n}</span><span class="nurvor">, ${n} offen</span>`:'';
const opt=(l,w)=>l.map(([v,t])=>`<option value="${v}" ${v===w?'selected':''}>${t}</option>`).join('');
function kopf(){const s=seiten();return`<header class="o"><div class="wahl">
<label class="wb">${ic('palette')}<span>Design</span><select id="w-design" aria-label="Design">${opt(Object.entries(DESIGNS).map(([k,v])=>[k,v[1]]),Z.design)}</select></label>
${Z.an?`<label class="wb ro">${ic('id-card')}<span>Rolle</span><select id="w-rolle" aria-label="Rolle">${opt(Object.keys(ROLLEN).map(r=>[r,r]),Z.rolle)}</select></label>`:''}
<button class="wb lg" id="w-login">${ic(Z.an?'log-out':'log-in')}<span>${Z.an?'Abmelden':'Anmelden'}</span></button></div>
<div class="in"><div class="kz"><vits-logo art="symbol" still></vits-logo><strong class="tn">Offene Landesmeisterschaften</strong><span>${Z.an?`${PERSON}, ${Z.rolle}`:'Niemand angemeldet'}</span><time>11:40</time></div>
<nav class="menue" aria-label="Menü">${Z.an?`<button class="pf" data-pf="-1" aria-label="Menü zurück">${ic('chevron-left')}</button><div class="lauf"><div class="band">${s.map(p=>{const n=p[0]==='ueberblick'?0:teile(p).reduce((a,m)=>a+zahl(m),0);return`<button class="m g${p[1]}" data-s="${p[0]}" ${p[0]===Z.seite?'aria-current="page"':''}>${ic(p[3])}<span>${p[2]}</span>${z(n)}</button>`}).join('')}</div></div><button class="pf" data-pf="1" aria-label="Menü weiter">${ic('chevron-right')}</button>`:''}</nav></div></header>`}
const wahl=(t,k,l)=>`<fieldset><legend>${t}</legend><div>${l.map(([v,n])=>`<button data-h="${k}" data-v="${v}" aria-pressed="${String(Z[k])===String(v)}">${n}</button>`).join('')}</div></fieldset>`;
const hilfe=()=>`<div class="hilfe"><details ${Z.hilfe?'open':''}><summary>Hilfen einstellen</summary><div>${wahl('Schriftgröße','groesse',[[1,'Groß'],[1.25,'Größer'],[1.5,'Sehr groß']])}${wahl('Farben','farbe',[['hell','Schwarz auf Weiß'],['dunkel','Weiß auf Schwarz'],['gelb','Gelb auf Schwarz']])}${wahl('Abschnitte','einzeln',[[false,'Alle untereinander'],[true,'Einzeln zeigen']])}</div></details></div>`;
function inhalt(m){
  if(m[0]==='todo')return`<ul class="todo">${todos().map(t=>`<li><button data-zu="${t[0]}">${ic(von(t[0])[3])}<span><strong>${t[1]}</strong><small>${t[2]}</small></span><em>${t[3]}</em></button></li>`).join('')}</ul>`;
  if(m[0]==='lage')return`<div class="matten">${MAT.map(a=>`<article class="mt"><header><span>Matte ${a[0]}</span><span>${a[7]}</span></header><p>Kampf ${a[2]}, ${a[1]}</p><div class="st"><span><b class="nurvor">Rot</b><i>${a[5]}</i>${a[3]}</span><span><b class="nurvor">Blau</b><i>${a[6]}</i>${a[4]}</span></div><p>${a[8]} von ${a[9]} fertig</p><div class="bal"><i style="width:${a[8]/a[9]*100}%"></i></div></article>`).join('')}</div>`;
  if(m[0]==='heute')return`<ol class="uhr">${TAG.map(t=>`<li class="${t[2]}"><strong>${t[0]}</strong>${t[1]}<small>${{d:'vorbei',j:'läuft'}[t[2]]||'kommt noch'}</small></li>`).join('')}</ol>`;
  if(!m[7])return`<div class="felder">${m[8].map((f,i)=>{const id=`f-${m[0]}-${i}`;return`<label for="${id}">${f[0]}<input id="${id}" value="${esc(Z.f[id]??f[1])}"></label>`}).join('')}</div>`;
  return`<div class="tab"><table><thead><tr>${m[7].map(h=>`<th scope="col">${h}</th>`).join('')}</tr></thead><tbody>${m[8].map(r=>`<tr>${r.map((c,i)=>`<td data-l="${m[7][i]}">${c}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`}
function haupt(){if(!Z.an)return`<h1>Anmelden</h1><section id="a-login"><div class="hk"><h2>${ic('log-in')}An dieser Station anmelden</h2></div><p>In der Skizze genügt ein Klick auf „Anmelden“.</p><div class="felder"><label for="l-name">Name<select id="l-name"><option>${PERSON}</option></select></label><label for="l-pin">PIN<input id="l-pin" type="password" inputmode="numeric" autocomplete="off"></label></div><div class="akt" style="margin-top:18px"><button data-login>Anmelden</button></div></section>`;
  const s=jetzt(),t=teile(s);return`<h1>${s[2]}</h1>${t.map((m,i)=>`<section id="a-${m[0]}" aria-labelledby="h-${m[0]}" class="${m[0]===Z.ab?'da':''}"><div class="hk"><h2 id="h-${m[0]}" tabindex="-1">${ic(m[3])}${m[4]}</h2><button class="vor" data-vor="${m[0]}">${ic('volume-2')}<span>Vorlesen</span></button>${m[6].length?`<div class="akt">${m[6].map(a=>`<button data-a>${a}</button>`).join('')}</div>`:''}</div><p>${m[5]}</p>${inhalt(m)}<div class="eins">${i?`<button data-ab="${t[i-1][0]}">Zurück: ${t[i-1][2]}</button>`:''}${t[i+1]?`<button data-ab="${t[i+1][0]}">Weiter: ${t[i+1][2]}</button>`:''}</div><button class="hoch" data-hoch>${ic('arrow-up')}Zum Menü</button></section>`).join('')}`}
const bogen=()=>Z.an?teile(jetzt()).map(m=>`<button data-ab="${m[0]}" title="${m[2]}" ${m[0]===Z.ab?'aria-current="true"':''}>${ic(m[3])}<span>${m[2]}</span>${z(zahl(m))}</button>`).join(''):'';
let lauf,mass=1,ziel=null;
function alles(){speechStop();if(!seiten().some(s=>s[0]===Z.seite)){Z.seite=seiten()[0][0];Z.ab=''}if(!teile(jetzt()).some(m=>m[0]===Z.ab))Z.ab=teile(jetzt())[0][0];
  app.innerHTML=`<button class="sprung" data-inhalt>Zum Inhalt springen</button>${kopf()}${b()?hilfe():''}<div class="u"><nav class="bogen" aria-label="Auf dieser Seite">${bogen()}</nav><main tabindex="-1">${haupt()}</main></div><div id="info" role="status"></div>`;
  lauf=$('.lauf');if(lauf){lauf.addEventListener('scroll',rand,{passive:true});ziehen(lauf)}$('main').addEventListener('scroll',spion,{passive:true});passen();mitte(false)}
function seite(id,ab){speechStop();Z.seite=id;const t=teile(jetzt());Z.ab=ab||t[0][0];for(const e of $$('.m'))e.dataset.s===id?e.setAttribute('aria-current','page'):e.removeAttribute('aria-current');
  $('.bogen').innerHTML=bogen();$('main').innerHTML=haupt();$('main').scrollTop=0;rest();mitte(true);if(ab)zu(ab,false)}
function mark(id){Z.ab=id;for(const e of $$('.bogen button'))e.dataset.ab===id?e.setAttribute('aria-current','true'):e.removeAttribute('aria-current');for(const e of $$('main section'))e.classList.toggle('da',e.id==='a-'+id)}
const rolle_=()=>b()?app:$('main');
const oben=e=>(e.getBoundingClientRect().top-rolle_().getBoundingClientRect().top)/mass+rolle_().scrollTop;
// Klick im Bogen: zum Abschnitt scrollen, Tastaturfokus auf seine Überschrift
function zu(id,sanft=true){mark(id);const e=$('#a-'+id);if(!e)return;const r=rolle_(),erst=id===teile(jetzt())[0][0]&&!b(),y=erst?0:oben(e)-12;ziel=id;clearTimeout(zu.t);zu.t=setTimeout(()=>ziel=null,900);
  r.scrollTo({top:y,behavior:sanft&&!b()&&!ruhig.matches?'smooth':'auto'});$('#h-'+id).focus({preventScroll:true})}
function spion(){if(ziel||!Z.an||(b()&&Z.einzeln))return;const r=rolle_(),g=r.scrollTop+90;let da=null;for(const e of $$('main section'))if(!da||oben(e)<=g)da=e;const id=da?.id.slice(2);if(id&&id!==Z.ab)mark(id)}
function rest(){const m=$('main');app.style.setProperty('--rest',Math.max(0,b()?app.clientHeight-50:m.clientHeight-40)+'px');if(teile(jetzt()).length<2)app.style.setProperty('--rest','0px')}
function rand(){if(!lauf)return;const x=lauf.scrollLeft,max=lauf.scrollWidth-lauf.clientWidth;lauf.classList.toggle('l',x>4);lauf.classList.toggle('r',x<max-4);const p=$$('.pf');p[0].disabled=x<=4;p[1].disabled=x>=max-4}
function mitte(s){const e=$('.m[aria-current]');if(e&&lauf)lauf.scrollTo({left:lauf.scrollLeft+(e.getBoundingClientRect().left-lauf.getBoundingClientRect().left)/mass+e.offsetWidth/2-lauf.clientWidth/2,behavior:s&&!b()&&!ruhig.matches?'smooth':'auto'});rand()}
function ziehen(el){let s=null;el.addEventListener('pointerdown',e=>{if(e.pointerType==='mouse'&&e.button===0)s={x:e.clientX,l:el.scrollLeft}});
  el.addEventListener('pointermove',e=>{if(!s||!(e.buttons&1)){s=null;return}const d=(e.clientX-s.x)/mass;if(Math.abs(d)>6&&!s.z){s.z=true;el.setPointerCapture(e.pointerId)}if(s.z)el.scrollLeft=s.l-d});
  el.addEventListener('click',e=>{if(s?.z){e.stopPropagation();e.preventDefault()}s=null},true);
  el.addEventListener('wheel',e=>{if(!b()&&Math.abs(e.deltaY)>Math.abs(e.deltaX)&&el.scrollWidth>el.clientWidth+4){el.scrollLeft+=e.deltaY;e.preventDefault()}},{passive:false})}
function passen(){const B=$('#buehne'),bw=B.clientWidth,bh=B.clientHeight,[w,h]={auto:[bw,bh],hoch:[390,780],quer:[1280,740]}[Z.format],r=Z.format!=='auto';mass=r?Math.min(1,(bw-28)/w,(bh-28)/h):1;
  app.style.cssText=`width:${w}px;height:${h}px;left:${(bw-w*mass)/2}px;top:${(bh-h*mass)/2}px;transform:scale(${mass});--z:${Z.groesse}`;
  const f=h<480&&w>=560,k=!f&&w<700;app.className=`d-${DESIGNS[Z.design][0]}${r?' rahmen':''}${k?' k':''}${f?' f':''}${w>=1100?' gross':''}${b()?` fa-${Z.farbe}${w/Z.groesse<900?' schmal':''}${Z.einzeln?' einzeln':''}`:''}`;rest();rand()}
function speechStop(){try{speechSynthesis.cancel()}catch{}for(const e of $$('.vor span'))e.textContent='Vorlesen'}
function lesen(k){const an=k.textContent.includes('Stopp');speechStop();if(an)return;if(!('speechSynthesis'in window)){sag('Dieser Browser kann nicht vorlesen.');return}
  const s=$('#a-'+k.dataset.vor),t=[s.querySelector('h2').textContent,...[...s.querySelectorAll('.hk+p,.todo button,.mt,.uhr li,tbody tr,.felder label')].map(e=>e.matches('tr')?[...e.cells].map(c=>`${c.dataset.l}: ${c.textContent}`).join(', '):e.matches('label')?`${e.firstChild.textContent}: ${e.querySelector('input').value}`:e.innerText)].join('. ').replace(/\s*\n+\s*/g,', ');
  const u=new SpeechSynthesisUtterance(t);u.lang='de-DE';u.rate=.95;u.onend=()=>k.isConnected&&(k.querySelector('span').textContent='Vorlesen');u.onerror=e=>{if(!/cancel|interrupt/.test(e.error))sag('Vorlesen hat hier nicht geklappt.');u.onend()};k.querySelector('span').textContent='Stopp';speechSynthesis.speak(u)}
function sag(t){const i=$('#info');i.textContent=t;clearTimeout(sag.t);sag.t=setTimeout(()=>i.textContent='',2600)}
const merken=()=>{try{localStorage.setItem('vits-layout',JSON.stringify({groesse:Z.groesse,farbe:Z.farbe,einzeln:Z.einzeln}))}catch{}};
function anmelden(an){Z.an=an;alles();(an?$('#w-login'):$('#l-name')).focus()}
document.addEventListener('click',e=>{const t=e.target.closest('button');if(!t)return;const d=t.dataset;
  if(d.s)seite(d.s);else if(d.ab)zu(d.ab);else if(d.zu)seite(SEITEN.find(s=>s[4].split(' ').includes(d.zu))[0],d.zu);
  else if(d.pf)lauf.scrollBy({left:d.pf*lauf.clientWidth*.8});else if(d.vor)lesen(t);
  else if('hoch'in d){app.scrollTop=0;$('.m[aria-current]').focus()}else if('inhalt'in d){const m=$('main');m.focus();if(b())m.scrollIntoView()}
  else if(t.id==='w-login')Z.an?anmelden(false):$('#l-name').focus();else if('login'in d)anmelden(true);
  else if(d.h){Z[d.h]=d.h==='groesse'?+d.v:d.h==='einzeln'?d.v==='true':d.v;for(const x of $$(`[data-h=${d.h}]`))x.setAttribute('aria-pressed',x===t);merken();passen();mitte(false)}
  else if('a'in d)sag(`„${t.textContent}“ ist in der Skizze ohne Funktion.`)});
document.addEventListener('change',e=>{const i=e.target.id;if(i==='w-design'){Z.design=e.target.value;history.replaceState(null,'','#'+Z.design);alles();$('#w-design').focus()}else if(i==='w-rolle'){Z.rolle=e.target.value;alles();$('#w-rolle').focus()}else if(i==='format'){Z.format=e.target.value;passen();mitte(false)}});
document.addEventListener('input',e=>{if(e.target.id.startsWith('f-'))Z.f[e.target.id]=e.target.value});
document.addEventListener('toggle',e=>{if(e.target.matches?.('.hilfe details'))Z.hilfe=e.target.open},true);
app.addEventListener('scroll',spion,{passive:true});
const ausHash=()=>{const h=location.hash.slice(1);if(DESIGNS[h])Z.design=h;alles()};
addEventListener('hashchange',ausHash);const ro=new ResizeObserver(()=>{passen();mitte(false)});
try{Object.assign(Z,JSON.parse(localStorage.getItem('vits-layout')||'{}'))}catch{}
const start=d=>{if(d?.design)Object.assign(Z,d);$('#format').value=Z.format;ausHash();ro.observe($('#buehne'));document.fonts?.ready.then(()=>{rest();mitte(false)})};
window.claude?.hot?.snapshot(()=>Z);window.claude?.hot?.ready?window.claude.hot.ready(start):start(window.claude?.hot?.data);
}</script></body></html>
