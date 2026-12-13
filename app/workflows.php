<?php
declare(strict_types=1);

function siteEndpoint(): never
{
    $school = websiteIdentity(schoolSettings());
    $foot = websiteFooter();
    $slides = array_values(array_filter(websiteSection('slides',20),static fn($slide)=>$slide['image_url']));
    foreach ($slides as &$slide) {
        $slide += ['label'=>$school['name_en'],'alt_text'=>$slide['title'],'body'=>'','destination'=>'about','button_text'=>'আমাদের কথা'];
    }
    unset($slide);
    $leaders = websiteSection('leaders',50);
    $designations = websiteDesignations();
    foreach ($leaders as &$leader) {
        $leader['designation'] = $designations[$leader['designation_code']] ?? null;
        $leader['summary'] = mb_strimwidth($leader['body'],0,240,'…','UTF-8');
    }
    unset($leader);
    $template = websiteTable('_web_template_info')
        ? one("SELECT _template_name FROM _web_template_info WHERE UPPER(status)='A' ORDER BY _id DESC LIMIT 1") : null;
    $user = currentUser();
    ok([
        'school'=>$school,
        'about'=>one("SELECT title,body FROM pages WHERE slug='about' AND status='published'"),
        'wings'=>rows("SELECT slug,title,subtitle,body FROM pages WHERE status='published' AND slug LIKE 'wing-%' ORDER BY id"),
        'metrics'=>[
            'classes'=>(int)query('SELECT COUNT(*) FROM classes')->fetchColumn(),
            'teachers'=>websiteCollection('teachers',1,1)['meta']['total'],
            'notices'=>websiteCollection('notices',1,1)['meta']['total'],
            'gallery'=>websiteCollection('gallery',1,1)['meta']['total'],
        ],
        'slides'=>$slides ?: rows('SELECT * FROM slides WHERE published=1 ORDER BY sort_order,id'),
        'classes'=>rows('SELECT * FROM classes ORDER BY id'),
        'leaders'=>array_merge($leaders,rows('SELECT * FROM leaders WHERE published=1 ORDER BY sort_order,id')),
        'notices'=>websiteSection('notices'),
        'news'=>websiteSection('news'),
        'gallery'=>array_values(array_filter(websiteSection('gallery',6),static fn($photo)=>$photo['image_url'])),
        'website'=>['menu'=>websiteMenus(),'footer'=>$foot,'alerts'=>websiteSection('alerts',3),
            'template'=>$template ? websiteText($template['_template_name']) : null],
        'user'=>$user?publicUser($user):null,
        'csrf_token'=>csrfToken(),
    ]);
}

function settingsEndpoint(string $method): never
{
    if ($method==='GET') {ok(schoolSettings());}
    admin();
    if ($method!=='PATCH' && $method!=='PUT') {fail(405,'Use GET or PATCH.');}
    $fields=[];
    foreach (['name_bn'=>190,'name_en'=>190,'address'=>500,'phone'=>30,'phone_alt'=>30,'school_code'=>30,'payment_instructions'=>10000] as $name=>$max) {
        $fields[$name]=['type'=>'text','max'=>$max,'required'=>in_array($name,['name_bn','name_en','address','phone'],true)];
    }
    $fields['logo_url']=['type'=>'url','required'=>true];
    $fields['motto']=['type'=>'text','max'=>500];
    $fields['admission_copy']=['type'=>'text','max'=>500];
    $fields['facebook']=['type'=>'url'];$fields['youtube']=['type'=>'url'];
    $fields['anthem_file_id']=['type'=>'int','min'=>1];
    $input=body();
    // Existing PUT clients can update school settings without sending new branding fields.
    if ($method==='PUT') {
        $input+=array_intersect_key(schoolSettings(),array_flip(['logo_url','motto','admission_copy']));
    }
    $data=validateData($fields,$input,$method==='PATCH');
    if (isset($data['anthem_file_id'])) {
        $file=one('SELECT * FROM uploads WHERE id=? AND is_public=1',[$data['anthem_file_id']]);
        if (!$file || !str_starts_with($file['mime_type'],'audio/')) {fail(422,'Choose a public audio upload.');}
    }
    if (!$data) { fail(422,'Provide at least one editable field.'); }
    if (isset($data['logo_url'])) {
        validateRelations('gallery',['published'=>1,'image_url'=>$data['logo_url']]);
    }
    $branding=array_intersect_key($data,array_flip(['logo_url','motto','admission_copy']));
    $identity=array_diff_key($data,$branding);
    db()->beginTransaction();
    if ($identity) {updateRecord('settings',1,$identity);}
    if ($branding) {updateRecord('branding',1,$branding);}
    audit('update','settings',1);
    db()->commit();
    ok(schoolSettings());
}

function applicationEndpoint(?string $identifier, string $method): never
{
    $user=currentUser(true);$isAdmin=$user['role']==='admin';
    $id=$identifier!==null&&ctype_digit($identifier)?(int)$identifier:null;
    if ($identifier!==null && !$id) {fail(404,'Application not found.');}
    $owned='';$params=[];
    if (!$isAdmin) {$owned=' AND a.user_id=?';$params[]=$user['id'];}
    $sql='SELECT a.*,p.class_id,p.department,p.session_year,c.name AS class_name FROM applications a JOIN programs p ON p.id=a.program_id JOIN classes c ON c.id=p.class_id WHERE 1=1';
    if ($method==='GET') {
        if ($id) {
            $record=one($sql.' AND a.id=?'.$owned,[$id,...$params]);
            if (!$record) {fail(404,'Application not found.');}
            ok($record);
        }
        $page=max(1,(int)($_GET['page']??1));$limit=max(1,min(100,(int)($_GET['limit']??25)));
        $filter='';
        if ($isAdmin && isset($_GET['status'])) {$filter=' AND a.status=?';$params[]=$_GET['status'];}
        $count=(int)one('SELECT COUNT(*) AS n FROM applications a WHERE 1=1'.$owned.$filter,$params)['n'];
        ok(rows($sql.$owned.$filter.' ORDER BY a.id DESC LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params),200,
            ['meta'=>['page'=>$page,'limit'=>$limit,'total'=>$count,'pages'=>(int)ceil($count/$limit)]]);
    }
    if ($method==='POST' && !$id) {
        $data=validateData([
            'program_id'=>['type'=>'int','min'=>1,'required'=>true],
            'student_name'=>['type'=>'text','max'=>150,'required'=>true],
            'dob'=>['type'=>'date','required'=>true],'gender'=>['type'=>'text','max'=>30],
            'guardian_name'=>['type'=>'text','max'=>150,'required'=>true],
            'phone'=>['type'=>'text','max'=>30,'required'=>true],
            'email'=>['type'=>'email','required'=>true],'address'=>['type'=>'text','max'=>1000,'required'=>true],
        ],body());
        if ($data['dob']>date('Y-m-d')) {fail(422,'Date of birth cannot be in the future.');}
        if (!preg_match('/^\+?[0-9 -]{7,25}$/D',$data['phone'])) {fail(422,'Enter a valid contact phone number.');}
        db()->beginTransaction();
        $program=one('SELECT * FROM programs WHERE id=? FOR UPDATE',[$data['program_id']]);
        if (!$program || !$program['active'] || $program['opens_on']>date('Y-m-d') || $program['closes_on']<date('Y-m-d')) {
            db()->rollBack();fail(409,'This program is not accepting applications at the moment.');
        }
        if (one('SELECT id FROM applications WHERE user_id=? AND program_id=?',[$user['id'],$program['id']])) {
            db()->rollBack();fail(409,'You already have an application for this program. View it in your portal.');
        }
        $data['reference']='SMS-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $data['user_id']=$user['id'];
        $id=insertRecord('applications',$data);audit('submit','applications',$id);db()->commit();
        ok(recordOr404('applications',$id),201);
    }
    if (!$id) {fail(405,'Use a record ID for updates.');}
    $record=one('SELECT * FROM applications a WHERE a.id=?'.$owned,[$id,...($isAdmin?[]:[$user['id']])]);
    if (!$record) {fail(404,'Application not found.');}
    if ($method==='DELETE') {
        if (!$isAdmin && $record['status']!=='pending') {fail(409,'Only pending applications can be withdrawn.');}
        updateRecord('applications',$id,['status'=>'withdrawn']);audit('withdraw','applications',$id);
        ok(recordOr404('applications',$id));
    }
    if ($method==='PATCH' && $isAdmin) {
        $data=validateData(['status'=>['type'=>'enum','values'=>['pending','accepted','rejected','withdrawn']],
            'admin_note'=>['type'=>'text','max'=>1000]],body(),true);
        updateRecord('applications',$id,$data);audit('review','applications',$id);ok(recordOr404('applications',$id));
    }
    fail(405,'Use GET, POST, PATCH (admin review), or DELETE (withdraw).');
}

function messageEndpoint(?string $identifier, string $method): never
{
    $id=$identifier!==null&&ctype_digit($identifier)?(int)$identifier:null;
    if ($method==='POST' && $identifier===null) {
        $key=hash('sha256','message|'.($_SERVER['REMOTE_ADDR']??''));
        $n=(int)one('SELECT COUNT(*) AS n FROM login_attempts WHERE attempt_key=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$key])['n'];
        if ($n>=20) {fail(429,'Too many messages. Please try again later.');}
        $data=validateData(['name'=>['type'=>'text','max'=>150,'required'=>true],
            'email'=>['type'=>'email','required'=>true],'subject'=>['type'=>'text','max'=>200,'required'=>true],
            'body'=>['type'=>'text','max'=>4000,'required'=>true]],body());
        $id=insertRecord('messages',$data);query('INSERT INTO login_attempts (attempt_key) VALUES (?)',[$key]);
        ok(['id'=>$id,'message'=>'Your message has been saved for the school administration.'],201);
    }
    admin();
    if ($identifier!==null && !$id) {fail(404,'Message not found.');}
    if ($method==='GET') {
        if ($id) {ok(recordOr404('messages',$id));}
        $page=max(1,(int)($_GET['page']??1));$limit=max(1,min(100,(int)($_GET['limit']??25)));
        $total=(int)one('SELECT COUNT(*) AS n FROM messages')['n'];
        ok(rows('SELECT * FROM messages ORDER BY id DESC LIMIT '.$limit.' OFFSET '.(($page-1)*$limit)),200,
            ['meta'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]]);
    }
    if (!$id) {fail(405,'A record ID is required.');}
    recordOr404('messages',$id);
    if ($method==='PATCH') {
        $data=validateData(['status'=>['type'=>'enum','values'=>['unread','read','archived'],'required'=>true]],body());
        updateRecord('messages',$id,$data);audit('update','messages',$id);ok(recordOr404('messages',$id));
    }
    if ($method==='DELETE') {query('DELETE FROM messages WHERE id=?',[$id]);audit('delete','messages',$id);ok(['id'=>$id,'deleted'=>true]);}
    fail(405,'Method not allowed.');
}

function paymentEndpoint(?string $identifier, string $method): never
{
    $user=admin();
    if ($method==='GET') {
        if ($identifier!==null) {
            if (!ctype_digit($identifier)) {fail(404,'Payment not found.');}
            ok(recordOr404('payments',(int)$identifier));
        }
        $page=max(1,(int)($_GET['page']??1));$limit=max(1,min(100,(int)($_GET['limit']??25)));
        $total=(int)one('SELECT COUNT(*) AS n FROM payments')['n'];
        ok(rows('SELECT * FROM payments ORDER BY id DESC LIMIT '.$limit.' OFFSET '.(($page-1)*$limit)),200,
            ['meta'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]]);
    }
    if ($method!=='POST' || $identifier!==null) {fail(405,'Recorded payments are immutable. Use GET or POST.');}
    $data=validateData(['invoice_id'=>['type'=>'int','min'=>1,'required'=>true],
        'amount'=>['type'=>'money','required'=>true],'method'=>['type'=>'text','max'=>50,'required'=>true],
        'reference'=>['type'=>'text','max'=>100,'required'=>true],'received_at'=>['type'=>'date','required'=>true]],body());
    db()->beginTransaction();
    $invoice=one('SELECT * FROM invoices WHERE id=? FOR UPDATE',[$data['invoice_id']]);
    if (!$invoice) {db()->rollBack();fail(422,'Invoice does not exist.');}
    $total=one('SELECT COALESCE(SUM(amount),0) AS amount FROM payments WHERE invoice_id=?',[$invoice['id']])['amount'];
    $cents=fn($x)=>(int)round((float)$x*100);
    $received=$cents($data['amount']);$paid=$cents($total);$due=$cents($invoice['amount']);
    if ($received<=0 || $paid+$received>$due) {db()->rollBack();fail(422,'Payment must be positive and cannot exceed the outstanding balance.');}
    if ($data['received_at']>date('Y-m-d')) {db()->rollBack();fail(422,'Payment date cannot be in the future.');}
    $data['recorded_by']=$user['id'];$id=insertRecord('payments',$data);
    updateRecord('invoices',(int)$invoice['id'],['status'=>$paid+$received===$due?'paid':'partial']);
    audit('record','payments',$id);db()->commit();ok(recordOr404('payments',$id),201);
}

function meEndpoint(string $action): never
{
    $user=currentUser(true);
    if ($user['role']==='admin') {fail(403,'The student/applicant portal is not available to administrator accounts. Use the staff workspace.');}
    $student=one('SELECT s.*,c.name AS class_name FROM students s JOIN classes c ON c.id=s.class_id WHERE s.user_id=?',[$user['id']]);
    if ($action==='dashboard') {
        $applications=rows('SELECT a.id,a.reference,a.student_name,a.status,a.created_at,c.name AS class_name FROM applications a JOIN programs p ON p.id=a.program_id JOIN classes c ON c.id=p.class_id WHERE a.user_id=? ORDER BY a.id DESC',[$user['id']]);
        $attendance=$student?rows('SELECT status,COUNT(*) AS count FROM attendance WHERE student_id=? GROUP BY status',[$student['id']]):[];
        ok(['user'=>publicUser($user),'student'=>$student,'applications'=>$applications,'attendance'=>$attendance]);
    }
    if (!$student) {fail(403,'An administrator must create and link your enrolled student profile.');}
    if ($action==='attendance') {ok(rows('SELECT id,date,status,note FROM attendance WHERE student_id=? ORDER BY date DESC LIMIT 366',[$student['id']]));}
    if ($action==='exams') {ok(rows('SELECT * FROM exams WHERE class_id=? AND published=1 ORDER BY session_year DESC,id DESC',[$student['class_id']]));}
    if ($action==='results') {
        $params=[$student['id']];$filter='';
        if (isset($_GET['exam_id'])) {$filter=' AND r.exam_id=?';$params[]=$_GET['exam_id'];}
        ok(rows('SELECT r.*,e.name AS exam_name,e.session_year FROM results r JOIN exams e ON e.id=r.exam_id WHERE r.student_id=? AND e.published=1'.$filter.' ORDER BY e.id DESC,r.id',$params));
    }
    if ($action==='invoices') {
        ok(rows('SELECT i.*,(SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.invoice_id=i.id) AS paid_amount FROM invoices i WHERE i.student_id=? ORDER BY i.id DESC',[$student['id']]));
    }
    if ($action==='payments') {ok(rows('SELECT p.* FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE i.student_id=? ORDER BY p.id DESC',[$student['id']]));}
    fail(404,'Student endpoint not found.');
}

function uploadEndpoint(?string $identifier, string $method): never
{
    if ($identifier!==null && $method==='GET') {
        if (!ctype_digit($identifier)) {fail(404,'File not found.');}
        $file=recordOr404('uploads',(int)$identifier);
        if (!$file['is_public']) {admin();}
        $path=schoolStorage().'/private/'.$file['stored_name'];
        if (!is_file($path)) {fail(404,'The stored file is missing.');}
        header('Content-Type: '.$file['mime_type']);header('Content-Length: '.filesize($path));
        header('Content-Disposition: '.(str_starts_with($file['mime_type'],'image/')||str_starts_with($file['mime_type'],'audio/')?'inline':'attachment').'; filename="'.rawurlencode($file['original_name']).'"');
        header('Cache-Control: private, no-store');readfile($path);exit;
    }
    $user=admin();
    if ($method==='GET') {
        $limit=max(1,min(100,(int)($_GET['limit']??100)));
        $page=max(1,min(100000,(int)($_GET['page']??1)));
        $total=(int)one('SELECT COUNT(*) AS n FROM uploads')['n'];
        $files=rows('SELECT id,original_name,mime_type,size_bytes,is_public,created_at FROM uploads ORDER BY id DESC LIMIT '.$limit.' OFFSET '.(($page-1)*$limit));
        ok($files,200,['meta'=>['page'=>$page,'pages'=>(int)ceil($total/$limit),'limit'=>$limit,'total'=>$total]]);
    }
    if ($method!=='POST') {fail(405,'Use GET or POST for files.');}
    $file=$_FILES['file']??null;
    if (!$file || $file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {fail(422,'Choose a file to upload. Check the PHP upload_max_filesize setting.');}
    if ($file['size']>config('max_upload_bytes')) {fail(413,'Maximum file size is 10 MB.');}
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf',
        'text/plain'=>'txt','text/csv'=>'csv','audio/mpeg'=>'mp3','audio/ogg'=>'ogg'];
    if (!isset($types[$mime])) {fail(422,'Allowed types: JPG, PNG, WebP, PDF, TXT, CSV, MP3 and OGG.');}
    $filename=bin2hex(random_bytes(20)).'.'.$types[$mime];
    $dir=schoolStorage().'/private';if (!is_dir($dir)) {mkdir($dir,0700,true);}
    if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$filename)) {fail(500,'The upload directory is not writable.');}
    try {
        $id=insertRecord('uploads',['original_name'=>substr(basename($file['name']),0,190),
            'stored_name'=>$filename,'mime_type'=>$mime,'size_bytes'=>$file['size'],
            'is_public'=>($_POST['is_public']??'0')==='1'?1:0,'uploaded_by'=>$user['id']]);
    } catch (Throwable $error) {unlink($dir.'/'.$filename);throw $error;}
    audit('upload','uploads',$id);
    ok(['id'=>$id,'url'=>'api/index.php?route=files/'.$id,'mime_type'=>$mime,'size_bytes'=>$file['size']],201);
}

function dashboardEndpoint(): never
{
    admin();$data=[];
    foreach (['students','teachers','applications','messages','resources','notices'] as $table) {
        $data[$table]=(int)one("SELECT COUNT(*) AS n FROM `$table`")['n'];
    }
    $data['pending_applications']=(int)one("SELECT COUNT(*) AS n FROM applications WHERE status='pending'")['n'];
    $data['unread_messages']=(int)one("SELECT COUNT(*) AS n FROM messages WHERE status='unread'")['n'];
    ok($data);
}
