/* Bind motion to the current public page. Hash navigation replaces its DOM. */
window.CampusMotion = (() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const desktop = matchMedia('(min-width: 1100px)');
  const duration = 7200;
  let dispose = () => {};

  function mount() {
    dispose();
    const header = document.querySelector('.campus-header');
    if (!header) return;
    const controller = new AbortController();
    const on = (target, event, fn, options = {}) => target.addEventListener(event, fn, { ...options, signal:controller.signal });
    const nav = header.querySelector('.campus-navigation');
    const mobile = header.querySelector('.campus-mobile');
    const search = header.querySelector('.campus-search');
    const searchPanel = header.querySelector('.campus-search-panel');
    const menus = [...nav.querySelectorAll('[data-menu]')];
    let pinned=null;
    function openMenu(selected) {
      if(pinned!==selected) pinned=null;
      menus.forEach(button => {
        button.setAttribute('aria-expanded', String(button === selected));
        button.nextElementSibling.hidden = button !== selected;
      });
    }
    function toggleSearch(open) {
      searchPanel.hidden = !open;
      search.setAttribute('aria-expanded', String(open));
      if (open) searchPanel.querySelector('input').focus();
    }
    function toggleMobile(open) {
      nav.classList.toggle('open', open);
      mobile.setAttribute('aria-expanded', String(open));
      if (!open) openMenu(null);
    }
    menus.forEach(button => {
      const group = button.parentElement;
      on(button,'click',() => {toggleSearch(false);const next=pinned===button?null:button;openMenu(next);pinned=next;});
      on(group,'pointerenter', e => {if (desktop.matches && e.pointerType==='mouse') {toggleSearch(false);openMenu(button);}});
      on(group,'pointerleave', () => {if (desktop.matches && pinned!==button && !group.contains(document.activeElement)) openMenu(null);});
      on(group,'focusout',e => {if (!group.contains(e.relatedTarget)) openMenu(null);});
      on(button,'keydown',e=>{if(e.key==='ArrowDown'){e.preventDefault();openMenu(button);button.nextElementSibling.querySelector('a')?.focus();}});
    });
    on(mobile,'click',()=>{toggleSearch(false);toggleMobile(!nav.classList.contains('open'));});
    on(search,'click',()=>{toggleMobile(false);toggleSearch(searchPanel.hidden);});
    on(document,'pointerdown',e=>{if(!header.contains(e.target)){openMenu(null);toggleMobile(false);toggleSearch(false);}});
    on(header,'click',e=>{if(e.target.closest('a')){toggleMobile(false);toggleSearch(false);}});
    on(header,'keydown',e=>{
      if (e.key!=='Escape') return;
      if (!searchPanel.hidden) {toggleSearch(false);search.focus();return;}
      const active=menus.find(b=>!b.nextElementSibling.hidden);
      if (active) {openMenu(null);active.focus();return;}
      if(nav.classList.contains('open')){toggleMobile(false);mobile.focus();}
    });
    on(desktop,'change',()=>toggleMobile(false));
    function shrink() {
      if (scrollY>110) header.classList.add('compact');
      if (scrollY<28) header.classList.remove('compact');
    }
    on(window,'scroll',shrink,{passive:true});shrink();

    let reveal, counter, inView;
    const frames = new Set();
    if ('IntersectionObserver' in window) {
      reveal = new IntersectionObserver(entries=>entries.forEach(entry=>{
        if (!entry.isIntersecting) return;
        entry.target.classList.add('revealed');
        reveal.unobserve(entry.target);
      }),{threshold:0.04});
      document.querySelectorAll('[data-reveal]').forEach(el=>{el.classList.add('will-reveal');reveal.observe(el);});
      counter = new IntersectionObserver(entries=>entries.forEach(entry=>{
        if (!entry.isIntersecting) return;
        const el=entry.target, target=Number(el.dataset.count);
        counter.unobserve(el);
        if(reduced.matches || !target) return;
        const start=performance.now();
        function tick(t) {
          const pct=Math.min(1,(t-start)/900);
          el.textContent=String(Math.round(target*(1-(1-pct)**3)));
          if (pct<1 && el.isConnected) schedule(tick);
        }
        function schedule(fn) {
          const id=requestAnimationFrame(t=>{frames.delete(id);fn(t);});
          frames.add(id);
        }
        schedule(tick);
      }),{threshold:0.5});
      document.querySelectorAll('[data-count]').forEach(el=>counter.observe(el));
    }
    let timeout;
    const hero=document.querySelector('#hero');
    const slides=hero?[...hero.querySelectorAll('.campus-slide')]:[];
    if(slides.length>1) {
      const dots=[...hero.querySelectorAll('.slide-dots button')];
      const pause=hero.querySelector('[data-slide="pause"]');
      let index=0, paused=reduced.matches, visible=true, hovering=false, focused=false;
      function clock() {
        clearTimeout(timeout);
        const playing=!paused && visible && !hovering && !focused && !document.hidden;
        hero.classList.remove('playing');
        const dot=dots[index].firstElementChild;
        void dot.offsetWidth;
        hero.classList.toggle('playing',playing);
        pause.setAttribute('aria-label',paused?pause.dataset.playLabel:pause.dataset.pauseLabel);
        pause.setAttribute('aria-pressed',String(paused));
        if (playing) timeout=setTimeout(()=>show(index+1),duration);
      }
      function show(n) {
        index=(n+slides.length)%slides.length;
        slides.forEach((slide,i)=>{
          const active=i===index;
          slide.classList.toggle('current',active);
          slide.inert=!active;
          slide.setAttribute('aria-hidden',String(!active));
          dots[i].setAttribute('aria-current',String(active));
        });
        hero.querySelector('.slide-position').textContent=String(index+1).padStart(2,'0')+' / '+String(slides.length).padStart(2,'0');
        clock();
      }
      on(hero,'click',e=>{
        const control=e.target.closest('[data-slide]');
        if(!control) return;
        const value=control.dataset.slide;
        if(value==='pause'){paused=!paused;clock();return;}
        show(value==='prev'?index-1:value==='next'?index+1:Number(value));
      });
      on(hero,'keydown',e=>{if(['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();show(index+(e.key==='ArrowRight'?1:-1));}});
      on(hero,'focusin',()=>{focused=true;clock();});
      on(hero,'focusout',e=>{if(!hero.contains(e.relatedTarget)){focused=false;clock();}});
      on(hero,'pointerenter',e=>{if(e.pointerType==='mouse'){hovering=true;clock();}});
      on(hero,'pointerleave',()=>{hovering=false;clock();});
      on(document,'visibilitychange',clock);
      on(reduced,'change',()=>{paused=reduced.matches;clock();});
      if('IntersectionObserver' in window){
        inView=new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;clock();});
        inView.observe(hero);
      }
      clock();
    }
    dispose=()=>{
      controller.abort();
      clearTimeout(timeout);
      [reveal,counter,inView].forEach(o=>o?.disconnect());
      frames.forEach(cancelAnimationFrame);
    };
  }
  return {mount};
})();
