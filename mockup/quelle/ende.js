addEventListener('hashchange',()=>{S.tke=null;if(cur()!=='protest')S.prok=false;if(S.nach&&cur()!=='sportler'){S.nach=null;S.edit.sportler=null;delete S.f.sportler}render();scrollTo(0,0)});
const start=d=>{if(d?.urk?.hg==='datei'){d.urk.hg='vorlage';d.urk.datei=''}if(d?.m)S={...S,...d,m:{...S.m,...d.m}};for(const r of S.rows?.stile||[])if(/^Sonstiges/.test(r['stil.regelwerk']))Object.assign(r,{'stil.regelwerk':EIGEN,'stil.wertungsart':NURERG});stilBsp();if(!S.artOk){if(vals('turnier')['turnier.art']==='Vereinsturnier')artSetzen('Vereinsturnier',true);S.artOk=true}ordVoll();render()};
start();
}
