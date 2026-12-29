(() => {
    const form = document.querySelector('#comments #commentform');
    if (!form) return;
    const url = form.querySelector('input[name="url"]');
    if (url) url.addEventListener('invalid', () => { url.closest('details').open = true; });
    const toggle = form.querySelector('.bf-emoji');
    const input = form.querySelector('#comment');
    if (!toggle || !input) return;
    const panel = document.createElement('div');
    panel.className = 'bf-palette';
    panel.hidden = true;
    toggle.after(panel);
    toggle.hidden = false;
    function show(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    }
    for (const face of form.closest('#comments').dataset.faces.trim().split(/\s+/).slice(0,60)) {
        const item = document.createElement('button');
        item.type = 'button';
        item.textContent = face;
        item.onclick = () => {
            input.setRangeText(face,input.selectionStart,input.selectionEnd,'end');
            input.dispatchEvent(new Event('input',{bubbles:true}));
            show(false);
            input.focus();
        };
        panel.append(item);
    }
    toggle.onclick = () => show(panel.hidden);
    document.addEventListener('click', event => {
        if (!panel.contains(event.target) && !toggle.contains(event.target)) show(false);
    });
    form.addEventListener('keydown', event => {
        if (!panel.hidden && event.key === 'Escape') { show(false); toggle.focus(); }
    });
})();

(() => {
const $=s=>document.querySelector(s);
const form=$('#comments #commentform');
function showComment(data){
    if(!data.html)return;
    const template=document.createElement('template');
    template.innerHTML=data.html.trim();
    const item=template.content.querySelector('li.bf-message');
    if(!item||document.getElementById(item.id))return;
    const parent=data.parent && document.getElementById('comment-'+data.parent);
    const section=$('#comments');
    let list=parent?parent.querySelector(':scope > .children'):section.querySelector(':scope > .bf-thread');
    if(!list){
        list=document.createElement('ol');
        list.className=parent?'children':'bf-thread';
        if(parent)parent.append(list);
        else section.querySelector('h2').after(list);
    }
    if(data.prepend)list.prepend(item);
    else list.append(item);
    section.querySelector('.bf-count').textContent=data.count;
    item.scrollIntoView({block:'center',behavior:bfMotion()?'smooth':'instant'});
}
if(form)form.addEventListener('submit',async e=>{
    if(e.defaultPrevented||!window.fetch)return;
    e.preventDefault();
    const submit=form.querySelector('[type=submit]');
    if(submit.disabled)return;
    const text=form.elements.comment;
    const sent=text.value;
    form.setAttribute('aria-busy','true');
    submit.disabled=true;window.bfNotice('正在发送评论…');
    try{
        const body=new FormData(form);
        body.set('bf_feedback','1');
        const response=await fetch(form.action,{method:'POST',body});
        if(!response.ok||!response.headers.get('content-type')?.includes('application/json')){
            const doc=new DOMParser().parseFromString(await response.text(),'text/html');
            const error=doc.querySelector('.wp-die-message')?.textContent?.trim();
            const messages=[
                [/type your comment|empty comment/i,'请填写评论内容。'],
                [/duplicate comment/i,'这条评论已经提交过了。'],
                [/too quickly|slow down/i,'发送过于频繁，请稍后重试。'],
                [/valid email/i,'请检查邮箱格式。'],
                [/comments are closed/i,'评论已关闭。']
            ];
            window.bfNotice(messages.find(([pattern])=>pattern.test(error||''))?.[1]||error?.slice(0,120)||'未能确认提交，请检查内容后重试。');
            return;
        }
        const result=await response.json();
        if(!result.success)throw Error();
        const msg=result.data.pending?'评论已提交，等待审核':'评论已提交';
        if($('#wp-temp-form-div'))$('#cancel-comment-reply-link')?.click();
        showComment(result.data);
        if(text.value===sent)text.value='';
        if(form.elements.comment_parent)form.elements.comment_parent.value='0';
        window.bfNotice(msg);
    }catch{window.bfNotice('网络异常，评论内容已保留，请检查是否提交成功。');}
    finally{submit.disabled=false;form.removeAttribute('aria-busy');}
});
})();
