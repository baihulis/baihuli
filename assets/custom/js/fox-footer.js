(() => {
    const pad = value => String(value).padStart(2, '0');
    const timer = document.querySelector('#footer [data-site-start]');
    if(!timer)return;
    function tick() {
        if (document.hidden) return;
        const seconds = Math.max(0, Math.floor(Date.now() / 1000) - Number(timer.dataset.siteStart));
        timer.textContent = Math.floor(seconds / 86400) + ' 天 ' +
            pad(Math.floor(seconds / 3600) % 24) + ' 时 ' +
            pad(Math.floor(seconds / 60) % 60) + ' 分 ' + pad(seconds % 60) + ' 秒';
    }
    let interval;
    function resume(){
        clearInterval(interval);
        if(document.hidden)return;
        tick();
        interval=setInterval(tick,1000);
    }
    document.addEventListener('visibilitychange',resume);
    resume();
})();

