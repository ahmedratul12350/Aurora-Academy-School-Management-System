/* PHP/MySQL-backed school portal. Every record is read/written through the REST API. */
(() => {
  'use strict';
  const $ = (s, root=document) => root.querySelector(s);
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const preferences=window.SchoolPreferences;
  const l=(bn,en)=>preferences.language==='en'?en:bn;
  const tr=key=>preferences.translate(key);
  const bn=n=>l(String(n).replace(/\d/g,x=>'০১২৩৪৫৬৭৮৯'[x]),String(n));
  const options = (values, selected='') => values.map(x=>`<option${String(x)===String(selected)?' selected':''}>${esc(x)}</option>`).join('');
  const link = (route,text,cls='') => `<a class="${cls}" href="${route.split('/')[0]==='admin' ? 'admin.php#/'+(route.split('/')[1]||'overview') : '#/'+route}">${text}</a>`;
  const paths = {
    arrow:'M4 12h16m-6-6 6 6-6 6',chevron:'m8 10 4 4 4-4',left:'m14 6-6 6 6 6',right:'m10 6 6 6-6 6',up:'m6 14 6-6 6 6',
    book:'M3 4c4-1 6 0 9 2 3-2 5-3 9-2v15c-4-1-6 0-9 2-3-2-5-3-9-2V4Zm9 2v15',
    cap:'m2 9 10-5 10 5-10 5L2 9Zm4 3v6c4 3 8 3 12 0v-6m4-3v8',
    calendar:'M5 5h14v15H5V5Zm3-3v5m8-5v5M5 10h14m-11 4h2m4 0h2m-8 3h2',
    result:'M5 3h14v18H5V3Zm4 5h6m-6 4h6m-6 4h3',
    user:'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21v-2a8 8 0 0 1 16 0v2',
    users:'M14 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM3 21v-2a7 7 0 0 1 14 0v2m0-17a3 3 0 0 1 0 6m3 11v-3a5 5 0 0 0-3-5',
    phone:'M6 3h4l1 5-3 2a15 15 0 0 0 6 6l2-3 5 1v4c0 2-2 3-4 3C9 20 4 15 3 7c0-2 1-4 3-4Z',
    pin:'M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    mail:'M3 5h18v14H3V5Zm0 0 9 8 9-8',search:'M16 10a6 6 0 1 1-12 0 6 6 0 0 1 12 0Zm-2 5 7 7',
    bell:'M5 17h14l-2-4V8a5 5 0 0 0-10 0v5l-2 4Zm5 3h4',menu:'M4 6h16M4 12h16M4 18h16',
    check:'m5 12 4 4L19 6',download:'M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4',play:'m9 5 11 7-11 7V5Z',
    clock:'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-5v5l4 2',close:'m6 6 12 12M6 18 18 6',
    file:'M5 3h9l5 5v13H5V3Zm9 0v5h5M8 12h8m-8 4h8',external:'M14 3h7v7m0-7L11 13M10 5H4v15h15v-6',
    lab:'M9 3h6m-5 0v6L4 19c-1 2 1 2 2 2h12c1 0 3 0 2-2L14 9V3M7 15h10',image:'M3 4h18v16H3V4Zm0 12 6-6 4 4 3-2 5 5M17 8h.01',
    print:'M7 7V3h10v4M7 17H3V8h18v9h-4M7 14h10v7H7v-7Z',
    moon:'M20.7 15A9 9 0 0 1 9 3.3 9 9 0 1 0 20.7 15Z',
    sun:'M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 1v2m0 18v2M1 12h2m18 0h2M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2'
  };
  const icon = name => `<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="${paths[name] || paths.arrow}"/></svg>`;

  const api=window.SchoolAPI;
  let SCHOOL={},USER=null,NOTICES=[],NEWS=[],SLIDES=[],LEADERS=[],GALLERY=[],CLASS_LIST=[];
  let WINGS=[],METRICS={},ABOUT=null,WEBSITE={};
  let route='home',routeId='',epoch=0,teacherPage=1;
  let routeData={},filters={},admissionProgram=null,admissionData={},admissionStep=1,submittedApplication=null;
  let resultRows=[], rendering=false, refreshingNotices=false;
  const today=new Date(new Date().toLocaleString('en-US',{timeZone:'Asia/Dhaka'}));
  let calDate=new Date(today.getFullYear(),today.getMonth(),1);
  const localDate=()=>today.getFullYear()+'-'+String(today.getMonth()+1).padStart(2,'0')+'-'+String(today.getDate()).padStart(2,'0');
  const className=id=>CLASS_LIST.find(c=>String(c.id)===String(id))?.name || id || '—';
  const paragraphs=value=>String(value||'').split(/\n\s*\n/).map(p=>`<p>${esc(p).replace(/\n/g,'<br>')}</p>`).join('');
  const money=value=>Number(value||0).toLocaleString('en-BD',{minimumFractionDigits:2,maximumFractionDigits:2});
  function toast(text){$('#toast').textContent=text;$('#toast').classList.add('show');setTimeout(()=>$('#toast').classList.remove('show'),4500);}
  const schoolName=()=>l(SCHOOL.name,SCHOOL.english);
  function dateParts(value){const date=new Date(String(value).slice(0,10)+'T12:00:00');const locale=l('bn-BD','en-BD');return Number.isNaN(date.getTime())?{day:'—',month:'',full:''}:{day:bn(date.getDate()),month:date.toLocaleDateString(locale,{month:'short'}),full:date.toLocaleDateString(locale,{day:'numeric',month:'long',year:'numeric'})};}
  function noticeMap(n){return {...n,date:n.published_at,cat:n.category};}
  async function bootstrap(){const response=await api.request('site');const d=response.data;api.csrf=d.csrf_token;USER=d.user;SCHOOL={name:d.school.name_bn,english:d.school.name_en,phoneAlt:d.school.phone_alt,code:d.school.school_code,...d.school};WEBSITE=d.website||{};SLIDES=d.slides;WINGS=d.wings||[];METRICS=d.metrics||{};ABOUT=d.about;CLASS_LIST=d.classes;NOTICES=d.notices.map(noticeMap);NEWS=d.news.map(noticeMap);LEADERS=d.leaders;GALLERY=d.gallery;}
  function modal(title,html){$('#modal').innerHTML=`<div class="modal-head"><h2 id="modal-title">${esc(title)}</h2><button data-action="close-modal" aria-label="${tr('বন্ধ করুন')}">${icon('close')}</button></div>${html}`;$('#modal').showModal();}
  function showError(error,target){const details=Object.entries(error.fields||{}).map(([k,v])=>`${esc(k)}: ${esc(v)}`).join('<br>');const html=`<div class="inline-error" role="alert">${esc(error.message)}${details?'<br>'+details:''}</div>`;if(target&&$(target))$(target).innerHTML=html;else modal(tr('অনুরোধ সম্পন্ন হয়নি'),html);}
  function table(head,rows){return `<div class="table-wrap"><table><thead><tr>${head.map(x=>`<th scope="col">${x}</th>`).join('')}</tr></thead><tbody>${rows.map(row=>`<tr>${row.map(x=>`<td>${x??'—'}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;}
  const panel=html=>`<section class="panel">${html}</section>`;
  const empty=(title,text='',button='')=>`<div class="empty">${icon('file')}<h3>${esc(title)}</h3><p>${esc(text)}</p>${button}</div>`;
  const loginPrompt=()=>panel(empty(tr('অ্যাকাউন্টে প্রবেশ করুন'),tr('নিজের তথ্য দেখতে এবং ভর্তির আবেদন করতে লগইন করুন।'),link('login',tr('লগইন'),'btn')+' '+link('register',tr('ভর্তির অ্যাকাউন্ট খুলুন'),'btn outline')));
  const classesSelect=(name,selected='',all=true)=>`<select name="${name}">${all?`<option value="">${tr('সকল শ্রেণি')}</option>`:''}${CLASS_LIST.map(c=>`<option value="${c.id}"${String(selected)===String(c.id)?' selected':''}>${esc(c.name)}</option>`).join('')}</select>`;
  function socials() {
    const foot=WEBSITE.footer||{};
    return [['Facebook',foot.facebook||SCHOOL.facebook],['YouTube',foot.youtube||SCHOOL.youtube],['X',foot.twitter],['Google',foot.google]]
      .filter(([,url]) => url).map(([name,url]) =>
        `<a href="${esc(url)}" rel="noopener" target="_blank">${name} ${icon('external')}</a>`).join('');
  }
  function schoolMenu() {
    const items=(WEBSITE.menu||[]).filter(item=>item.title);
    const groupLinks=new Map();
    for (const item of items) {
      const html=item.route ? link(item.route,esc(item.title)) : Number(item.has_page)>0 ?
        link('legacy-page/'+item.id,esc(item.title)) : item.link ? `<a href="${esc(item.link)}">${esc(item.title)}</a>` : '';
      if (!html) continue;
      const parent=items.find(entry=>entry.id===item.parent_id && entry!==item);
      const key=parent?.title||'';
      groupLinks.set(key,(groupLinks.get(key)||'')+html);
    }
    if (!groupLinks.size) return '';
    const sections=[...groupLinks].map(([name,items])=>`<div>${name?`<strong>${esc(name)}</strong>`:''}${items}</div>`).join('');
    return `<div class="campus-nav-group"><button data-menu aria-expanded="false" aria-controls="school-links">${l('স্কুলের পৃষ্ঠা','School pages')} ${icon('chevron')}</button><div class="campus-dropdown school-links" id="school-links" hidden>${sections}</div></div>`;
  }
  function themeControl() {
    const dark=preferences.theme==='dark';
    return `<button class="preference-button" data-action="theme" aria-pressed="${dark}" aria-label="${l('গাঢ় মোড','Dark mode')}" title="${dark?l('হালকা মোড চালু করুন','Switch to light mode'):l('গাঢ় মোড চালু করুন','Switch to dark mode')}">${icon(dark?'sun':'moon')}</button>`;
  }
  function header() {
    const groups = [
      [l('পরিচিতি','About'),[1,4]], [l('একাডেমিক','Academics'),[2,3]], [l('ভর্তি','Admissions'),[6]],
      [l('শিক্ষার্থী','Students'),[5,7]], [l('ক্যাম্পাস জীবন','Campus Life'),[8]]
    ];
    const menus = groups.map(([title,indices],i) => {
      const columns = indices.map(n => {
        const group = MENUS[n];
        return `<div><strong>${esc(l(group.bn,group.en))}</strong>${group.items.map(([bn,en,r]) =>
          link(r,esc(l(bn,en)),r===route?'selected':'')).join('')}</div>`;
      }).join('');
      return `<div class="campus-nav-group"><button data-menu aria-expanded="false" aria-controls="menu-${i}">${title} ${icon('chevron')}</button>
        <div class="campus-dropdown" id="menu-${i}" hidden>${columns}</div></div>`;
    }).join('');
    const portal = USER ? (USER.role==='admin'?'admin':'portal') : 'login';
    return `<header class="campus-header">
      <div class="utility"><div class="frame"><div class="utility-links">${link('notices',l('নোটিশ বোর্ড','Notice Board'))}${link(portal,l('শিক্ষার্থী পোর্টাল','Student Portal'))}<a href="admin.php">${l('স্টাফ পোর্টাল','Staff Portal')}</a>${link('contact',l('যোগাযোগ','Contact'))}</div>
      <div class="utility-end">${link('admission',l('ভর্তির আবেদন','Apply for admission')+' '+icon('arrow'),'apply')}</div></div></div>
      <div class="campus-mainnav frame"><a href="#/home" class="campus-brand"><img src="${esc(SCHOOL.logo_url)}" alt="" width="52" height="58"><span><strong>${esc(schoolName())}</strong><small>${esc(l(SCHOOL.english,SCHOOL.name))}</small></span></a>
      <button class="campus-mobile" aria-expanded="false" aria-controls="campus-navigation" aria-label="${l('মেনু','Navigation menu')}">${icon('menu')}</button>
      <nav class="campus-navigation" id="campus-navigation" aria-label="${l('প্রধান মেনু','Main menu')}">${menus}${schoolMenu()}</nav>
      <div class="preferences" role="group" aria-label="${l('ওয়েবসাইটের পছন্দ','Website preferences')}"><button class="preference-button language-button" data-action="language" aria-label="${l('Switch to English','বাংলায় বদলান')}"><span lang="${l('en','bn')}">${l('EN','বাংলা')}</span></button>${themeControl()}</div>
      <button class="campus-search" aria-label="${l('ওয়েবসাইটে খুঁজুন','Search the school website')}" aria-expanded="false" aria-controls="school-search">${icon('search')}</button></div>
      <div id="school-search" class="campus-search-panel" hidden><div class="frame"><label for="site-search">${tr('সাইটে খুঁজুন')}</label><input type="search" id="site-search" placeholder="${tr('ভর্তি, ফলাফল, সিলেবাস…')}"><div class="search-results" id="site-search-results"></div></div></div></header>`;
  }
  function footer() {
    const groups = [
      [l('একাডেমিক','Academics'),[['syllabus',tr('পাঠ্যক্রম')],['weekly-syllabus',tr('সাপ্তাহিক সিলেবাস')],['class-routine',tr('ক্লাস রুটিন')],['teachers',tr('শিক্ষকমণ্ডলী')]]],
      [l('ভর্তি','Admissions'),[['admission',tr('ভর্তির আবেদন')],['primary',tr('প্রাথমিক শাখা')],['secondary',tr('মাধ্যমিক শাখা')],['fees',tr('ভর্তি ফি')]]],
      [l('প্রয়োজনীয় লিংক','Quick links'),[['annual-results',tr('পরীক্ষার ফলাফল')],['notices',tr('নোটিশ বোর্ড')],['news',tr('খবর')],['contact',tr('যোগাযোগ')]]],
      [l('রিসোর্স','Resources'),[['academic-calendar',l('শিক্ষা পঞ্জিকা','Academic calendar')],['homework',l('বাড়ির কাজ','Homework')],['public-exams',l('পাবলিক পরীক্ষার ফল','Public exam results')],['online-classes',tr('অনলাইন ক্লাস')],['library',tr('পাঠাগার')],['gallery',tr('ফটো গ্যালারি')],['sitemap',tr('সাইট ম্যাপ')]]]
    ];
    return `<footer class="campus-footer"><div class="frame">
      <div class="footer-head"><a class="campus-brand" href="#/home"><img src="${esc(SCHOOL.logo_url)}" alt=""><span><strong>${esc(schoolName())}</strong><small>${esc(l(SCHOOL.english,SCHOOL.name))}</small></span></a><div class="foot-social">${socials()}</div></div>
      <div class="foot-columns"><section><h3>${l('স্কুল অফিস','Campus office')}</h3><p>${esc(SCHOOL.address)}</p>
        <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=${encodeURIComponent(SCHOOL.address)}">${l('মানচিত্র দেখুন','View map')} ${icon('external')}</a>
        <a href="tel:${esc(SCHOOL.phone)}">${esc(SCHOOL.phone)}</a>${SCHOOL.phoneAlt?`<a href="tel:${esc(SCHOOL.phoneAlt)}">${esc(SCHOOL.phoneAlt)}</a>`:''}
        ${SCHOOL.code?`<p>${l('স্কুল কোড','School code')} · ${esc(SCHOOL.code)}</p>`:''}</section>
        ${groups.map(([name,items])=>`<section><h3>${name}</h3>${items.map(([r,t])=>link(r,t)).join('')}</section>`).join('')}</div>
      ${WEBSITE.footer?.about_content?`<section class="footer-about"><h3>${esc(WEBSITE.footer.about_title||schoolName())}</h3><p>${esc(WEBSITE.footer.about_content)}</p></section>`:''}
      <details class="foot-feedback" id="feedback"><summary>${l('স্কুলে মতামত পাঠান','Send school feedback')} ${icon('mail')}</summary>
        <form id="footer-feedback"><label>${l('নাম','Name')} *<input name="name" autocomplete="name" required maxlength="80"></label>
        <label>${l('ইমেইল','Email')} *<input name="email" type="email" autocomplete="email" required maxlength="190"></label>
        <label>${l('মোবাইল (ঐচ্ছিক)','Phone (optional)')}<input name="mobile" type="tel" autocomplete="tel" maxlength="35"></label>
        <label>${l('বিষয়','Subject')} *<input name="subject" required maxlength="120"></label>
        <label class="feedback-wide">${l('মতামত','Feedback')} *<textarea name="body" required maxlength="2000" rows="4"></textarea></label>
        <button class="campus-cta" type="submit">${l('মতামত পাঠান','Submit feedback')} ${icon('arrow')}</button>
        <div class="feedback-wide" id="feedback-result" aria-live="polite"></div></form>
      </details>
      <div class="foot-bottom"><span>© ${bn(new Date().getFullYear())} ${esc(schoolName())}</span>${link('requirements',tr('ব্যবহার নির্দেশিকা'))}<button data-action="top">${l('উপরে ফিরুন','Back to top')} ↑</button></div>
      </div></footer>`;
  }
  function hero() {
    const slides = SLIDES.length ? SLIDES : [{
      label:schoolName(),title:schoolName(),body:SCHOOL.motto,image_url:null,destination:'about',button_text:tr('আমাদের কথা')
    }];
    return `<section id="hero" class="campus-hero" aria-label="${tr('বিদ্যালয় পরিচিতি')}" aria-roledescription="${l('ছবির স্লাইড','carousel')}" tabindex="0">
      ${slides.map((s,i)=>`<article class="campus-slide${i===0?' current':''}" aria-hidden="${i!==0}" ${i?'inert':''} aria-label="${i+1} / ${slides.length}">
        ${s.image_url?`<img class="slide-photo" src="${esc(s.image_url)}" alt="${esc(s.alt_text)}" ${i===0?'fetchpriority="high"':''}>`:''}
        <div class="hero-shade"></div><div class="slide-frame frame"><div class="slide-copy">
        <div class="slide-label"><i></i>${esc(s.label||SCHOOL.english)}</div>
        <h1>${esc(s.title)}</h1><p>${esc(s.body)}</p><div class="slide-links">${link(s.destination,esc(s.button_text)+' '+icon('arrow'),'campus-cta')}${link('notices',tr('নোটিশ বোর্ড'),'campus-cta outline')}</div></div></div></article>`).join('')}
      ${slides.length>1?`<div class="slider-bar frame"><div class="slide-dots">${slides.map((s,i)=>`<button data-slide="${i}" aria-label="${l('স্লাইড','Slide')} ${bn(i+1)}" aria-current="${i===0}"><i></i></button>`).join('')}</div>
      <div class="slider-controls"><span class="slide-position">01 / ${String(slides.length).padStart(2,'0')}</span>
      <button data-slide="prev" aria-label="${l('আগের স্লাইড','Previous slide')}">${icon('left')}</button><button data-slide="next" aria-label="${l('পরের স্লাইড','Next slide')}">${icon('right')}</button>
      <button data-slide="pause" aria-label="${l('স্লাইড বন্ধ রাখুন','Pause slideshow')}" data-pause-label="${l('স্লাইড বন্ধ রাখুন','Pause slideshow')}" data-play-label="${l('স্লাইড চালান','Play slideshow')}" aria-pressed="false"><span class="play-symbol" aria-hidden="true"></span></button></div></div>`:''}</section>`;
  }
  function calendar() {
    const y=calDate.getFullYear(),m=calDate.getMonth(), start=(new Date(y,m,1).getDay()+6)%7, last=new Date(y,m+1,0).getDate();
    const cells=[];
    for(let i=0;i<42;i++){const d=i-start+1,day=new Date(y,m,d);cells.push(`<span class="${d<1||d>last?'faded ':''}${i%7>=4&&i%7<=5?'weekend ':''}${day.toDateString()===today.toDateString()?'today':''}">${bn(day.getDate())}</span>`);}
    return `<div class="panel calendar"><div class="panel-heading"><h3>${tr('দিনপঞ্জি')}</h3><div class="calendar-controls"><button data-action="cal-prev" aria-label="${tr('পূর্বের মাস')}">${icon('left')}</button><span class="calendar-title">${calDate.toLocaleDateString(l('bn-BD','en-BD'),{month:'short',year:'numeric'})}</span><button data-action="cal-next" aria-label="${tr('পরের মাস')}">${icon('right')}</button></div></div><div class="calendar-grid">${l(['সো','ম','বু','বৃ','শু','শ','র'],['M','T','W','T','F','S','S']).map(x=>`<b>${x}</b>`).join('')}${cells.join('')}</div></div>`;
  }
  const admissionCard = () => `<section class="admission-card"><h2>${tr('স্বপ্নের পথে')}<br>${tr('প্রথম পদক্ষেপ।')}</h2><p>${esc(SCHOOL.admission_copy)}</p>${link('admission',(tr('ভর্তির তথ্য ও আবেদন')+" ")+icon('arrow'),'btn light')}</section>`;
  function noticeRows(items,type='notices') {
    if(!items.length)return empty(tr('কোনো ঘোষণা প্রকাশ করা হয়নি।'));
    return items.map(n=>{const d=dateParts(n.date||n.published_at);return `<article class="notice-row"><div class="datebox"><strong>${d.day}</strong><span>${d.month}</span></div><div class="notice-info"><h3>${link(type+'/'+n.id,esc(n.title))}</h3><div class="meta"><span>${esc(n.cat||n.category)}</span><span>·</span><span>${d.full}</span>${String(n.published_at||n.date).slice(0,4)<String(today.getFullYear())?`<span class="badge archive">${tr('আর্কাইভ')}</span>`:''}</div></div><a href="#/${type}/${n.id}" aria-label="${esc(n.title)} বিস্তারিত">${icon('arrow')}</a></article>`;}).join('');
  }
  function galleryTiles(){return (routeData.records||[]).filter(g=>g.image_url).map(g=>`<button class="gallery-tile" data-action="photo" data-id="${g.id}" aria-label="${esc(l(g.title+' বড় করে দেখুন','Enlarge '+g.title))}"><img loading="lazy" src="${esc(g.image_url)}" alt="${esc(g.title)}"><span>${esc(g.title)}</span></button>`).join('')||empty(tr('কোনো ছবি প্রকাশ করা হয়নি।'));}
  const studyImages = { 'wing-primary':'classroom', 'wing-junior':'library', 'wing-secondary':'study', 'wing-higher':'science' };
  const studyImage = key => 'assets/learning/'+key+'.webp';
  const schoolImage = (i,fallback) => GALLERY[i]?.image_url || studyImage(fallback);
  function heading(label,title,more='') {
    return `<div class="campus-heading"><div><h2>${l(label,title)}</h2></div>${more}</div>`;
  }
  function newsCards() {
    if (!NEWS.length) return empty(tr('কোনো খবর প্রকাশ করা হয়নি।'));
    return NEWS.slice(0,3).map((n,i)=> {
      const d=dateParts(n.date);
      return link('news/'+n.id,`<div class="news-image"><img loading="lazy" src="${esc(n.image_url||schoolImage(i,'study'))}" alt=""><span>${d.day}<small>${d.month}</small></span></div><div class="news-copy"><small>${esc(n.category)} ${d.full?'· '+d.full:''}</small><h3>${esc(n.title)}</h3><p>${esc(n.body||'')}</p><b>${tr('বিস্তারিত')} ${icon('arrow')}</b></div>`,'campus-news-card');
    }).join('');
  }
  function home() {
    const principal=LEADERS.find(l=>l.designation_code==='HM'||/অধ্যক্ষ|principal|headteacher/i.test(l.title));
    const stats=[['classes','Class groups',tr('শ্রেণি'),'syllabus','book'],['teachers','Teachers & staff',tr('শিক্ষক ও কর্মচারী'),'teachers','users'],['notices','Published notices',tr('প্রকাশিত নোটিশ'),'notices','bell'],['gallery','Gallery photos',tr('গ্যালারির ছবি'),'gallery','image']];
    const wings=WINGS.map(w=>link(w.slug,`<span class="wing-photo"><img loading="lazy" src="${studyImage(studyImages[w.slug]||'study')}" alt=""><small>${esc(w.subtitle||l('শিক্ষা শাখা','Academic wing'))}</small></span><span class="wing-copy"><strong>${esc(w.title)}</strong><span>${esc(w.body||'')}</span><i>${icon('arrow')}</i></span>`,'wing-card')).join('');
    const tiles=[
      link('labs',`<img loading="lazy" src="${studyImage('science')}" alt=""><span>${tr('বিজ্ঞান ও কম্পিউটার ল্যাব')} <i>${icon('external')}</i></span>`,'life-tile'),
      link('library',`<img loading="lazy" src="${studyImage('library')}" alt=""><span>${tr('পাঠাগার')} <i>${icon('external')}</i></span>`,'life-tile'),
      `<button class="life-tile" data-action="sport-photo"><img loading="lazy" src="${studyImage('cricket')}" alt="${tr('ঘাসের ওপর ক্রিকেট বল')}"><span>${tr('খেলাধুলা')} <i>${icon('external')}</i></span></button>`,
      ...GALLERY.map(g=>`<button class="life-tile" data-action="photo" data-id="${g.id}"><img loading="lazy" src="${esc(g.image_url)}" alt=""><span>${/অনুষ্ঠান|সাংস্কৃতিক|cultur/i.test(g.title)?`<small>${l('ক্যাম্পাস অনুষ্ঠান','Campus events')}</small>`:''}${esc(g.title)} <i>${icon('external')}</i></span></button>`)
    ];
    return `<main class="campus-home" id="main" tabindex="-1">${hero()}
      ${WEBSITE.alerts?.length?`<section class="frame school-alerts" aria-label="${l('জরুরি ঘোষণা','School alerts')}">${WEBSITE.alerts.map(item=>`<article class="callout"><strong>${esc(item.title)}</strong>${paragraphs(item.body)}${recordFile(item.file_url)}</article>`).join('')}</section>`:''}
      <div class="frame stat-strip" aria-label="${l('বিদ্যালয়ের পরিসংখ্যান','School statistics')}">${stats.map(([key,en,b,r,ico])=>link(r,`<span class="stat-icon">${icon(ico)}</span><span><strong data-metric="${key}" data-count="${Number(METRICS[key])||0}">${Number(METRICS[key])||0}</strong><b>${l(b,en)}</b></span>`,'school-stat')).join('')}</div>
      <section class="campus-section frame about-split" data-reveal><div class="about-art"><div><img loading="lazy" src="${esc(schoolImage(0,'classroom'))}" alt="${esc(GALLERY[0]?.title||tr('শিক্ষাঙ্গন'))}"></div>
      ${GALLERY.length?link('gallery',l('ক্যাম্পাস গ্যালারি','Campus gallery')+' '+icon('arrow'),'about-caption'):''}</div>
      <div>${heading(tr('প্রতিষ্ঠান পরিচিতি'),'At a glance')}<p class="about-mission">${esc(ABOUT?.body||SCHOOL.motto)}</p>
      ${principal?`<div class="principal-note">${principal.image_url?`<img loading="lazy" src="${esc(principal.image_url)}" alt="">`:''}<div><b>${esc(principal.title)} · ${esc(principal.name)}</b><p>${esc(principal.summary)}</p>${link('leadership/'+principal.id,(tr('অধ্যক্ষের বার্তা')+" ")+icon('arrow'),'inline-arrow')}</div></div>`:''}
      <ul class="about-links">${[['history',tr('প্রতিষ্ঠানের ইতিহাস')],['leadership',tr('নেতৃত্বের কথা')],['about',tr('আমাদের কথা')]].map(([r,t])=>`<li>${link(r,t+' '+icon('arrow'))}</li>`).join('')}</ul></div></section>
      <section class="wing-section"><div class="frame campus-section" data-reveal>${heading(tr('শিক্ষা কার্যক্রম'),'Academic wings',link('admission',(tr('ভর্তির তথ্য')+" ")+icon('arrow'),'inline-arrow'))}
      <div class="wing-grid">${wings||link('admission',(tr('ভর্তি কার্যক্রম দেখুন')+" ")+icon('arrow'),'inline-arrow')}</div></div></section>
      <section class="campus-section frame bulletin-layout" data-reveal><div>${heading(tr('খবর ও অনুষ্ঠান'),'News & campus events',link('news',(tr('সকল খবর')+" ")+icon('arrow'),'inline-arrow'))}
      <div id="campus-news">${newsCards()}</div></div><aside class="bulletin official-notices"><h2>${l('নোটিশ বোর্ড','Official notice board')}</h2><div id="home-notice-results">${noticeRows(NOTICES)}</div>
      ${link('notices',(tr('সকল নোটিশ')+" ")+icon('arrow'),'inline-arrow')}<details class="calendar-fold"><summary>${tr('দিনপঞ্জি')}</summary><div id="home-calendar">${calendar()}</div></details></aside></section>
      <section class="life-section"><div class="campus-section frame" data-reveal>${heading(tr('ক্যাম্পাস জীবন'),'Campus life & facilities',link('gallery',(tr('ফটো গ্যালারি')+" ")+icon('arrow'),'inline-arrow'))}<div class="life-grid">${tiles.join('')}</div></div></section>
      </main>`;
  }
  function sidebar(){return `<aside class="page-sidebar">${admissionCard()}<section class="panel"><h3 class="side-label">${tr('প্রয়োজনীয় পৃষ্ঠা')}</h3><div class="side-links">${[['notices',tr('নোটিশ বোর্ড')],['class-routine',tr('ক্লাস রুটিন')],['annual-results',tr('পরীক্ষার ফলাফল')],['online-classes',tr('অনলাইন ক্লাস')],['contact',tr('যোগাযোগ')]].map(x=>link(x[0],x[1]+icon('right'))).join('')}</div></section></aside>`;}
  function pageTitle() {
    const p=routeData.page;
    if (p) return l(p.title,p.subtitle||p.title);
    const labels=PAGES[route]||['পৃষ্ঠাটি পাওয়া যায়নি','Page not found'];
    return l(...labels);
  }
  const recordFile=url=>url?`<a class="btn outline small" href="${esc(url)}" target="_blank" rel="noopener">${icon('download')} ${l('ফাইল খুলুন','Open file')}</a>`:'';
  function websiteDocuments() {
    const records=routeData.records||[];
    return panel(`${route==='homework'?`<form id="resource-filter" class="toolbar"><label class="field"><span>${l('শ্রেণি','Class')}</span>${classesSelect('class_id',filters.class_id)}</label><button class="btn" type="submit">${l('দেখুন','Show')}</button></form>`:''}
      ${records.map(item=>`<article class="web-document"><h2>${esc(item.title||pageTitle())}</h2>
        ${item.subtitle?`<p class="meta">${esc(item.subtitle)}</p>`:''}${item.body?`<div class="prose">${paragraphs(item.body)}</div>`:''}${recordFile(item.file_url)}</article>`).join('')||empty(l('কোনো তথ্য প্রকাশিত হয়নি।','No records have been published.'))}
      ${pagination(routeData.meta,'public-page')}`);
  }
  function shell(content,full=false){
    const covers={labs:'science',library:'library',admission:'classroom',primary:'classroom',secondary:'classroom',syllabus:'study','weekly-syllabus':'study',about:'classroom',teachers:'library'};
    const cover=covers[route];
    const banner=cover?' class="page-heading has-cover" style="--cover-image:url(assets/learning/'+cover+'.webp)"':' class="page-heading"';
    const title=pageTitle();return `<main id="main" tabindex="-1"><div${banner}><div class="wrap"><div class="breadcrumbs">${link('home',l(...PAGES.home))}<span>/</span><span>${esc(title)}</span></div><h1>${esc(title)}</h1></div></div><div class="wrap ${full?'layout-full':'page-layout'}"><div class="page-content">${content}</div>${full?'':sidebar()}</div></main>`;}
  function generalPage(){const p=routeData.page;return panel(`<div class="prose">${p?.image_url?`<img class="school-page-image" src="${esc(p.image_url)}" alt="">`:''}${p?.body?paragraphs(p.body):p?.file_url?'':empty(tr('এই পৃষ্ঠার তথ্য এখনো প্রকাশ করা হয়নি।'))}${recordFile(p?.file_url)}${USER?.role==='admin'&&route!=='legacy-page'?link('admin/pages',(tr('পৃষ্ঠা সম্পাদনা করুন')+" ")+icon('arrow'),'btn outline'):''}</div>`);}
  function field(label,name,type='text',required=false,value='',placeholder=''){return `<label class="field"><span>${esc(label)}${required?' *':''}</span><input name="${name}" type="${type}" value="${esc(value)}" ${required?'required':''} placeholder="${esc(placeholder)}" ${type==='password'?'maxlength="72" autocomplete="current-password"':'maxlength="190"'}></label>`;}
  function portalAdminNotice(){return panel(empty(tr('শিক্ষার্থী / আবেদনকারী পোর্টাল'),tr('আপনি প্রশাসক হিসেবে লগইন করেছেন। শিক্ষার্থী অ্যাকাউন্ট ব্যবহার করতে আগে সাইন আউট করুন।'), `<button class="btn outline" type="button" data-action="logout">${tr('সাইন আউট করুন')}</button> <a class="btn" href="admin.php">${tr('স্টাফ কর্মক্ষেত্র')}</a>`));}
  function authPage(register=false){if(USER?.role==='admin')return portalAdminNotice();if(USER)return panel(empty(tr('আপনি লগইন করেছেন।'),USER.name,link(USER.role==='admin'?'admin':'portal',tr('অ্যাকাউন্টে যান'),'btn')));return panel(`<section class="login-panel"><img class="school-login" src="${esc(SCHOOL.logo_url)}" alt="${tr('স্কুলের প্রতীক')}"><h2>${register?tr('ভর্তির অ্যাকাউন্ট খুলুন'):tr('অ্যাকাউন্টে প্রবেশ করুন')}</h2><p class="subtle">${register?tr('আবেদন জমা ও অবস্থার তথ্য দেখতে নিজের অ্যাকাউন্ট তৈরি করুন।'):tr('ইমেইল অথবা স্কুলের দেওয়া শিক্ষার্থী আইডি ব্যবহার করুন।')}</p><div id="auth-error"></div><form id="${register?'register-form':'login-form'}">${register?field(tr('নাম'),'name','text',true):''}${field(register?tr('ইমেইল'):tr('ইমেইল / শিক্ষার্থী আইডি'),'email',register?'email':'text',true)}${field(tr('পাসওয়ার্ড'),'password','password',true)}<button class="btn" type="submit">${register?tr('অ্যাকাউন্ট তৈরি করুন'):tr('লগইন')} ${icon('arrow')}</button></form><p class="subtle" style="margin-top:20px">${link(register?'login':'register',register?tr('আগেই অ্যাকাউন্ট আছে? লগইন করুন'):tr('ভর্তির নতুন অ্যাকাউন্ট খুলুন'))}</p></section>`);}
  function noticesPage(){if(routeId){const n=routeData.record;if(!n)return panel(empty(tr('ঘোষণাটি পাওয়া যায়নি।')));return panel(`<article class="main-article"><h2>${esc(n.title)}</h2><div class="meta">${dateParts(n.published_at).full} · ${esc(n.category)}</div>${n.image_url?`<img class="school-page-image" src="${esc(n.image_url)}" alt="">`:''}<div class="prose">${paragraphs(n.body)}</div><div class="form-actions">${recordFile(n.file_url)}<button class="btn outline" data-action="print">${icon('print')} ${tr('প্রিন্ট')}</button>${link(route,tr('সকল ঘোষণা'),'btn')}</div></article>`);}return panel(`<form id="notice-filter" class="toolbar"><label class="field"><span>${tr('শিরোনাম খুঁজুন')}</span><input name="q" type="search" value="${esc(filters.q||'')}"></label><button class="btn" type="submit">${tr('খুঁজুন')} ${icon('search')}</button></form><div id="notice-results">${noticeRows(routeData.records||[],route)}${pagination(routeData.meta,'public-page')}</div>`);}
  function pagination(meta,action){if(!meta||meta.pages<2)return '';return `<div class="pagination">${Array.from({length:Math.min(meta.pages,20)},(_,i)=>`<button data-action="${action}" data-page="${i+1}" class="${meta.page===i+1?'active':''}">${bn(i+1)}</button>`).join('')}</div>`;}
  function teacherPageView(){return panel(`<form id="teacher-filter" class="toolbar"><label class="field"><span>${tr('নাম দিয়ে খুঁজুন')}</span><input name="q" type="search" value="${esc(filters.q||'')}" placeholder="${tr('শিক্ষকের নাম লিখুন')}"></label><button class="btn" type="submit">${tr('খুঁজুন')} ${icon('search')}</button></form><div class="teachers-grid">${(routeData.records||[]).map(t=>`<article class="teacher-card">${t.image_url?`<img class="avatar" src="${esc(t.image_url)}" alt="${esc(t.name)}">`:`<span class="avatar">${esc(t.name.split(' ').slice(0,2).map(x=>x[0]).join(''))}</span>`}<div><h3>${esc(t.name)}</h3><p>${esc(t.designation)}${t.department?' · '+esc(t.department):''}</p>${t.body?`<p>${esc(t.body)}</p>`:''}</div></article>`).join('')||empty(tr('শিক্ষকের তথ্য পাওয়া যায়নি।'))}</div>${pagination(routeData.meta,'public-page')}`);}
  const resourceTypes={'weekly-syllabus':'weekly-syllabus','student-syllabus':'weekly-syllabus',questions:'question','student-questions':'question',answers:'answer',syllabus:'syllabus'};
  function resourcePage(){const routine=route.includes('routine'),data=routeData.records||[];return panel(`<form id="resource-filter" class="toolbar"><label class="field"><span>${tr('শ্রেণি')}</span>${classesSelect('class_id',filters.class_id)}</label><label class="field"><span>${tr('শিক্ষাবর্ষ')}</span><input name="session_year" type="number" min="2000" max="2100" value="${esc(filters.session_year||'')}"></label><label class="field"><span>${tr('বিভাগ')}</span><input name="department" value="${esc(filters.department||'')}"></label><button class="btn" type="submit">${tr('দেখুন')} ${icon('search')}</button></form>${!data.length?empty(tr('এই নির্বাচনে কোনো রেকর্ড প্রকাশ করা হয়নি।')):routine?table([tr('শ্রেণি'),tr('পরীক্ষা / দিন'),tr('বিষয়'),tr('সময়')],data.map(r=>[esc(className(r.class_id)),esc(r.type==='exam'?(r.term+' · '+r.date):r.day_of_week),esc(r.subject),esc(r.start_time.slice(0,5)+' – '+r.end_time.slice(0,5))])):table([tr('শ্রেণি'),tr('রিসোর্স'),tr('বিভাগ'),tr('ডাউনলোড')],data.map(r=>[esc(className(r.class_id)),esc(r.title),esc(r.department),`<a class="btn outline small" href="${api.url('files/'+r.file_id)}" target="_blank" rel="noopener">${icon('download')} ${tr('ডাউনলোড')}</a>`]))}${data.length?`<div class="form-actions"><button class="btn outline" data-action="print">${tr('প্রিন্ট')}</button></div>`:''}${pagination(routeData.meta,'public-page')}`);}
  function programsPage(){if(submittedApplication)return applicationReceipt();if(admissionProgram)return admissionForm();const list=routeData.records||[];return panel(`<div class="prose"><h2>${tr('ভর্তি কার্যক্রম ও আবেদন')}</h2><p>${tr('চলমান কার্যক্রম থেকে শ্রেণি নির্বাচন করুন। আবেদন জমা দেওয়ার জন্য একটি অ্যাকাউন্ট প্রয়োজন।')}</p></div>${list.length?table([tr('শ্রেণি'),tr('বিভাগ / শিফট'),tr('শিক্ষাবর্ষ'),tr('আবেদনের সময়'),tr('আবেদন ফি'),''],list.map(p=>{const open=p.opens_on<=localDate()&&p.closes_on>=localDate();return [esc(className(p.class_id)),esc(p.department+' · '+p.shift+' · '+p.medium),p.session_year,esc(p.opens_on+' — '+p.closes_on),'৳ '+money(p.application_fee),`<button class="btn small" data-action="apply-select" data-id="${p.id}" ${open?'':'disabled'}>${open?tr('আবেদন করুন'):tr('এখন বন্ধ')}</button>`];})):empty(tr('এখন কোনো ভর্তি কার্যক্রম চালু নেই।'),tr('নতুন কার্যক্রম প্রকাশিত হলে এখানে দেখা যাবে।'))}`);}
  function admissionForm(){const p=admissionProgram;if(!USER)return loginPrompt();return panel(`<div class="prose"><h2>${l('শ্রেণি','Class')} ${esc(className(p.class_id))} · ${p.session_year}</h2><p>${esc(p.department)} · ${esc(p.shift)} · ${esc(p.medium)} · ${esc(p.residence)}</p></div><div class="steps" style="margin-top:20px"><div class="step ${admissionStep===1?'active':''}"><b>${tr('১')}</b> ${tr('তথ্য পূরণ')}</div><div class="step ${admissionStep===2?'active':''}"><b>${tr('২')}</b> ${tr('পর্যালোচনা ও জমা')}</div></div><div id="admission-error"></div>${admissionStep===1?`<form id="admission-details"><div class="form-grid">${field(tr('শিক্ষার্থীর নাম'),'student_name','text',true,admissionData.student_name||'')}${field(tr('জন্মতারিখ'),'dob','date',true,admissionData.dob||'')}${field(tr('লিঙ্গ'),'gender','text',false,admissionData.gender||'')}${field(tr('অভিভাবকের নাম'),'guardian_name','text',true,admissionData.guardian_name||'')}${field(tr('মোবাইল'),'phone','tel',true,admissionData.phone||'')}${field(tr('ইমেইল'),'email','email',true,admissionData.email||USER.email)}<label class="field wide"><span>${tr('ঠিকানা *')}</span><textarea name="address" required maxlength="1000">${esc(admissionData.address||'')}</textarea></label></div><div class="form-actions"><button class="btn outline" type="button" data-action="apply-cancel">${tr('অন্য শ্রেণি')}</button><button class="btn" type="submit">${tr('পর্যালোচনা করুন')} ${icon('arrow')}</button></div></form>`:`${applicationSummary({...admissionData,program_id:p.id})}<form id="admission-submit"><label class="checkline"><input type="checkbox" required><span>${tr('প্রদত্ত তথ্য সঠিক। আমি আবেদনটি স্কুলের প্রশাসনের কাছে জমা দিতে চাই।')}</span></label><div class="form-actions"><button type="button" class="btn outline" data-action="apply-back">${tr('তথ্য সম্পাদনা')}</button><button class="btn" type="submit">${tr('আবেদন জমা দিন')} ${icon('arrow')}</button></div></form>`}`);}
  function applicationSummary(a){const labels={reference:tr('আবেদন নম্বর'),student_name:tr('শিক্ষার্থী'),dob:tr('জন্মতারিখ'),guardian_name:tr('অভিভাবক'),phone:tr('মোবাইল'),email:tr('ইমেইল'),address:tr('ঠিকানা'),status:tr('অবস্থা'),admin_note:tr('প্রশাসনের নোট')};return `<dl class="summary-grid">${Object.entries(labels).filter(([k])=>a[k]).map(([k,v])=>`<div><dt>${v}</dt><dd>${esc(a[k])}</dd></div>`).join('')}</dl>`;}
  function applicationReceipt(){const a=submittedApplication;return panel(`<div class="receipt">${icon('check')}<h2>${tr('আপনার আবেদন জমা হয়েছে')}</h2><p>${tr('আবেদনের অবস্থা আপনার পোর্টালে দেখতে পারবেন।')}</p><div class="ref">${esc(a.reference)}</div></div>${applicationSummary(a)}<div class="form-actions"><button class="btn outline" data-action="print">${icon('print')} ${tr('প্রিন্ট')}</button>${link('portal',tr('আমার আবেদন'),'btn')}<button class="btn outline" data-action="apply-reset">${tr('অন্যান্য কার্যক্রম')}</button></div>`);}
  function lessonPage(){
    const list=routeData.records||[];
    const filter=route==='videos'?'':`<form id="lesson-filter" class="toolbar"><label class="field"><span>${tr('শ্রেণি')}</span>${classesSelect('class_id',filters.class_id)}</label><button class="btn" type="submit">${tr('দেখুন')}</button></form>`;
    return panel(`${filter}<div class="media-grid">${list.map(video=>`<article class="media-card">
      ${video.image_url?`<img loading="lazy" src="${esc(video.image_url)}" alt="">`:''}
      <div class="body">${video.class_id?`<span class="badge">${l('শ্রেণি','Class')} ${esc(className(video.class_id))}</span>`:''}
      <h3>${esc(video.title)}</h3><p>${esc(video.body||[video.subject,video.department].filter(Boolean).join(' · '))}</p>
      ${video.youtube_id?`<button class="btn outline small" data-action="lesson" data-id="${video.id}">${icon('play')} ${tr('ভিডিও দেখুন')}</button>`:video.video_url?`<a class="btn outline small" href="${esc(video.video_url)}" target="_blank" rel="noopener">${icon('play')} ${tr('ভিডিও দেখুন')}</a>`:recordFile(video.file_url)}</div></article>`).join('')||empty(tr('কোনো অনলাইন পাঠ প্রকাশ করা হয়নি।'))}</div>${pagination(routeData.meta,'public-page')}`);
  }
  function galleryPage(){return panel(`<div class="photo-grid">${galleryTiles()}</div>${pagination(routeData.meta,'public-page')}`);}
  function leaderPage(){const list=routeId?LEADERS.filter(x=>String(x.id)===routeId):LEADERS;return list.map(l=>panel(`<div class="profile-message">${l.image_url?`<img src="${esc(l.image_url)}" alt="${esc(l.name)}">`:''}<div><h2>${esc(l.title)}</h2><p>${esc(l.name)}${l.designation?' · '+esc(preferences.language==='en'?l.designation[1]||l.designation[0]:l.designation[0]||l.designation[1]):''}</p></div></div><div class="prose">${paragraphs(l.body)}</div>`)).join('')||panel(empty(tr('বার্তাটি পাওয়া যায়নি।')));}
  function contactPage(){return panel(`<div class="prose"><h2>${tr('স্কুল অফিসে যোগাযোগ')}</h2><p>${esc(schoolName())}<br>${esc(SCHOOL.address)}</p><p><a href="tel:${esc(SCHOOL.phone)}">${esc(SCHOOL.phone)}</a>${SCHOOL.phoneAlt?' / '+esc(SCHOOL.phoneAlt):''}</p></div><hr style="border:0;border-top:1px solid var(--line);margin:25px 0"><h3>${tr('বার্তা পাঠান')}</h3><p class="subtle">${tr('আপনার বার্তা স্কুলের প্রশাসনিক ইনবক্সে সংরক্ষণ করা হবে।')}</p><div id="contact-error"></div><form id="contact-form" style="margin-top:20px"><div class="form-grid">${field(tr('নাম'),'name','text',true,USER?.name||'')}${field(tr('ইমেইল'),'email','email',true,USER?.email||'')}${field(tr('বিষয়'),'subject','text',true)}<label class="field wide"><span>${tr('বার্তা *')}</span><textarea name="message" required maxlength="4000" rows="5"></textarea></label></div><div class="form-actions"><button class="btn" type="submit">${tr('বার্তা পাঠান')} ${icon('arrow')}</button></div></form>`);}
  function profilePage(){if(!USER)return loginPrompt();if(USER.role==='admin')return portalAdminNotice();const d=routeData.dashboard;if(!d)return panel(empty(tr('তথ্য পাওয়া যায়নি।')));return panel(`<div class="section-title"><div><h2>${tr('স্বাগতম,')} ${esc(USER.name)}</h2><p>${esc(USER.email)}</p></div><button class="btn outline small" data-action="logout">${tr('সাইন আউট')}</button></div>${d.student?`<div class="callout">${tr('শিক্ষার্থী আইডি:')} ${esc(d.student.student_id)} · ${l('শ্রেণি','Class')} ${esc(d.student.class_name)} · ${esc(d.student.shift)}</div><div class="doc-list">${[['attendance',tr('উপস্থিতির রেকর্ড')],['annual-results',tr('প্রকাশিত পরীক্ষার ফলাফল')],['payment',tr('বকেয়া ও পেমেন্ট রসিদ')]].map(x=>link(x[0],icon('file')+x[1]+icon('arrow'))).join('')}</div>`:''}<h3 style="margin:25px 0 15px">${tr('আমার ভর্তি আবেদন')}</h3>${d.applications.length?table([tr('আবেদন নম্বর'),tr('শিক্ষার্থী'),tr('শ্রেণি'),tr('অবস্থা'),''],d.applications.map(a=>[esc(a.reference),esc(a.student_name),esc(a.class_name),`<span class="badge">${esc(a.status)}</span>`,`<button class="btn outline small" data-action="application-view" data-id="${a.id}">${tr('বিস্তারিত')}</button>`])):empty(tr('এখনো কোনো আবেদন জমা দেওয়া হয়নি।'),'',link('admission',tr('ভর্তির কার্যক্রম দেখুন'),'btn outline'))}<h3 style="margin:25px 0 15px">${tr('অ্যাকাউন্টের তথ্য')}</h3><div id="profile-error"></div><form id="profile-form"><div class="form-grid">${field(tr('নাম'),'name','text',true,USER.name)}${field(tr('ইমেইল'),'email','email',true,USER.email)}</div><div class="form-actions"><button class="btn" type="submit">${tr('আপডেট করুন')}</button></div></form><h3 style="margin:25px 0 15px">${tr('পাসওয়ার্ড পরিবর্তন')}</h3><form id="password-form"><div class="form-grid">${field(tr('বর্তমান পাসওয়ার্ড'),'current_password','password',true)}${field(tr('নতুন পাসওয়ার্ড'),'new_password','password',true)}</div><div class="form-actions"><button class="btn outline" type="submit">${tr('পাসওয়ার্ড পরিবর্তন করুন')}</button></div></form>`);}
  function attendancePage(){if(!USER)return loginPrompt();if(USER.role==='admin')return portalAdminNotice();const records=routeData.records||[];return panel(`<h2 style="margin-bottom:20px">${tr('আমার উপস্থিতি')}</h2>${records.length?table([tr('তারিখ'),tr('অবস্থা'),tr('নোট')],records.map(a=>[esc(a.date),`<span class="badge">${esc(a.status)}</span>`,esc(a.note||'')])):empty(tr('উপস্থিতির কোনো রেকর্ড নেই।'))}`);}
  function resultsPage(){if(!USER)return loginPrompt();if(USER.role==='admin')return panel(empty(tr('ফলাফল ব্যবস্থাপনা'),tr('প্রশাসনিক প্যানেল থেকে পরীক্ষা ও ফলাফল পরিচালনা করুন।'),link('admin/results',tr('ফলাফল পরিচালনা'),'btn')));const exams=routeData.exams||[];resultRows=routeData.records||[];return panel(`<h2 style="margin-bottom:20px">${tr('আমার প্রকাশিত ফলাফল')}</h2><form id="results-filter" class="toolbar"><label class="field"><span>${tr('পরীক্ষা')}</span><select name="exam_id"><option value="">${tr('সকল পরীক্ষা')}</option>${exams.map(e=>`<option value="${e.id}" ${String(filters.exam_id)===String(e.id)?'selected':''}>${esc(e.name)} · ${e.session_year}</option>`).join('')}</select></label><button class="btn" type="submit">${tr('দেখুন')}</button></form>${resultRows.length?table([tr('পরীক্ষা'),tr('বিষয়'),tr('পূর্ণ নম্বর'),tr('প্রাপ্ত নম্বর'),tr('গ্রেড')],resultRows.map(r=>[esc(r.exam_name)+' · '+r.session_year,esc(r.subject),r.full_marks,r.marks,esc(r.grade||'—')])):empty(tr('ফলাফল এখনো প্রকাশ করা হয়নি।'))}${resultRows.length?`<div class="form-actions"><button class="btn outline" data-action="results-csv">${tr('CSV ডাউনলোড')}</button><button class="btn" data-action="print">${tr('প্রিন্ট')}</button></div>`:''}<div class="callout"><a href="https://www.educationboardresults.gov.bd/" target="_blank" rel="noopener">${tr('বোর্ড পরীক্ষার ফলাফল ↗')}</a></div>`);}
  function paymentPage(){if(!USER)return loginPrompt();if(USER.role==='admin')return panel(empty(tr('ফি ও পেমেন্ট ব্যবস্থাপনা'),tr('পরিশোধিত অর্থের রসিদ প্রশাসন থেকে নথিভুক্ত করুন।'),link('admin/invoices',tr('ইনভয়েস'),'btn')+' '+link('admin/payments',tr('পেমেন্ট রসিদ'),'btn outline')));const invoices=routeData.invoices||[],payments=routeData.payments||[];return panel(`<div class="prose"><h2>${tr('বকেয়া ও পরিশোধের রেকর্ড')}</h2>${SCHOOL.payment_instructions?paragraphs(SCHOOL.payment_instructions):`<p>${tr('অনুমোদিত পরিশোধ পদ্ধতি জানতে স্কুল অফিসে যোগাযোগ করুন।')}</p>`}</div><h3 style="margin:25px 0 15px">${tr('আমার ইনভয়েস')}</h3>${invoices.length?table([tr('বিবরণ'),tr('মোট'),tr('পরিশোধিত'),tr('বকেয়া'),tr('শেষ তারিখ'),tr('অবস্থা')],invoices.map(i=>[esc(i.title),money(i.amount),money(i.paid_amount),money(Number(i.amount)-Number(i.paid_amount)),i.due_date,esc(i.status)])):empty(tr('কোনো ইনভয়েস নেই।'))}<h3 style="margin:25px 0 15px">${tr('পরিশোধের রসিদ')}</h3>${payments.length?table([tr('রসিদ'),tr('ইনভয়েস'),tr('পরিমাণ'),tr('মাধ্যম'),tr('তারিখ'),tr('রেফারেন্স')],payments.map(p=>[p.id,p.invoice_id,money(p.amount),esc(p.method),p.received_at,esc(p.reference)])):empty(tr('কোনো পেমেন্ট নথিভুক্ত হয়নি।'))}<p class="subtle">${tr('প্রশাসন কর্তৃক নথিভুক্ত রসিদ এখানে দেখানো হয়। ওয়েবসাইটটি নিজে কোনো ব্যাংক লেনদেন সম্পন্ন করে না।')}</p>`);}
  function sitemap(){return panel(`<div class="sitemap-grid">${MENUS.map(m=>`<section><h2>${l(m.bn,m.en)}</h2>${m.route?link(m.route,l(m.bn,m.en)):m.items.map(x=>link(x[2],l(x[0],x[1]))).join('')}</section>`).join('')}</div>${SCHOOL.anthem_file_id?`<h3 style="margin-top:25px">${tr('জাতীয় সংগীত')}</h3><audio controls preload="none" src="${api.url('files/'+SCHOOL.anthem_file_id)}"></audio>`:''}`);}
  function helpPage(){return panel(`<div class="prose"><h2>${tr('বিদ্যালয়ের সেবা ব্যবহার করুন')}</h2><ul><li>${tr('ভর্তি কার্যক্রম দেখে অ্যাকাউন্ট তৈরি করে আবেদন জমা দিন।')}</li><li>${tr('স্কুলের দেওয়া ইমেইল বা শিক্ষার্থী আইডি দিয়ে লগইন করুন।')}</li><li>${tr('নিজের পোর্টালে ভর্তি আবেদন, উপস্থিতি, ফলাফল ও ফি-এর রেকর্ড দেখুন।')}</li><li>${tr('যোগাযোগ ফর্মের বার্তা প্রশাসনের ইনবক্সে পৌঁছায়।')}</li></ul><p>${tr('লগইন বা অ্যাকাউন্ট নিয়ে সহায়তা পেতে স্কুল অফিসে যোগাযোগ করুন।')}</p>${USER?.role==='admin'?link('admin',tr('স্টাফ কর্মক্ষেত্র'),'btn outline'):''}</div>`);}
  function content(){if(route==='home')return home();let html;
    if(WINGS.some(w=>w.slug===route)) html=generalPage()+panel([['syllabus',tr('পাঠ্যক্রম')],['class-routine',tr('ক্লাস রুটিন')],['admission',tr('ভর্তির আবেদন')],['contact',tr('যোগাযোগ')]].map(([r,t])=>link(r,t,'btn outline')).join(' '));
    else if(route==='login'||route==='register')html=authPage(route==='register');
    else if(route==='notices'||route==='news')html=noticesPage();else if(route==='teachers'||(route==='committee'&&routeData.website))html=teacherPageView();
    else if(routeData.website&&['academic-calendar','homework','public-exams','class-routine','exam-routine','syllabus'].includes(route))html=websiteDocuments();
    else if(resourceTypes[route]||route.includes('routine'))html=resourcePage();else if(route==='admission')html=programsPage();
    else if(route==='online-classes'||route==='videos')html=lessonPage();else if(route==='gallery')html=galleryPage();
    else if(route==='leadership')html=leaderPage();else if(route==='contact')html=contactPage();
    else if(route==='portal'||route==='students')html=profilePage();else if(route==='attendance')html=attendancePage();
    else if(['weekly-results','midterm-results','annual-results','term-results','class-test-results'].includes(route))html=resultsPage();
    else if(route==='payment')html=paymentPage();else if(route==='sitemap')html=sitemap();else if(route==='requirements')html=helpPage();
    else html=generalPage();return shell(html,route==='sitemap');
  }
  async function loadRoute(requestedRoute=route,requestedId=routeId){const loaded={};const list=async(entity,params={})=>{const r=await api.request(entity,'GET',null,{limit:25,page:filters.page||1,scope:'public',...params});loaded.records=r.data;loaded.meta=r.meta;};
    if(requestedRoute==='notices'||requestedRoute==='news'){const endpoint='website/'+requestedRoute;if(requestedId)loaded.record=(await api.request(endpoint,'GET',null,{id:requestedId})).data;else await list(endpoint,{q:filters.q});return loaded;}
    if(requestedRoute==='teachers'){await list('website/teachers',{q:filters.q,limit:6});return loaded;}
    if(requestedRoute==='legacy-page'){loaded.page=(await api.request('website/page','GET',null,{id:requestedId})).data;return loaded;}
    if(['academic-calendar','homework','public-exams','class-routine','exam-routine','syllabus','committee'].includes(requestedRoute)) {
      await list('website/'+requestedRoute,{class_id:filters.class_id,q:filters.q});
      if (loaded.meta.total||['academic-calendar','homework','public-exams'].includes(requestedRoute)) {loaded.website=true;return loaded;}
    }
    if(resourceTypes[requestedRoute]){await list('resources',{type:resourceTypes[requestedRoute],...filters});return loaded;}
    if(requestedRoute.includes('routine')){await list('routines',{type:requestedRoute==='exam-routine'?'exam':'class',...filters});return loaded;}
    if(requestedRoute==='admission'){await list('programs',{limit:100});return loaded;}
    if(requestedRoute==='online-classes'||requestedRoute==='videos'){await list('website/'+(requestedRoute==='videos'?'videos':'lessons'),{class_id:filters.class_id});if(!loaded.meta.total)await list('lessons',{class_id:filters.class_id});return loaded;}
    if(requestedRoute==='gallery'){await list('website/gallery',{limit:24});return loaded;}
    if(requestedRoute==='portal'||requestedRoute==='students'){if(USER&&USER.role!=='admin')loaded.dashboard=(await api.request('me/dashboard')).data;return loaded;}
    if(requestedRoute==='attendance'){if(USER&&USER.role!=='admin')loaded.records=(await api.request('me/attendance')).data;return loaded;}
    if(['weekly-results','midterm-results','annual-results','term-results','class-test-results'].includes(requestedRoute)){if(USER&&USER.role!=='admin'){loaded.exams=(await api.request('me/exams')).data;loaded.records=(await api.request('me/results','GET',null,{exam_id:filters.exam_id})).data;}return loaded;}
    if(requestedRoute==='payment'){if(USER&&USER.role!=='admin'){loaded.invoices=(await api.request('me/invoices')).data;loaded.payments=(await api.request('me/payments')).data;}return loaded;}
    if(!['home','login','register','leadership','sitemap','contact','requirements'].includes(requestedRoute)){try{loaded.page=(await api.request('pages/'+requestedRoute,'GET',null,{scope:'public'})).data;}catch(e){if(e.status!==404)throw e;}}
    return loaded;
  }
  function draw(){
    document.title=pageTitle()+' | '+schoolName();
    $('#app').innerHTML=header()+content()+footer();
    window.CampusMotion.mount();
  }
  async function render(scroll=true){rendering=true;const ticket=++epoch;[route,routeId]=location.hash.replace(/^#\/?/,'').split('/');route=route||'home';routeId=routeId||'';if(route==='admin'){location.replace('admin.php#/'+encodeURIComponent(routeId||'overview'));return;}routeData={};if($('#modal').open)$('#modal').close();try{await bootstrap();if(ticket!==epoch)return;const loaded=await loadRoute();if(ticket!==epoch)return;routeData=loaded;draw();if(scroll)window.scrollTo({top:0,behavior:'instant'});}catch(error){if(ticket!==epoch)return;if(SCHOOL.name){$('#app').innerHTML=header()+shell(panel(empty(tr('এই অনুরোধ সম্পন্ন করা যায়নি।'),error.message,error.status===401||error.status===403?link('login',tr('লগইন'),'btn'):'')))+footer();window.CampusMotion.mount();}else $('#app').innerHTML=`<main class="wrap" style="padding:50px 0"><section class="panel" style="padding:30px"><h1>${tr('সেবা সাময়িকভাবে বন্ধ আছে')}</h1><p>${tr('কিছুক্ষণ পর আবার চেষ্টা করুন।')}</p><button class="btn" type="button" data-action="retry">${tr('আবার চেষ্টা করুন')}</button></section></main>`;}finally{if(ticket===epoch)rendering=false;}}
  function download(name,rows){const csv=rows.map(row=>row.map(value=>'"'+String(value??'').replace(/"/g,'""')+'"').join(',')).join('\r\n');const url=URL.createObjectURL(new Blob(['\ufeff',csv],{type:'text/csv;charset=utf-8'}));const a=document.createElement('a');a.href=url;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
  document.addEventListener('click',async event=>{if(event.target.closest('.skip')){event.preventDefault();$('#main')?.focus();$('#main')?.scrollIntoView();return;}const button=event.target.closest('[data-action]');if(!button)return;const action=button.dataset.action;try{
    if(action==='retry'){await render();}
    if(action==='theme'){preferences.set('theme',preferences.theme==='dark'?'light':'dark');button.outerHTML=themeControl();$('[data-action="theme"]').focus({preventScroll:true});}
    if(action==='language'&&!rendering) {
      const controls=[...document.querySelectorAll('#app form input,#app form select,#app form textarea')].map(input=>[input.value,input.checked]);
      const feedbackOpen=$('.foot-feedback').open;
      preferences.set('language',l('en','bn'));
      draw();
      $('.foot-feedback').open=feedbackOpen;
      document.querySelectorAll('#app form input,#app form select,#app form textarea').forEach((input,i)=>{
        if(controls[i]){input.value=controls[i][0];if(input.type==='checkbox'||input.type==='radio')input.checked=controls[i][1];}
      });
      $('[data-action="language"]').focus({preventScroll:true});
    }
    if(action==='top')window.scrollTo({top:0,behavior:'smooth'});if(action==='print')window.print();
    if(action==='close-modal')$('#modal').close();
    if(action==='sport-photo')modal(tr('খেলাধুলা'),`<img class="lightbox-img" src="${studyImage('cricket')}" alt="${tr('ঘাসের ওপর ক্রিকেট বল')}"><p>${tr('ক্রিকেট · Photo by Matthew Bowden')}</p>`);
    if(action==='cal-prev'||action==='cal-next'){calDate.setMonth(calDate.getMonth()+(action==='cal-next'?1:-1));$('#home-calendar').innerHTML=calendar();}
    if(action==='photo'){const g=(route==='gallery'?routeData.records:GALLERY)?.find(x=>String(x.id)===button.dataset.id);if(g)modal(g.title,`<img class="lightbox-img" src="${esc(g.image_url)}" alt="${esc(g.title)}"><p class="subtle">${esc(g.caption||'')}</p>`);}
    if(action==='lesson'){const l=routeData.records.find(x=>String(x.id)===button.dataset.id);if(l)modal(l.title,`<iframe class="video-frame" title="${esc(l.title)}" src="https://www.youtube-nocookie.com/embed/${esc(l.youtube_id)}" allow="fullscreen; picture-in-picture" allowfullscreen></iframe><p class="subtle"><a href="https://www.youtube.com/watch?v=${esc(l.youtube_id)}" target="_blank" rel="noopener">${tr('YouTube-এ দেখুন ↗')}</a></p>`);}
    if(action==='public-page'){filters.page=Number(button.dataset.page);await render(false);}
    if(action==='apply-select'){admissionProgram=routeData.records.find(p=>String(p.id)===button.dataset.id);admissionStep=1;admissionData={};await render(false);}
    if(action==='apply-cancel'||action==='apply-reset'){admissionProgram=null;submittedApplication=null;admissionData={};admissionStep=1;await render(false);}
    if(action==='apply-back'){admissionStep=1;await render(false);}
    if(action==='logout'){await api.request('auth/logout','POST',{});USER=null;location.hash='/login';await render();}
    if(action==='application-view'){const a=(await api.request('applications/'+button.dataset.id)).data;modal(tr('আবেদনের তথ্য'),applicationSummary(a)+(a.status==='pending'?`<div class="form-actions"><button class="btn outline danger" data-action="application-withdraw" data-id="${a.id}">${tr('আবেদন প্রত্যাহার করুন')}</button></div>`:''));}
    if(action==='application-withdraw'&&confirm(tr('এই আবেদন প্রত্যাহার করতে চান?'))){await api.request('applications/'+button.dataset.id,'DELETE');await render(false);toast(tr('আবেদন প্রত্যাহার করা হয়েছে।'));}
    if(action==='results-csv')download('my-results.csv',[['Exam','Session','Subject','Full marks','Marks','Grade'],...resultRows.map(r=>[r.exam_name,r.session_year,r.subject,r.full_marks,r.marks,r.grade])]);
  }catch(error){showError(error);}});
  document.addEventListener('input',event=>{if(event.target.id==='site-search'){const q=event.target.value.trim().toLowerCase();$('#site-search-results').innerHTML=q?Object.entries({...PAGES,...Object.fromEntries(WINGS.map(w=>[w.slug,[w.title,w.subtitle||'']]))}).filter(([key,value])=>[key,...value].join(' ').toLowerCase().includes(q)).map(([key,value])=>link(key,esc(l(value[0],value[1]||value[0])))).join('')||`<p class="subtle">${tr('কোনো পৃষ্ঠা মেলেনি।')}</p>`:'';}});
  document.addEventListener('submit',async event=>{event.preventDefault();const form=event.target,button=form.querySelector('button[type="submit"]'),data=Object.fromEntries(new FormData(form));if(button)button.disabled=true;let errorTarget=null;try{
    if(form.id==='login-form'||form.id==='register-form'){errorTarget='#auth-error';if(form.id==='register-form')await api.request('auth/register','POST',data);const r=await api.request('auth/portal-login','POST',{email:data.email,password:data.password});USER=r.user;location.hash='/portal';await render();}
    if(form.id==='notice-filter'||form.id==='teacher-filter'||form.id==='resource-filter'||form.id==='lesson-filter'||form.id==='results-filter'){filters={...data,page:1};await render(false);}
    if(form.id==='admission-details'){admissionData={...data};admissionStep=2;await render(false);}
    if(form.id==='admission-submit'){errorTarget='#admission-error';const r=await api.request('applications','POST',{...admissionData,program_id:admissionProgram.id});submittedApplication=r.data;await render(false);}
    if(form.id==='contact-form'){errorTarget='#contact-error';const r=await api.request('messages','POST',{name:data.name,email:data.email,subject:data.subject,body:data.message});form.reset();toast((tr('আপনার বার্তা সংরক্ষণ হয়েছে। রেফারেন্স:')+" ")+r.data.id);}
    if(form.id==='footer-feedback'){
      const result=$('#feedback-result',form);
      result.textContent='';
      try {
        const response=await api.request('feedback','POST',data);
        form.reset();
        result.textContent=l('মতামত জমা হয়েছে। রেফারেন্স: ','Feedback received. Reference: ')+bn(response.data.id);
      } catch (error) {
        const fields={name:l('নাম','Name'),subject:l('বিষয়','Subject'),email:l('ইমেইল','Email'),mobile:l('মোবাইল','Phone'),body:l('মতামত','Feedback')};
        result.textContent=error.status===422
          ? l('এই তথ্যগুলো যাচাই করে আবার পাঠান। ','Check these fields and submit again. ')+Object.keys(error.fields||{}).map(key=>fields[key]).filter(Boolean).join(', ')
          : error.status===429 ? l('অনেকবার পাঠানো হয়েছে। পরে চেষ্টা করুন।','Too many submissions. Try again later.')
          : l('মতামত পাঠানো যায়নি। আবার চেষ্টা করুন।','Feedback could not be sent. Try again.');
      }
    }
    if(form.id==='profile-form'){errorTarget='#profile-error';await api.request('auth/profile','PATCH',data);await render(false);toast(tr('অ্যাকাউন্ট আপডেট হয়েছে।'));}
    if(form.id==='password-form'){errorTarget='#profile-error';await api.request('auth/change-password','POST',data);form.reset();toast(tr('পাসওয়ার্ড পরিবর্তিত হয়েছে।'));}
  }catch(error){showError(error,errorTarget);}finally{if(button&&button.isConnected)button.disabled=false;}});
  $('#modal').addEventListener('close',()=>{$('#modal').innerHTML='';});
  const q=new URLSearchParams(location.search),p=q.get('page'),id=q.get('id');
  const dynamic={'3':'history','116':'committee','42':'about','44':'meals','26':'labs','28':'library','12':'students','13':'attendance','105':'primary','52':'secondary','137':'assignments','100':'jsc-results','133':'payment','95':'careers'};
  const aliases={weekly_syllabus_view:id==='122'?'student-syllabus':'weekly-syllabus',weekly_question_view:id==='131'?'student-questions':'questions',weekly_ans_sheet_view:'answers',syllebus_curriculum:'syllabus',exam_routine:'exam-routine',class_routine:'class-routine',online_class_view:'online-classes',teachers_list:'teachers',online_admission:'admission',admission_fee_detailed_info:'fees',weekly_test_result:'weekly-results',mid_term_result:'midterm-results','term-result':id==='114'?'annual-results':'term-results','class-test-result':'class-test-results',picture:'gallery',video:'videos',all_notice:'notices',all_news:'news',notice_details:'notices/'+(id||'175'),news_details:'news/'+(id||'185'),speech_details:'leadership/'+(id||'54'),student_login:'login',dynamic_single_content:dynamic[id]||'about'};
  if(q.has('page')&&!p&&(!location.hash||location.hash.startsWith('#&id=')))history.replaceState(null,'',location.pathname+'#/home');
  if(!location.hash&&p)history.replaceState(null,'',location.pathname+'#/'+(aliases[p]||'home'));
  // Refresh just the bulletin areas, preserving forms, focus and scroll position.
  async function refreshNotices() {
    if(document.hidden||rendering||refreshingNotices||!SCHOOL.name)return;
    refreshingNotices=true;
    const ticket=epoch, hash=location.hash, requestedRoute=route, requestedId=routeId;
    try {
      const site=(await api.request('site')).data;
      let loaded=null;
      if(['notices','news'].includes(requestedRoute)) {
        try { loaded=await loadRoute(requestedRoute,requestedId); }
        catch(error) { if(error.status===404&&requestedId)loaded={record:null};else throw error; }
      }
      if(ticket!==epoch||hash!==location.hash||rendering)return;
      const nextNotices=site.notices.map(noticeMap), nextNews=site.news.map(noticeMap);
      const noticesChanged=JSON.stringify(NOTICES)!==JSON.stringify(nextNotices);
      const newsChanged=JSON.stringify(NEWS)!==JSON.stringify(nextNews);
      NOTICES=nextNotices;NEWS=nextNews;
      METRICS=site.metrics||{};
      document.querySelectorAll('[data-metric]').forEach(el=>{
        const value=String(Number(METRICS[el.dataset.metric])||0);
        if(value!==el.dataset.count){el.dataset.count=value;el.textContent=value;}
      });
      const homeResults=$('#home-notice-results');
      if(homeResults&&noticesChanged)homeResults.innerHTML=noticeRows(NOTICES);
      const news=$('#campus-news');
      if(news&&newsChanged)news.innerHTML=newsCards();
      if(loaded) {
        routeData=loaded;
        if(requestedId) {
          const target=$('.page-content');
          if(target)target.innerHTML=noticesPage();
        } else {
          const target=$('#notice-results');
          if(target)target.innerHTML=noticeRows(loaded.records||[],requestedRoute)+pagination(loaded.meta,'public-page');
        }
      }
    } catch(error) {
      // Keep the last successful bulletin during a temporary network failure.
      console.warn('Notice refresh failed:',error.message);
    } finally { refreshingNotices=false; }
  }
  window.addEventListener('storage',event=>{if(event.key===api.changeKey)refreshNotices();});
  window.addEventListener('school:data-changed',refreshNotices);
  window.addEventListener('focus',refreshNotices);
  window.addEventListener('pageshow',refreshNotices);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)refreshNotices();});
  setInterval(refreshNotices,15000);
  window.addEventListener('hashchange',()=>{filters={};render();});
  render();
})();
