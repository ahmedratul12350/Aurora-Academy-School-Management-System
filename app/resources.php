<?php
declare(strict_types=1);

// Each route has an explicit field allowlist. User input never selects SQL table/column names.
function definitions(): array
{
    $str = fn(int $max, bool $required = false) => ['type'=>'text','max'=>$max,'required'=>$required];
    $id = ['type'=>'int','min'=>1,'required'=>true];
    $year = ['type'=>'int','min'=>2000,'max'=>2100,'required'=>true];
    $bool = ['type'=>'bool','default'=>0];
    $pub = ['type'=>'bool','default'=>1];
    $enum = fn(array $values, string $default) => ['type'=>'enum','values'=>$values,'default'=>$default];
    $date = ['type'=>'date','required'=>true];
    return [
        'slides'=>['public'=>true,'publish'=>'published','fields'=>[
            'label'=>$str(190),'title'=>$str(190,true),'body'=>$str(500),
            'image_url'=>['type'=>'url','required'=>true],'alt_text'=>$str(190),
            'destination'=>$enum(['admission','about','library','labs','notices','gallery','teachers','contact'],'about'),
            'button_text'=>$str(80,true),'sort_order'=>['type'=>'int','min'=>0,'max'=>999,'default'=>0],
            'published'=>$pub]],
        'classes'=>['public'=>true,'fields'=>['name'=>$str(80,true)]],
        'pages'=>['public'=>true,'publish'=>'status','fields'=>[
            'slug'=>['type'=>'slug','required'=>true], 'title'=>$str(190,true),
            'subtitle'=>$str(190), 'body'=>$str(50000), 'status'=>$enum(['draft','published'],'draft')]],
        'notices'=>['public'=>true,'publish'=>'status','fields'=>[
            'kind'=>$enum(['notice','news'],'notice'), 'title'=>$str(250,true), 'body'=>$str(50000,true),
            'category'=>['type'=>'text','max'=>80,'default'=>'সাধারণ'], 'published_at'=>$date,
            'status'=>$enum(['draft','published'],'draft')]],
        'teachers'=>['public'=>true,'publish'=>'published','fields'=>[
            'name'=>$str(150,true),'designation'=>$str(100,true),'department'=>$str(100),
            'email'=>['type'=>'email'],'phone'=>$str(30),'image_url'=>['type'=>'url'],'published'=>$pub]],
        'leaders'=>['public'=>true,'publish'=>'published','fields'=>[
            'name'=>$str(150,true),'title'=>$str(150,true),'summary'=>$str(500),'body'=>$str(50000),
            'image_url'=>['type'=>'url'],'sort_order'=>['type'=>'int','min'=>0,'max'=>999,'default'=>0], 'published'=>$pub]],
        'programs'=>['public'=>true,'publish'=>'active','fields'=>[
            'class_id'=>$id,'department'=>['type'=>'text','max'=>100,'default'=>'General'],
            'session_year'=>$year,'shift'=>$str(50,true),'medium'=>$str(50,true),
            'residence'=>$enum(['Residential','Non-residential'],'Non-residential'),
            'application_fee'=>['type'=>'money','default'=>'0.00'],'opens_on'=>$date,'closes_on'=>$date,'active'=>$pub]],
        'students'=>['public'=>false,'fields'=>[
            'student_id'=>['type'=>'identifier','required'=>true],'name'=>$str(150,true),'class_id'=>$id,
            'section'=>$str(50),'shift'=>$str(50,true),'medium'=>$str(50,true),
            'guardian_name'=>$str(150),'phone'=>$str(30),'address'=>$str(1000),
            'dob'=>['type'=>'date'],'active'=>$pub]],
        'attendance'=>['public'=>false,'fields'=>[
            'student_id'=>$id,'date'=>$date,'status'=>$enum(['present','absent','late','excused'],'present'),'note'=>$str(500)]],
        'resources'=>['public'=>true,'publish'=>'published','fields'=>[
            'title'=>$str(250,true),'type'=>$enum(['weekly-syllabus','question','answer','syllabus'],'syllabus'),
            'class_id'=>$id,'department'=>['type'=>'text','max'=>100,'default'=>'General'],'session_year'=>$year,
            'week_no'=>['type'=>'int','min'=>1,'max'=>53], 'file_id'=>$id,'published'=>$bool]],
        'routines'=>['public'=>true,'publish'=>'published','fields'=>[
            'type'=>$enum(['class','exam'],'class'),'class_id'=>$id,'department'=>['type'=>'text','max'=>100,'default'=>'General'],
            'session_year'=>$year,'term'=>$str(100),'shift'=>$str(50,true),'medium'=>$str(50,true),
            'day_of_week'=>['type'=>'enum','values'=>['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday']],
            'date'=>['type'=>'date'],'subject'=>$str(150,true),'start_time'=>['type'=>'time','required'=>true],
            'end_time'=>['type'=>'time','required'=>true],'published'=>$bool]],
        'lessons'=>['public'=>true,'publish'=>'published','fields'=>[
            'title'=>$str(250,true),'class_id'=>$id,'department'=>['type'=>'text','max'=>100,'default'=>'General'],
            'subject'=>$str(150,true),'youtube_id'=>['type'=>'youtube','required'=>true],'published'=>$bool]],
        'gallery'=>['public'=>true,'publish'=>'published','fields'=>[
            'title'=>$str(190,true),'image_url'=>['type'=>'url','required'=>true],'caption'=>$str(500),'published'=>$pub]],
        'exams'=>['public'=>false,'fields'=>[
            'name'=>$str(150,true),'session_year'=>$year,'class_id'=>$id,'published'=>$bool]],
        'results'=>['public'=>false,'fields'=>[
            'student_id'=>$id,'exam_id'=>$id,'subject'=>$str(150,true),'full_marks'=>['type'=>'money','required'=>true],
            'marks'=>['type'=>'money','required'=>true],'grade'=>$str(20)]],
        'invoices'=>['public'=>false,'fields'=>[
            'student_id'=>$id,'title'=>$str(190,true),'amount'=>['type'=>'money','required'=>true],'due_date'=>$date]],
    ];
}

function validateData(array $fields, array $data, bool $partial = false): array
{
    $unknown = array_diff(array_keys($data), array_keys($fields));
    if ($unknown) {
        fail(422, 'Unknown or read-only fields.', ['fields'=>implode(', ', $unknown)]);
    }
    $out = [];
    foreach ($fields as $name=>$rule) {
        if (!array_key_exists($name, $data)) {
            if ($partial) {
                continue;
            }
            if ($rule['required'] ?? false) {
                fail(422, 'A required field is missing.', [$name=>'Required.']);
            }
            $out[$name] = $rule['default'] ?? null;
            continue;
        }
        $value = $data[$name];
        $required = $rule['required'] ?? false;
        if ($value === null || $value === '') {
            if ($required) {
                fail(422, 'A required field is empty.', [$name=>'Required.']);
            }
            $out[$name] = $rule['default'] ?? null;
            continue;
        }
        $type = $rule['type'];
        if ($type === 'text') {
            $out[$name] = textValue($value, $name, $rule['max'], $required);
        } elseif ($type === 'email') {
            $out[$name] = emailValue($value, $name, $required);
        } elseif ($type === 'int') {
            if (filter_var($value, FILTER_VALIDATE_INT) === false || (int)$value < ($rule['min'] ?? 0) || (int)$value > ($rule['max'] ?? 2147483647)) {
                fail(422, 'Invalid number.', [$name=>'Enter an integer within the allowed range.']);
            }
            $out[$name] = (int)$value;
        } elseif ($type === 'bool') {
            if (!in_array($value,[true,false,0,1,'0','1'],true)) {
                fail(422, 'Invalid boolean.', [$name=>'Use true, false, 0 or 1.']);
            }
            $out[$name] = (int)$value;
        } elseif ($type === 'money') {
            if ((!is_string($value) && !is_int($value) && !is_float($value)) || !preg_match('/^\d{1,7}(\.\d{1,2})?$/D',(string)$value)) {
                fail(422, 'Invalid amount.', [$name=>'Use a nonnegative amount with up to two decimal places.']);
            }
            $out[$name] = number_format((float)$value,2,'.','');
        } elseif ($type === 'enum') {
            if (!in_array($value,$rule['values'],true)) {
                fail(422, 'Invalid selection.', [$name=>'Choose: '.implode(', ',$rule['values'])]);
            }
            $out[$name] = $value;
        } elseif ($type === 'date') {
            $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d',$value) : false;
            if (!$date || $date->format('Y-m-d') !== $value) {
                fail(422, 'Invalid date.', [$name=>'Use YYYY-MM-DD.']);
            }
            $out[$name] = $value;
        } elseif ($type === 'time') {
            if (!is_string($value) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D',$value)) {
                fail(422, 'Invalid time.', [$name=>'Use HH:MM in 24-hour format.']);
            }
            $out[$name] = strlen($value)===5 ? $value.':00' : $value;
        } elseif ($type === 'slug' || $type === 'identifier') {
            $pattern = $type==='slug' ? '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D' : '/^[A-Za-z0-9][A-Za-z0-9_-]{0,49}$/D';
            if (!is_string($value) || strlen($value)>80 || !preg_match($pattern,$value)) {
                fail(422, 'Invalid identifier.', [$name=>'Use letters, digits and hyphens.']);
            }
            $out[$name] = $value;
        } elseif ($type === 'youtube') {
            if (!is_string($value) || !preg_match('/^[A-Za-z0-9_-]{11}$/D',$value)) {
                fail(422, 'Invalid YouTube ID.', [$name=>'Enter the 11-character video ID.']);
            }
            $out[$name] = $value;
        } elseif ($type === 'url') {
            $value = textValue($value,$name,500,$required);
            if ($value !== null && !preg_match('~^(assets/[A-Za-z0-9_./-]+|api/index\.php\?route=files/[0-9]+)$~D',$value)
                && !(filter_var($value,FILTER_VALIDATE_URL) && parse_url($value,PHP_URL_SCHEME)==='https' && !parse_url($value,PHP_URL_USER))) {
                fail(422, 'Invalid URL.', [$name=>'Use an assets/ path, an uploaded file URL, or an HTTPS URL.']);
            }
            if (str_contains($value ?? '', '..')) {
                fail(422, 'Parent directory paths are not allowed.');
            }
            $out[$name] = $value;
        }
    }
    return $out;
}

function validateRelations(string $entity, array $data): void
{
    foreach (['class_id'=>'classes','student_id'=>'students','exam_id'=>'exams','file_id'=>'uploads'] as $field=>$table) {
        if ($field==='student_id' && $entity==='students') {
            continue;
        }
        if (isset($data[$field]) && !one("SELECT id FROM `$table` WHERE id=?",[$data[$field]])) {
            fail(422, 'A related record does not exist.', [$field=>'Select an existing record.']);
        }
    }
    if (isset($data['dob']) && $data['dob']>date('Y-m-d')) {
        fail(422,'Date of birth cannot be in the future.',['dob'=>'Invalid date.']);
    }
    if ($entity==='programs' && $data['closes_on']<$data['opens_on']) {
        fail(422,'Closing date must be on or after opening date.');
    }
    if ($entity==='routines') {
        if ($data['end_time'] <= $data['start_time']) {
            fail(422,'End time must be later than start time.');
        }
        if (($data['type']==='exam' && (!$data['date'] || !$data['term'])) || ($data['type']==='class' && !$data['day_of_week'])) {
            fail(422,'Exam routines need a date and term; class routines need a day of week.');
        }
    }
    if ($entity==='results') {
        if ((float)$data['full_marks']<=0 || (float)$data['marks']>(float)$data['full_marks']) {
            fail(422,'Marks must be between zero and full marks.');
        }
        $student = one('SELECT class_id FROM students WHERE id=?',[$data['student_id']]);
        $exam = one('SELECT class_id FROM exams WHERE id=?',[$data['exam_id']]);
        if ($student['class_id']!==$exam['class_id']) {
            fail(422,'The examination does not belong to the student’s class.');
        }
    }
    if ($entity==='invoices' && (float)$data['amount']<=0) {
        fail(422,'Invoice amount must be greater than zero.');
    }
    if (in_array($entity,['gallery','teachers','leaders','slides'],true) && !empty($data['published'])
        && preg_match('~^api/index\.php\?route=files/([0-9]+)$~D',$data['image_url']??'',$match)) {
        $image=one('SELECT is_public,mime_type FROM uploads WHERE id=?',[(int)$match[1]]);
        if (!$image || !$image['is_public'] || !str_starts_with($image['mime_type'],'image/')) {
            fail(422,'Published images must use a public image upload.');
        }
    }
    if ($entity==='resources' && !empty($data['published'])) {
        $upload = one('SELECT is_public FROM uploads WHERE id=?',[$data['file_id']]);
        if (!$upload['is_public']) {
            fail(422,'A published resource must use a public school file.');
        }
    }
}

function insertRecord(string $table, array $data): int
{
    $columns = implode(',',array_map(fn($x)=>"`$x`",array_keys($data)));
    query("INSERT INTO `$table` ($columns) VALUES (".implode(',',array_fill(0,count($data),'?')).')',array_values($data));
    return (int) db()->lastInsertId();
}

function updateRecord(string $table, int $id, array $data): void
{
    if (!$data) {
        fail(422,'Provide at least one editable field.');
    }
    query("UPDATE `$table` SET ".implode(',',array_map(fn($x)=>"`$x`=?",array_keys($data))).' WHERE id=?',[...array_values($data),$id]);
}

function resourceEndpoint(string $entity, ?string $identifier, string $method): never
{
    $definition = definitions()[$entity];
    $user = currentUser();
    $isAdmin = ($user['role'] ?? '')==='admin';
    if (!$definition['public'] || $method!=='GET') {
        admin();
    }
    $where=[]; $params=[];
    // The website must show the same published records even in an admin session.
    $publicView = !$isAdmin || ($_GET['scope'] ?? '') === 'public';
    if ($publicView && isset($definition['publish'])) {
        $field=$definition['publish'];
        $where[]="`$field`=?";
        $params[]=$field==='status'?'published':1;
    }
    if ($entity==='notices' && $publicView) {
        $where[]='published_at<=CURDATE()';
    }
    if ($method==='GET') {
        if ($identifier!==null) {
            if (!ctype_digit($identifier) && $entity!=='pages') {
                fail(404,'The record was not found.');
            }
            $where[]=($entity==='pages'&&!ctype_digit($identifier)?'slug':'id').'=?';
            $params[]=$identifier;
        }
        $filterFields=array_intersect(['type','kind','status','class_id','student_id','exam_id','session_year','department','shift','medium','term','date'],array_keys($definition['fields']));
        foreach ($filterFields as $filter) {
            if (isset($_GET[$filter]) && $_GET[$filter]!=='') {
                $where[]="`$filter`=?"; $params[]=$_GET[$filter];
            }
        }
        if (!empty($_GET['q'])) {
            $field=isset($definition['fields']['title'])?'title':(isset($definition['fields']['name'])?'name':null);
            if ($field) {$where[]="`$field` LIKE ?";$params[]='%'.substr((string)$_GET['q'],0,150).'%';}
        }
        $clause=$where?' WHERE '.implode(' AND ',$where):'';
        if ($identifier!==null) {
            $record=one("SELECT * FROM `$entity`$clause",$params);
            if (!$record) {fail(404,'The record was not found.');}
            if ($entity==='students') {$record['email']=one('SELECT email FROM users WHERE id=?',[$record['user_id']])['email'];}
            ok($record);
        }
        $page=max(1,min(100000,(int)($_GET['page']??1)));
        $limit=max(1,min(100,(int)($_GET['limit']??25)));
        $total=(int)one("SELECT COUNT(*) AS n FROM `$entity`$clause",$params)['n'];
        $order=in_array($entity,['leaders','slides'],true)?'sort_order,id':($entity==='notices'?'published_at DESC,id DESC':'id DESC');
        $list=rows("SELECT * FROM `$entity`$clause ORDER BY $order LIMIT $limit OFFSET ".(($page-1)*$limit),$params);
        if ($entity==='students') {
            foreach ($list as &$record) {$record['email']=one('SELECT email FROM users WHERE id=?',[$record['user_id']])['email'];}
        }
        ok($list,200,['meta'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]]);
    }
    if ($identifier!==null && !ctype_digit($identifier)) {
        fail(404,'Use a numeric record ID.');
    }
    $id=$identifier===null?null:(int)$identifier;
    if ($method==='DELETE') {
        if (!$id) {fail(405,'A record ID is required.');}
        $existing=recordOr404($entity,$id);
        db()->beginTransaction();
        query("DELETE FROM `$entity` WHERE id=?",[$id]);
        if ($entity==='students') {query('DELETE FROM users WHERE id=?',[$existing['user_id']]);}
        audit('delete',$entity,$id);
        db()->commit();
        ok(['id'=>$id,'deleted'=>true]);
    }
    if (!in_array($method,['POST','PATCH','PUT'],true) || ($method==='POST'&&$id) || ($method!=='POST'&&!$id)) {
        fail(405,'Use GET/POST on the collection, or GET/PATCH/PUT/DELETE with an ID.');
    }
    $data=body(); $email=null; $password=null;
    if ($entity==='students') {
        if ($method==='POST' || array_key_exists('email',$data)) {$email=emailValue($data['email']??null);}
        if ($method==='POST' || array_key_exists('password',$data)) {$password=passwordValue($data['password']??null);}
        unset($data['email'],$data['password']);
    }
    $existing=$id?recordOr404($entity,$id):[];
    if ($entity==='invoices' && $id && one('SELECT id FROM payments WHERE invoice_id=? LIMIT 1',[$id])) {
        fail(409,'An invoice with recorded payments cannot be edited.');
    }
    $clean=validateData($definition['fields'],$data,$method==='PATCH');
    $complete=$clean+$existing;
    validateRelations($entity,$complete);
    db()->beginTransaction();
    if ($method==='POST') {
        if ($entity==='students') {
            $clean['user_id']=insertRecord('users',['name'=>$clean['name'],'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>'student','active'=>$clean['active']]);
        }
        $id=insertRecord($entity,$clean);
    } else {
        updateRecord($entity,$id,$clean);
        if ($entity==='students') {
            $account=['name'=>$complete['name'],'active'=>$complete['active']];
            if ($email!==null) {$account['email']=$email;}
            if ($password!==null) {$account['password_hash']=password_hash($password,PASSWORD_DEFAULT);query('DELETE FROM api_tokens WHERE user_id=?',[$existing['user_id']]);}
            updateRecord('users',(int)$existing['user_id'],$account);
            if (!$complete['active']) { query('DELETE FROM api_tokens WHERE user_id=?',[$existing['user_id']]); }
        }
    }
    audit($method==='POST'?'create':'update',$entity,$id);
    db()->commit();
    ok(recordOr404($entity,$id),$method==='POST'?201:200);
}
