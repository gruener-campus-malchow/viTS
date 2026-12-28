// Stehende SVG-Bilder erzeugen: node export.cjs
const{svg}=require('./vits-logo.js'),fs=require('fs');fs.mkdirSync('svg',{recursive:true});
for(const art of['logo','zeichen'])for(const grund of['hell','dunkel'])fs.writeFileSync(`svg/${art}-${grund}.svg`,svg(art,{grund}));
fs.writeFileSync('svg/pause-16x9.svg',svg('pause'));fs.writeFileSync('svg/symbol.svg',svg('symbol'));
