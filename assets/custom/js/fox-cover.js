(() => {
 const cover = document.querySelector('.bf-cover');
 if (!cover) return;
 const root = document.documentElement;

 const dialog = document.querySelector('.bf-dialog');
 const down = document.querySelector('.cover-scroll-down');
 const mode = cover.querySelector('[data-bf-mode]');

 const scrollToPosts = () => {
   const content = document.getElementById('content');
   content.focus({preventScroll:true});
   window.scrollTo({
     top: scrollY + content.getBoundingClientRect().top - (parseFloat(getComputedStyle(content).scrollMarginTop)||80),
     behavior: bfMotion() ? 'smooth' : 'instant'
   });
 };
 const verse = cover.querySelector('.bf-verse');
 const motion = matchMedia('(prefers-reduced-motion: reduce)');
 let entered = false, timer, index = 0;
 const lines = verse ? JSON.parse(verse.dataset.lines) : [];
 function showVerse() {
   clearTimeout(timer);
   if (!verse) return;
   verse.textContent = lines[index];
   verse.removeAttribute('aria-label');
   if (lines.length > 1 && bfMotion()) {
     timer = setTimeout(() => {
       if (!document.hidden && root.classList.contains('is-home')) {
         index = (index + 1) % lines.length;
       }
       showVerse();
     }, Number(verse.dataset.seconds) * 1000);
   }
 }
 function enterHome() {
   if (!verse || entered || document.hidden || !root.classList.contains('is-home')) return;
   entered = true;
   const key = 'baihuli:typed:' + location.host;
   const speed = bfMotion() ? Number(verse.dataset.speed) : 0;
   if (!speed || motion.matches) return showVerse();
   const preview = document.querySelector('meta[name="baihuli-preview"]');
   try {
     if (!preview && sessionStorage.getItem(key) === verse.dataset.version) return showVerse();
     if (!preview) sessionStorage.setItem(key, verse.dataset.version);
   } catch { /* Storage may be disabled. */ }
   const text = lines[0];
   const chars = typeof Intl.Segmenter === 'function'
     ? Array.from(new Intl.Segmenter().segment(text), part => part.segment) : Array.from(text);
   const printed = document.createTextNode('');
   const rest = document.createElement('span');
   rest.style.setProperty('--bf-caret', getComputedStyle(verse).color);
   rest.className = 'bf-untyped';
   rest.textContent = text;
   verse.setAttribute('aria-label', text);
   verse.replaceChildren(printed, rest);
   let cursor = 0;
   function typeNext() {
     if (document.hidden || !root.classList.contains('is-home')) return showVerse();
     const char = chars[cursor++];
     printed.appendData(char);
     rest.firstChild.deleteData(0, char.length);
     if (cursor === chars.length) return showVerse();
     timer = setTimeout(typeNext, char === '\n' ? speed * 2 : speed);
   }
   timer = setTimeout(typeNext, 300);
 }
 document.addEventListener('visibilitychange', enterHome);
 motion.addEventListener('change',showVerse);

 const banner = document.getElementById('banner');
 let boundary=0, lastMode='';
 function measure(){
   boundary=banner.getBoundingClientRect().bottom + scrollY - Math.max(145,Math.min(180,innerHeight*.29));
   sync();
 }
 function sync() {
   const home = root.classList.contains('is-home');
   if (home) enterHome();
   root.classList.toggle('bf-past',home && scrollY > boundary);
   const dark=root.classList.contains('darkmode');
   if(lastMode===dark)return;
   lastMode=dark;
   mode.setAttribute('aria-label',dark?'切换到日间模式':'切换到夜间模式');
 }
 measure();
 new ResizeObserver(measure).observe(banner);
 addEventListener('scroll',sync,{passive:true});
 addEventListener('resize',measure);
 new MutationObserver(sync).observe(root,{attributes:true,attributeFilter:['class']});
 mode.onclick = bfToggleDarkmode;
 cover.querySelector('[data-bf-search]').onclick = () => dialog.showModal();
 down.onclick = scrollToPosts;
 cover.querySelectorAll('[data-bf-blog]').forEach(button=>button.onclick=scrollToPosts);
})();
