// Setzt kopf.html, daten.js und app.js mit den Symbolen zu ../index.html zusammen (Ziel als 1. Argument möglich)
const fs=require('fs'),L=f=>fs.readFileSync(__dirname+'/'+f,'utf8'),js=L('daten.js')+L('app.js'),o={podest:'<path d="M9 21V8h6v13"/><path d="M9 13H3v8"/><path d="M15 15h6v6"/><path d="M2 21h20"/>',pfeife:'<circle cx="9" cy="14" r="6"/><circle cx="9" cy="14" r="1.5"/><path d="M9 8h12v4h-6.3"/><path d="M8 5V3M12 5l1-2M4 6 3 4"/>'};
for(const [,n] of js.matchAll(/'([a-z][a-z0-9-]+)'/g)){const f=`${__dirname}/dl/package/icons/${n}.svg`;if(!o[n]&&fs.existsSync(f))o[n]=fs.readFileSync(f,'utf8').replace(/^[\s\S]*?<svg[^>]*>|<\/svg>\s*$/g,'').replace(/\s+/g,' ').trim()}
for(const m of js.matchAll(/^\['[a-z]+',\d,'[^']+','([a-z-]+)'/gm))if(!o[m[1]])throw Error('Symbol fehlt: '+m[1]);
fs.writeFileSync(process.argv[2]||__dirname+'/../index.html',L('kopf.html').replace('/*IC*/',()=>JSON.stringify(o))+js);console.log(Object.keys(o).length+' Symbole')
