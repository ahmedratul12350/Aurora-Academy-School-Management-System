<?php
declare(strict_types=1);

// The caller owns the transaction. Lock the school settings row to serialize repeat runs.
function populateSchoolSamples(): void
{
    $pdo = db();
    if (!$pdo->inTransaction()) { throw new LogicException('A seed transaction is required.'); }
    if (!one('SELECT id FROM settings WHERE id=1 FOR UPDATE')) { throw new RuntimeException('Install school settings first.'); }
    if (one("SELECT id FROM audit_events WHERE action='sample_seed_v1' LIMIT 1")) { return; }

    $today = date('Y-m-d');
    $year = (int)date('Y');
    $class = one("SELECT id FROM classes WHERE name='Six'") ?? one('SELECT id FROM classes ORDER BY id LIMIT 1');
    if (!$class) { throw new RuntimeException('Install the school classes first.'); }
    $classId = $class['id'];
    $owner = one("SELECT id FROM users WHERE role='admin' AND active=1 ORDER BY id LIMIT 1");
    if (!$owner) { throw new RuntimeException('Create your administrator before populating the school.'); }
    $staff = $owner['id'];
    $sampleUser = static function(string $name, string $email, string $role): int {
        return insertRecord('users',['name'=>$name,'email'=>$email.'@example.invalid','role'=>$role,
            'password_hash'=>password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'active'=>0]);
    };
    $program = insertRecord('programs',['class_id'=>$classId,'department'=>'Sample academic program','session_year'=>$year,
        'shift'=>'Morning','medium'=>'Bangla','residence'=>'Non-residential','application_fee'=>100,
        'opens_on'=>$today,'closes_on'=>date('Y-m-d',strtotime('+30 days')),'active'=>0]);
    $applicant=$sampleUser('Sample Applicant','sample.applicant','applicant');
    insertRecord('applications',['reference'=>'SAMPLE-ADMISSION-01','user_id'=>$applicant,'program_id'=>$program,
        'student_name'=>'Sample Applicant','dob'=>($year-12).'-05-14','guardian_name'=>'Sample Guardian',
        'phone'=>'00000000000','email'=>'sample.applicant@example.invalid','address'=>'Sample address','status'=>'pending']);
    $exam=insertRecord('exams',['name'=>'Sample mathematics assessment','session_year'=>$year,'class_id'=>$classId,'published'=>1]);
    foreach (['Asha','Rafi','Nila'] as $i=>$first) {
        $name='Sample · '.$first;
        $user=$sampleUser($name,'sample.student.'.($i+1),'student');
        $student=insertRecord('students',['user_id'=>$user,'student_id'=>'SAMPLE-0'.($i+1),'name'=>$name,
            'class_id'=>$classId,'section'=>'A','shift'=>'Morning','medium'=>'Bangla','active'=>0]);
        foreach ([0,1,2] as $day) {
            insertRecord('attendance',['student_id'=>$student,'date'=>date('Y-m-d',strtotime("-$day days")),
                'status'=>['present','late','absent'][($i+$day)%3],'note'=>'Sample attendance']);
        }
        insertRecord('results',['exam_id'=>$exam,'student_id'=>$student,'subject'=>'Mathematics','full_marks'=>100,'marks'=>[84,76,92][$i]]);
        $invoice=insertRecord('invoices',['student_id'=>$student,'title'=>'Sample learning materials','amount'=>300,'due_date'=>$today,
            'status'=>['paid','partial','unpaid'][$i]]);
        if ($i<2) {
            insertRecord('payments',['invoice_id'=>$invoice,'amount'=>$i===0?300:100,'method'=>'Sample entry',
                'reference'=>'SAMPLE-RECEIPT-'.($i+1),'received_at'=>$today,'recorded_by'=>$staff]);
        }
    }
    $materials=[
        'weekly-syllabus'=>'Week one: model halves and quarters using a folded strip of paper.',
        'question'=>'Compare 2/3 and 3/5. Show your work using a common denominator.',
        'answer'=>'2/3 = 10/15 and 3/5 = 9/15, so 2/3 is greater than 3/5.',
        'syllabus'=>'Fractions unit: numerators, denominators, equivalent fractions and comparisons.'
    ];
    foreach ($materials as $type=>$body) {
        $filename='sample-fractions-'.$type.'.txt';
        $path=ROOT.'/storage/private/'.$filename;
        if (!is_file($path) || trim(file_get_contents($path))!==$body) { throw new RuntimeException('Missing sample material: '.$filename); }
        $file=insertRecord('uploads',['original_name'=>$filename,'stored_name'=>$filename,'mime_type'=>'text/plain',
            'size_bytes'=>filesize($path),'is_public'=>1,'uploaded_by'=>$staff]);
        insertRecord('resources',['title'=>'Sample fractions '.str_replace('-',' ',$type),'type'=>$type,'class_id'=>$classId,
            'department'=>'General','session_year'=>$year,'week_no'=>1,'file_id'=>$file,'published'=>1]);
    }
    foreach (['class','exam'] as $type) {
        insertRecord('routines',['type'=>$type,'class_id'=>$classId,'department'=>'General','session_year'=>$year,'term'=>'Sample term',
            'shift'=>'Morning','medium'=>'Bangla','day_of_week'=>$type==='class'?'Sunday':null,'date'=>$type==='exam'?$today:null,
            'subject'=>'Sample mathematics','start_time'=>'09:00','end_time'=>'09:45','published'=>1]);
    }
    insertRecord('lessons',['title'=>'Sample lesson · Numerators and denominators','class_id'=>$classId,
        'subject'=>'Mathematics','youtube_id'=>'3XOt1fjWKi8','published'=>1]);
    $pages=[
        'labs'=>'নমুনা পাঠ: অণুবীক্ষণ যন্ত্রের অংশ চিহ্নিত করুন এবং পর্যবেক্ষণ লিখুন।',
        'library'=>'নমুনা পাঠাভ্যাস: একটি গল্প বেছে নিয়ে তার চরিত্র ও কাহিনি নিয়ে আলোচনা করুন।',
        'fees'=>'নমুনা হিসাব: শিক্ষাসামগ্রীর জন্য ৩০০ টাকার একটি উদাহরণ ইনভয়েস রয়েছে।'
    ];
    foreach ($pages as $slug=>$body) {
        query("UPDATE pages SET body=? WHERE slug=? AND (body IS NULL OR body='')",[$body,$slug]);
    }
    foreach (['notice'=>'গণিত অনুশীলনের পাতা','news'=>'পাঠাগারে বই পড়ার অনুশীলন'] as $kind=>$title) {
        insertRecord('notices',['kind'=>$kind,'title'=>'নমুনা · '.$title,'body'=>'এটি শিক্ষার্থীদের জন্য একটি নমুনা প্রকাশনা।',
            'category'=>'নমুনা','published_at'=>$today,'status'=>'published']);
    }
    insertRecord('messages',['name'=>'Sample Guardian','email'=>'sample.guardian@example.invalid','subject'=>'Sample timetable enquiry',
        'body'=>'Where can I find the weekly class timetable?','status'=>'unread']);
    // An expired token for a disabled sample account and an aged synthetic attempt exercise history tables.
    insertRecord('api_tokens',['user_id'=>$applicant,'token_hash'=>hash('sha256',random_bytes(32)),'expires_at'=>'2001-01-02 00:00:00','created_at'=>'2001-01-01 00:00:00']);
    insertRecord('login_attempts',['attempt_key'=>hash('sha256',random_bytes(32)),'created_at'=>'2001-01-01 00:00:00']);
    insertRecord('audit_events',['user_id'=>$staff,'action'=>'sample_seed_v1','entity'=>'sample_dataset','entity_id'=>null]);
}
