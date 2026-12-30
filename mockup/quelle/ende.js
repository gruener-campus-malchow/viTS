// Die frühere Ansicht für das Catering ist in der Hallenanzeige aufgegangen
const altLink=()=>{if(location.hash==='#catering')try{history.replaceState(null,'','#halle')}catch{}};altLink();
addEventListener('hashchange',()=>{altLink();if(LEISE){const l=LEISE===location.hash;LEISE=null;if(l)return}S.tke=null;if(cur()!=='rueckmeldung')S.kfbz=false;if(cur()!=='protest')S.prok=false;if(S.nach&&cur()!=='sportler'){S.nach=null;S.edit.sportler=null;delete S.f.sportler}AKT=null;stumm();const vor=$('m')._bau;S.ziel=cur();render();mitte(true);hin(cur(),$('m')._bau===vor);if($('m')._bau!==vor)abs(cur())?.querySelector('h1')?.focus({preventScroll:true})});
const start=d=>{if(d?.urk?.hg==='datei'){d.urk.hg='vorlage';d.urk.datei='';d.urk.vl=''}if(d?.m)S={...S,...d,m:{...S.m,...d.m}};for(const r of S.rows?.stile||[])if(/^Sonstiges/.test(r['stil.regelwerk']))Object.assign(r,{'stil.regelwerk':EIGEN,'stil.wertungsart':NURERG});stilBsp();if(!S.artOk){if(vals('turnier')['turnier.art']==='Vereinsturnier')artSetzen('Vereinsturnier',true);S.artOk=true}ordVoll();S.ziel=cur();render();hin(cur());mitte();document.fonts?.ready.then(()=>{masse();mitte()})};
start();
}
