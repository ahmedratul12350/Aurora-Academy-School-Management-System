<?php
declare(strict_types=1);

function websiteTable(string $table): bool
{
    static $tables;
    $tables ??= array_flip(query("SELECT TABLE_NAME FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND LEFT(TABLE_NAME,5)='_web_'")->fetchAll(PDO::FETCH_COLUMN));
    return isset($tables[$table]);
}

function websiteIdentity(array $school): array
{
    $master = registryDatabaseName(config('web_master_db') ?: config('parent_db_name'));
    if (!registryQuery("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME='school_info'",
        [$master])->fetchColumn()) { return $school; }
    try {
        $row = registryQuery("SELECT school_id, school_full_name, school_short_name, address
            FROM `$master`.school_info WHERE dbname=? AND status=1 ORDER BY id DESC LIMIT 1",
            [config('db_name')])->fetch() ?: [];
    } catch (PDOException $error) {
        if (!in_array($error->errorInfo[1] ?? null,[1049,1146],true)) { throw $error; }
        $row = [];
    }
    foreach (['school_full_name'=>'name_en','school_id'=>'school_code','address'=>'address','school_short_name'=>'short_name'] as $column=>$field) {
        if (!empty($row[$column])) { $school[$field] = websiteText($row[$column]); }
    }
    return $school;
}

function websiteText(?string $value): string
{
    $value = preg_replace('~<(script|style)\b[^>]*>.*?</\1\s*>~is','',(string)$value);
    $value = preg_replace('~<(?:br\b[^>]*|/(?:p|div|li|h[1-6]|tr))\s*>~i',"\n",$value);
    return trim(html_entity_decode(strip_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8'));
}

function websiteUrl(?string $value): ?string
{
    $value = trim((string)$value);
    if ($value==='' || preg_match('/[\x00-\x20\x7f\\\\]/',$value)) { return null; }
    if (preg_match('~^https?://~i',$value)) { return filter_var($value,FILTER_VALIDATE_URL) ?: null; }
    if (preg_match('~^(?://|[a-z][a-z0-9+.-]*:)~i',$value)
        || preg_match('~(?:^|/)\.\.(?:/|$)~',rawurldecode(parse_url($value,PHP_URL_PATH) ?: ''))) { return null; }
    $base = rtrim(config('web_asset_base'),'/');
    return preg_match('~^https?://~i',$base) && filter_var($base,FILTER_VALIDATE_URL)
        ? $base.'/'.ltrim($value,'/') : $value;
}

function websiteYouTube(?string $value): ?string
{
    $value = trim((string)$value);
    if (preg_match('/^[\w-]{11}$/D',$value)) { return $value; }
    $url = parse_url($value) ?: [];
    $host = strtolower($url['host'] ?? '');
    $path = explode('/',trim($url['path'] ?? '','/'));
    if ($host==='youtu.be') { $value = $path[0]; }
    elseif (in_array($host,['youtube.com','www.youtube.com','m.youtube.com','www.youtube-nocookie.com'],true)) {
        parse_str($url['query'] ?? '',$params);
        $value = in_array($path[0],['embed','shorts'],true) ? ($path[1] ?? '') : ($params['v'] ?? '');
    }
    return is_string($value) && preg_match('/^[\w-]{11}$/D',$value) ? $value : null;
}

function websiteRecord(array $row): array
{
    foreach (['title','body','name','caption','designation','about_title','about_content','subtitle'] as $field) {
        if (array_key_exists($field,$row)) { $row[$field] = websiteText($row[$field]); }
    }
    if (array_key_exists('video_id',$row)) {
        $row['youtube_id'] = websiteYouTube($row['video_id']) ?: websiteYouTube($row['video_url']);
        if ($row['youtube_id']) { $row['video_url'] = 'https://www.youtube.com/watch?v='.$row['youtube_id']; }
        unset($row['video_id']);
    }
    foreach (['file_url','image_url','facebook','twitter','google','youtube','video_url'] as $field) {
        if (array_key_exists($field,$row)) { $row[$field] = websiteUrl($row[$field]); }
    }
    if (isset($row['published_at'])) { $row['published_at'] = substr($row['published_at'],0,10); }
    if (array_key_exists('file_url',$row) && !$row['file_url'] && isset($row['thumbnail_url'])) {
        $row['file_url'] = websiteUrl($row['thumbnail_url']);
    }
    unset($row['thumbnail_url']);
    if (($row['title'] ?? null)==='' && !empty($row['body'])) {
        $row['title'] = mb_strimwidth($row['body'],0,100,'…','UTF-8');
    }
    return $row;
}

function websiteSources(string $section): array
{
    $active = "LOWER(TRIM(_status)) IN ('a','activ','active','1','published','y','yes','true')";
    $date = 'COALESCE(_entry_date,_last_update)';
    $image = "COALESCE(NULLIF(_img_path,''),NULLIF(_img_thumbnail,''))";
    $docs = ['syllabus'=>'_web_syllebus_booklists','class-routine'=>'_web_class_routine',
        'exam-routine'=>'_web_exam_routine','academic-calendar'=>'_web_academic_calendar','public-exams'=>'_web_public_exam_result'];
    $legacy = match ($section) {
        'notices' => [['_web_notice_board', "_id id,_title title,_content body,COALESCE(_start_date,$date) published_at,
            COALESCE(NULLIF(_file_path,''),_file_path_thumbnail) file_url,'Notice' category",
            "$active AND (_start_date IS NULL OR _start_date<=NOW()) AND (_end_date IS NULL OR _end_date>=NOW())"]],
        'news' => [['_web_latest_news',"_id id,'' title,_content body,$date published_at,'News' category",$active],
            ['_web_banner_event',"_id id,_img_name title,'' body,$date published_at,'Event' category,$image image_url",
            "$active AND _type='E' AND $image IS NOT NULL"]],
        'gallery' => [['_web_image_gallery',"_id id,_img_name title,_caption caption,$image image_url","$active AND $image IS NOT NULL"]],
        'slides' => [['_web_banner_event',"_id id,_img_name title,$image image_url","$active AND _type='B' AND $image IS NOT NULL"]],
        'leaders' => [['_web_speech',"_id id,_title title,_speech body,_name name,$image image_url,_order sort_order,_type designation_code",$active]],
        'teachers','committee' => [['_web_org_committee',"_id id,COALESCE(NULLIF(_emp_full_name,''),_title) name,
            COALESCE(NULLIF(_job_type,''),_title) designation,_caption body,
            COALESCE(NULLIF(_file_path,''),_file_path_thumbnail) image_url","$active AND _type='".($section==='teachers'?'E':'M')."'"]],
        'syllabus','class-routine','exam-routine','academic-calendar','public-exams' => [[$docs[$section],
            "_id id,_title title,_caption body,_file_path file_url,$date published_at"
            .match ($section) {
                'public-exams'=>',_session subtitle,_file_path_thumbnail thumbnail_url',
                'syllabus'=>'',
                default=>',_file_thumbnail thumbnail_url',
            },$active]],
        'homework' => [['_web_homework_info',"_id id,_hw_desc title,COALESCE(NULLIF(_hw_file_path,''),_hw_file_thumbnail) file_url,
            _class_id class_id,COALESCE(_publish_date,$date) published_at","$active AND (_publish_date IS NULL OR _publish_date<=CURDATE())"]],
        'lessons' => [['_web_video_tutorial_info',"_id id,COALESCE(NULLIF(_vid_tut_title,''),_vid_tut_topic) title,_vid_tut_desc body,
            _vid_tut_youtube_link video_url,_youtube_id video_id,_vid_tut_file_path file_url,_vid_tut_thumbnail_path image_url,
            _class_id class_id,COALESCE(_publish_date,$date) published_at","$active AND (_publish_date IS NULL OR _publish_date<=CURDATE())"]],
        'videos' => [['_web_video_gallery',"_id id,_video_title title,_video_link video_url,NULL video_id,
            _video_link_thumbnail image_url,_caption body",$active]],
        'alerts' => [['_web_alert_content_info','_id id,_title title,_content body,_file_path file_url',
            "$active AND _alert_type='PB' AND (_from_date IS NULL OR _from_date<=CURDATE()) AND (_to_date IS NULL OR _to_date>=CURDATE())"]],
        default => throw new InvalidArgumentException('Unknown website section.'),
    };
    $sources = [];
    foreach ($legacy as [$table,$columns,$where]) {
        if (websiteTable($table)) { $sources[$table==='_web_banner_event' && $section==='news'?'event-':'web-'] = "SELECT $columns FROM `$table` WHERE $where"; }
    }
    if ($section==='notices' || $section==='news') {
        $kind = $section==='notices'?'notice':'news';
        $sources[''] = "SELECT * FROM notices
            WHERE status='published' AND published_at<=CURDATE() AND kind='$kind'";
    }
    if ($section==='gallery') { $sources[''] = 'SELECT id,title,caption,image_url FROM gallery WHERE published=1'; }
    if ($section==='teachers') { $sources[''] = 'SELECT id,name,designation,department,image_url FROM teachers WHERE published=1'; }
    return $sources;
}

function websiteCollection(string $section, int $page, int $limit, array $filters = [], ?string $id = null): array
{
    $sources = [];
    $records = [];
    $total = 0;
    $order = match ($section) {
        'leaders'=>'sort_order,id',
        'notices','news','syllabus','class-routine','exam-routine','academic-calendar',
        'public-exams','homework','lessons'=>'published_at DESC,id DESC',
        default=>'id DESC',
    };
    $offset = ($page-1)*$limit;
    foreach (websiteSources($section) as $prefix=>$sql) {
        $where = []; $params = [];
        if ($id!==null) {
            if (!preg_match('/^(web-|event-)?([1-9][0-9]*)$/D',$id,$parts) || $prefix!==$parts[1]) { continue; }
            $where[] = 'id=?'; $params[] = $parts[2];
        }
        if (($filters['q'] ?? '')!=='' && in_array($section,['notices','news','teachers'],true)) {
            $field = match ($section) { 'teachers'=>'name','news'=>"CONCAT_WS(' ',title,body)",default=>'title' };
            $where[] = "CONVERT($field USING utf8mb4) LIKE ?";
            $params[] = '%'.mb_substr((string)$filters['q'],0,150,'UTF-8').'%';
        }
        if (!empty($filters['class_id']) && in_array($section,['homework','lessons'],true)) {
            $where[] = 'class_id=?'; $params[] = $filters['class_id'];
        }
        $from = " FROM ($sql) records".($where?' WHERE '.implode(' AND ',$where):'');
        $count = (int)query('SELECT COUNT(*)'.$from,$params)->fetchColumn();
        $total += $count;
        if ($count) { $sources[$prefix] = [$from,$params,$count,$where?' AND ':' WHERE ']; }
    }
    if (count($sources)>1 && in_array($section,['notices','news'],true) && $id===null) {
        // Page through a lightweight union of identifiers and dates, then load only selected records.
        $ids = []; $params = [];
        foreach ($sources as $prefix=>[$from,$values]) {
            $ids[] = "SELECT id, published_at, '$prefix' source".$from;
            array_push($params,...$values);
        }
        $pageIds = rows('SELECT id,source FROM ('.implode(' UNION ALL ',$ids).")
            ordered ORDER BY published_at DESC,id DESC,source LIMIT $limit OFFSET $offset",$params);
        foreach ($pageIds as $row) {
            $prefix = $row['source'];
            [$from,$params,,$condition] = $sources[$prefix];
            $record = one('SELECT *'.$from.$condition.'id=?',[...$params,$row['id']]);
            if ($record) { $records[] = websiteCollectionRow($record,$prefix); }
        }
    } else {
        // For non-chronological collections, school-table records are listed before portal records.
        foreach ($sources as $prefix=>[$from,$params,$count]) {
            if ($offset >= $count) { $offset -= $count; continue; }
            $remaining = $limit-count($records);
            foreach (rows('SELECT *'.$from." ORDER BY $order LIMIT $remaining OFFSET $offset",$params) as $row) {
                $records[] = websiteCollectionRow($row,$prefix);
            }
            if (count($records)===$limit) { break; }
            $offset = 0;
        }
    }
    return ['records'=>$records,'meta'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]];
}

function websiteCollectionRow(array $row, string $prefix): array
{
    if ($prefix==='') { return $row; }
    $row['id'] = $prefix.$row['id'];
    return websiteRecord($row);
}

function websiteSection(string $section, int $limit = 5): array
{
    return websiteCollection($section,1,$limit)['records'];
}

function websitePage(string $id): ?array
{
    if (!ctype_digit($id) || !websiteTable('_web_single_page_content') || !websiteTable('_web_menu_info')) { return null; }
    $row = one("SELECT p._id id,p._title title,p._content body,p._page_type page_type,p._banner banner
        FROM _web_menu_info m JOIN _web_single_page_content p
        ON p._id=m.content_id OR (m.content_id=0 AND p._menu_id=m.menu_id)
        WHERE m.menu_id=? AND m.type=0 AND COALESCE(m.valid,1)=1
        AND LOWER(TRIM(COALESCE(m.active_flag,'a'))) IN ('a','active','1','y','yes')
        AND LOWER(TRIM(p._status)) IN ('a','activ','active','1','published') ORDER BY p._id DESC LIMIT 1",[$id]);
    if (!$row) { return null; }
    if (strtoupper((string)$row['page_type'])==='PD') {
        $row['file_url'] = trim((string)$row['body']) ?: $row['banner']; $row['body'] = '';
    } else { $row['image_url'] = $row['banner']; }
    unset($row['banner'],$row['page_type']);
    return websiteRecord($row);
}

function websiteMenus(): array
{
    if (!websiteTable('_web_menu_info')) { return []; }
    $hasPage = websiteTable('_web_single_page_content') ? "EXISTS (
        SELECT 1 FROM _web_single_page_content p
        WHERE (p._id=m.content_id OR (m.content_id=0 AND p._menu_id=m.menu_id))
        AND LOWER(TRIM(p._status)) IN ('a','activ','active','1','published'))" : '0';
    $menus = rows("SELECT menu_id id,menu_name title,parent_id,menu_link link,$hasPage AS has_page
        FROM _web_menu_info m WHERE type=0 AND COALESCE(valid,1)=1
        AND LOWER(TRIM(COALESCE(active_flag,'a'))) IN ('a','active','1','y','yes')
        AND LOWER(TRIM(COALESCE(show_in_menu,'y'))) IN ('a','active','1','yes','y','true')
        ORDER BY COALESCE(menu_order,menu_order_no),menu_id LIMIT 150");
    foreach ($menus as &$menu) {
        $menu['title'] = websiteText($menu['title']);
        $legacyPage = parse_url((string)$menu['link'],PHP_URL_QUERY);
        parse_str(is_string($legacyPage)?$legacyPage:'',$params);
        $routes = ['all_notice'=>'notices','all_news'=>'news','class_routine'=>'class-routine',
            'exam_routine'=>'exam-routine','syllebus_curriculum'=>'syllabus','online_class_view'=>'online-classes',
            'teachers_list'=>'teachers','picture'=>'gallery','video'=>'videos','student_login'=>'login',
            'online_admission'=>'admission','academic_calendar'=>'academic-calendar','public_exam_result'=>'public-exams',
            'homework'=>'homework'];
        $menu['route'] = is_string($params['page'] ?? null) ? ($routes[$params['page']] ?? null) : null;
        $menu['link'] = preg_match('~^https?://~i',trim((string)$menu['link'])) ? websiteUrl($menu['link']) : null;
    }
    return $menus;
}

function websiteFooter(): ?array
{
    if (!websiteTable('_web_footer_settings')) { return null; }
    $row = one('SELECT _about_title about_title,_about_content about_content,_fb_link facebook,
        _twit_link twitter,_google_link google,_youtube_link youtube FROM _web_footer_settings ORDER BY _id DESC LIMIT 1');
    return $row ? websiteRecord($row) : null;
}

function websiteDesignations(): array
{
    if (!websiteTable('_web_speech_designation')) { return []; }
    $result = [];
    foreach (rows("SELECT _code,_name,_name_bn FROM _web_speech_designation WHERE UPPER(_status)='A' ORDER BY _id") as $item) {
        $result[$item['_code']] = [websiteText($item['_name_bn']),websiteText($item['_name'])];
    }
    return $result;
}

function websiteEndpoint(string $section): never
{
    $id = isset($_GET['id'])?(string)$_GET['id']:null;
    if ($section==='page') {
        $row = websitePage($id ?? '');
        if (!$row) { fail(404,'The page was not found.'); }
        ok($row);
    }
    if (!in_array($section,['notices','news','gallery','teachers','committee','syllabus','class-routine','exam-routine',
        'academic-calendar','public-exams','homework','lessons','videos'],true)) { fail(404,'Website section not found.'); }
    $result = websiteCollection($section,max(1,min(10000,(int)($_GET['page'] ?? 1))),
        max(1,min(100,(int)($_GET['limit'] ?? 25))),$_GET,$id);
    if ($id!==null) {
        if (!$result['records']) { fail(404,'The record was not found.'); }
        ok($result['records'][0]);
    }
    ok($result['records'],200,['meta'=>$result['meta']]);
}

function feedbackEndpoint(?string $identifier, string $method): never
{
    if ($method!=='POST' || $identifier!==null) { admin(); }
    if (!websiteTable('_web_feedback_manager')) {
        if ($method==='GET' && $identifier===null) { ok([],200,['meta'=>['page'=>1,'limit'=>25,'total'=>0,'pages'=>0]]); }
        fail(503,'Upgrade the school database to enable website feedback.');
    }
    if ($method==='POST' && $identifier===null) {
        $key = hash('sha256','feedback|'.($_SERVER['REMOTE_ADDR'] ?? ''));
        $count = query('SELECT COUNT(*) FROM login_attempts WHERE attempt_key=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$key])->fetchColumn();
        if ($count>=20) { fail(429,'Too many messages. Please try again later.'); }
        $data = validateData([
            'name'=>['type'=>'text','max'=>80,'required'=>true],'subject'=>['type'=>'text','max'=>120,'required'=>true],
            'email'=>['type'=>'email','required'=>true],'mobile'=>['type'=>'text','max'=>35],
            'body'=>['type'=>'text','max'=>2000,'required'=>true],
        ],body());
        $mobile = strtr($data['mobile'] ?? '',array_combine(preg_split('//u','০১২৩৪৫৬৭৮৯',-1,PREG_SPLIT_NO_EMPTY),str_split('0123456789')));
        if ($mobile!=='' && (!preg_match('/^\+?[0-9() .-]{5,35}$/D',$mobile) || !preg_match('/\d/',$mobile))) {
            fail(422,'Enter a valid phone number.',['mobile'=>'Use a phone number with 5 to 35 characters.']);
        }
        // The existing latin1 columns can carry UTF-8 byte sequences using a binary transfer.
        // Ordinary Latin-1 is stored natively. The prefix identifies the encoded values on read.
        foreach (['name','subject','body'] as $field) {
            $value = $data[$field];
            $native = @iconv('UTF-8','Windows-1252',$value);
            $data[$field] = $native===false || str_starts_with($value,'~UTF8~') ? '~UTF8~'.$value : $native;
            if ($field!=='body' && strlen($data[$field])>255) {
                fail(422,'Shorten the highlighted field and submit again.',[$field=>'This value is too long for the feedback database.']);
            }
        }
        $user = currentUser();
        query('INSERT INTO login_attempts (attempt_key) VALUES (?)',[$key]);
        query('INSERT INTO _web_feedback_manager (_name,_subject,_email,_mobile,_feedback,_entry_by,_entry_date)
            VALUES (CONVERT(CAST(? AS BINARY) USING latin1),CONVERT(CAST(? AS BINARY) USING latin1),?,?,
                CONVERT(CAST(? AS BINARY) USING latin1),?,NOW())',
            [$data['name'],$data['subject'],$data['email'],$mobile!==''?$mobile:null,$data['body'],$user['id'] ?? null]);
        ok(['id'=>(int)db()->lastInsertId()],201);
    }
    if ($method!=='GET') { fail(405,'Use GET to read feedback.'); }
    $page = max(1,min(100000,(int)($_GET['page'] ?? 1)));
    $limit = max(1,min(100,(int)($_GET['limit'] ?? 25)));
    $offset = ($page-1)*$limit;
    $select = 'SELECT _id id,CAST(_name AS BINARY) name,_email email,_mobile mobile,CAST(_subject AS BINARY) subject,
        CAST(_feedback AS BINARY) body,_entry_date created_at FROM _web_feedback_manager';
    if ($identifier!==null) {
        $record = ctype_digit($identifier) ? one($select.' WHERE _id=?',[$identifier]) : null;
        if (!$record) { fail(404,'Feedback not found.'); }
        ok(decodeFeedback($record));
    }
    $total = (int)query('SELECT COUNT(*) FROM _web_feedback_manager')->fetchColumn();
    ok(array_map('decodeFeedback',rows($select." ORDER BY _id DESC LIMIT $limit OFFSET $offset")),200,
        ['meta'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]]);
}

function decodeFeedback(array $row): array
{
    foreach (['name','subject','body'] as $field) {
        $value = $row[$field];
        if ($value===null) { continue; }
        $decoded = str_starts_with($value,'~UTF8~') ? substr($value,6) : null;
        $row[$field] = $decoded!==null && mb_check_encoding($decoded,'UTF-8') ? $decoded
            : mb_convert_encoding($value,'UTF-8','Windows-1252');
    }
    return $row;
}
