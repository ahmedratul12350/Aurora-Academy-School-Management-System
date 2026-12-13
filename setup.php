<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';

if (config('production')) {http_response_code(404);exit;}
$local=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true);
if (!$local) {http_response_code(403);exit('Run the installer from localhost.');}
require ROOT.'/app/install.php';
$error='';
$state='unavailable';
try {
    $state=installationState();
    if ($_SERVER['REQUEST_METHOD']==='POST' && in_array($state,['new','upgrade'],true)) {
        $csrf=csrfToken();
        if (!is_string($_POST['csrf']??null) || !hash_equals($csrf,$_POST['csrf'])) {
            throw new InvalidArgumentException('Refresh the page and try again.');
        }
        $administrator=null;
        if ($state==='new') {
            $name=trim($_POST['name']??'');
            $email=strtolower(trim($_POST['email']??''));
            $password=$_POST['password']??'';
            if ($name==='' || strlen($name)>150 || strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Enter an administrator name and a valid email.');
            }
            if (strlen($password)<8 || strlen($password)>72 || $password!==($_POST['confirm_password']??'')) {
                throw new InvalidArgumentException('Enter matching passwords of 8–72 bytes.');
            }
            $administrator=compact('name','email','password');
        }
        installSchool($administrator,true);
        $state='ready';
    }
} catch (InvalidArgumentException $e) {
    $error=$e->getMessage();
} catch (Throwable $e) {
    error_log('School installer: '.$e->getMessage());
    $error='Check that MySQL is running and that the configured database account has installation privileges.';
}
$csrf=csrfToken();
function h(string $text): string {return htmlspecialchars($text,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>School setup</title><link rel="stylesheet" href="assets/style.css"></head>
<body><main class="wrap" style="max-width:650px;padding:45px 0"><section class="panel" style="padding:30px"><h1><?=h(config('school')['label'])?> · School setup</h1>
<p>Parent registry <code><?=h(config('parent_db_name'))?></code> → child database <code><?=h(config('db_name'))?></code></p>
<?php if ($error): ?><p class="inline-error" role="alert"><?=h($error)?></p><?php endif; ?>
<?php if ($state==='ready'): ?>
<p>Your school is ready.</p><div class="form-actions"><a class="btn" href="./">Open school website</a> <a class="btn outline" href="admin.php">Open staff sign-in</a></div>
<?php elseif ($state==='upgrade'): ?>
<p>Link this installation to the parent registry and apply any pending school schema updates. Your current accounts, notices and uploads are preserved.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><button class="btn">Upgrade this school</button></form>
<?php elseif ($state==='new'): ?>
<p>Create this school's database tables and first administrator. Use this school's URL whenever you sign in.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><div class="form-grid"><label class="field wide"><span>Administrator name</span><input name="name" required maxlength="150" autocomplete="name"></label><label class="field wide"><span>Administrator email</span><input name="email" type="email" required maxlength="190" autocomplete="username"></label><label class="field"><span>Password</span><input name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label><label class="field"><span>Confirm password</span><input name="confirm_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label></div><div class="form-actions"><button class="btn" type="submit">Create database &amp; administrator</button></div></form>
<?php endif; ?></section></main></body></html>
