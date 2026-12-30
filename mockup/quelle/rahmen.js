// ---------- Rahmen: Seiten mit Abschnitten, Bogen, Menü, Rolle, Design ----------
// Seite: id, Farbgruppe, Name, Symbol, Abschnitte (= Views). Jede View behält ihre Adresse #view
const SEITEN=[
['ueberblick',0,'Überblick|Overview','layout-dashboard','warten lage heute'],
['team',0,'Team','message-square','team nachrichten checkliste anmeldung'],
['turnier',1,'Turnier|Tournament','trophy','turnier zeitplan ausschreibung'],
['regeln',1,'Regeln|Rules','sliders-horizontal','regeln stile altersklassen klassen fragen'],
['teilnahme',1,'Teilnahme|Entries','users','vereine sportler kampfrichter'],
['halle',1,'Halle|Venue','monitor-cog','matten bildschirme werbung sponsorliste sponsoren'],
['einlass',2,'Check-in','user-check','checkin vereinsliste kiosk kasse waage'],
['auslosung',2,'Auslosung|Draw','shuffle','gruppen auslosung durchgaenge'],
['kaempfe',2,'Kämpfe|Bouts','list-ordered','aufruf einteilung freund kreinsatz pausenmodus punktezettel'],
['matte',2,'MCU','timer','mcu challenge abschluss'],
['protest',2,'Protest','gavel','protest korrektur'],
['ehrung',3,'Ehrung|Awards','award','platzierung urkunde urkunden siegerehrung'],
['abschluss',3,'Abschluss|Wrap-up','archive','kosten abrechnung auswertung archiv'],
['anzeigen',0,'Anzeigen|Displays','tv','fernseher halle'],
['publikum',0,'Publikum|Public','ticket','meinekaempfe videos gast rueckmeldung'],
['server',3,'Server','server','serverstatus adressen abgleich aktiverserver austausch sicherungen'],
['info',3,'Info','info','start rollen felder']];
// Kurzname und Symbol im Bogen
const KURZ={fragen:['Feedbackfragen|Feedback questions','message-square-text'],warten:['Wartet auf dich|Waiting for you','bell'],lage:['Matten|Mats','circle-dot'],heute:['Heute|Today','clock'],nachrichten:['Chat','message-square'],checkliste:['Checklisten|Checklists','list-checks'],team:['Team, Rollen|Team, roles','heart-handshake'],anmeldung:['Anmelden|Sign in','log-in'],turnier:['Turnierdaten|Tournament','trophy'],zeitplan:['Zeitplan|Schedule','calendar-clock'],ausschreibung:['Ausschreibung|Announcement','file-text'],regeln:['Einstellungen|Settings','sliders-horizontal'],stile:['Stilarten|Styles','swords'],altersklassen:['Altersklassen|Age groups','cake'],klassen:['Gewichtsklassen|Weights','weight'],vereine:['Vereine|Clubs','shield'],sportler:['Sportler*innen|Wrestlers','user-plus'],kampfrichter:['Kampfrichter|Referees','pfeife'],matten:['Matten, Geräte|Mats, devices','monitor-cog'],werbung:['Werbung|Advertising','megaphone'],sponsoren:['Sponsoren|Sponsors','handshake'],checkin:['Check-in','user-check'],vereinsliste:['Vereinsliste|Club list','smartphone'],kiosk:['Kiosk','monitor'],kasse:['Kasse|Cash desk','hand-coins'],waage:['Waage|Weigh-in','scale'],gruppen:['Gruppen|Groups','boxes'],auslosung:['Auslosung|Draw','shuffle'],durchgaenge:['Durchgänge|Rounds','route'],aufruf:['Aufruf|Calls','volume-2'],freund:['Freundschaft|Friendlies','swords'],einteilung:['Mattenplan|Mat plan','list-ordered'],kreinsatz:['Kampfgericht|Officials','pfeife'],pausenmodus:['Pause|Break','coffee'],punktezettel:['Punktezettel|Score sheet','clipboard-list'],mcu:['Kampf führen|Run a bout','timer'],challenge:['Challenge','video'],abschluss:['Bestätigen|Confirm','circle-check'],protest:['Protest','gavel'],korrektur:['Berichtigung|Correction','file-pen-line'],platzierung:['Platzierung|Rankings','medal'],urkunde:['Urkunde gestalten|Design','pen-tool'],urkunden:['Urkunden drucken|Print','award'],siegerehrung:['Siegerehrung|Ceremony','podest'],kosten:['Kosten|Costs','receipt-euro'],abrechnung:['Abrechnung|Accounts','calculator'],auswertung:['Feedback','star'],archiv:['Archiv|Archive','archive'],fernseher:['Mattenanzeige|Mat TV','tv'],halle:['Hallenanzeige|Venue screen','presentation'],bildschirme:['Hallenanzeigen|Displays','presentation'],sponsorliste:['Einladungen|Invitations','user-plus'],meinekaempfe:['Meine Kämpfe|My bouts','calendar-check'],videos:['Videos','video'],gast:['Gäste|Guests','ticket'],rueckmeldung:['Feedback geben|Feedback','star'],serverstatus:['Status','activity'],adressen:['Adressen|Addresses','link'],abgleich:['Abgleich|Sync','refresh-cw'],aktiverserver:['Aktiver Server|Active server','arrow-left-right'],austausch:['Export, Import','file-down'],sicherungen:['Sicherungen|Backups','history'],start:['Über das Mockup|About','info'],rollen:['Rollen|Roles','id-card'],felder:['Feldliste|Field list','table']};
const DESIGNS=[['modern','Modern'],['barrierearm','Barrierearm|Accessible'],['traditionell','Traditionell|Traditional']],ALLE='Alle Ansichten';
// Ohne Anmeldung erreichbar; Trainer*innen melden sich mit dem Vereinscode an
const OFFENV='heute vereinsliste kiosk protest sponsoren fernseher halle meinekaempfe videos gast rueckmeldung start rollen felder'.split(' ');
const seiteVon=id=>SEITEN.find(s=>s[4].split(' ').includes(id))||SEITEN.at(-1),ic=n=>`<svg class="i" viewBox="0 0 24 24" aria-hidden="true">${IC[n]}</svg>`;
Object.assign(S,{design:'modern',rolle:ALLE,ang:{person:'Runa Dierks',station:'Wettkampfbüro'},groesse:1,farbe:'hell',einzeln:!!window.vitsEinzeln,ziel:null});
// Zusätze zur Rollenliste: Überblick und gemeinsame Views des Teams
const rolleDef=()=>ROLLEN.flatMap(g=>g[1].map(r=>[...r.slice(0,4),val(g[0])])).find(r=>val(r[0])===S.rolle);
const rolleViews=()=>{const r=rolleDef();if(!r||S.admin&&S.rolle===TL)return null;return new Set([...r[2].split(' '),...(S.rolle==='Kampfgericht'&&S.hkr?HKRV.split(' '):[]),'heute','start','rollen','felder',...(r.at(-1)==='Vereine und Publikum'?[]:['nachrichten','anmeldung'])])};
const istTL=()=>S.rolle===ALLE||S.rolle===TL,rolleLiest=v=>v==='adressen'?!S.admin:!S.admin&&!!rolleDef()?.[3]?.split(' ').includes(v);
const sichtbar=x=>S.ang?!(rolleViews()&&!rolleViews().has(x))||x===S.ziel:OFFENV.includes(x);
const absn=s=>s[4].split(' ').filter(sichtbar),seiten=()=>SEITEN.filter(s=>absn(s).length);
const titelVon=id=>L(VON[id]?.t||{warten:'Wartet auf dich|Waiting for you',lage:'Matten|Mats',heute:'Heute|Today',start:'Über das Mockup|About this mockup',rollen:'Rollen|Roles',felder:'Feldliste|Field list'}[id]);
// Was in dieser Rolle offen ist: View, Text, Zusatz
function wartend(){const l=[];for(const p of S.pr||[])if(p.st==='e')l.push(['protest',`${pNr(p)}: ${D('Protest entscheiden','decide the protest')}`,`${esc(p.v)}, ${p.z}`]);
 for(const m of S.msgs)if(m.s==='offen')l.push(['nachrichten',m.o?`${L(WORT[m.o]||m.o)}: ${L(WORT[m.b]||m.b)}`:esc(m.t),`${esc(m.von)}, ${m.z}`]);
 for(const s of sp())if(s.status==='wird geprüft')l.push(['werbung',`${D('Werbung freigeben','Approve advertising')}: ${esc(s.firma)}`,esc(s.paket)]);
 {const n=naechster();if(n)l.push(['aufruf',`${D('Kampf zuordnen','Assign a bout')}: ${n.k[0]}`,mL(n.m)])}
 if(S.m.fin&&!S.m.conf)l.push(['abschluss',`${D('Ergebnis bestätigen','Confirm the result')}: ${F()[0]}`,matL()]);
 if(S.m.conf&&!S.frei)l.push(['platzierung',D('Platzierungen freigeben','Approve rankings'),'']);
 for(const a of rows(VON.checkliste))if(!a['aufgabe.erledigt'])l.push(['checkliste',esc(a['aufgabe.titel']),esc(a['aufgabe.zustaendig'])]);
 for(const r of rows(VON.sportler))if(istTL()&&ungeklaert(r))l.push(['sportler',`${D('Meldung bestätigen','Confirm the entry')}: ${esc(voll(r))}`,`${esc(r['meldung.verein'])}, ${show(r['meldung.status'])}`]);
 for(const x of VERF())if(istTL()&&!x.tl)l.push(['sportler',`${D('Verfolgen freigeben','Approve following')}: ${esc(x.wer)}`,esc(x.n)]);
 if(!S.srv.sich.length)l.unshift(['sicherungen',D('Es gibt keine Sicherung','There is no backup'),'']);
 return l.filter(x=>sichtbar(x[0]))}
const zahlen=()=>{const z={};for(const[v]of wartend()){z[v]=(z[v]||0)+1;z.warten=(z.warten||0)+1}return z};
const EIGENE={
warten(){const l=wartend();return l.length?`<ul class="todo">${l.map(x=>`<li><a href="#${x[0]}">${ic(KURZ[x[0]][1])}<span><b>${x[1]}</b><small>${x[2]}</small></span></a></li>`).join('')}</ul>`:`<p class="lead">${D('Gerade ist nichts offen.','Nothing is waiting right now.')}</p>`},
lage(){return`<div class="lagen">${MATTEN.map(m=>{const o=S.ord.filter(x=>x.m===val(m)&&!kFertig(kN(x.n))),k=o[0]&&kN(o[0].n),live=k&&k===F(),p=S.pause?.[val(m)];return`<article class="lage"><h3>${L(m)}</h3>${p?`<p class="msg">${D('Pause seit','Break since')} ${p.seit}</p>`:''}${k?`<p>${k[0]}, ${L(k[1])}</p><div class="lst"><span><small>${D('Rot','Red')}</small>${live?`<b class="num">${pktT('r')}</b>`:''}${esc(k[2])}</span><span><small>${D('Blau','Blue')}</small>${live?`<b class="num">${pktT('b')}</b>`:''}${esc(k[4])}</span></div><p>${o.length>1?`${D('Danach','Next')}: ${o.slice(1,3).map(x=>x.n).join(', ')}`:D('Danach kein weiterer Kampf','No further bout')}</p>`:`<p>${D('Kein Kampf eingeteilt','No bout assigned')}</p>`}</article>`}).join('')}</div>`},
heute(){const p=prog();return p?.l.length?`<ol class="tagl">${p.l.map(r=>`<li><b class="num">${progZeit(r)}</b>${show(r['programm.art'])}<small>${progZus(r)}</small></li>`).join('')}</ol>`:`<p class="lead">${D('Noch kein Zeitplan veröffentlicht.','No schedule published yet.')}</p>`}};
const T_=f=>{const e=document.createElement('i');e.innerHTML=f();return e.textContent},ADM=()=>D('Admin-Modus','Admin mode'),HKR=()=>D('Ist Hauptkampfrichter','Is head referee'),ADMW=()=>D('Der Admin-Modus ist an. Alles ist sichtbar und änderbar. Bitte beim Turnier ausschalten.','Admin mode is on. Everything is visible and editable. Please switch it off during the tournament.');
const setz=(e,h)=>{if(e._h!==h){e.innerHTML=h;e._h=h}},opt=(v,t,w)=>`<option value="${esc(v)}" ${v===w?'selected':''}>${t}</option>`;
const lz=n=>n?`<span class="lz" aria-hidden="true">${n}</span><span class="sr">, ${n} ${D('offen','open')}</span>`:'';
const abs=v=>document.querySelector(`#m>[data-v="${v}"]`),akts=()=>abs(cur())||$('m'),bf=()=>S.design==='barrierearm',rollt=()=>bf()?document.body:$('m');
// Mehrere Abschnitte können dieselbe id verwenden: Der aktive behält sie, die anderen bekommen einen Zusatz
function idsOrdnen(){const m=$('m'),a=cur(),alle={};for(const e of m.querySelectorAll('[data-id0]')){e.id=e.dataset.id0;delete e.dataset.id0}for(const e of m.querySelectorAll('[data-for0]')){e.htmlFor=e.dataset.for0;delete e.dataset.for0}
 for(const e of m.querySelectorAll('[id]'))(alle[e.id]??=[]).push(e);
 for(const[id,l]of Object.entries(alle)){if(l.length<2)continue;const bleibt=l.find(e=>e.closest('[data-v]')?.dataset.v===a)||l[0];for(const e of l)if(e!==bleibt){const s=e.closest('[data-v]');e.dataset.id0=id;e.id=id+'__'+s?.dataset.v;for(const b of s?.querySelectorAll('label')||[])if(b.htmlFor===id){b.dataset.for0=id;b.htmlFor=e.id}}}}
// Der Admin-Modus (beim Kampfgericht: Hauptkampfrichter) sitzt beim persönlichen Feld und bleibt beim Scrollen sichtbar.
// Barrierearm scrollt die ganze Seite, dort steht der Schalter in einer eigenen Leiste, die oben stehen bleibt
const admArt=()=>!S.ang?null:istTL()?['admin',ADM,'shield-check']:S.rolle==='Kampfgericht'?['hkr',HKR,'pfeife']:null,admSch=()=>{const a=admArt();if(!a)return'';const an=!!S[a[0]];return`<label class="lwb adm ${an?'an':''}" title="${a[1]()}">${ic(a[2])}<span>${a[1]()}</span><b aria-hidden="true">${an?D('an','on'):D('aus','off')}</b><input type="checkbox" role="switch" id="w-${a[0]}" ${an?'checked':''}></label>`};
function rahmen(teil){const z=zahlen(),t=vals('turnier'),s0=seiteVon(cur()),k=document.body.classList;
 for(const c of[...k])if(/^(d-|fa-|r-)/.test(c))k.remove(c);k.add('d-'+S.design[0]);if(bf()){k.add('fa-'+S.farbe)}if(S.einzeln)k.add('r-einz');masse();
 setz($('lwahl'),`<label class="lwb">${ic('palette')}<span>Design</span><select id="w-design">${DESIGNS.map(d=>opt(d[0],L(d[1]),S.design)).join('')}</select></label>
 ${S.ang?`<label class="lwb ro">${ic('id-card')}<span>${D('Rolle','Role')}</span><select id="w-rolle">${opt(ALLE,D(ALLE,'All views'),S.rolle)}${ROLLEN.map(g=>`<optgroup label="${L(g[0])}">${g[1].map(r=>opt(val(r[0]),L(r[0]),S.rolle)).join('')}</optgroup>`).join('')}</select></label>`:''}${bf()?'':admSch()}
 <div class="lpaar"><button class="lwb lg" id="w-login" data-a="${S.ang?'abm':'anm'}">${ic(S.ang?'log-out':'log-in')}<span>${S.ang?D('Abmelden','Sign out'):D('Anmelden','Sign in')}</span></button><button class="lwb lsp" data-a="lang" id="lang" aria-label="${D('Sprache: Deutsch. Switch to English','Language: English. Auf Deutsch umstellen')}"><b ${S.lang==='de'?'class="an"':''}>DE</b><b ${S.lang==='en'?'class="an"':''}>EN</b></button></div>`);
 setz($('ladm'),bf()?admSch():'');document.body.classList.toggle('k-adm',!!admArt());
 for(const[i,w]of[['w-design',S.design],['w-rolle',S.rolle]])if($(i))$(i).value=w;
 setz($('lkz'),`<vits-logo art="symbol" still aria-hidden="true"></vits-logo><strong class="tn">${esc(t['turnier.name']||'viTS')}</strong><span>${S.ang?`${esc(S.ang.person)}, ${S.rolle===ALLE?D(ALLE,'All views'):L(ROLLEN.flatMap(g=>g[1]).find(r=>val(r[0])===S.rolle)?.[0])}`:D('Niemand angemeldet','Nobody signed in')}</span>${S.ang?srvKopf():''}<time id="l-uhr">${uhr()}</time>`);
 setz($('lband'),seiten().map(s=>{const n=s[0]==='ueberblick'?0:absn(s).reduce((a,v)=>a+(z[v]||0),0);return`<button class="lm lg${s[1]}" data-s="${s[0]}">${ic(s[3])}<span>${L(s[2])}</span>${lz(n)}</button>`}).join(''));
 for(const e of document.querySelectorAll('.lm'))e.dataset.s===s0[0]&&teil[0]!==null?e.setAttribute('aria-current','page'):e.removeAttribute('aria-current');
 document.querySelector('.lmenue').ariaLabel=D('Menü','Menu');$('lbogen').ariaLabel=D('Auf dieser Seite','On this page');
 setz($('lhilfe'),bf()?hilfen():'');for(const b of document.querySelectorAll('[data-h]'))b.setAttribute('aria-pressed',String(S[b.dataset.h])===b.dataset.w);
 setz($('lbogen'),teil[0]===null?'':absn(s0).map(v=>`<button data-zu="${v}" title="${L(KURZ[v][0])}">${ic(KURZ[v][1])}<span>${L(KURZ[v][0])}</span>${lz(z[v])}</button>`).join(''));markiere(SP&&abs(SP)?SP:cur());rand()}
const wahlH=(t,k,l)=>`<fieldset><legend>${t}</legend><div>${l.map(([v,n])=>`<button data-h="${k}" data-w="${v}" aria-pressed="false">${n}</button>`).join('')}</div></fieldset>`;
const hilfen=()=>`<details><summary>${D('Hilfen einstellen','Accessibility options')}</summary><div>${wahlH(D('Schriftgröße','Text size'),'groesse',[[1,D('Groß','Large')],[1.25,D('Größer','Larger')],[1.5,D('Sehr groß','Very large')]])}${wahlH(D('Farben','Colours'),'farbe',[['hell',D('Schwarz auf Weiß','Black on white')],['dunkel',D('Weiß auf Schwarz','White on black')],['gelb',D('Gelb auf Schwarz','Yellow on black')]])}${wahlH(D('Abschnitte','Sections'),'einzeln',[[false,D('Alle untereinander','All below each other')],[true,D('Einzeln zeigen','One at a time')]])}</div></details>`;
let LEISE=null,SP=null,zielBis=0;
function markiere(v){SP=v;for(const e of document.querySelectorAll('#lbogen button'))e.dataset.zu===v?e.setAttribute('aria-current','true'):e.removeAttribute('aria-current')}
function masse(){const w=innerWidth,h=innerHeight,k=document.body.classList,f=h<480&&w>=560;k.toggle('r-f',f);k.toggle('r-k',!f&&w<700);k.toggle('r-g',w>=1100);k.toggle('r-s',w/S.groesse<960);document.body.style.setProperty('--z',S.groesse);rest()}
function rest(){const r=rollt();document.body.style.setProperty('--rest',S.einzeln||!document.querySelector('#m>[data-v]+[data-v]')?'0px':Math.max(0,r.clientHeight-(bf()?20:12))/(bf()?zoomB():1)+'px')}
const zoomB=()=>+getComputedStyle($('m')).zoom||1;
const oben=e=>e.getBoundingClientRect().top-(bf()?0:$('m').getBoundingClientRect().top)+rollt().scrollTop;
const ruhe=matchMedia('(prefers-reduced-motion:reduce)');
function hin(v,sanft){const e=abs(v);if(!e)return;markiere(v);zielBis=performance.now()+900;const erst=!e.previousElementSibling?.matches('[data-v]');rollt().scrollTo({top:erst&&!bf()?0:erst&&!sanft?0:oben(e)-10-$('ladm').offsetHeight,behavior:sanft&&!bf()&&!ruhe.matches?'smooth':'instant'});if(sanft)e.querySelector('h1')?.focus({preventScroll:true})}
function spion(){if(performance.now()<zielBis||S.einzeln)return;const g=rollt().scrollTop+110;let da=null;for(const e of document.querySelectorAll('#m>[data-v]'))if(!da||oben(e)<=g)da=e;if(da&&da.dataset.v!==SP)markiere(da.dataset.v)}
$('m').addEventListener('scroll',spion,{passive:true});document.body.addEventListener('scroll',spion,{passive:true});
// Menü: wischen, mit der Maus ziehen, Mausrad, Pfeilknöpfe
const lauf=$('llauf');
function rand(){const x=lauf.scrollLeft,max=lauf.scrollWidth-lauf.clientWidth;lauf.classList.toggle('l',x>4);lauf.classList.toggle('r',x<max-4);const p=document.querySelectorAll('.lpf');p[0].disabled=x<=4;p[1].disabled=x>=max-4;p[0].parentNode.classList.toggle('voll',max<=4)}
function mitte(s){const e=document.querySelector('.lm[aria-current]');if(e)lauf.scrollTo({left:e.offsetLeft-lauf.offsetLeft+e.offsetWidth/2-lauf.clientWidth/2,behavior:s&&!bf()&&!ruhe.matches?'smooth':'instant'});rand()}
lauf.addEventListener('scroll',rand,{passive:true});{let s=null;lauf.addEventListener('pointerdown',e=>{s=e.pointerType==='mouse'&&!e.button?{x:e.clientX,l:lauf.scrollLeft}:null});
 lauf.addEventListener('pointermove',e=>{if(!s||!(e.buttons&1)){s=null;return}const d=e.clientX-s.x;if(Math.abs(d)>6&&!s.z){s.z=1;lauf.setPointerCapture(e.pointerId)}if(s.z)lauf.scrollLeft=s.l-d});
 lauf.addEventListener('click',e=>{if(s?.z){e.stopPropagation();e.preventDefault()}s=null},true);lauf.addEventListener('wheel',e=>{if(!bf()&&Math.abs(e.deltaY)>Math.abs(e.deltaX)&&lauf.scrollWidth>lauf.clientWidth+4){lauf.scrollLeft+=e.deltaY;e.preventDefault()}},{passive:false})}
// Wer einen Abschnitt bedient, macht ihn zur aktiven View. cur() und die ids richten sich danach
function aktiv(e){const s=e.target.closest?.('#m>[data-v]');if(!s||s.dataset.v===cur())return;AKT=s.dataset.v;try{history.replaceState(null,'','#'+AKT)}catch{LEISE='#'+AKT;location.hash=AKT}if(S.nach&&AKT!=='sportler'){S.nach=null;S.edit.sportler=null;delete S.f.sportler}idsOrdnen();markiere(AKT)}
for(const n of['pointerdown','focusin','click','input','change','submit','keydown'])document.addEventListener(n,aktiv,true);
const geheZu=v=>{if(location.hash==='#'+v&&!AKT&&abs(v))hin(v,true);else if(location.hash==='#'+v){AKT=null;S.ziel=v;render();hin(v,true)}else location.hash=v};
let sprecher=null;function stumm(){try{speechSynthesis.cancel()}catch{}if(sprecher?.isConnected)sprecher.querySelector('span').textContent=T('Vorlesen|Read aloud');sprecher=null}
document.addEventListener('click',e=>{const t=e.target.closest('button,a');if(!t)return;const d=t.dataset;
 if(d.s){const v=absn(SEITEN.find(s=>s[0]===d.s))[0];stumm();geheZu(v)}
 else if(d.zu)geheZu(d.zu);else if(d.lpf)lauf.scrollBy({left:d.lpf*lauf.clientWidth*.8});
 else if(d.h){S[d.h]=d.h==='groesse'?+d.w:d.h==='einzeln'?d.w==='true':d.w;merke();render();if(d.h==='einzeln')hin(cur())}
 else if(t.id==='lsprung'){$('m').focus();if(bf())$('m').scrollIntoView()}
 else if('hoch'in d){document.body.scrollTop=0;document.querySelector('.lm[aria-current]')?.focus()}
 else if(d.lies){const an=sprecher===t;stumm();if(an)return;if(!('speechSynthesis'in window)){toast('Dieser Browser kann nicht vorlesen|This browser cannot read aloud');return}
  const c=abs(d.lies).cloneNode(true);for(const x of c.querySelectorAll('button,.lvor,svg,select,input,textarea'))x.remove();const u=new SpeechSynthesisUtterance([...c.querySelectorAll('h1,h2,h3,p,li,td,label,b,small,summary')].filter(x=>!x.querySelector('h1,h2,h3,p,li,td,label')).filter(x=>!x.parentElement.closest('p,li,td,label')).map(x=>x.textContent.trim()).filter(Boolean).join('. '));u.lang=S.lang==='de'?'de-DE':'en-GB';u.onend=()=>{if(sprecher===t)stumm()};u.onerror=x=>{if(!/cancel|interrupt/.test(x.error))toast('Vorlesen hat hier nicht geklappt|Reading aloud did not work here');u.onend()};sprecher=t;t.querySelector('span').textContent=T('Stopp|Stop');speechSynthesis.speak(u)}
 else if(t.tagName==='A'&&/^#\w+$/.test(t.getAttribute('href')||'')&&t.getAttribute('href')===location.hash){e.preventDefault();geheZu(location.hash.slice(1))}});
document.addEventListener('change',e=>{const t=e.target;if(t.id==='w-design'){S.design=t.value;merke();render();mitte();hin(cur())}else if(t.id==='w-rolle')rolleSetzen(t.value);else if(t.id==='w-admin'||t.id==='w-hkr'){S[t.id.slice(2)]=t.checked;const v=cur();if(sichtbar(v)){render();mitte()}else location.hash=absn(seiten()[0])[0];if(t.id==='w-admin')toast(t.checked?'Admin-Modus ist an|Admin mode is on':'Admin-Modus ist aus|Admin mode is off')}});
function rolleSetzen(r){S.rolle=r;S.admin=S.hkr=false;S.ziel=null;const v=cur();if(sichtbar(v)){S.ziel=v;render();mitte()}else location.hash=absn(seiten()[0])[0]}
const merke=()=>{try{localStorage.setItem('vits-ansicht',JSON.stringify({design:S.design,groesse:S.groesse,farbe:S.farbe,einzeln:S.einzeln}))}catch{}};
Object.assign(A,{abm(){S.ang=null;S.admin=false;S.ziel=null;stumm();if(OFFENV.includes(cur())){render();mitte()}else location.hash='start';toast('Abgemeldet|Signed out')},anm(){S.zurAn=null;if(cur()==='anmeldung')render();else location.hash='anmeldung'},rolle(x){rolleSetzen(x);location.hash=[...rolleViews()][0]}});
function angemeldet(x){const neu=!S.ang;S.ang={person:x['anmeldung.person'],station:x['anmeldung.station']};S.lang=x['anmeldung.sprache']==='English'?'en':'de';if(neu)location.hash=S.zurAn||absn(seiten()[0])[0];S.zurAn=null}
// Eine View als HTML, wie bisher, mit eigener Überschrift
function viewHtml(id){const v=VON[id];
 const kopf=t=>`<h1 tabindex="-1">${ic(KURZ[id][1])}<span>${t}</span></h1>`;
 const inh=id==='start'?startSeite():id==='felder'?felder():id==='rollen'?rollen():EIGENE[id]?EIGENE[id]():`${srvHinweis(id)}${rolleLiest(id)?`<p class="msg">${id==='adressen'?D('Nur zum Ansehen. Ändern geht nur im Admin-Modus, den die Turnierleitung oben auf der Seite einschaltet.','View only. Changes are possible only in admin mode, which the organiser switches on at the top of the page.'):D('In dieser Rolle nur zum Ansehen.','View only in this role.')}</p>`:''}<div class="who"><span><b>${D('Wer','Who')}:</b> ${L(v.w)}</span><span><b>${D('Wann','When')}:</b> ${L(v.z)}</span><span><b>${D('Gerät','Device')}:</b> ${L(v.g)}</span></div>
 ${S.plan&&v.k?.length?`<div class="plan" lang="de">${v.k?.length?`<p><b>Felder:</b> ${v.k.map(f=>esc(f[0])).join(', ')}</p>`:''}</div>`:''}
 ${id==='anmeldung'&&!S.ang?`<p class="msg">${D('Zum Ausprobieren genügt jede PIN. Bitte keine echte eingeben.','Any PIN works for trying this out. Please do not enter a real one.')}</p>`:''}
 ${v.note?`<p class="hint" style="margin-top:12px">${L(v.note)}</p>`:''}${v.before?AFTER[v.before]():''}${v.after==='meldungen'?AFTER.meldungen():''}${v.c&&!srvSperre(id)?C[v.c]():v.c?'':form(v)}${v.after&&v.after!=='meldungen'?AFTER[v.after]():''}`;
 return kopf(titelVon(id))+(bf()?`<button class="lvor" data-lies="${id}">${ic('volume-2')}<span>${D('Vorlesen','Read aloud')}</span></button>`:'')+inh+(bf()?`<button class="lhoch" data-hoch>${ic('arrow-up')}${D('Zum Menü','To the menu')}</button>`:'')}
function render(){
 mattenNeu();freundNeu();document.documentElement.lang=S.lang;
 let id=cur();S.ziel??=id;const m=$('m'),ae=document.activeElement?.id,gesperrt_=!S.ang&&!OFFENV.includes(id);if(gesperrt_){if(id!=='anmeldung')S.zurAn=id}
 const s=seiteVon(id),liste=gesperrt_?['anmeldung']:S.einzeln?[id]:absn(s).includes(id)?absn(s):[...absn(s),id],y=rollt().scrollTop,bau=[s[0],liste.join(' '),S.admin,S.hkr,S.rolle].join('|');
 if(m._bau!==bau){m._bau=bau;m.innerHTML=`<div class="lt"><p>${gesperrt_?D('Anmelden','Sign in'):L(s[2])}</p><label class="chk"><input type="checkbox" id="plan">${D('Feldnamen zeigen','Show field names')}</label></div>${S.admin?`<p class="msg r" id="adm">${ADMW()}</p>`:''}`+liste.map(v=>`<section data-v="${v}"></section>`).join('');m._t=S.lang}
 if(m._t!==S.lang){m._t=S.lang;m.querySelector('.lt p').textContent=T(gesperrt_?'Anmelden|Sign in':s[2]);m.querySelector('.lt label').lastChild.data=T('Feldnamen zeigen|Show field names')}
 $('plan').checked=S.plan;if($('adm'))$('adm').textContent=T_(ADMW);
 for(const v of liste){const e=abs(v),h=viewHtml(v);if(v===id||gesperrt_||e._h!==h){e.innerHTML=h;e._h=h;if(nurLesen(v)||rolleLiest(v))for(const x of e.querySelectorAll('button:not(.lvor,.lhoch),input,select,textarea'))x.disabled=true}}
 idsOrdnen();rahmen(gesperrt_?[null]:liste);rest();if(rollt().scrollTop!==y)rollt().scrollTop=y;
 if(ae&&$(ae)&&document.activeElement?.id!==ae)$(ae).focus({preventScroll:true})}
addEventListener('resize',()=>{masse();mitte()});setInterval(()=>{const e=$('l-uhr');if(e&&e.textContent!==uhr())e.textContent=uhr()},5000);
window.vitsSeiten=SEITEN;
try{Object.assign(S,JSON.parse(localStorage.getItem('vits-ansicht')||'{}'))}catch{}
if(window.vitsEinzeln)S.einzeln=true;
{const d=new URLSearchParams(location.search).get('design');if(DESIGNS.some(x=>x[0]===d))S.design=d}
