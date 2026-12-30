import {createRequire} from 'module';const {chromium}=createRequire('/opt/node22/lib/node_modules/')('playwright');
const b=await chromium.launch({executablePath:'/usr/bin/google-chrome'});
await Promise.all([['q',1366,768,0],['h',390,800,1],['l',800,360,1],['t',820,1100,1]].map(async([n,w,h,t])=>{const c=await b.newContext({viewport:{width:w,height:h},hasTouch:!!t,isMobile:!!t,ignoreHTTPSErrors:true}),p=await c.newPage();p.setDefaultTimeout(4000);p.on('pageerror',e=>console.log('ERR',n,e.message));
for(const d of [process.argv[2]]){await p.goto(new URL('../index.html',import.meta.url).href+'#'+d);await p.reload();await p.waitForTimeout(500);await p.screenshot({path:`/tmp/2${n}-${d}.png`});const bad=[];let abs=0;
 for(const r of await p.locator('#w-rolle option').allTextContents()){await p.selectOption('#w-rolle',r);
  for(const s of await p.evaluate(()=>[...document.querySelectorAll('.m')].map(x=>x.dataset.s))){await p.locator(`.m[data-s=${s}]`).click().catch(()=>bad.push('klick '+s));
   if(await p.evaluate(()=>{const m=document.querySelector('main'),a=document.querySelector('#app');return m.scrollWidth>m.clientWidth+1||a.scrollWidth>a.clientWidth+1}))bad.push('breit '+s);
   if(r==='Turnierleitung')for(const a of await p.evaluate(()=>[...document.querySelectorAll('.bogen button')].map(x=>x.dataset.ab))){abs++;await p.locator(`.bogen [data-ab=${a}]`).click().catch(()=>bad.push('bogen '+a));let ok=0;for(let i=0;i<14&&!ok;i++){await p.waitForTimeout(80);ok=await p.evaluate(a=>{const e=document.querySelector('#h-'+a).getBoundingClientRect(),q=(document.querySelector('.d-b')||document.querySelector('main')).getBoundingClientRect();return e.top>=q.top-2&&e.top<q.top+130&&document.querySelector('.bogen [aria-current]').dataset.ab===a&&document.activeElement.id==='h-'+a},a)}if(!ok)bad.push('ziel '+a)}}}
 await p.selectOption('#w-rolle','Turnierleitung');await p.locator('.m[data-s=ehrung]').click();await p.locator('.bogen [data-ab=urkunden]').click();await p.waitForTimeout(1100);await p.screenshot({path:`/tmp/2${n}-${d}-e.png`});
 await p.locator('#w-login').click();await p.screenshot({path:`/tmp/2${n}-${d}-x.png`});await p.locator('[data-login]').click();
 console.log(n,d,'Abschnitte',abs,'Fehler',bad.join(', ')||'keine','angemeldet',await p.locator('.m').count())}
await c.close()}));await b.close()
