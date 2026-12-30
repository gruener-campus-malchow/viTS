// ---------- QR-Codes ----------
// Entstehen im Gerät, ohne Internet und ohne fremden Dienst. Nach ISO 18004: Bytes, Fehlerkorrektur M, Version 1 bis 10 (bis 213 Zeichen)
const QRT=[[26,10,1],[44,16,1],[70,26,1],[100,18,2],[134,24,2],[172,16,4],[196,18,4],[242,22,4],[292,22,5],[346,26,5]];
const qrMatrix=(m=>t=>m[t]||=(()=>{
 const by=[...new TextEncoder().encode(t)],v=1+QRT.findIndex(([g,e,b],i)=>by.length+(i<9?2:3)<=g-e*b),[ges,ec,bl]=QRT[v-1]||[],n=17+4*v;if(!v)return[];
 // Daten mit Kennung, Länge und Füllbytes
 const bits=[];const p=(x,l)=>{for(let i=l-1;i>=0;i--)bits.push(x>>i&1)};p(4,4);p(by.length,v<10?8:16);by.forEach(b=>p(b,8));const nd=ges-ec*bl;p(0,Math.min(4,nd*8-bits.length));while(bits.length%8)bits.push(0);const d=[];for(let i=0;i<bits.length;i+=8)d.push(parseInt(bits.slice(i,i+8).join(''),2));for(let f=0xec;d.length<nd;f^=0xfd)d.push(f);
 // Fehlerkorrektur nach Reed und Solomon je Block, danach verschränkt
 const mul=(a,b)=>{let r=0;for(let i=7;i>=0;i--){r=r<<1^(r>>7)*0x11d;r^=(b>>i&1)*a}return r},g=Array(ec).fill(0);g[ec-1]=1;for(let i=0,w=1;i<ec;i++,w=mul(w,2))for(let j=0;j<ec;j++){g[j]=mul(g[j],w);if(j+1<ec)g[j]^=g[j+1]}
 const kurz=Math.floor(nd/bl),lang=nd%bl,B=[],R=[];for(let i=0,k=0;i<bl;i++){const b=d.slice(k,k+=kurz+(i>=bl-lang?1:0)),r=Array(ec).fill(0);for(const x of b){const f=x^r.shift();r.push(0);g.forEach((c,j)=>r[j]^=mul(c,f))}B.push(b);R.push(r)}
 const alle=[];for(let i=0;i<=kurz;i++)for(const b of B)if(i<b.length)alle.push(b[i]);for(let i=0;i<ec;i++)for(const r of R)alle.push(r[i]);
 // Feste Muster
 const M=Array.from({length:n},()=>Array(n).fill(0)),F=Array.from({length:n},()=>Array(n).fill(0)),s=(x,y,w)=>{if(x>=0&&y>=0&&x<n&&y<n){M[y][x]=w?1:0;F[y][x]=1}};
 for(let i=0;i<n;i++){s(6,i,i%2===0);s(i,6,i%2===0)}
 for(const[cx,cy]of[[3,3],[n-4,3],[3,n-4]])for(let y=-4;y<=4;y++)for(let x=-4;x<=4;x++){const e=Math.max(Math.abs(x),Math.abs(y));s(cx+x,cy+y,e!==2&&e!==4)}
 const A_=v===1?[]:v<7?[6,n-7]:[6,(n-1)/2,n-7];for(const y of A_)for(const x of A_)if(!(x===6&&y===6||x===6&&y===n-7||x===n-7&&y===6))for(let j=-2;j<=2;j++)for(let i=-2;i<=2;i++)s(x+i,y+j,Math.max(Math.abs(i),Math.abs(j))!==1);
 const form=k=>{let r=k;for(let i=0;i<10;i++)r=r<<1^(r>>9)*0x537;const b=(k<<10|r)^0x5412,q=i=>b>>i&1;for(let i=0;i<6;i++)s(8,i,q(i));s(8,7,q(6));s(8,8,q(7));s(7,8,q(8));for(let i=9;i<15;i++)s(14-i,8,q(i));for(let i=0;i<8;i++)s(n-1-i,8,q(i));for(let i=8;i<15;i++)s(8,n-15+i,q(i));s(8,n-8,1)};form(0);
 if(v>6){let r=v;for(let i=0;i<12;i++)r=r<<1^(r>>11)*0x1f25;const b=v<<12|r;for(let i=0;i<18;i++){const x=n-11+i%3,y=Math.floor(i/3);s(x,y,b>>i&1);s(y,x,b>>i&1)}}
 let i=0;for(let r=n-1;r>0;r-=2){if(r===6)r=5;for(let k=0;k<n;k++)for(let j=0;j<2;j++){const x=r-j,y=(r+1&2)===0?n-1-k:k;if(!F[y][x]&&i<alle.length*8){M[y][x]=alle[i>>3]>>7-(i&7)&1;i++}}}
 // Die Maske mit den wenigsten störenden Mustern
 const MK=[(x,y)=>(x+y)%2,(x,y)=>y%2,x=>x%3,(x,y)=>(x+y)%3,(x,y)=>(Math.floor(x/3)+Math.floor(y/2))%2,(x,y)=>x*y%2+x*y%3,(x,y)=>(x*y%2+x*y%3)%2,(x,y)=>((x+y)%2+x*y%3)%2],um=k=>{for(let y=0;y<n;y++)for(let x=0;x<n;x++)if(!F[y][x]&&MK[k](x,y)===0)M[y][x]^=1};
 const wert=()=>{let w=0,sum=0;const z=[...M.map(r=>r.join('')),...M.map((_,x)=>M.map(r=>r[x]).join(''))];for(const l of z){for(const q of l.match(/0{5,}|1{5,}/g)||[])w+=q.length-2;for(let k=0;k<=n-11;k++)if(/^(10111010000|00001011101)$/.test(l.slice(k,k+11)))w+=40}for(let y=0;y<n;y++)for(let x=0;x<n;x++){sum+=M[y][x];if(x&&y&&M[y][x]===M[y-1][x]&&M[y][x]===M[y][x-1]&&M[y][x]===M[y-1][x-1])w+=3}return w+Math.floor(Math.abs(sum*20/n/n-10))*10};
 let best=0,min=1/0;for(let k=0;k<8;k++){form(k);um(k);const w=wert();um(k);if(w<min){min=w;best=k}}form(best);um(best);return M})())({});
// Vier Module Rand gehören zum Code. Immer schwarz auf weiß, in jedem Design
const qrSvg=(t,b=240)=>{const M=qrMatrix(t),n=M.length+8;return M.length?`<svg class="qr" style="max-width:${b}px" viewBox="0 0 ${n} ${n}" role="img" data-qr="${esc(t)}" aria-label="${D('QR-Code zu','QR code for')} ${esc(t)}" shape-rendering="crispEdges"><rect width="${n}" height="${n}" fill="#fff"/><path d="${M.map((z,y)=>z.map((q,x)=>q?`M${x+4} ${y+4}h1v1h-1z`:'').join('')).join('')}" fill="#000"/></svg>`:''};
// Gespeicherte Adressen von der Seite „Server“: Gäste kommen über die öffentliche, Geräte in der Halle über die eigene
const adrOe=(p='')=>adrAlt()['server.adresse_oeffentlich'].replace(/\/+$/,'')+p,adrEig=(p='')=>adrAlt()['server.adresse'].replace(/\/+$/,'')+p,TPFAD='/t/bsp27';
const zTok=(s,l=16)=>{let h=2166136261,o='';for(let i=0;i<l;i++){for(const c of s+i)h=Math.imul(h^c.charCodeAt(0),16777619)>>>0;o+='abcdefghjkmnpqrstuvwxyz23456789'[(h>>>9)%31]}return o};
// Ein Code mit Adresse in Klartext, für alle ohne Kamera. Der Knopf klappt ihn auf
const qrKarte=(u,t,b)=>`<div class="qrk">${qrSvg(u,b)}<div>${t?`<p>${t}</p>`:''}<p class="qru">${esc(u)}</p><div class="tools"><button type="button" data-a="qrpng" data-x="${esc(u)}">${D('Als Bild speichern','Save as image')}</button></div></div></div>`;
const qrKnopf=k=>`<button type="button" data-a="qrz" data-x="${esc(k)}" aria-expanded="${S.qrz===k}">${S.qrz===k?D('QR-Code schließen','Close QR code'):D('QR-Code zeigen','Show QR code')}</button>`,qrAuf=(k,u,t)=>S.qrz===k?qrKarte(u,t):'';
Object.assign(A,{qrz(k){S.qrz=S.qrz===k?'':k;render();document.querySelector(`[data-a="qrz"][data-x="${CSS.escape(k)}"]`)?.focus({preventScroll:true})},
async qrpng(u){const M=qrMatrix(u),n=M.length+8,g=Math.ceil(1000/n),c=document.createElement('canvas');c.width=c.height=n*g;const x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.width);x.fillStyle='#000';M.forEach((z,i)=>z.forEach((q,j)=>q&&x.fillRect((j+4)*g,(i+4)*g,g,g)));
 try{await urkSpeichern(`qr-${u.replace(/^https?:\/\//,'').replace(/[^\w-]+/g,'-').replace(/-+$/,'').slice(0,50)}.png`,await new Promise(ok=>c.toBlob(ok,'image/png')),'image/png');toast('Bild gespeichert|Image saved')}catch(e){toast(e?.code==='declined'?'Speichern abgebrochen|Saving cancelled':'Hier kann keine Datei gespeichert werden, bitte die Seite direkt im Browser öffnen|Files cannot be saved here, please open the page directly in a browser')}}});
// Weitere Stellen: Feedback zum Aushängen, Geräte in der Halle, Adressen der Server
AFTER.fbqr=()=>`<h2>${D('Zum Aushängen in der Halle','To put up in the venue')}</h2>${qrKarte(adrOe(TPFAD+'/feedback'),D('Öffnet das Feedback-Formular auf dem eigenen Handy, ohne Anmeldung.','Opens the feedback form on your own phone, no login.'))}`;
AFTER.geraet=()=>ichNetz()?'':`<h2>${D('Weiteres Gerät anmelden','Sign in another device')}</h2><div class="tools">${qrKnopf('geraet')}</div>${qrAuf('geraet',adrEig('/anmelden'),D('Mit dem Handy oder Tablet im Hallennetz scannen, dann Station und PIN eingeben.','Scan with a phone or tablet on the venue network, then enter station and PIN.'))}`;
const adrQr=()=>`<h2>${D('Adressen als QR-Code','Addresses as QR codes')}</h2><p class="hint">${D('Es zählen die gespeicherten Adressen.','The saved addresses are used.')}</p>${[['ad1',D('Für Geräte in der Halle','For devices in the venue'),adrEig()],['ad2',D('Für Gäste','For guests'),adrOe()]].map(([k,t,u])=>`<div class="ehr"><div><b>${t}</b><br><small class="qru">${esc(u)}</small></div><div class="tools" style="margin:0">${qrKnopf(k)}</div></div>${qrAuf(k,u)}`).join('')}`;
