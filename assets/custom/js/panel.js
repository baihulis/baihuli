(() => {
'use strict';
const $ = selector => document.querySelector(selector);
const cfg = JSON.parse($('#bf-config').textContent);
const tabs = cfg.tabs;
const stringify = JSON.stringify;
let data = cfg.settings, saved = stringify(data), tab, shade, device = 'desktop', article = 0, page='archive';
const pages={archive:'文章归档',about:'关于我',friends:'友情链接',missing:'404 页面'};
const fields = $('#bf-fields'), frame = $('#bf-stage iframe'), stage = $('#bf-stage');
let required=cfg.required,undo=null,navPreview='navigation_list';
let sourceFile=null,savedFile=null,undoFile=null;
let importing=false;
const personalFields={avatar:'cover',day:'site',night:'site',share_image:'site'};
async function profileMedia(params){
    const response=await fetch(cfg.ajax,{method:'POST',body:new URLSearchParams({
        nonce:cfg.nonce,action:'baihuli_profile_media',...params
    })});
    const result=await response.json();
    if(!result.success || typeof result.data!=='string')throw Error(typeof result.data==='string'?result.data:'媒体处理失败。');
    return result.data;
}
async function attachProfileMedia(backup){
    backup.format='baihuli/3';
    backup.assets={};
    for(const [key,group] of Object.entries(personalFields)){
        const url=backup.settings[group][key];
        if(!url)continue;
        backup.assets[key]=await profileMedia({url});
        backup.settings[group][key]='';
    }
}

function importInfo(){
    if(!sourceFile)return '';
    const message=sourceFile!==savedFile?'已载入草稿，请点击右上角「保存设置」':
        dirty()?'配置已保存，后续改动尚未保存':'配置已保存';
    return '<div class="bf-import-info" role="status"><strong>✓ '+message+'</strong><div>'+
        esc(sourceFile.name)+(sourceFile.version?' · v'+esc(sourceFile.version):'')+'</div></div>';
}
const dirty=()=>stringify(data)!==saved || required!==cfg.required;
function payload(values){
    if(cfg.manage && required!==cfg.required)values.required=Number(required);
    return new URLSearchParams(values);
}
const status = $('#bf-state'), sync = $('#bf-sync');
const esc = v => String(v).replace(/[&<>"']/g, c => '&#'+c.charCodeAt(0)+';');
const val = k => {const [group,key]=k.split('.'); return data[group][key];};
function put(k,v) {
    const [group,key]=k.split('.');
    data[group][key]=v;
}
function mode() {
    shade = data.site.mode==='night' || (data.site.mode==='system' && matchMedia('(prefers-color-scheme:dark)').matches) ? 'night':'day';
}
function card(title,content) {
    return '<section class="studio-card"><h2>'+title+'</h2>'+content+'</section>';
}
const hint = text => '<p class="studio-note">'+text+'</p>';
const row = (label,control) => '<label class="studio-row"><span>'+label+'</span>'+control+'</label>';
const btn = (attr,label) => '<button type="button" '+attr+'>'+label+'</button>';
function field(k,label,type='text',extra='') {
    const attr=' data-field="'+k+'" '+extra;
    const v=esc(val(k));
    if(type==='area') return '<label class="studio-area">'+label+'<textarea rows="3"'+attr+'>'+v+'</textarea></label>';
    if(type==='switch') return row(label,'<input type="checkbox"'+attr+(Number(val(k))?' checked':'')+'>');
    if(typeof type==='object') return row(label,'<select'+attr+'>'+Object.entries(type).map(([id,text])=>
        '<option value="'+id+'"'+(v===id?' selected':'')+'>'+text+'</option>').join('')+'</select>');
    return row(label,'<input type="'+type+'" value="'+v+'"'+attr+'>');
}
const flags = labels => Object.entries(labels).map(([k,label])=>field('site.'+k,label,'switch')).join('');
const linkRows=key=>data.site[key].split(/\r?\n/).filter(line=>line.trim()).map(line=>{
    const i=key==='social'?line.search(/[|｜]/):line.indexOf('|');
    return i<0?[line,'']:[line.slice(0,i),line.slice(i+1)];
});
function setLinkRows(key,rows){
    data.site[key]=rows.map(pair=>pair.join('|')).join('\n');
    if(key==='menu_links')navPreview='navigation';
}
let settingUp=false,setupResult={},setupError='';
function pageSetupCard(){
    const rows=['archive','about','friends'].map(key=>{
        const url=cfg.pages[key];
        const message=setupResult[key]||(url?'已关联模板':'待检查');
        return '<li><strong>'+pages[key]+'</strong><span>'+esc(message)+'</span>'+
            (url?'<a href="'+esc(url)+'" target="_blank" rel="noopener">查看 ↗</a>':'')+'</li>';
    }).join('');
    return card('独立页面管理',hint('缺少的页面会直接发布。已有页面只更新模板，保留正文、网址和发布状态。遇到同名冲突会跳过。')+
        '<div role="status"><ul class="bf-page-list">'+rows+'</ul>'+
        (setupError?'<p role="alert">'+esc(setupError)+'</p>':'')+'</div>'+
        (cfg.canSetupPages?btn('id="bf-setup-pages"'+(settingUp?' disabled':''),settingUp?'正在检查页面…':'一键创建独立页面'):hint('需要编辑及发布页面权限。'))+
        '　<a href="edit.php?post_type=page" target="_blank" rel="noopener">管理页面 ↗</a>');
}
async function setupPages(){
    if(settingUp || !confirm('立即创建并发布缺少的文章归档、关于我和友情链接页面，同时修正已有页面的模板？已有草稿不会发布，其他主题设置不会保存。'))return;
    settingUp=true;setupError='';setupResult={};render();
    try{
        const r=await fetch(cfg.ajax,{method:'POST',body:new URLSearchParams({action:'baihuli_setup_pages',nonce:cfg.nonce})});
        const response=await r.json();
        if(!response.success)throw Error(typeof response.data==='string'?response.data:'操作未完成，请刷新面板后重试。');
        cfg.pages=response.data.pages;
        setupResult=response.data.result;
        cfg.unassigned={};
    }catch(err){
        setupError=err instanceof SyntaxError?'未收到有效结果，请先检查页面列表。':err.message;
    }finally{
        settingUp=false;
        if(tab==='pages'||tab==='navigation'){render();preview();}
    }
}
function pageHelp(key){
    const id=cfg.unassigned?.[key];
    const template='白狐狸 · '+pages[key];
    if(id)return hint('已发布 /'+key+'，当前使用默认模板。请将模板改为「'+template+'」，保存后刷新本面板。<a href="post.php?post='+Number(id)+'&amp;action=edit" target="_blank" rel="noopener">编辑已有页面 ↗</a>');
    return hint('未找到使用「'+template+'」模板的公开页面。请先检查已有页面的模板和发布状态。<a href="edit.php?post_type=page" target="_blank" rel="noopener">查看页面 ↗</a>');
}
function coverEditor(){
    const rows=linkRows('menu_links');
    return hint('按下方顺序显示。链接可填完整网址或 / 开头的站内路径。#content 跳到文章列表，@about 指向已发布的「关于我」模板页面。删除全部即可隐藏。')+
        (!cfg.pages.about && rows.some(([,url])=>url.trim()==='@about')?pageHelp('about'):'')+
        linkEditor('menu_links',rows);
}
function linkEditor(key,rows=linkRows(key)){
    const social=key==='social';
    return '<div data-list="'+key+'">'+rows.map(([name,url],i)=>'<div class="bf-link-row" data-index="'+i+'">'+
            '<input type="text" data-link="0" aria-label="第 '+(i+1)+' 项名称" placeholder="'+(social?'显示名称':'名称')+'" value="'+esc(name)+'" required>'+
            '<input type="text" data-link="1" aria-label="第 '+(i+1)+' 项链接" value="'+esc(url)+'" '+(social?'placeholder="网址或邮箱（选填）"':'placeholder="链接" required')+'>'+
            '<div>'+btn('data-move="-1"'+(!i?' disabled':''),'上移')+btn('data-move="1"'+(i===rows.length-1?' disabled':''),'下移')+
            btn('data-move="0"','删除')+'</div></div>').join('')+btn('id="bf-add-link"',social?'＋ 添加社交链接':'＋ 添加链接')+'</div>';
}
function controls(section,keys){
    return Object.entries(cfg.controls).map(([key,[group,label,type,initial,min,max]])=>{
        if(keys && !keys.includes(key))return '';
        if(section!==group)return '';
        if(key==='menu_links')return coverEditor();
        if(type==='choice')return field('site.'+key,label,Object.fromEntries(Object.entries(min).map(([k,v])=>[esc(k),esc(v)])));
        return field('site.'+key,label,type,type==='number'?'min="'+min+'" max="'+max+'" required':'');
    }).join('');
}
function media(k,label) {
    const avatar=k==='cover.avatar';
    const src=val(k);
    return '<div class="studio-media">'+(src?'<img alt="" src="'+esc(src)+'">':'')+
        '<div><b>'+label+'</b><div>'+(cfg.upload?btn('data-pick="'+k+'"','选择图片'):'')+
        btn('data-clear="'+k+'"',avatar?'移除头像':'恢复默认')+'</div></div></div>'+
        field(k,'图片地址','url',avatar?'placeholder="留空隐藏头像"':'placeholder="留空使用默认设置"');
}
function render() {
    const {cover:c,gallery:g}=data;
    const layout=g.timeline?'timeline':g.glass?'glass':'photo';
    let html='';
    switch(tab) {
    case 'cover':
        html=card('个人信息',media('cover.avatar','首页头像')+field('cover.name','显示名称','text','placeholder="留空使用站点名称"')+field('cover.signature','个性签名'))+
            card('首页寄语',field('cover.mode','显示方式',{fixed:'固定文字',random:'随机显示',rotate:'定时轮换'})+
            (c.mode==='fixed'?field('cover.verse','寄语内容','area'):field('cover.quotes','多条寄语','area')+hint('每条寄语之间空一行。'))+
            (c.mode==='rotate'?field('cover.seconds','间隔（秒）','number','min="3" max="120" required'):'')+
            field('cover.typing','首次进入时逐字显示','switch')+
            (Number(c.typing)?field('cover.speed','每字耗时（毫秒）','number','min="20" max="300" required'):'') )+
            card('封面样式',field('cover.color','文字颜色','color')+field('cover.shadow','文字阴影','switch')+field('cover.arrow_motion','下拉箭头动画','switch')+controls('cover'));
        break;
    case 'navigation':
        html=card('首页封面链接',btn('data-nav="navigation"','预览首页')+
            controls('navigation',['menu_links','new_window']))+
            card('文章区顶部导航',btn('data-nav="navigation_list"','预览文章栏')+
            controls('navigation',['show_brand'])+
            (cfg.topMenu ? hint('已绑定「'+esc(cfg.topMenu.name)+'」。在 WordPress 菜单中修改名称、链接及排列顺序。')+
                '<a href="nav-menus.php?action=edit&amp;menu='+Number(cfg.topMenu.id)+'" target="_blank" rel="noopener">编辑顶部菜单 ↗</a>':
                hint('尚未绑定「白狐狸顶部导航」。请先在 WordPress 选择要显示的菜单。')+
                '<a href="nav-menus.php?action=locations" target="_blank" rel="noopener">绑定 WordPress 菜单 ↗</a>'))+
            card('云雾悬浮导航',controls('nav_glass')+
                hint('配色随日夜模式切换。窄屏自动隐藏站名，菜单较长时可左右滑动。'));
        break;
    case 'search':
        html=card('搜索面板',flags({search:'搜索入口',live:'实时搜索',history:'保留最近搜索',popular:'热门文章推荐'})+controls('search')+
            hint('最近搜索保存在访客浏览器内。右侧仅演示弹窗样式，请在前台测试实时查询。'));
        break;
    case 'basic':
        const checks=[
            !cfg.reading.public&&'WordPress 已建议搜索引擎不索引本站。测试站可保持，上线时按需调整。',
            !cfg.reading.https&&'站点地址使用 HTTP。正式站请核对 HTTPS 地址。',
            cfg.reading.front!=='posts'&&'当前使用静态首页，天空封面会显示在文章列表页。',
            g.ids.some(id=>!cfg.thumbs[id])&&'图库中有图片不可用，请检查媒体库。'
        ].filter(Boolean);
        html=card('全站功能',flags({search:'搜索入口',switch:'昼夜切换按钮',top:'返回顶部',views:'阅读次数',motion:'页面过渡与加载动画'}))+
            card('上线检查',hint('当前站点 '+esc(cfg.home)+' · 时区 '+esc(cfg.timezone))+
                (checks.length?checks.map(hint).join(''):hint('站点地址、阅读设置、菜单和图库检查通过。'))+
                (cfg.manage?'<a href="options-reading.php" target="_blank" rel="noopener">检查首页与搜索引擎可见性 ↗</a>':''))+
            card('视觉细节',flags(cfg.visual)+hint('关闭页面过渡与加载动画后，保留静态反馈。启用头像图标后，浏览器标签页优先使用首页头像。'))+
            card('滚动设置',controls('basic'))+
            card('WordPress 设置','<a href="nav-menus.php" target="_blank">管理顶部和页脚菜单 ↗</a>　<a href="options-general.php" target="_blank">站点名称与时区 ↗</a>');
        break;
    case 'list':
        html=card('列表布局',row('展示方式','<select id="bf-layout">'+Object.entries({glass:'毛玻璃卡片',timeline:'时间线',photo:'图片卡片'}).map(([id,t])=>'<option value="'+id+'" '+(layout===id?'selected':'')+'>'+t+'</option>').join('')+'</select>')+
            field('gallery.enabled','使用主题每页文章数','switch')+field('gallery.per_page','每页文章数','number','min="1" max="48" required')+field('site.lines','摘要行数','number','min="0" max="6" required'))+
            card('卡片样式',controls('list')+hint('窄屏自动减少列数。时间线保留日期用于定位文章。'))+
            card('默认封面图库',hint('图片卡片优先显示特色图片，没有时从图库选取。')+
            '<div class="studio-gallery">'+g.ids.map(id=>btn('data-remove="'+Number(id)+'" title="移除此图片"',(cfg.thumbs[id]?'<img alt="移除图片 '+Number(id)+'" src="'+esc(cfg.thumbs[id])+'">':'图片 #'+Number(id))+' ×')).join('')+'</div>'+
            (cfg.upload?btn('data-pick="gallery"','＋ 添加图片'):''));
        break;
    case 'article':
        const group=keys=>flags(Object.fromEntries(keys.map(k=>[k,cfg.features[k]])));
        html=card('正文排版',field('site.body_size','正文字号（像素）','number','min="15" max="22" required')+
            field('site.body_spacing','行高（%）','number','min="150" max="220" required')+
            group(['numbers','heading_rule','inline_code','tables','callouts'])+
            hint('编辑文章时，选中段落，在「样式」中选择提示、注意、警告或成功。也可以在区块样板中搜索「白狐狸」。'))+
            card('代码块',group(['highlight','line_numbers','copy','fold'])+
            field('site.fold_lines','超过几行自动折叠','number','min="3" max="200" required'))+
            card('阅读体验',group(['toc','progress','minutes','lightbox'])+flags({related:'上一篇与下一篇'}))+
            card('文章信息与目录',controls('article'));
        break;
    case 'pages':
        html=pageSetupCard()+card('页面设置',flags({explore:'显示页脚页面链接'})+
            row('配置页面','<select id="bf-page">'+Object.entries(pages).map(([k,v])=>'<option value="'+k+'" '+(page===k?'selected':'')+'>'+v+'</option>').join('')+'</select>')+
            hint('已绑定自定义页脚菜单时，请在「外观 → 菜单」添加所需页面。'));
        if(page==='archive')html+=card('文章归档',flags({heatmap:'显示年度写作热力图'}));
        if(page==='missing')html+=card('404 页面',field('site.lost','提示语')+controls('missing'));
        if(page==='friends')html+=card('申请文案',controls('friends'));
        if(page==='about')html+=card('关于我',field('site.bio','个人简介（留空使用首页寄语）','area')+field('site.skills','技术栈','area'))+
            card('社交链接',hint('名称会显示在头像下方。可填域名、完整网址、邮箱或 / 开头的站内路径。只想显示文字时，将联系方式写在名称栏，右侧留空。')+linkEditor('social'))+
            card('建站历程',controls('about')+hint('日期和事件可自由填写，按行显示。这里的修改不会影响页脚的运行时间。'));
        if(page==='friends')html+=card('友链管理',field('site.friends','每行填 站名|网址|简介|头像网址','area')+hint('网址请以 https:// 或 http:// 开头。头像可留空。申请需开启评论区及该页面的评论。')+flags({apply:'开放评论申请'}));
        if(!cfg.pages[page]&&!setupResult[page]&&page!=='missing')html+=pageHelp(page);
        break;
    case 'discussion':
        html=card('评论区',flags({comments:'显示评论区',emoji:'表情选择',website:'网站输入框',badge:'作者标识'})+
            (cfg.manage?row('昵称和邮箱必填（全站）','<input id="bf-required" type="checkbox" '+(required?'checked':'')+'>'):hint('昵称和邮箱目前'+(required?'必填':'选填')))+
            hint('必填规则由 WordPress 全站共用，不参与主题备份和重置。评论头像同时受全站头像开关控制。')+
            (cfg.manage?'<a href="options-discussion.php" target="_blank">讨论与审核设置 ↗</a>':''))+
            card('防垃圾评论',controls('moderation')+hint('隐藏字段仅用于访客表单。链接送审检查正文中的网址，不检查单独填写的网站地址。WordPress 原有审核规则继续生效。'))+
            card('评论文案与表情',controls('discussion'));
        break;
    case 'colors':
        html=card('默认配色',field('site.mode','初次访问',{day:'日间',night:'夜间',system:'跟随系统'}))+
            card('网站背景',media('site.day','日间背景')+media('site.night','夜间背景'));
        break;
    case 'footer':
        html=card('网站运行时间',field('site.start','建站时间','datetime-local','step="1"')+hint('时区 '+esc(cfg.timezone)+'，留空隐藏运行时间。'))+
            card('页脚信息',hint('默认显示已发布的文章归档、关于我和友情链接。绑定其他菜单后会替换默认链接，取消绑定即可恢复。')+'<a href="nav-menus.php?action=locations" target="_blank" rel="noopener">管理页脚导航 ↗</a>'+controls('footer')+field('site.footer','备案号与链接（支持 HTML）','area'));
        break;
    case 'seo':
        html=card('搜索与分享',field('site.seo','启用主题 SEO 与分享标签','switch')+hint('为首页、文章、页面及分类页输出描述和 Open Graph 信息。使用其他 SEO 插件时建议关闭，避免重复输出。')+
            controls('seo')+hint('结构化数据仅在启用主题 SEO 后生效，跳过加密和非公开文章。')+
            field('site.description','首页描述','area')+media('site.share_image','默认分享图片')+hint('文章优先使用特色图片。两者都未设置时使用日间背景。'));
        break;
    case 'backup':
        html=card('导出主题配置',hint('普通备份包含当前草稿、站点信息和图片地址。个人备份另存头像、日夜背景和分享图原文件，适合换站或升级。')+
                btn('id="bf-export"','导出 JSON')+(cfg.upload?btn('id="bf-personal"','个人备份（含图片）'):'')+
                hint('仅支持本站媒体库的 JPG、PNG、WebP，每张最多 4 MB。文章、菜单和图库原图需另行迁移。个人备份请勿公开。'))+
            card('恢复主题配置',hint('选择 JSON 文件后先载入草稿，保存后生效。顶部和页脚菜单由 WordPress 单独管理。')+
                btn('id="bf-choose"'+(importing?' disabled':''),importing?'正在校验…':sourceFile?'重新选择 JSON 文件':'选择 JSON 文件')+
                '<input type="file" id="bf-import" accept=".json" hidden>'+importInfo())+
            card('恢复默认设置',hint('恢复主题初始配置，清空个性资料并恢复渐变背景、默认图库和页脚。不会删除文章、媒体或修改 WordPress 全站选项。')+
            btn('id="bf-reset"','载入主题默认值')+btn('id="bf-discard"','重新载入已保存配置')+(undo?btn('id="bf-undo"','撤销上次载入'):''));
    }
    if(['article','discussion'].includes(tab)) {
        html=card('预览文章',cfg.articles.length?'<select aria-label="预览文章" id="bf-post">'+cfg.articles.map((p,i)=>'<option value="'+i+'" '+(article===i?'selected':'')+'>'+esc(p.title)+'</option>').join('')+'</select>':hint('暂无公开文章。'))+html;
    }
    fields.innerHTML=html;
}
function size() {
    const w=stage.clientWidth,h=stage.clientHeight;
    if(!w||!h)return;
    const [width,height]={desktop:[1280,Math.min(1120,Math.max(720,1280*h/w))],tablet:[768,1024],smartphone:[390,844]}[device];
    Object.assign(frame.style,{width:width+'px',height:height+'px',transform:'translate(-50%,-50%) scale('+Math.min(w/width,h/height)+')'});
}
new ResizeObserver(size).observe(stage);
function switches() {
    document.querySelectorAll('#bf-preview [data-device],#bf-preview [data-shade]').forEach(b=>
        b.setAttribute('aria-pressed',String(b.dataset.device===device||b.dataset.shade===shade)));
}
let timer,request;
function preview(delay=0) {
    clearTimeout(timer);
    request?.abort();
    switches();
    const post=['article','discussion'].includes(tab);
    const landing=['navigation','list','cover'].includes(tab)?cfg.blog:cfg.home;
    const target=tab==='pages'?(page==='missing'?cfg.missing:cfg.pages[page]):post?cfg.articles[article]?.url:landing;
    $('#bf-preview').hidden=['backup','seo'].includes(tab)||!target;
    if($('#bf-preview').hidden)return;
    sync.textContent='正在更新预览…';
    timer=setTimeout(async()=>{
        const controller=request=new AbortController();
        try {
            const response=await fetch(target,{
                method:'POST',signal:controller.signal,credentials:'same-origin',mode:'same-origin',
                body:payload({nonce:cfg.nonce,settings:stringify(data),baihuli_draft:tab==='navigation'?navPreview:tab,shade})
            });
            const html=await response.text();
            if(controller.signal.aborted)return;
            if((!response.ok&&response.status!==404)||!html.includes('name="baihuli-preview"'))throw Error();
            frame.srcdoc=html;
            sync.textContent='已同步预览';
        } catch(e) {
            if(!controller.signal.aborted)sync.textContent='预览失败，请检查设置或刷新页面';
        }
    },delay);
}
function openTab() {
    tab=Object.hasOwn(tabs,location.hash.slice(1))?location.hash.slice(1):'cover';
    document.querySelectorAll('#toplevel_page_baihuli .wp-submenu a').forEach(link=>{
        if(!link.hash && new URL(link.href).searchParams.get('page')==='baihuli')link.hash='cover';
        if(!Object.hasOwn(tabs,link.hash.slice(1)))return;
        const active=link.hash==='#'+tab;
        link.parentElement.classList.toggle('current',active);
        link.classList.toggle('current',active);
        if(active)link.setAttribute('aria-current','page');
        else link.removeAttribute('aria-current');
    });
    $('.studio-tabs').innerHTML=Object.entries(tabs).map(([k,[icon,title]])=>
        '<a href="#'+k+'" '+(k===tab?'aria-current="page"':'')+'><i class="dashicons dashicons-'+icon+'"></i>'+title+'</a>').join('');
    const strip=$('.studio-tabs'), active=strip.querySelector('[aria-current]');
    if(strip.scrollWidth>strip.clientWidth)strip.scrollLeft+=active.getBoundingClientRect().left-strip.getBoundingClientRect().left-(strip.clientWidth-active.offsetWidth)/2;
    render();
    preview();
}
function change(redraw=true) {
    if(redraw)render();
    status.textContent=dirty()?'未保存':'';
    preview(360);
}
fields.addEventListener('input',e=>{
    const t=e.target,k=t.dataset.field;
    if(t.hasAttribute('data-link')){
        const key=t.closest('[data-list]').dataset.list;
        const rows=linkRows(key);
        if(t.dataset.link==='0')t.value=t.value.replace(key==='social'?/[|｜]/g:/\|/g,'');
        rows[Number(t.closest('.bf-link-row').dataset.index)][Number(t.dataset.link)]=t.value;
        setLinkRows(key,rows);
        change(false);return;
    }
    if(t.id==='bf-required'){required=t.checked;change(false);return;}
    if(!k)return;
    put(k,t.type==='checkbox'?Number(t.checked):t.type==='number'?Number(t.value):t.value);
    if(k==='site.mode')mode();
    if(tab==='navigation'){
        navPreview=k==='site.show_brand'||k.startsWith('site.nav_')?'navigation_list':'navigation';
    }
    change(['cover.mode','cover.typing'].includes(k));
});
fields.addEventListener('change',async e=>{
    const t=e.target;
    if(t.id==='bf-layout'){
        Object.assign(data.gallery,{glass:Number(t.value==='glass'),timeline:Number(t.value==='timeline')});
        change();
    }
    if(t.id==='bf-post'){article=Number(t.value);preview();}
    if(t.id==='bf-page'){page=t.value;render();preview();}
    if(t.id==='bf-import'&&t.files.length){
        if(importing)return;
        importing=true;
        const choose=$('#bf-choose');
        choose.disabled=true;
        choose.textContent='正在校验…';
        try {
            const snapshot=stringify(data);
            const selected=t.files[0];
            const file=JSON.parse((await selected.text()).replace(/^\uFEFF/,''));
            if(file.format && !['baihuli/1','baihuli/2','baihuli/3'].includes(file.format))throw Error();
            if(file.format==='baihuli/3'&&(!file.assets||typeof file.assets!=='object'||Array.isArray(file.assets)))throw Error();
            if(['baihuli/2','baihuli/3'].includes(file.format)&&(!file.origin?.home||!file.origin.images))throw Error();
            const assets=Object.entries(file.assets??{});
            if(assets.length && (!cfg.upload || assets.some(([key,value])=>!Object.hasOwn(personalFields,key) || typeof value!=='string' || !value.startsWith('data:image/')))){
                status.textContent='图片格式不支持或没有上传权限';return;
            }
            const imported=file.format?file.settings:file;
            const next=JSON.parse(saved);
            for(const [group,items] of Object.entries(next))for(const key of Object.keys(items)){
                const v=imported[group][key];
                if(v===undefined && group==='site' && (Object.hasOwn(cfg.visual,key)||Object.hasOwn(cfg.controls,key)))continue;
                if(v===undefined && group==='site' && ['live','history','popular','motion','heatmap','explore','apply','bio','skills','social','friends','lost','fold_lines','fold','lightbox','line_numbers','inline_code','tables','callouts','heading_rule','body_size','body_spacing'].includes(key))continue;
                if(key==='ids' ? !(Array.isArray(v)&&v.every(Number.isSafeInteger)) : !['number','string'].includes(typeof v))throw Error();
                items[key]=v;
            }
            const check=await fetch(cfg.ajax,{method:'POST',body:new URLSearchParams({nonce:cfg.nonce,settings:stringify(next),origin:stringify(file.origin??{}),action:'baihuli_panel_validate'})});
            const result=await check.json();
            if(!result.success){status.textContent=typeof result.data==='string'?result.data:'校验失败';return;}
            if(snapshot!==stringify(data)){status.textContent='草稿已变化，请重新选择文件';return;}
            const {settings,notes,images,thumbs}=result.data;
            if(assets.length)notes.push('将立即把 '+assets.length+' 张图片导入本站媒体库。即使撤销草稿也会保留媒体文件。');
            if(notes.length&&!confirm(notes.join('\n')+'\n\n是否继续载入草稿？'))return;
            for(const [key,image] of assets){
                try{settings[personalFields[key]][key]=await profileMedia({image});}
                catch(error){status.textContent='图片恢复失败：'+error.message;return;}
            }
            if(snapshot!==stringify(data)){status.textContent='草稿已变化，请重新选择文件';return;}
            Object.assign(cfg.thumbs,thumbs);
            Object.assign(cfg.origin.images,images);
            undo=snapshot;
            undoFile=sourceFile;
            sourceFile={name:selected.name,version:file.version};
            data=settings;
            mode();change();
            status.textContent='已载入 '+(file.version?'v'+file.version:'旧版')+' 配置，请核对后保存';
        }catch{status.textContent='文件格式不正确或校验失败';}
        finally{
            importing=false;
            t.value='';
            const button=$('#bf-choose');
            if(button){
                button.disabled=false;
                button.textContent=sourceFile?'重新选择 JSON 文件':'选择 JSON 文件';
            }
        }
    }
});
fields.addEventListener('click',async e=>{
    const b=e.target.closest('button');
    if(!b)return;
    const {pick,clear,remove}=b.dataset;
    if(b.id==='bf-setup-pages'){setupPages();return;}
    if(b.id==='bf-add-link'||b.hasAttribute('data-move')){
        const key=b.closest('[data-list]').dataset.list;
        const rows=linkRows(key);
        let index=rows.length;
        if(b.id==='bf-add-link')rows.push(['','']);
        else{
            index=Number(b.closest('.bf-link-row').dataset.index);
            const step=Number(b.dataset.move);
            const [item]=rows.splice(index,1);
            if(step){index+=step;rows.splice(index,0,item);}
        }
        setLinkRows(key,rows);change();
        (fields.querySelector('[data-index="'+index+'"] input')||$('#bf-add-link')).focus();
        return;
    }
    if(b.id==='bf-choose'){$('#bf-import').click();return;}
    if(b.dataset.nav){navPreview=b.dataset.nav;preview();return;}
    if(['bf-reset','bf-discard','bf-undo'].includes(b.id)){
        const target=b.id==='bf-reset'?stringify(cfg.defaults):b.id==='bf-undo'?undo:saved;
        if(!target)return;
        const nextFile=b.id==='bf-reset'?null:b.id==='bf-undo'?undoFile:savedFile;
        undoFile=sourceFile;
        sourceFile=nextFile;
        undo=stringify(data);
        data=JSON.parse(target);
        mode();change();
        status.textContent=dirty()?'已载入草稿，保存后生效':'已回到已保存配置';
        return;
    }
    if(pick){
        const media=wp.media({title:'选择图片',library:{type:'image'},multiple:pick==='gallery'?'add':false});
        media.on('select',()=>{
            for(const img of media.state().get('selection').toJSON()){
                if(pick==='gallery'){
                    cfg.origin.images[img.id]=img.url;
                    cfg.thumbs[img.id]=img.sizes?.medium?.url||img.url;
                    if(!data.gallery.ids.includes(img.id))data.gallery.ids.push(img.id);
                }else put(pick,img.url);
            }
            change();
        });
        media.open();return;
    }
    if(b.id==='bf-export'||b.id==='bf-personal'){
        const link=document.createElement('a');
        link.download='baihuli-'+cfg.version+'-'+new Date().toISOString().slice(0,10)+'.json';
        const images=Object.fromEntries(data.gallery.ids.map(id=>[id,cfg.origin.images[id]||'']));
        const backup={format:'baihuli/2',version:cfg.version,created:new Date().toISOString(),origin:{...cfg.origin,images},settings:JSON.parse(stringify(data))};
        if(b.id==='bf-personal'){
            b.disabled=true;status.textContent='正在收集图片…';
            try{await attachProfileMedia(backup);}catch(error){status.textContent='未导出：'+error.message;return;}finally{b.disabled=false;}
            link.download='private-'+link.download;status.textContent='个人备份已生成，请妥善保管';
        }
        link.href=URL.createObjectURL(new Blob([stringify(backup,null,2)],{type:'application/json'}));
        link.click();setTimeout(()=>URL.revokeObjectURL(link.href),5000);return;
    }
    if(clear)put(clear,clear==='cover.avatar'?cfg.avatar:'');
    if(remove)data.gallery.ids=data.gallery.ids.filter(id=>id!==Number(remove));
    change();
});
$('#bf-preview').addEventListener('click',e=>{
    const b=e.target.closest('button');
    if(!b)return;
    if(b.dataset.device){device=b.dataset.device;size();switches();return;}
    if(b.dataset.shade)shade=b.dataset.shade;
    preview();
});
$('#bf-form').addEventListener('submit',async e=>{
    e.preventDefault();
    const save=$('#bf-save');
    if(save.disabled)return;
    save.disabled=true;status.textContent='正在保存…';
    const settings=stringify(data),sentRequired=required,sentFile=sourceFile;
    try {
        const r=await fetch(cfg.ajax,{method:'POST',body:payload({action:'baihuli_panel_save',nonce:cfg.nonce,settings})});
        const result=await r.json();
        if(!result.success)throw Error(typeof result.data==='string'?result.data:'保存失败，请刷新登录状态');
        saved=stringify(result.data);cfg.required=sentRequired;savedFile=sentFile;
        if(settings===stringify(data)&&sentRequired===required){
            data=result.data;render();preview();status.textContent='已保存';
        }else status.textContent='有新改动未保存';
    }catch(err){status.textContent=err.message;}
    finally{save.disabled=false;}
});
window.addEventListener('beforeunload',e=>{
    if(dirty()){e.preventDefault();e.returnValue='';}
});
window.addEventListener('hashchange',openTab);
mode();openTab();
})();
