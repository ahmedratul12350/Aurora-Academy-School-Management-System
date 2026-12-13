<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
require ROOT.'/app/resources.php';
require ROOT.'/app/auth.php';
require ROOT.'/app/workflows.php';
require ROOT.'/app/website.php';

try {
    foreach ($_GET as $value) { if (is_array($value)) { fail(400,'Query parameters must be scalar values.'); } }
    $method=$_SERVER['REQUEST_METHOD'];
    if ($method==='OPTIONS') {header('Allow: GET, POST, PUT, PATCH, DELETE, OPTIONS');http_response_code(204);exit;}
    if (!in_array($method,['GET','POST','PUT','PATCH','DELETE'],true)) {fail(405,'Method not allowed.');}
    $path=trim((string)($_GET['route']??$_SERVER['PATH_INFO']??''),'/');
    $parts=$path===''?[]:explode('/',$path);
    if (count($parts)>2) {fail(404,'Endpoint not found.');}
    [$entity,$identifier]=[$parts[0]??'health',$parts[1]??null];
    if ($method!=='GET') {mutationGuard();}
    if ($entity==='health' && $method==='GET') {
        db();$installed=(int)one("SELECT COUNT(*) AS n FROM users WHERE role='admin'")['n']>0;
        ok(['application'=>one('SELECT name_en FROM settings WHERE id=1')['name_en']??config('school')['label'],'school_key'=>config('school')['key'],'version'=>'5.0.0','database_architecture'=>'parent-registry/child-school','registry_connected'=>true,'database_connected'=>true,'installed'=>$installed,'server_time'=>date(DATE_ATOM)]);
    }
    if ($entity==='auth') {authEndpoint($identifier??'',$method);}
    if ($entity==='site' && $method==='GET') {siteEndpoint();}
    if ($entity==='website' && $method==='GET') {websiteEndpoint($identifier??'');}
    if ($entity==='feedback') {feedbackEndpoint($identifier,$method);}
    if ($entity==='settings' && $identifier===null) {settingsEndpoint($method);}
    if ($entity==='applications') {applicationEndpoint($identifier,$method);}
    if ($entity==='messages') {messageEndpoint($identifier,$method);}
    if ($entity==='payments') {paymentEndpoint($identifier,$method);}
    if ($entity==='files') {uploadEndpoint($identifier,$method);}
    if ($entity==='me' && $method==='GET') {meEndpoint($identifier??'dashboard');}
    if ($entity==='dashboard' && $method==='GET') {dashboardEndpoint();}
    if ($entity==='audit' && $method==='GET') {admin();ok(rows('SELECT a.*,u.name AS user_name FROM audit_events a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 100'));}
    if (array_key_exists($entity,definitions())) {resourceEndpoint($entity,$identifier,$method);}
    fail(404,'Endpoint not found.');
} catch (PDOException $error) {
    try {if (db()->inTransaction()) {db()->rollBack();}} catch (Throwable) {}
    error_log('School database error: '.$error->getMessage());
    if ($error->getCode()==='23000') {fail(409,'This record duplicates an existing value or is linked to another record. Remove dependent records first.');}
    if ($error->getCode()==='42S02' || str_contains($error->getMessage(),'Unknown database')) {fail(503,'Database setup is incomplete. Open setup.php and check config.php.');}
    fail(503,'The database request failed. Check MySQL and config.php; details were written to the PHP error log.');
} catch (Throwable $error) {
    try {if (db()->inTransaction()) {db()->rollBack();}} catch (Throwable) {}
    error_log('School application error: '.$error->getMessage());
    fail(500,'The server could not complete this request. Check the PHP error log.');
}
