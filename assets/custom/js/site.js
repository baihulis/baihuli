function bfMotion(){
 return document.body.classList.contains('bf-motion') && !matchMedia('(prefers-reduced-motion: reduce)').matches;
}
async function bfToggleDarkmode(event) {
 const root=document.documentElement;
 if(root.classList.contains('bf-revealing') || root.hasAttribute('data-switching'))return;
 const trigger=event.currentTarget;
 const sky=document.querySelector(root.classList.contains('darkmode')?'.bg-image.day':'.bg-image.night');
 if(sky && !sky.src){
   root.dataset.switching='1';
   sky.src=sky.dataset.src;
   try {await Promise.race([sky.decode(),new Promise(resolve=>setTimeout(resolve,1200))]);} catch {}
   delete root.dataset.switching;
 }
 const change=()=>{
   const dark=root.classList.toggle('darkmode');
   try { if(!document.querySelector('meta[name="baihuli-preview"]'))localStorage.setItem('baihuli-mode',dark?'night':'day'); } catch {}
 };
 if(!document.startViewTransition || !bfMotion() || !document.body.classList.contains('bf-reveal'))return change();
 const rect=trigger.getBoundingClientRect();
 const x=rect.left+rect.width/2, y=rect.top+rect.height/2;
 const radius=Math.hypot(Math.max(x,innerWidth-x),Math.max(y,innerHeight-y));
 root.style.setProperty('--bf-origin',x+'px '+y+'px');
 root.style.setProperty('--bf-radius',Math.ceil(radius)+'px');
 root.classList.add('bf-revealing');
 const done=()=>{
   root.classList.remove('bf-revealing');
   root.style.removeProperty('--bf-origin');
   root.style.removeProperty('--bf-radius');
 };
 try{
   const transition=document.startViewTransition(change);
   transition.ready.catch(()=>{});
   transition.finished.then(done,done);
 }catch{done();change();}
}
(() => {
 const dialog=document.querySelector('.bf-dialog');
 document.querySelector('[data-grid-search]').onclick=()=>dialog.showModal();
 document.querySelector('[data-grid-mode]').onclick=bfToggleDarkmode;
 dialog.querySelector('[data-bf-close]').onclick=()=>dialog.close();
 dialog.onclick=e=>{if(e.target===dialog) dialog.close()};
 const loading=document.querySelector('.bf-load');
 if(loading){
   let timeout;
   function finish(){
     clearTimeout(timeout);
     loading.classList.add('is-done');
   }
   function begin(e){
     if(e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button>0)return;
     const node=e.type==='submit'?e.target:e.target.closest('a[href]');
     if(!node || node.hasAttribute('download') || (node.target && node.target!=='_self'))return;
     const url=new URL(node.href||node.action,location.href);
     if(url.origin!==location.origin || (node.href && url.pathname===location.pathname && url.search===location.search))return;
     loading.classList.remove('is-done');
     clearTimeout(timeout);
     timeout=setTimeout(finish,8000);
   }
   if(document.readyState==='complete')finish();
   else addEventListener('load',finish,{once:true});
   addEventListener('pageshow',finish);
   addEventListener('click',begin);
   addEventListener('submit',begin);
 }
 const top=document.querySelector('.bf-top-link');
 const ring=top?.querySelector('.bf-ring');
 const prose=document.querySelector('.bf-reader .bf-prose');
 const nav=document.querySelector('.bf-grid-bar');
 // WordPress makes its toolbar absolute on narrow screens.
 if(document.body.classList.contains('admin-bar')){
   const toolbar=document.getElementById('wpadminbar');
   if(toolbar){
     let lastOffset=-1;
     const update=()=>{
       if(innerWidth>600)return;
       const offset=Math.max(0,toolbar.getBoundingClientRect().bottom);
       if(offset===lastOffset)return;
       lastOffset=offset;
       nav.style.setProperty('--bf-admin-offset',offset+'px');
     };
     update();
     addEventListener('scroll',update,{passive:true});
     addEventListener('resize',update);
   }
 }
 const strip=nav.querySelector('nav');
 const active=strip.querySelector('a[aria-current]');
 if(active && strip.scrollWidth>strip.clientWidth){
   const delta=active.getBoundingClientRect().left-strip.getBoundingClientRect().left;
   strip.scrollLeft+=delta-(strip.clientWidth-active.offsetWidth)/2;
 }
 const progress=document.querySelector('.bf-status progress');
 if(!top && !progress)return;
 let pending=false,previous=-1;
 function sync(){
   pending=false;
   if(top){
     const visible=scrollY>Number(top.dataset.distance);
     top.classList.toggle('is-visible',visible);
     top.inert=!visible;
   }
   if(!ring&&!progress)return;
   let ratio=scrollY/Math.max(1,document.documentElement.scrollHeight-innerHeight);
   if(prose){
     const offset=nav.getBoundingClientRect().bottom+32;
     const rect=prose.getBoundingClientRect();
     const length=rect.height-(innerHeight-offset);
     ratio=length>0?(offset-rect.top)/length:(innerHeight-rect.top)/Math.max(1,rect.height);
   }
   const pct=Math.round(Math.min(1,Math.max(0,ratio))*100);
   if(previous===pct)return;
   previous=pct;
   if(ring)ring.setAttribute('stroke-dashoffset',100-pct);
   if(progress){
     progress.value=pct;
     progress.previousElementSibling.textContent=pct+'%';
   }
 }
 function schedule(){
   if(!pending){pending=true;requestAnimationFrame(sync);}
 }
 sync();
 addEventListener('scroll',schedule,{passive:true});
 addEventListener('resize',schedule);
 addEventListener('pageshow',schedule);
 const observer=new ResizeObserver(schedule);
 observer.observe(document.body);
 if(prose)observer.observe(prose);
 if(top)top.onclick=()=>window.scrollTo({top:0,behavior:bfMotion()?'smooth':'instant'});
})();
