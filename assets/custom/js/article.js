(() => {
    const main = document.querySelector('.bf-reader');
    if (!main) return;
    const options = JSON.parse(main.dataset.options);
    const body = main.querySelector('.bf-prose');
    const minutes = main.querySelector('[data-minutes]');
    if (minutes) {
        const words = body.textContent.match(/[\u3400-\u9fff]|[\w-]+/g) || [];
        minutes.querySelector('span').textContent = '约 ' + Math.max(1, Math.ceil(words.length / 350)) + ' 分钟';
        minutes.hidden = false;
    }
    const aside = main.querySelector('.bf-outline');
    const headings = [...body.querySelectorAll('h2,h3')].filter(h => h.textContent.trim());
    const links = [];
    let major = 0, minor = 0;
    headings.forEach((h, i) => {
        const sub = h.tagName === 'H3' && major > 0;
        if (!sub) { major++; minor = 0; }
        const number = sub ? major + '.' + (++minor) : String(major).padStart(2,'0');
        const title = h.textContent.trim();
        const prefix = options.numbers && !/^(?:\d+[.、\s]|第.+[章节])/.test(title) ? number : '';
        if (prefix) h.dataset.number = prefix;
        if (!aside) return;
        if (!h.id) {
            let id = 'bf-section-' + (i+1);
            while (document.getElementById(id)) id += '-';
            h.id = id;
        }
        const link = document.createElement('a');
        link.href = '#' + encodeURIComponent(h.id);
        if(prefix)link.dataset.index=prefix;
        link.textContent = title;
        if (sub) link.className = 'sub';
        aside.querySelector('nav').append(link);
        links.push(link);
    });
    const mobile = matchMedia('(max-width: 820px)');
    if (links.length) {
        aside.hidden = false;
        main.classList.add('has-outline');
        const panel = aside.querySelector('details');
        const resize = () => panel.open = Boolean(mobile.matches?options.toc_mobile:options.toc_open);
        resize();
        mobile.addEventListener('change', resize);
        aside.querySelector('nav').addEventListener('click', e => {
            if (mobile.matches && e.target.closest('a')) panel.open = false;
        });
    }
    if(options.tables)body.querySelectorAll('table').forEach(table=>{
        const wrap=document.createElement('div');
        wrap.className='bf-table-wrap';
        table.before(wrap);
        wrap.append(table);
        wrap.tabIndex=0;
        wrap.setAttribute('role','region');
        wrap.setAttribute('aria-label',table.getAttribute('aria-label')||'表格，可横向滚动');
        table.removeAttribute('tabindex');
    });
    body.querySelectorAll('pre:not(.wp-block-verse,.wp-block-preformatted)').forEach(pre => {
        const code = pre.querySelector('code') || pre;
        const raw = code.textContent;
        const lang = (code.className + ' ' + pre.className).match(/\blang(?:uage)?-([\w+-]+)/i)?.[1]?.toLowerCase();
        let name = lang;
        if (options.highlight && raw.length <= 30000 && window.hljs && !pre.closest('.nohighlight,.no-highlight') && !code.matches('.nohighlight,.no-highlight,.hljs') && !code.children.length) {
            const result = lang ? (hljs.getLanguage(lang) && hljs.highlight(raw,{language:lang,ignoreIllegals:true}))
                : hljs.highlightAuto(raw,['bash','javascript','python','php','json','css','sql','yaml','xml','nginx']);
            if (result) {
                code.innerHTML = result.value;
                name = result.language;
            }
        }
        pre.tabIndex=0;
        const wrapper = document.createElement('div');
        wrapper.className = 'bf-snippet';
        const bar = document.createElement('div');
        bar.className = 'bf-codebar';
        bar.textContent = ({bash:'Bash',php:'PHP',javascript:'JavaScript',python:'Python',sql:'SQL',json:'JSON'})[name] || name || '代码';
        pre.before(wrapper);
        const lines=raw.replace(/\n$/,'').split('\n').length;
        wrapper.append(bar);
        if(options.line_numbers){
            const pane=document.createElement('div');
            pane.className='bf-numbered';
            const gutter=document.createElement('span');
            gutter.setAttribute('aria-hidden','true');
            gutter.textContent=Array.from({length:lines},(_,i)=>i+1).join('\n');
            pane.append(gutter,pre);
            wrapper.append(pane);
        }else wrapper.append(pre);
        if(options.fold){
            const fold=document.createElement('button');
            fold.type='button';
            fold.className='bf-fold';
            const toggle=closed=>{
                pre.hidden=closed;
                if(options.line_numbers)pre.parentElement.hidden=closed;
                fold.setAttribute('aria-expanded',String(!closed));
                fold.textContent=closed?'展开 '+lines+' 行':'折叠';
            };
            fold.onclick=()=>toggle(!pre.hidden);
            toggle(lines>Number(main.dataset.threshold));
            bar.append(fold);
        }
        if (!options.copy) return;
        const copy = document.createElement('button');
        copy.type = 'button';
        copy.textContent = '复制';
        copy.setAttribute('aria-live','polite');
        bar.append(copy);
        copy.onclick = async () => {
            try {
                await navigator.clipboard.writeText(raw);
                copy.textContent = '已复制';
                window.bfNotice('代码已复制');
            } catch {
                if(pre.hidden)bar.querySelector('.bf-fold').click();
                const range = document.createRange();
                range.selectNodeContents(code);
                const selection = getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
                copy.textContent = '已选中，请手动复制';
            }
            setTimeout(() => copy.textContent = '复制', 2000);
        };
    });
    if (!links.length) return;
    const bar = document.querySelector('.bf-grid-bar');
    let current = -1, pending = false;
    function sync() {
        pending = false;
        const top = bar.getBoundingClientRect().bottom + 32;
        let active = 0;
        // Headings appear in document order. Limit layout reads on long posts.
        let end = links.length;
        while (active + 1 < end) {
            const mid = Math.floor((active + end) / 2);
            if (headings[mid].getBoundingClientRect().top <= top + 16) active = mid;
            else end = mid;
        }
        if (active === current) return;
        links[current]?.removeAttribute('aria-current');
        current = active;
        const link = links[current];
        link.setAttribute('aria-current','location');
        const nav = link.parentElement;
        if (link.offsetTop < nav.scrollTop || link.offsetTop+link.offsetHeight > nav.scrollTop+nav.clientHeight)
            nav.scrollTop = link.offsetTop - nav.clientHeight/2;
    }
    function schedule() {
        if (!pending) { pending = true; requestAnimationFrame(sync); }
    }
    addEventListener('scroll',schedule,{passive:true});
    addEventListener('resize',schedule);
    new ResizeObserver(schedule).observe(body);
    sync();
})();

(() => {
function el(tag,text='',cls=''){
    const n=document.createElement(tag);
    n.textContent=text;n.className=cls;
    return n;
}
const reader=document.querySelector('.bf-reader');
if(reader && JSON.parse(reader.dataset.options).lightbox){
    const images=[...reader.querySelectorAll('.bf-prose img:not(.emoji,.wp-smiley)')].filter(img=>{
        const link=img.closest('a');
        return !img.closest('button,.wp-lightbox-container,.wp-block-cover,.wp-block-social-links') && (!link||/\.(png|webp|jpe?g|gif|avif|svg)([?#]|$)/i.test(link.href));
    });
    if(!images.length)return;
    const box=el('dialog','','bf-lightbox'),pic=el('img'),caption=el('p');
    box.setAttribute('aria-label','查看大图');
    document.body.append(box);box.append(pic,caption);
    let current=0;
    function show(i){
        if(!images.length || (i<0 && !box.open))return;
        current=(i+images.length)%images.length;
        const img=images[current];
        pic.src=img.closest('a')?.href||img.dataset.fullUrl||img.currentSrc||img.src;
        pic.alt=img.alt;
        pic.classList.remove('zoom');
        caption.textContent=(current+1)+' / '+images.length+'　'+(img.closest('figure')?.querySelector('figcaption')?.textContent||img.alt);
        if(!box.open)box.showModal();
    }
    for(const [label,text,fn] of [['关闭','×',()=>box.close()],['上一张','‹',()=>show(current-1)],['下一张','›',()=>show(current+1)]]){
        const b=el('button',text);
        b.setAttribute('aria-label',label);b.onclick=fn;
        box.append(b);
        if(images.length<2&&text!=='×')b.hidden=true;
    }
    pic.onclick=()=>pic.classList.toggle('zoom');
    pic.onerror=()=>caption.textContent='大图加载失败，请关闭后重试。';
    box.onclick=e=>{if(e.target===box)box.close();};
    box.onkeydown=e=>{
        if(e.key==='ArrowRight')show(current+1);
        if(e.key==='ArrowLeft')show(current-1);
    };
    images.forEach(img=>{
        img.addEventListener('bf-image-failed',()=>{
            const index=images.indexOf(img);
            if(index<0)return;
            images.splice(index,1);
            if(index<current)current--;
            if(images.length<2)box.querySelectorAll('button:not(:first-of-type)').forEach(b=>b.hidden=true);
            if(!images.length)box.close();
            else if(box.open && index===current)show(current);
        },{once:true});
        img.style.cursor='zoom-in';
        const opener=img.closest('a')||img;
        if(opener===img){img.tabIndex=0;img.setAttribute('role','button');img.setAttribute('aria-label','查看大图 '+img.alt);}
        opener.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();show(images.indexOf(img));});
        opener.addEventListener('keydown',e=>{if(['Enter',' '].includes(e.key)){e.preventDefault();show(images.indexOf(img));}});
    });
}
})();
