/* viTS-Logo: Ringermatte als Zahnrad im Getriebe. Ohne Abhängigkeiten, ohne Internet, selbst gezeichnet.
   <script src="vits-logo.js"></script>
   <vits-logo art="logo|zeichen|symbol|laden|pause" grund="hell|dunkel" [still] [wert="0.4"]></vits-logo>
   Maße: 64 Einheiten = 1 m. Matte 12 m, Kampffläche 7 m, Passivitätszone 1 m, Mittelkreis 1 m. */
(function(welt){'use strict';
const M=64,PI=Math.PI,n=x=>Math.round(x*10)/10,rad=d=>d*PI/180;
const BASIS={innen:'#0b1d57',aussen:'#16437f',wand:'#0a2850',orange:'#f07d1e',tinte:'#1b1913',stahl:'#918c80',stahlw:'#625d52',leer:'#c9c5ba',leerw:'#a5a093'};
const farben=(g)=>g==='dunkel'?{...BASIS,aussen:'#2762ab',wand:'#17427a',tinte:'#f4f0e4',stahl:'#6f6a5e',stahlw:'#454136',leer:'#4b473c',leerw:'#322f27'}:BASIS;
// ---- Zahnrad mit Evolventenflanken als Punktliste, ein Zahn zeigt auf Winkel 0
const KOPF=.8,FUSS=.98;
function zahnrad(z,m){const r=m*z/2,a=rad(20),rb=r*Math.cos(a),ra=r+m*KOPF,rf=r-m*FUSS,inv=x=>Math.tan(x)-x,half=PI/2/z-.03/z,w=R=>half+inv(a)-inv(Math.acos(Math.min(1,rb/R))),rs=Math.max(rb,rf),p=[],P=(R,t)=>p.push([R*Math.cos(t),R*Math.sin(t)]);
  for(let i=0;i<z;i++){const t=2*PI*i/z;P(rf,t-w(rs)-.02);for(let k=0;k<4;k++){const R=rs+(ra-rs)*k/3;P(R,t-w(R))}for(let k=3;k>=0;k--){const R=rs+(ra-rs)*k/3;P(R,t+w(R))}P(rf,t+w(rs)+.02)}
  return{r,ra,rf,p}}
const ring=(r,x=0,y=0,k=18)=>Array.from({length:k},(_,i)=>[x+r*Math.cos(-2*PI*i/k),y+r*Math.sin(-2*PI*i/k)]); // gegenläufig = Loch
function loecher(g){const k=g.z<12?0:g.z<16?5:6,o=[ring(g.r*.2)];for(let i=0;i<k;i++)o.push(ring(g.r*.17,g.r*.56*Math.cos(2*PI*i/k),g.r*.56*Math.sin(2*PI*i/k)));return o}
const pfad=ls=>ls.map(l=>'M'+l.map(q=>n(q[0])+' '+n(q[1])).join('L')+'Z').join('');
// Ebene drehen, verschieben, kippen; Wand = alle zum Betrachter zeigenden Kanten
function koerper(linien,w,x,y,k,h){const c=Math.cos(w),s=Math.sin(w),L=linien.map(l=>l.map(([a,b])=>[x+a*c-b*s,(y+a*s+b*c)*k]));let wand='';
  if(h)for(const l of L)for(let i=0;i<l.length;i++){const a=l[i],b=l[(i+1)%l.length];if(b[0]<a[0])wand+=`M${n(a[0])} ${n(a[1])}L${n(b[0])} ${n(b[1])}V${n(b[1]+h)}L${n(a[0])} ${n(a[1]+h)}Z`}
  return{oben:pfad(L),wand}}
const phase=(z1,f1,z2,th)=>{const p=360/z2;return(((th+180+180/z2-(f1-th)*z1/z2)%p)+p)%p};
function getriebe(m,liste){const R=[];for(const g of liste){const r=m*g.z/2,v=R[g.von];const o=v?{x:v.x+(v.r+r)*Math.cos(rad(g.th)),y:v.y+(v.r+r)*Math.sin(rad(g.th)),f:phase(v.z,v.f,g.z,g.th),s:-v.s*v.z/g.z}:{f:0,s:1};
  const q={...g,...o,r,rand:zahnrad(g.z,m).p};q.linien=q.matte?[q.rand]:[q.rand,...loecher(q)];R.push(q)}return R}
// ---- Matte: Zahnkranz = Schutzfläche, orange Passivitätszone, Kampffläche, Mittelkreis
const ell=(x,y,r,k,a)=>`<ellipse cx="${n(x)}" cy="${n(y*k)}" rx="${n(r)}" ry="${n(r*k)}" ${a}/>`;
const mattenbild=(g,k,F)=>ell(g.x,g.y,4*M,k,`fill="${F.innen}" stroke="none"`)+ringband(g.x,g.y,4.5*M,3.5*M,k,F.orange)+ringband(g.x,g.y,.6*M,.5*M,k,F.orange);
function ringband(x,y,a,b,k,f){const e=(r,s)=>`M${n(x-r)} ${n(y*k)}a${n(r)} ${n(r*k)} 0 1 ${s} ${n(2*r)} 0a${n(r)} ${n(r*k)} 0 1 ${s} ${n(-2*r)} 0Z`;return`<path d="${e(a,1)+e(b,0)}" fill="${f}"/>`}
const ZM=30,MODUL=6*M/(ZM/2+KOPF);
function raeder(R,w,k,h,F){return[...R].sort((a,b)=>a.y-b.y).map(g=>{const q=koerper(g.linien,rad(g.f)+w*g.s,g.x,g.y,k,h);return(q.wand?`<path d="${q.wand}" fill="${g.matte?F.wand:F.stahlw}" stroke="${g.matte?F.wand:F.stahlw}" stroke-width=".8"/>`:'')+`<path d="${q.oben}" fill="${g.matte?F.aussen:F.stahl}"/>`+(g.matte?mattenbild(g,k,F):'')}).join('')}
const WORT=F=>`<path fill="${F.tinte}" d="M-3-70H18L30-24 42-70H63L41 0H19ZM74-70H94V0H74Z"/><path fill="none" stroke="${F.tinte}" stroke-width="20" d="M105-90H161M133-90V0M212-66V-73A17 17 0 0 0 195-90H193A17 17 0 0 0 176-73C176-46 212-54 212-27A17 17 0 0 1 195-10H193A17 17 0 0 1 176-27V-34"/>`;
const PUNKT=zahnrad(9,2.9).p;
const LISTE=[{z:ZM,x:0,y:0,matte:1},{z:13,von:0,th:-34},{z:10,von:0,th:152}];
const PAUSE=[{z:ZM,x:640,y:0,matte:1},{z:12,von:0,th:-44},{z:10,von:0,th:34},{z:18,von:2,th:10},{z:15,von:1,th:-6},{z:13,von:4,th:6},{z:9,von:0,th:152},{z:12,von:0,th:212},{z:12,von:3,th:-10},{z:12,von:5,th:4}];
// Liefert zu einer Darstellung den Bildausschnitt und eine Funktion (Winkel, Zeit) -> SVG-Inhalt
function bauen(art,grund){const F=farben(grund),k=.5,h=46;
  if(art==='symbol'){const z=zahnrad(12,52).p;return{vb:[-362,-362,724,724],f:w=>`<path d="${koerper([z],w+rad(15),0,0,1,0).oben}" fill="${F.aussen}"/><circle r="212" fill="${F.innen}" stroke="${F.orange}" stroke-width="62"/><circle r="62" fill="none" stroke="${F.orange}" stroke-width="26"/>`}}
  if(art==='laden'){const R=getriebe(MODUL,[{z:ZM,x:0,y:0,matte:1}])[0],r=R.r,p=PI*MODUL,W=2300,X0=-420,X1=W+420,q=[[X0,r+MODUL*FUSS]],a=MODUL*KOPF,f=MODUL*FUSS,ta=Math.tan(rad(20));R.f=90;
    for(let i=Math.ceil((X0+p*.55)/p-.5);(i+1.05)*p<X1;i++){const x=(i+.5)*p,b=p/4-.8;q.push([x-b-f*ta,r+f],[x-b+a*ta,r-a],[x+b-a*ta,r-a],[x+b+f*ta,r+f])}q.push([X1,r+f],[X1,r+f+70],[X0,r+f+70]);
    const s=koerper([q],0,0,0,k,h),o=(-r-60)*k,u=(r+f+70)*k+h+16;return{vb:[X0-10,o,X1-X0+20,u-o],id:1,f:(w,v,id)=>{const x=v*W,g={...R,x};return`<defs><clipPath id="${id}"><rect x="${X0}" y="-999" width="${n(x-X0+(X1-W)*v)}" height="3000"/></clipPath></defs>`+raeder([g],x/r,k,h,F)+[[F.leerw,F.leer,''],['#9c5114',F.orange,` clip-path="url(#${id})"`]].map(([a,b,c])=>`<g${c}>${s.wand?`<path d="${s.wand}" fill="${a}"/>`:''}<path d="${s.oben}" fill="${b}"/></g>`).join('')}}}
  if(art==='pause'){const G=farben('dunkel');G.stahl='#4a4538';G.stahlw='#2c281f';const R=getriebe(MODUL,PAUSE);
    return{vb:[0,0,1920,1080],f:w=>`<rect width="1920" height="1080" fill="#1b1913"/><g transform="translate(-90 690) scale(1.22)">${raeder(R,w,k,h,G)}</g>`}}
  const R=getriebe(MODUL,LISTE),minx=Math.min(...R.map(g=>g.x-g.r))-28,maxx=Math.max(...R.map(g=>g.x+g.r))+28,miny=Math.min(...R.map(g=>(g.y-g.r-22)*k))-6,maxy=Math.max(...R.map(g=>(g.y+g.r+22)*k))+h+6,s=3.1,wx=maxx+14,wy=150,wort=art==='logo';
  return{vb:[minx,miny,(wort?wx+226*s:maxx)-minx,maxy-miny],f:w=>raeder(R,w,k,h,F)+(wort?`<g transform="translate(${n(wx)} ${wy}) scale(${s})">${WORT(F)}<path transform="translate(84 -89)" d="${koerper([PUNKT],-w*2,0,0,1,0).oben}" fill="${F.orange}"/></g>`:'')}}
let nr=0;
function svg(art,{grund='hell',w=0,wert=0}={}){const b=bauen(art,grund);return`<svg xmlns="http://www.w3.org/2000/svg" viewBox="${b.vb.map(n).join(' ')}">${b.f(w,wert,'vl'+ ++nr)}</svg>`}
const API={svg,bauen};
if(typeof module!=='undefined'&&module.exports)module.exports=API;else welt.vitsLogo=API;
if(typeof HTMLElement==='undefined')return;
const ruhig=matchMedia('(prefers-reduced-motion:reduce)'),UMLAUF={pause:36,logo:24,zeichen:18,symbol:8};
customElements.define('vits-logo',class extends HTMLElement{
  static observedAttributes=['art','grund','wert','still'];
  connectedCallback(){this.id_='vl'+ ++nr;this.auf();this.io=new IntersectionObserver(e=>{this.sicht=e[e.length-1].isIntersecting;this.los()});this.io.observe(this);this.rm=()=>{this.mal();this.los()};ruhig.addEventListener('change',this.rm)}
  disconnectedCallback(){cancelAnimationFrame(this.raf);this.raf=0;this.sicht=false;this.io.disconnect();ruhig.removeEventListener('change',this.rm)}
  attributeChangedCallback(a){if(!this.g)return;if(a==='wert'||a==='still'){this.mal();this.los()}else this.auf()}
  get wert(){return Math.max(0,Math.min(1,+this.getAttribute('wert')||0))}set wert(v){this.setAttribute('wert',v)}
  auf(){this.art=this.getAttribute('art')||'logo';this.b=bauen(this.art,this.getAttribute('grund')||'hell');
    this.innerHTML=`<svg xmlns="http://www.w3.org/2000/svg" viewBox="${this.b.vb.map(n).join(' ')}" style="display:block;width:100%;height:auto" aria-hidden="true"><g></g></svg>`;this.g=this.querySelector('g');
    if(this.art==='laden'){this.setAttribute('role','progressbar');this.setAttribute('aria-valuemin',0);this.setAttribute('aria-valuemax',100)}else this.setAttribute('role','img');if(!this.hasAttribute('aria-label'))this.setAttribute('aria-label',{laden:'Laden',pause:'Pause'}[this.art]||'viTS');this.style.display='block';this.mal();this.los()}
  mal(){const t=this.zeit||0;if(this.art==='laden')this.setAttribute('aria-valuenow',Math.round(this.wert*100));this.g.innerHTML=this.b.f(t/(UMLAUF[this.art]||24)*2*PI,this.wert,this.id_)}
  los(){const an=this.sicht&&!ruhig.matches&&!this.hasAttribute('still');if(!an){cancelAnimationFrame(this.raf);this.raf=0;return}if(this.raf)return;let v=0;
    const f=z=>{this.raf=requestAnimationFrame(f);if(v&&z-v<30)return;this.zeit=(this.zeit||0)+(v?Math.min(.1,(z-v)/1000):0);v=z;this.mal()};this.raf=requestAnimationFrame(f)}
});
})(typeof window!=='undefined'?window:globalThis);
