// Nahtlose Schleife fürs Quadrat: node film.mjs
// Nach 13 Zähnen steht jedes Rad wieder gleich: das Mattenrad hat sich 156° gedreht, das 13er Rad genau einmal.
import{createRequire}from'module';import{execFileSync}from'child_process';import{mkdirSync,rmSync,writeFileSync}from'fs';
const require=createRequire(import.meta.url),{bauen}=require('./vits-logo.js');let pw;try{pw=require('playwright')}catch{pw=createRequire('/opt/node22/lib/node_modules/')('playwright')}
const N=208,FPS=20,S=1080,rad=d=>d*Math.PI/180,z=bauen('zeichen','hell'),l=bauen('logo','hell'),wort=w=>{const s=l.f(w);return s.slice(s.lastIndexOf('<g transform="translate(')).replace(/^<g transform="[^"]*"/,'<g')};
const k=980/z.vb[2],h=z.vb[3]*k,ws=2.75,oben=(S-h-70-108*ws)/2;
rmSync('bilder',{recursive:true,force:true});mkdirSync('bilder');mkdirSync('social',{recursive:true});
const b=await pw.chromium.launch({executablePath:process.env.CHROME||'/usr/bin/google-chrome'}),p=await b.newPage({viewport:{width:S,height:S}});await p.setContent(`<body style="margin:0"><svg width="${S}" height="${S}" style="display:block"></svg>`);
for(let i=0;i<N;i++){const t=i/N;await p.evaluate(x=>{document.querySelector('svg').innerHTML=x},`<rect width="${S}" height="${S}" fill="#fff"/><g transform="translate(50 ${oben}) scale(${k}) translate(${-z.vb[0]} ${-z.vb[1]})">${z.f(rad(156*t))}</g><g transform="translate(${S/2-104.5*ws} ${oben+h+70+104*ws}) scale(${ws})">${wort(rad(160*t))}</g>`);writeFileSync(`bilder/${String(i).padStart(3,'0')}.png`,await p.screenshot())}
await b.close();const ff=(...a)=>execFileSync('ffmpeg',['-v','error','-y','-framerate',''+FPS,...a]);
ff('-i','bilder/%03d.png','-vf','split[a][b];[a]palettegen=max_colors=48:stats_mode=full[p];[b][p]paletteuse=dither=none:diff_mode=rectangle','-loop','0','social/vits-logo.gif');
ff('-i','bilder/%03d.png','-c:v','libx264','-crf','16','-preset','slow','-pix_fmt','yuv420p','-movflags','+faststart','social/vits-logo.mp4');rmSync('bilder',{recursive:true});
