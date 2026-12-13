(()=>{
  'use strict';
  const api = window.SchoolAPI;
  const modules = window.ADMIN_MODULES;
  const root = document.querySelector('#workspace');
  const labels = { overview:'Overview', slides:'Homepage slides', notices:'Announcements', pages:'Institutional pages', gallery:'Photo gallery', teachers:'Teachers & staff', leaders:'Leadership', classes:'Classes', programs:'Admission programs', applications:'Applications', students:'Student accounts', attendance:'Attendance', resources:'Learning resources', routines:'Timetables', lessons:'Online lessons', exams:'Examinations', results:'Subject results', invoices:'Fee invoices', payments:'Payment receipts', messages:'Message inbox', feedback:'Website feedback', files:'Uploaded files', audit:'Activity log', settings:'School settings' };
  const groups = { Workspace:['overview','notices','messages','feedback','gallery','pages','slides'], People:['teachers','leaders','students','applications','programs'], Academics:['classes','attendance','resources','routines','lessons','exams','results'], Operations:['invoices','payments','files','settings','audit'] };
  const symbols = {overview:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',notices:'M4 9h4l11-5v16L8 15H4z M8 15l2 6h3l-2-5',messages:'M3 5h18v14H3z M3 6l9 7 9-7',gallery:'M3 4h18v16H3z M3 16l6-6 5 5 3-2 4 4',people:'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0z M4 21a8 8 0 0 1 16 0',book:'M3 4q5-1 9 2 4-3 9-2v15q-5-1-9 2-4-3-9-2z M12 6v15',file:'M5 3h9l5 5v13H5z M14 3v6h5 M8 13h8 M8 17h6',menu:'M3 6h18M3 12h18M3 18h18',plus:'M12 5v14 M5 12h14',logout:'M10 4H4v16h6 M8 12h13 M16 7l5 5-5 5',world:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0z M3 12h18 M12 3q-8 9 0 18 8-9 0-18z'};
  const fieldNames = {published_at:'Publication date',image_url:'Image location',session_year:'Session',id:'ID',class_id:'Class ID',student_id:'Student ID',email:'Email',active:'Active',status:'Status',kind:'Type'};
  const school = { name:'School', logo:document.querySelector('link[rel=icon]').href };
  let user, ticket=0, flashTimer;
  const e = value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const title = key => fieldNames[key] || key.replaceAll('_',' ').replace(/^./,c=>c.toUpperCase());
  const icon = key=>`<svg aria-hidden="true" viewBox="0 0 24 24"><path d="${symbols[key]||symbols.file}"/></svg>`;
  const link = (path,label,cls='')=>`<a href="#/${path}" class="${cls}">${label}</a>`;
  function route() {
    const [path,query=''] = location.hash.replace(/^#\/?/,'').split('?');
    const [module='overview', action='', id=''] = (path||'overview').split('/');
    const params = new URLSearchParams(query);
    return { module,action,id,page:Math.max(1,Number(params.get('page'))||1),search:params.get('q')||'',status:params.get('status')||'' };
  }
  function flash(message) {
    const box = document.querySelector('#feedback');
    box.textContent=message;
    clearTimeout(flashTimer);
    flashTimer=setTimeout(()=>{box.textContent='';},4000);
  }
  function errorMessage(err) {
    const fields=Object.entries(err.fields||{}).map(([k,v])=>`${title(k)}: ${v}`).join(' · ');
    return `<div class="alert" role="alert">${e(err.message)}${fields?' '+e(fields):''}</div>`;
  }
  function login(message='') {
    root.innerHTML=`<main id="workspace-main" class="sign-in" tabindex="-1"><div class="sign-art" aria-hidden="true"></div><section class="sign-card"><a class="plain-link" href="./">School website</a><img src="${e(school.logo)}" alt="" width="53"><p class="kicker">${e(school.name)}</p><h1>Staff sign-in</h1><p>Use your administrator account to manage the school website.</p><div id="form-error">${message}</div><form id="staff-login"><label>Email<input type="email" name="email" required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="primary" type="submit">Sign in</button></form></section></main>`;
  }
  function shell(module,body) {
    const navigation=Object.entries(groups).map(([group,items])=>`<div class="nav-group"><p>${group}</p>${items.map(key=>{
      const glyph=symbols[key]?key:group==='People'?'people':group==='Academics'?'book':'file';
      return `<a href="#/${key}" ${key===module?'aria-current="page"':''}>${icon(glyph)}${labels[key]}</a>`;
    }).join('')}</div>`).join('');
    return `<div class="desk"><aside id="staff-sidebar" class="rail"><a class="staff-brand" href="#/overview"><img src="${e(school.logo)}" alt=""><span>${e(school.name)}<small>Staff workspace</small></span></a><nav aria-label="Staff navigation">${navigation}</nav><a class="rail-exit" href="./">${icon('world')}School website</a></aside><div class="desk-right"><header class="desk-bar"><button class="nav-toggle" data-act="menu" aria-controls="staff-sidebar" aria-expanded="false">${icon('menu')}Menu</button><div class="crumb">Staff workspace <span>/</span> <strong>${e(labels[module]||'Page')}</strong></div><div class="account"><span class="initial">${e(user.name.trim()[0]||'A')}</span><span>${e(user.name)}</span><button class="signout" data-act="logout" aria-label="Sign out" title="Sign out">${icon('logout')}</button></div></header><main id="workspace-main" tabindex="-1">${body}</main></div></div>`;
  }
  const heading=(name,action='',sub='')=>`<div class="page-top"><div><h1>${e(name)}</h1>${sub?`<p>${e(sub)}</p>`:''}</div>${action}</div>`;
  const table=(columns,rows)=>`<div class="table-scroll" tabindex="0" role="region" aria-label="Records table"><table><thead><tr>${columns.map(col=>`<th scope="col">${e(col)}</th>`).join('')}</tr></thead><tbody>${rows.map(row=>`<tr>${row.map(cell=>`<td>${cell}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
  const empty=(text)=>`<p class="blank">${e(text)}</p>`;
  const newButton=key=>link(key+'/new',icon('plus')+(key==='notices'?'New announcement':'New record'),'primary');
  function cell(key,value) {
    if(value==null||value==='')return '<span class="muted">—</span>';
    if(key==='published'||key==='active'||key==='is_public')value=Number(value)?'Yes':'No';
    if(['published','status','active','is_public'].includes(key)){
      const positive=['published','Yes','accepted','paid','present'].includes(value);
      return `<span class="pill ${positive?'green':''}">${e(value)}</span>`;
    }
    return e(value);
  }
  async function overview() {
    const [stats,news] = await Promise.all([api.request('dashboard'),api.request('notices','GET',null,{limit:5})]);
    const cards=[['notices','Announcements','notices'],['pending_applications','Pending applications','applications'],['unread_messages','Unread messages','messages'],['students','Enrolled students','students']];
    const metrics=cards.map(([key,label,target])=>link(target+(key==='pending_applications'?'?status=pending':''),`<span>${e(label)}</span><strong>${e(stats.data[key]??0)}</strong>`,'metric')).join('');
    const recent=news.data.length?table(['Title','Type','Publication date','Status'],news.data.map(n=>[link('notices/view/'+n.id,e(n.title),'record-link'),e(n.kind),e(n.published_at),cell('status',n.status)])):empty('Your first announcement will appear here.');
    return heading('Overview',newButton('notices'))+`<div class="metric-grid">${metrics}</div><section class="surface"><div class="surface-head"><h2>Recent announcements</h2>${link('notices','View all','plain-link')}</div>${recent}</section>`;
  }
  function queryPath(r,page=1) {
    const params=new URLSearchParams();
    if(page>1)params.set('page',String(page));
    if(r.search)params.set('q',r.search);
    if(r.status)params.set('status',r.status);
    return r.module+(params.size?'?'+params:'');
  }
  function pager(meta,r) {
    if(!meta?.pages||meta.pages===1)return '';
    return `<nav class="pager" aria-label="Record pages">${r.page>1?link(queryPath(r,r.page-1),'Previous','secondary'):''}<span>Page ${meta.page} of ${meta.pages}</span>${r.page<meta.pages?link(queryPath(r,r.page+1),'Next','secondary'):''}</nav>`;
  }
  function filters(r,definition) {
    const searchable=definition?.fields.some(f=>['title','name'].includes(f.name))&&!['messages','applications'].includes(r.module);
    const statuses=r.module==='notices'?['draft','published']:r.module==='applications'?['pending','accepted','rejected','withdrawn']:[];
    if(!searchable&&!statuses.length)return '';
    return `<form id="list-filter" class="filter">${searchable?`<label>Search ${labels[r.module].toLowerCase()}<input type="search" name="q" value="${e(r.search)}"></label>`:''}${statuses.length?`<label>Status<select name="status"><option value="">All statuses</option>${statuses.map(s=>`<option ${s===r.status?'selected':''}>${s}</option>`).join('')}</select></label>`:''}<button class="secondary">Apply</button>${r.search||r.status?link(r.module,'Clear','plain-link'):''}</form>`;
  }
  async function listing(r) {
    const key=r.module, def=modules[key];
    const response=await api.request(key,'GET',null,{page:r.page,limit:15,q:r.search,status:r.status});
    if(response.meta?.pages>0&&r.page>response.meta.pages){location.replace('#/'+queryPath(r,response.meta.pages));return '';}
    const cols=def.columns;
    const rows=response.data.map(record=>[...cols.map(k=>cell(k,record[k])),`<div class="actions">${link(key+'/view/'+record.id,'View')}${def.immutable?'':link(key+'/edit/'+record.id,'Edit')}</div>`]);
    return heading(labels[key],def.create===false?'':newButton(key))+`<section class="surface">${filters(r,def)}<div class="surface-head"><h2>Records</h2><span>${response.meta?.total??rows.length} total</span></div>${rows.length?table([...cols.map(title),'Actions'],rows):empty(r.search||r.status?'No records match these filters.':'No records yet.')}${pager(response.meta,r)}</section>`;
  }
  const settingsFields=[['name_bn','Bengali school name'],['name_en','English school name'],['address','School address'],['phone','Office phone'],['phone_alt','Alternate phone'],['school_code','School code'],['logo_url','School logo (asset path, public upload path or HTTPS URL)'],['motto','School motto'],['admission_copy','Admission sidebar text'],['facebook','Facebook URL'],['youtube','YouTube URL'],['anthem_file_id','Anthem upload ID'],['payment_instructions','Payment instructions']].map(([name,label])=>({name,label,type:name==='payment_instructions'?'textarea':name==='anthem_file_id'?'number':'text',required:['name_bn','name_en','address','phone','logo_url'].includes(name)}));
  async function relationRows(entity) {
    let page=1, rows=[];
    while(true){
      const result=await api.request(entity,'GET',null,{limit:100,page});
      rows=rows.concat(result.data);
      if(!result.meta||page>=result.meta.pages)return rows;
      page++;
    }
  }
  function input(f,record,relations,isNew) {
    const v=record[f.name]??'', req=f.required||(f.name==='password'&&isNew);
    const attr=`name="${e(f.name)}"${req?' required':''}`;
    if(f.type==='checkbox')return `<label class="check"><input type="checkbox" ${attr} ${Number(v)?'checked':''}>${e(f.label)}</label>`;
    let control;
    if(f.type==='textarea')control=`<textarea rows="5" ${attr}>${e(v)}</textarea>`;
    else if(f.type==='select'||f.type==='relation'){
      const options=f.type==='relation'?relations[f.options].map(x=>[x.id,`#${x.id} · ${x.name||x.title||x.original_name||x.student_id||x.reference||'Record'}`]):f.options.map(x=>[x,x||'—']);
      control=`<select ${attr}>${f.type==='relation'?'<option value="">Select a record</option>':''}${options.map(([value,label])=>`<option value="${e(value)}"${String(v)===String(value)?' selected':''}>${e(label)}</option>`).join('')}</select>`;
    }else{
      const type=f.type==='decimal'?'number':f.type;
      control=`<input type="${e(type)}" ${attr} value="${type==='password'?'':e(v)}" ${type==='number'?`min="0" step="${f.type==='decimal'?'.01':'1'}"`:''} ${type==='password'?'autocomplete="new-password" minlength="8" maxlength="72"':''}>`;
    }
    return `<label class="${f.type==='textarea'?'wide':''}">${e(f.label)}${req?' *':''}${control}</label>`;
  }
  async function editor(r) {
    const key=r.module, settings=key==='settings', edit=r.action==='edit';
    const fields=settings?settingsFields:modules[key].fields;
    const record=settings?(await api.request('settings')).data:edit?(await api.request(key+'/'+r.id)).data:key==='notices'?{kind:'notice',status:'published',category:'সাধারণ',published_at:new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Dhaka'}).format(new Date())}:{};
    const requiredRelations=[...new Set(fields.filter(f=>f.type==='relation').map(f=>f.options))];
    const relations=Object.fromEntries(await Promise.all(requiredRelations.map(async entity=>[entity,await relationRows(entity)])));
    const name=settings?'School settings':key==='notices'?(edit?'Edit announcement':'New announcement'):(edit?'Edit record':'New record');
    return heading(name)+`<section class="surface form-surface"><div class="surface-head"><h2>${e(settings?'School identity':labels[key])}</h2></div><form id="record-editor"><div id="form-error"></div>${key==='notices'?'<p>Published announcements appear on the website on the publication date (Bangladesh time). Choose Draft to keep an announcement private. Type News appears in the News tab.</p>':''}<div class="form-grid">${fields.map(f=>input(f,record,relations,!edit)).join('')}</div><div class="form-foot"><button class="primary" type="submit">${key==='notices'?noticeSaveLabel(record):settings?'Save settings':'Save record'}</button>${link(settings?'overview':key,'Cancel','secondary')}</div></form></section>`;
  }
  function publicationDay() {
    return new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Dhaka'}).format(new Date());
  }
  function noticeSaveLabel(record) {
    return record.status==='draft'?'Save draft':record.published_at>publicationDay()?'Save & schedule':'Save & publish';
  }
  function updateNoticeButton() {
    const form=document.querySelector('#record-editor');
    if(route().module==='notices'&&form)form.querySelector('[type="submit"]').textContent=noticeSaveLabel(Object.fromEntries(new FormData(form)));
  }
  root.addEventListener('change',updateNoticeButton);
  async function detail(r) {
    const record=(await api.request(r.module+'/'+r.id)).data, def=modules[r.module];
    return heading(labels[r.module]+' · #'+r.id,link(r.module,'Back to list','secondary'))+`<section class="surface form-surface"><div class="surface-head"><h2>Record details</h2>${def.immutable?'':link(r.module+'/edit/'+r.id,'Edit record','secondary')}</div><dl class="details">${Object.entries(record).filter(([k])=>!['password_hash','stored_name'].includes(k)).map(([k,v])=>`<div><dt>${e(title(k))}</dt><dd>${cell(k,v)}</dd></div>`).join('')}</dl>${def.immutable?'':`<div class="form-foot"><button class="danger" data-act="delete">${def.withdraw?'Withdraw application':'Delete record'}</button></div>`}</section>`;
  }
  async function files(r) {
    const result=await api.request('files','GET',null,{page:r.page,limit:15});
    const rows=result.data.map(f=>[e(f.id),`<a class="plain-link" href="${e(api.url('files/'+f.id))}" target="_blank" rel="noopener">${e(f.original_name)}</a>`,cell('is_public',f.is_public),`<code>api/index.php?route=files/${e(f.id)}</code>`]);
    return heading(labels.files)+`<section class="surface form-surface"><h2>Upload a file</h2><form id="file-upload"><div id="form-error"></div><label>Choose a file (up to 10 MB)<input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.csv,.mp3,.ogg" required></label><label class="check"><input type="checkbox" name="is_public" value="1"> Make this file available to visitors</label><button class="primary">Upload</button></form></section><section class="surface"><div class="surface-head"><h2>File library</h2></div>${rows.length?table(['ID','File','Public','Reusable path'],rows):empty('No uploads yet.')}${pager(result.meta,r)}</section>`;
  }
  async function screen(r) {
    if(r.module==='overview')return overview();
    if(r.module==='settings')return editor(r);
    if(r.module==='files')return files(r);
    if(r.module==='audit'){
      const {data}=await api.request('audit');
      return heading(labels.audit)+`<section class="surface">${data.length?table(['Date','Staff member','Action','Section','Record'],data.map(a=>[e(a.created_at),e(a.user_name||'—'),e(a.action),e(a.entity),e(a.entity_id||'—')])):empty('No activity recorded.')}</section>`;
    }
    const def=Object.hasOwn(modules,r.module)?modules[r.module]:null;
    if(def){
      if(!r.action)return listing(r);
      if(r.action==='new'&&def.create!==false)return editor(r);
      if(/^[1-9]\d*$/.test(r.id)){
        if(r.action==='edit'&&!def.immutable)return editor(r);
        if(r.action==='view')return detail(r);
      }
    }
    return heading('Page unavailable',link('overview','Overview','secondary'));
  }
  async function render() {
    const current=++ticket, r=route();
    try{
      const me=(await api.request('auth/me')).data;
      if(current!==ticket)return;
      if(me.role!=='admin'){
        root.innerHTML=`<main class="gate" id="workspace-main"><h1>Staff access required</h1><p>You are signed in as ${e(me.name)}.</p><a class="primary" href="./#/portal">Open my portal</a><button class="secondary" data-act="logout">Sign out</button></main>`;
        return;
      }
      user=me;
      const html=await screen(r);
      if(current!==ticket)return;
      document.title=(labels[r.module]||'Page')+' | '+school.name;
      const railOffset=root.querySelector('.rail nav')?.scrollTop||0;
      root.innerHTML=shell(r.module,html);
      root.querySelector('.rail nav').scrollTop=railOffset;
      document.querySelector('#workspace-main').focus({preventScroll:true});
    }catch(err){
      if(current!==ticket)return;
      if(err.status===401){user=null;login();}
      else if(user)root.innerHTML=shell(r.module,errorMessage(err)+link('overview','Return to overview','secondary'));
      else login(errorMessage(err));
    }
  }
  root.addEventListener('submit',async event=>{
    event.preventDefault();
    const form=event.target, data=new FormData(form),r=route();
    const submit=form.querySelector('button');
    if(submit.disabled)return;
    submit.disabled=true;
    try{
      if(form.id==='staff-login'){await api.request('auth/admin-login','POST',Object.fromEntries(data));await render();return;}
      if(form.id==='list-filter'){location.hash='/'+queryPath({...r,search:(data.get('q')||'').trim(),status:data.get('status')||''});return;}
      if(form.id==='file-upload'){await api.request('files','POST',data);await render();flash('File uploaded.');return;}
      const isSettings=r.module==='settings',edit=r.action==='edit';
      const values=Object.fromEntries(data);
      for(const f of isSettings?settingsFields:modules[r.module].fields){
        if(f.type==='checkbox')values[f.name]=form.elements[f.name].checked?1:0;
        else if(f.type==='password'&&!values[f.name])delete values[f.name];
        else if(values[f.name]==='')values[f.name]=null;
      }
      const saved=await api.request(r.module+(edit?'/'+r.id:''),isSettings||edit?'PATCH':'POST',values);
      if(isSettings){school.name=saved.data.name_en;school.logo=saved.data.logo_url;document.querySelector('link[rel=icon]').href=school.logo;await render();}else location.hash='/'+r.module;
      flash(r.module==='notices'?(saved.data.status==='draft'?'Draft saved. Publish it to show it on the website.':saved.data.published_at>publicationDay()?'Announcement scheduled for '+saved.data.published_at+'.':'Announcement published on the website '+(saved.data.kind==='news'?'News':'Notice board')+'.'):'Changes saved.');
    }catch(err){
      if(err.status===401&&form.id!=='staff-login'){user=null;login(errorMessage(err));}
      else {const target=document.querySelector('#form-error');if(target){target.innerHTML=errorMessage(err);target.scrollIntoView({block:'nearest'});}else flash(err.message);}
    }finally{submit.disabled=false;}
  });
  root.addEventListener('click',async event=>{
    const btn=event.target.closest('[data-act]');
    if(!btn)return;
    const r=route();
    try{
      if(btn.dataset.act==='menu'){
        const opened=root.querySelector('.desk').classList.toggle('nav-open');
        btn.setAttribute('aria-expanded',String(opened));
      }else if(btn.dataset.act==='logout'){
        await api.request('auth/logout','POST',{});user=null;history.replaceState(null,'',location.pathname);await render();
      }else if(btn.dataset.act==='delete'){
        if(!confirm(modules[r.module].withdraw?'Withdraw this application?':'Delete this record permanently?'))return;
        btn.disabled=true;await api.request(r.module+'/'+r.id,'DELETE');location.hash='/'+r.module;flash(r.module==='notices'?'Announcement deleted from the website.':'Record updated.');
      }
    }catch(err){flash(err.message);btn.disabled=false;}
  });
  root.addEventListener('keydown',event=>{
    if(event.key==='Escape'&&root.querySelector('.nav-open')){
      const btn=root.querySelector('.nav-toggle');btn.click();btn.focus();
    }
  });
  document.querySelector('.skip').addEventListener('click',event=>{event.preventDefault();document.querySelector('#workspace-main')?.focus();});
  window.addEventListener('hashchange',()=>{window.scrollTo(0,0);render();});
  window.addEventListener('pageshow',event=>{if(event.persisted)render();});
  api.request('settings').then(({data})=>{
    school.name=data.name_en;school.logo=data.logo_url;
  }).catch(()=>{}).finally(render);
})();
