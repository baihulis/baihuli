(() => {
const $=s=>document.querySelector(s);
function el(tag,text='',cls=''){
    const n=document.createElement(tag);
    n.textContent=text;n.className=cls;
    return n;
}
let noticeTimer;
window.bfNotice=msg=>{
    const toast=$('#bf-toast');
    toast.textContent=msg;
    clearTimeout(noticeTimer);
    noticeTimer=setTimeout(()=>toast.textContent='',3600);
};
const dialog=$('.bf-dialog'),input=dialog.querySelector('input'),results=$('#bf-results');
const {api,live,history:remember,popular}=dialog.dataset;
const path=new URL(dialog.querySelector('form').action).pathname;
const key='baihuli-search-history'+(path==='/'?'':':'+path);
const historySize=Number(dialog.dataset.historySize);
function recent(){
    try{
        const a=JSON.parse(localStorage.getItem(key));
        return Array.isArray(a)?a.filter(v=>typeof v==='string').slice(0,historySize):[];
    }catch{return [];}
}
function saveQuery(){
    const q=input.value.trim().slice(0,80);
    if(q && remember==='1')try{localStorage.setItem(key,JSON.stringify([q,...recent().filter(s=>s!==q)].slice(0,historySize)));}catch{}
}
function mark(node,q){
    if(!q||dialog.dataset.mark!=='1')return;
    const walker=document.createTreeWalker(node,NodeFilter.SHOW_TEXT);
    const matches=[];
    while(walker.nextNode()) matches.push(walker.currentNode);
    const pattern=new RegExp('('+q.slice(0,80).replace(/[.*+?^{}$()|[\]\\]/g,'\\$&')+')','ig');
    matches.forEach(t=>t.replaceWith(...t.data.split(pattern).map((s,i)=>i%2?el('mark',s):s)));
}
if(document.body.classList.contains('search')) document.querySelectorAll('.post-title,.bf-summary').forEach(n=>mark(n,input.value));
let timer,request,selected=-1;
function update(){
    clearTimeout(timer);request?.abort();
    results.replaceChildren();selected=-1;input.removeAttribute('aria-activedescendant');
    const q=input.value.trim().slice(0,80);
    if(!q && remember==='1' && recent().length){
        const clear=el('button','清空记录');
        clear.onclick=()=>{try{localStorage.removeItem(key);}catch{}update();input.focus();};
        const head=el('h3','最近搜索');
        head.append(clear);results.append(head);
        for(const term of recent()){
            const chip=el('button',term,'bf-term');
            chip.onclick=()=>{input.value=term;input.focus();update();};
            results.append(chip);
        }
    }
    if(document.querySelector('meta[name="baihuli-preview"]')||(q?live!=='1':popular!=='1'))return;
    const block=el('section');
    results.append(block);
    block.append(el('div','','bf-loading'));
    timer=setTimeout(async()=>{
        const url=new URL(api,document.baseURI);
        url.searchParams.set('q',q);
        const ctrl=request=new AbortController();
        try{
            const r=await fetch(url,{signal:ctrl.signal});
            if(!r.ok)throw Error();
            const posts=await r.json();
            block.replaceChildren(el('h3',q?'匹配文章':'热门文章'));
            if(!posts.length){
                if(!q)block.remove();
                else block.append(el('p','没有匹配的文章，试试更短的关键词。'));
            }
            for(const p of posts){
                const link=el('a',p.title);
                link.href=p.url;mark(link,q);
                link.append(el('time',p.date));link.onclick=saveQuery;
                block.append(link);
            }
        }catch(e){if(!ctrl.signal.aborted)block.textContent='暂时无法加载推荐，按回车可直接搜索。';}
    },200);
}
input.addEventListener('input',e=>{if(!e.isComposing)update();});
input.addEventListener('compositionend',update);
dialog.addEventListener('close',()=>{clearTimeout(timer);request?.abort();});
input.addEventListener('focus',()=>{if(dialog.open)update();});
dialog.querySelector('form').addEventListener('submit',saveQuery);
document.querySelectorAll('[data-open-search]').forEach(b=>b.onclick=()=>dialog.showModal());
document.addEventListener('keydown',e=>{
    if(dialog.dataset.shortcut==='1'&&(e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'&&!document.body.classList.contains('no-search')&&!$('dialog[open]:not(.bf-dialog)')){
        e.preventDefault();dialog.showModal();input.focus();input.select();
    }
});
input.addEventListener('keydown',e=>{
    if(e.isComposing)return;
    const links=results.querySelectorAll('a,.bf-term');
    if(!links.length)return;
    if(e.key==='Enter'&&links[selected]){e.preventDefault();links[selected].click();return;}
    if(!['ArrowUp','ArrowDown'].includes(e.key))return;
    e.preventDefault();
    links[selected]?.classList.remove('chosen');
    selected=selected<0&&e.key==='ArrowUp'?links.length-1:(selected+(e.key==='ArrowDown'?1:-1)+links.length)%links.length;
    const target=links[selected];
    target.id='bf-match-'+selected;
    input.setAttribute('aria-activedescendant',target.id);
    target.classList.add('chosen');links[selected].scrollIntoView({block:'nearest'});
});
const heat=$('.bf-days');
if(heat){
    const year=$('.bf-heat select'), counts=JSON.parse(heat.dataset.days), output=$('.bf-heat output');
    function draw(){
        const date=new Date(Number(year.value),0,1,12);
        heat.replaceChildren();
        heat.style.setProperty('--offset',String(date.getDay()+1));
        let total=0;
        while(date.getFullYear()===Number(year.value)){
            const day=[year.value,String(date.getMonth()+1).padStart(2,'0'),String(date.getDate()).padStart(2,'0')].join('-');
            const n=counts[day]||0, tile=el(n?'a':'i');
            tile.title=day+' · '+n+' 篇';
            if(n){
                tile.href='#day-'+day;
                tile.setAttribute('aria-label',tile.title);
                tile.dataset.n=Math.min(n,3);
                total+=n;
            }
            tile.onmouseenter=tile.onfocus=()=>output.textContent=tile.title;
            heat.append(tile);
            date.setDate(date.getDate()+1);
        }
        output.textContent=year.value+' 年共 '+total+' 篇';
        const first=heat.querySelector('a');
        heat.parentElement.scrollLeft=first?first.offsetLeft-80:0;
    }
    year.onchange=draw;draw();
}
document.querySelectorAll('#content img:not(.emoji,.wp-smiley)').forEach(img=>{
    function failed(){
        const label=el('span',img.classList.contains('avatar')?'访':img.alt||'图片暂不可用','bf-fallback');
        img.dispatchEvent(new CustomEvent('bf-image-failed'));
        img.replaceWith(label);
    }
    img.addEventListener('error',failed,{once:true});
    if(img.complete&&!img.naturalWidth)failed();
    else if(!img.complete){
        img.classList.add('bf-loading');
        img.addEventListener('load',()=>img.classList.remove('bf-loading'),{once:true});
    }
});
document.querySelectorAll('.bf-prose table').forEach(t=>{
    t.tabIndex=0;
    if(!t.getAttribute('aria-label'))t.setAttribute('aria-label','表格，可横向滚动');
});
})();
