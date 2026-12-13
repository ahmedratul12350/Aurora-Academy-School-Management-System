/* Admin form definitions. Each save calls PHP; no records are kept in localStorage. */
(() => {
    const f = (name, label, type = 'text', required = false, options = null) => ({ name, label, type, required, options });
    window.ADMIN_MODULES = {
        slides: {title:'Homepage slides',columns:['id','title','sort_order','published'],fields:[
            f('label','Eyebrow (optional)'),f('title','Headline','text',true),f('body','Description','textarea'),
            f('image_url','Image path or HTTPS URL','text',true),f('alt_text','Image description'),
            f('destination','Button destination','select',true,['about','admission','library','labs','notices','gallery','teachers','contact']),
            f('button_text','Button label','text',true),f('sort_order','Display order','number'),f('published','Published','checkbox')]},
        notices: { title: 'Notices & news', columns: ['id','title','kind','status','published_at'], fields: [
            f('kind','Type','select',true,['notice','news']), f('title','Title','text',true), f('body','Body','textarea',true),
            f('category','Category'), f('published_at','Publication date','date',true), f('status','Status','select',true,['draft','published'])] },
        pages: { title: 'Institutional pages', columns: ['id','slug','title','status'], fields: [
            f('slug','Page slug','text',true),f('title','Title','text',true),f('subtitle','English subtitle'),f('body','Page content','textarea'),f('status','Status','select',true,['draft','published'])] },
        teachers: { title: 'Teachers & staff', columns: ['id','name','designation','published'], fields: [
            f('name','Name','text',true),f('designation','Designation','text',true),f('department','Department'),f('email','Email','email'),f('phone','Phone'),f('image_url','Image URL'),f('published','Publish approved directory details','checkbox')] },
        leaders: { title: 'Leadership', columns: ['id','name','title','published'], fields: [
            f('name','Name','text',true),f('title','Designation','text',true),f('summary','Short message','textarea'),f('body','Full message','textarea'),f('image_url','Portrait URL'),f('sort_order','Display order','number'),f('published','Published','checkbox')] },
        classes: { title: 'Classes', columns: ['id','name'], fields: [f('name','Class name','text',true)] },
        programs: { title: 'Admission programs', columns: ['id','class_id','session_year','opens_on','closes_on','active'], fields: [
            f('class_id','Class','relation',true,'classes'),f('department','Department','text',true),f('session_year','Session year','number',true),f('shift','Shift','text',true),f('medium','Medium','text',true),f('residence','Residence','select',true,['Non-residential','Residential']),f('application_fee','Application fee (BDT)','decimal',true),f('opens_on','Opens on','date',true),f('closes_on','Closes on','date',true),f('active','Active','checkbox')] },
        applications: { title: 'Admission applications', columns: ['id','reference','student_name','class_name','status'], create: false, withdraw: true, fields: [
            f('status','Review decision','select',true,['pending','accepted','rejected','withdrawn']),f('admin_note','Note to applicant','textarea')] },
        students: { title: 'Students & accounts', columns: ['id','student_id','name','email','class_id','active'], fields: [
            f('student_id','Student ID','text',true),f('name','Student name','text',true),f('email','Login email','email',true),f('password','Login password (required for new account; blank keeps existing)','password'),f('class_id','Class','relation',true,'classes'),f('section','Section'),f('shift','Shift','text',true),f('medium','Medium','text',true),f('guardian_name','Guardian'),f('phone','Phone'),f('address','Address','textarea'),f('dob','Date of birth','date'),f('active','Active','checkbox')] },
        attendance: { title: 'Attendance', columns: ['id','student_id','date','status'], fields: [
            f('student_id','Student','relation',true,'students'),f('date','Date','date',true),f('status','Status','select',true,['present','absent','late','excused']),f('note','Note','textarea')] },
        resources: { title: 'Syllabus & resources', columns: ['id','title','type','class_id','published'], fields: [
            f('title','Title','text',true),f('type','Type','select',true,['weekly-syllabus','question','answer','syllabus']),f('class_id','Class','relation',true,'classes'),f('department','Department','text',true),f('session_year','Session year','number',true),f('week_no','Week number','number'),f('file_id','Uploaded file','relation',true,'files'),f('published','Published (requires a public upload)','checkbox')] },
        routines: { title: 'Class & exam routines', columns: ['id','type','class_id','subject','start_time','published'], fields: [
            f('type','Type','select',true,['class','exam']),f('class_id','Class','relation',true,'classes'),f('department','Department','text',true),f('session_year','Session year','number',true),f('term','Exam term (exam routines)'),f('shift','Shift','text',true),f('medium','Medium','text',true),f('day_of_week','Day (class routines)','select',false,['','Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday']),f('date','Exam date','date'),f('subject','Subject','text',true),f('start_time','Starts','time',true),f('end_time','Ends','time',true),f('published','Published','checkbox')] },
        lessons: { title: 'Online lessons', columns: ['id','title','class_id','subject','published'], fields: [
            f('title','Title','text',true),f('class_id','Class','relation',true,'classes'),f('department','Department','text',true),f('subject','Subject','text',true),f('youtube_id','YouTube video ID (11 characters)','text',true),f('published','Published','checkbox')] },
        gallery: { title: 'Photo gallery', columns: ['id','title','image_url','published'], fields: [
            f('title','Title','text',true),f('image_url','Image URL (upload a file first)','text',true),f('caption','Caption','textarea'),f('published','Published','checkbox')] },
        exams: { title: 'Examinations', columns: ['id','name','session_year','class_id','published'], fields: [
            f('name','Exam name','text',true),f('session_year','Session year','number',true),f('class_id','Class','relation',true,'classes'),f('published','Release results to students','checkbox')] },
        results: { title: 'Subject results', columns: ['id','student_id','exam_id','subject','marks','grade'], fields: [
            f('student_id','Student','relation',true,'students'),f('exam_id','Examination','relation',true,'exams'),f('subject','Subject','text',true),f('full_marks','Full marks','decimal',true),f('marks','Obtained marks','decimal',true),f('grade','School-approved grade')] },
        invoices: { title: 'Fee invoices', columns: ['id','student_id','title','amount','due_date','status'], fields: [
            f('student_id','Student','relation',true,'students'),f('title','Description','text',true),f('amount','Amount (BDT)','decimal',true),f('due_date','Due date','date',true)] },
        payments: { title: 'Payment receipts', columns: ['id','invoice_id','amount','method','reference','received_at'], immutable: true, fields: [
            f('invoice_id','Invoice','relation',true,'invoices'),f('amount','Amount received (BDT)','decimal',true),f('method','Payment method','text',true),f('reference','Receipt / bank transaction reference','text',true),f('received_at','Received on','date',true)] },
        messages: { title: 'Messages inbox', columns: ['id','name','email','subject','status'], create: false, fields: [
            f('status','Status','select',true,['unread','read','archived'])] },
        feedback: { title: 'Website feedback', columns: ['id','name','subject','email','mobile','created_at'], create: false, immutable: true, fields: [] },
    };
})();
