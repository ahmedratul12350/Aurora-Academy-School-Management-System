(() => {
  const root=document.documentElement;
  const prefix='school:appearance:';
  function read(name,fallback) {
    try { return localStorage.getItem(prefix+name)||fallback; }
    catch { return fallback; }
  }
  const preferences={
    language:read('language','bn')==='en'?'en':'bn',
    theme:read('theme','light')==='dark'?'dark':'light',
    set(name,value) {
      this[name]=value;
      try { localStorage.setItem(prefix+name,value); }
      catch { /* The current page still uses the selected preference. */ }
      this.apply();
    },
    translate(text) {return this.language==='en'?(window.SchoolEnglish?.[text]??text):text;},
    apply() {
      root.lang=this.language;
      root.dataset.theme=this.theme;
      document.querySelector('meta[name="theme-color"]')?.setAttribute('content',this.theme==='dark'?'#101724':'#19294a');
      const skip=document.querySelector('.skip');
      if(skip)skip.textContent=this.language==='en'?'Skip to main content':'মূল কন্টেন্টে যান';
    }
  };
  window.SchoolPreferences=preferences;
  preferences.apply();
  document.addEventListener('DOMContentLoaded',()=>preferences.apply(),{once:true});
})();
