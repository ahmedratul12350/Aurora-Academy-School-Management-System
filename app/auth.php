<?php
declare(strict_types=1);

function authEndpoint(string $action, string $method): never
{
    if ($action==='csrf' && $method==='GET') {ok(['csrf_token'=>csrfToken()]);}
    if ($action==='me' && $method==='GET') {ok(publicUser(currentUser(true)));}
    if ($action==='register' && $method==='POST') {
        $data=body();
        $data=validateData([
            'name'=>['type'=>'text','max'=>150,'required'=>true],
            'email'=>['type'=>'email','required'=>true],
            'password'=>['type'=>'text','max'=>72,'required'=>true],
        ],$data);
        $password=passwordValue($data['password']);
        if (one('SELECT id FROM users WHERE email=?',[$data['email']])) {fail(409,'This email is already registered.');}
        $id=insertRecord('users',['name'=>$data['name'],'email'=>$data['email'],
            'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>'applicant']);
        ok(['id'=>$id,'name'=>$data['name'],'email'=>$data['email'],'role'=>'applicant'],201);
    }
    if (in_array($action,['login','portal-login','admin-login'],true) && $method==='POST') {
        $data=body();
        $login=textValue($data['email']??$data['student_id']??null,'email',190);
        $password=$data['password']??'';
        if (!is_string($password) || strlen($password)>72) {fail(422,'Invalid password.');}
        $key=hash('sha256',($_SERVER['REMOTE_ADDR']??'').'|'.strtolower($login));
        $attempts=(int)one('SELECT COUNT(*) AS n FROM login_attempts WHERE attempt_key=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$key])['n'];
        if ($attempts>=10) {fail(429,'Too many login attempts. Try again after 15 minutes.');}
        $user=one('SELECT DISTINCT u.* FROM users u LEFT JOIN students s ON s.user_id=u.id WHERE u.email=? OR s.student_id=? LIMIT 1',[$login,$login]);
        if (!$user || !$user['active'] || !password_verify($password,$user['password_hash'])) {
            query('INSERT INTO login_attempts (attempt_key) VALUES (?)',[$key]);
            fail(401,'The email/student ID or password is incorrect.');
        }
        // The endpoint chooses the allowed roles; client-supplied role fields
        // never grant access. Reject before issuing a token or changing cookies.
        if ($action==='portal-login' && !in_array($user['role'],['student','applicant'],true)) {
            fail(403,'This login is for students and admission applicants. Administrators must use Staff sign-in at admin.php.');
        }
        if ($action==='admin-login' && $user['role']!=='admin') {
            fail(403,'Staff sign-in is for administrators. Use the student/applicant login on the school website.');
        }
        query('DELETE FROM login_attempts WHERE attempt_key=?',[$key]);
        query('DELETE FROM api_tokens WHERE expires_at<NOW()');
        if (password_needs_rehash($user['password_hash'],PASSWORD_DEFAULT)) {
            query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$user['id']]);
        }
        $token=bin2hex(random_bytes(32));
        $expires=time()+config('token_hours')*3600;
        insertRecord('api_tokens',['user_id'=>$user['id'],'token_hash'=>hash('sha256',$token),'expires_at'=>date('Y-m-d H:i:s',$expires)]);
        tokenCookie($token,$expires);
        respond(['success'=>true,'access_token'=>$token,'token_type'=>'Bearer',
            'expires_at'=>date(DATE_ATOM,$expires),'user'=>publicUser($user)]);
    }
    if ($action==='logout' && $method==='POST') {
        $user=currentUser(true);
        query('DELETE FROM api_tokens WHERE id=?',[$user['token_id']]);
        tokenCookie('',time()-3600);
        ok(['logged_out'=>true]);
    }
    if ($action==='profile' && $method==='PATCH') {
        $user=currentUser(true);
        $data=validateData(['name'=>['type'=>'text','max'=>150,'required'=>true],
            'email'=>['type'=>'email','required'=>true]],body(),true);
        db()->beginTransaction();
        updateRecord('users',(int)$user['id'],$data);
        if (isset($data['name'])) {query('UPDATE students SET name=? WHERE user_id=?',[$data['name'],$user['id']]);}
        audit('update','profile',(int)$user['id']);
        db()->commit();
        ok(publicUser(recordOr404('users',(int)$user['id'])));
    }
    if ($action==='change-password' && $method==='POST') {
        $user=currentUser(true);$data=body();
        $record=recordOr404('users',(int)$user['id']);
        if (!is_string($data['current_password']??null) || !password_verify($data['current_password'],$record['password_hash'])) {
            fail(422,'The current password is incorrect.');
        }
        $password=passwordValue($data['new_password']??null);
        query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$user['id']]);
        query('DELETE FROM api_tokens WHERE user_id=? AND id<>?',[$user['id'],$user['token_id']]);
        audit('change_password','users',(int)$user['id']);
        ok(['password_changed'=>true]);
    }
    fail(404,'Authentication endpoint not found.');
}
