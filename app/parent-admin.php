<?php
declare(strict_types=1);

function parentSession(): void
{
    $path = ROOT.'/storage/parent/sessions';
    if (!is_dir($path) && !mkdir($path,0700,true) && !is_dir($path)) {
        throw new RuntimeException('Parent session storage is unavailable.');
    }
    session_save_path($path);
    session_name('parent_registry_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>projectPath(),'httponly'=>true,
        'secure'=>config('production') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'samesite'=>'Strict']);
    ini_set('session.use_strict_mode','1');
    session_start();
    $_SESSION['parent_csrf'] ??= bin2hex(random_bytes(32));
}

function parentAdministrator(): ?array
{
    $id = $_SESSION['parent_admin_id'] ?? null;
    if (!$id || ($_SESSION['parent_expires'] ?? 0) < time()) {
        unset($_SESSION['parent_admin_id']);
        return null;
    }
    return registryQuery('SELECT id,name,email FROM admins WHERE id=? AND active=1', [$id])->fetch() ?: null;
}

function parentText(mixed $value, int $max = 190): string
{
    if (!is_string($value) || trim($value) === '' || preg_match_all('/./us', trim($value)) > $max) {
        throw new InvalidArgumentException('Complete every field using the indicated length limits.');
    }
    return trim($value);
}

function parentCredentials(array $input): array
{
    $name = parentText($input['name'] ?? '',150);
    $email = strtolower(parentText($input['email'] ?? ''));
    $password = $input['password'] ?? '';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !is_string($password)
        || strlen($password)<12 || strlen($password)>72 || $password!==($input['confirm_password'] ?? '')) {
        throw new InvalidArgumentException('Use a valid email and matching passwords of 12–72 bytes.');
    }
    return compact('name','email','password');
}

function parentLogin(string $email, string $password): void
{
    $key = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '').'|'.strtolower($email));
    registryQuery('DELETE FROM parent_login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
    $attempts = registryQuery('SELECT COUNT(*) FROM parent_login_attempts WHERE attempt_key=? AND created_at>NOW()-INTERVAL 15 MINUTE', [$key])->fetchColumn();
    if ($attempts >= 8) { throw new InvalidArgumentException('Too many attempts. Try again in 15 minutes.'); }
    $admin = registryQuery('SELECT * FROM admins WHERE email=? AND active=1', [strtolower($email)])->fetch();
    if (!$admin || !password_verify($password,$admin['password_hash'])) {
        registryQuery('INSERT INTO parent_login_attempts (attempt_key) VALUES (?)', [$key]);
        throw new InvalidArgumentException('Email or password is incorrect.');
    }
    registryQuery('DELETE FROM parent_login_attempts WHERE attempt_key=?', [$key]);
    session_regenerate_id(true);
    $_SESSION['parent_admin_id'] = (int)$admin['id'];
    $_SESSION['parent_expires'] = time()+config('token_hours')*3600;
    $_SESSION['parent_csrf'] = bin2hex(random_bytes(32));
}

function parentMutation(string $action, array $input, int $adminId): void
{
    $pdo = registryDb();
    $pdo->beginTransaction();
    try {
        switch ($action) {
            case 'add_parent':
                registryQuery('INSERT INTO parents (name) VALUES (?)', [parentText($input['name'] ?? '')]);
                $detail = 'Parent organization '.(int)$pdo->lastInsertId();
                break;
            case 'add_school':
                $parentId = filter_var($input['parent_id'] ?? null,FILTER_VALIDATE_INT);
                if (!$parentId || !registryQuery('SELECT id FROM parents WHERE id=? AND active=1',[$parentId])->fetch()) {
                    throw new InvalidArgumentException('Choose an active parent organization.');
                }
                $key = parentText($input['school_key'] ?? '',50);
                $id = registerSchool($parentId,$key,[
                    'label'=>parentText($input['name'] ?? ''),'database'=>parentText($input['database'] ?? '',64),
                    'storage'=>'storage/tenants/'.$key,'seed'=>'generic.sql','branding_seed'=>'generic-branding.sql','campus_seed'=>null]);
                registryAddDomain($id,parentText($input['hostname'] ?? '',253),!empty($input['local_only']));
                $detail = 'Registered school '.$id.'; open its setup.php to initialize its child database.';
                break;
            case 'add_domain':
                $id = (int)($input['school_id'] ?? 0);
                registryAddDomain($id,parentText($input['hostname'] ?? '',253),!empty($input['local_only']));
                $detail = 'Added domain to school '.$id;
                break;
            case 'toggle_school':
            case 'toggle_parent':
            case 'toggle_domain':
                $table = ['toggle_school'=>'schools','toggle_parent'=>'parents','toggle_domain'=>'school_domains'][$action];
                $id = (int)($input['id'] ?? 0);
                registryQuery("UPDATE `$table` SET active=1-active WHERE id=?",[$id]);
                $detail = $table.' status changed for '.$id;
                break;
            case 'rename_school':
                $id = (int)($input['id'] ?? 0);
                registryQuery('UPDATE schools SET name=? WHERE id=?',[parentText($input['name'] ?? ''),$id]);
                $detail = 'Registry label updated for school '.$id;
                break;
            default: throw new InvalidArgumentException('Unknown action.');
        }
        registryQuery('INSERT INTO registry_events (admin_id,action,detail) VALUES (?,?,?)',[$adminId,$action,$detail]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}
