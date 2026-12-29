(() => {
    'use strict';
    const select = document.getElementById('locations-baihuli_footer');
    const cfg = window.baihuliFooterPreview;
    if (!select || !cfg) return;
    const option = select.querySelector('option[value="0"]');
    if (option) option.textContent = '— 使用主题默认导航 —';
    function node(tag, text, cls) {
        const element = document.createElement(tag);
        if (cls) element.className = cls;
        if (text) element.textContent = text;
        return element;
    }
    const box = node('div', '', 'bf-location-info');
    const help = node('p', '选择其他菜单并保存后，将替换默认链接。选择「使用主题默认导航」并保存即可恢复。', 'description');
    help.id = 'bf-footer-help';
    select.setAttribute('aria-describedby', [select.getAttribute('aria-describedby'),help.id].filter(Boolean).join(' '));
    const status = node('div');
    status.setAttribute('role','status');
    status.setAttribute('aria-live','polite');
    function summary(id, pending) {
        const menu = cfg.menus[id];
        const custom = !!menu?.labels.length;
        const labels = custom ? menu.labels : cfg.defaults;
        const type = !cfg.enabled ? 'off' : custom ? 'custom' : 'default';
        const block = node('div', '', 'bf-location-state is-'+type);
        const title = !cfg.enabled ? '页脚导航已关闭' : custom ? '自定义菜单「'+menu.name+'」' : '主题默认导航';
        block.append(node('strong', (pending?'保存后 · ':'当前 · ')+title));
        if (!cfg.enabled) {
            block.append(node('p','如需显示链接，请在独立页面设置中开启「显示页脚页面链接」。'));
            return block;
        }
        if (menu && !custom) block.append(node('p','「'+menu.name+'」没有可显示的链接，使用默认导航。'));
        if (labels.length) {
            const list = node('ul');
            labels.forEach(label=>list.append(node('li',label)));
            block.append(list);
        } else block.append(node('p','暂无可显示的链接。'));
        return block;
    }
    function render() {
        const blocks = [summary(cfg.current,false)];
        if (Number(select.value)!==cfg.current) blocks.push(summary(select.value,true));
        status.replaceChildren(...blocks);
    }
    box.append(node('p','默认依次显示已发布的文章归档、关于我和友情链接。'),help,status);
    if (cfg.missing.length) box.append(node('p',cfg.missing.join('、')+' 尚未关联公开页面。请创建页面或检查模板。','bf-location-note'));
    if (!cfg.enabled || cfg.missing.length) {
        const link = node('a','前往独立页面设置 ↗');
        link.href = cfg.panel;
        link.target = '_blank';
        link.rel = 'noopener';
        box.append(link);
    }
    select.closest('td').append(box);
    select.addEventListener('change',render);
    window.addEventListener('pageshow',render);
    render();
})();
