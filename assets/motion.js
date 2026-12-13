window.createSchoolMotion = function createSchoolMotion(changeSlide) {
    const reduced=matchMedia('(prefers-reduced-motion: reduce)');
    let paused=false, timer, observer;
    try { paused=sessionStorage.getItem('school-carousel-paused')==='yes'; } catch {}
    function schedule() {
        clearTimeout(timer);
        if(reduced.matches||paused||document.hidden)return;
        const hero=document.getElementById('hero');
        if(!hero)return;
        timer=setTimeout(()=>{
            const bounds=hero.getBoundingClientRect();
            if(hero.isConnected&&bounds.bottom>0&&bounds.top<innerHeight&&!hero.matches(':hover, :focus-within')&&!document.querySelector('dialog[open]'))changeSlide();
            schedule();
        },6500);
    }
    function updateControl() {
        const button=document.querySelector('[data-action="hero-play"]');
        if(!button)return;
        button.hidden=reduced.matches;
        button.textContent=paused?'▶':'Ⅱ';
        button.setAttribute('aria-label',paused?'স্লাইড চালু করুন':'স্লাইড থামান');
    }
    function mount() {
        observer?.disconnect();
        updateControl();
        schedule();
        if(reduced.matches||!('IntersectionObserver' in window)||!Element.prototype.animate)return;
        observer=new IntersectionObserver(entries=>{
            for(const entry of entries){
                if(!entry.isIntersecting)continue;
                const element=entry.target;
                observer.unobserve(element);
                element.animate([{opacity:.35,transform:'translateY(14px)'},{opacity:1,transform:'translateY(0)'}],{duration:480,easing:'cubic-bezier(.2,.7,.2,1)'});
            }
        },{threshold:.08});
        document.querySelectorAll('.study-card,.leader-card,.gallery-tile,.bulletin,.page-content > .panel').forEach(el=>observer.observe(el));
    }
    function toggle() {
        paused=!paused;
        try {sessionStorage.setItem('school-carousel-paused',paused?'yes':'no');}catch{}
        updateControl();
        schedule();
    }
    document.addEventListener('visibilitychange',schedule);
    reduced.addEventListener('change',mount);
    return {mount,toggle,updateControl,schedule};
};
