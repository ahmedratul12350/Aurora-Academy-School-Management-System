<?php
declare(strict_types=1);
define('PARENT_CONTEXT', true);
require __DIR__.'/app/bootstrap.php';
$host = requestSchoolHost();
$allowed = array_filter(array_map('trim',explode(',',strtolower((string)config('parent_admin_hosts')))));
if ($host === null || !in_array($host,$allowed,true)) { http_response_code(404); exit('Page not found.'); }
require ROOT.'/app/parent-admin.php';
parentSession();
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true);
$error = '';
$installed = false;
$available = true;
$administrator = null;
try {
    $installed = registryInstalled();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['parent_csrf'],$_POST['csrf'])) {
            throw new InvalidArgumentException('Refresh this page and try again.');
        }
        $action = $_POST['action'] ?? '';
        if (!$installed) {
            if (config('production') || !$local || $action !== 'setup') { throw new InvalidArgumentException('Use the CLI installer to initialize the parent registry.'); }
            installRegistry(parentCredentials($_POST),parentText($_POST['organization'] ?? ''),true);
            parentLogin(strtolower(trim($_POST['email'])),$_POST['password']);
        } elseif ($action === 'login') {
            $password = $_POST['password'] ?? '';
            if (!is_string($password) || strlen($password)>72) { throw new InvalidArgumentException('Email or password is incorrect.'); }
            parentLogin(parentText($_POST['email'] ?? ''),$password);
        } elseif ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
        } else {
            $administrator = parentAdministrator();
            if (!$administrator) { throw new InvalidArgumentException('Sign in as a parent administrator.'); }
            parentMutation((string)$action,$_POST,(int)$administrator['id']);
            $_SESSION['parent_flash'] = 'Registry updated.';
        }
        header('Location: parent.php', true,303); exit;
    }
    if ($installed) { $administrator = parentAdministrator(); }
} catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
catch (PDOException $e) {
    error_log('Parent admin: '.$e->getMessage());
    $error = $e->getCode() === '23000' ? 'This school key, database, storage path or hostname is already registered, or the parent/school does not exist.'
        : 'Check MySQL and the parent database credentials in config.php.';
    $available = $e->getCode() === '23000';
} catch (Throwable $e) { error_log('Parent admin: '.$e->getMessage()); $error='Unable to update the registry. Check the PHP error log.'; }
function h(mixed $value): string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function fields(string $action): void { echo '<input type="hidden" name="csrf" value="'.h($_SESSION['parent_csrf'] ?? '').'"><input type="hidden" name="action" value="'.h($action).'">'; }
$parents = $schools = $domains = $events = [];
if ($administrator && $available) {
    $parents = registryQuery('SELECT * FROM parents ORDER BY id')->fetchAll();
    $schools = registryQuery('SELECT s.*,p.name AS parent_name,p.active AS parent_active,r.database_name,r.installed_at FROM schools s JOIN parents p ON p.id=s.parent_id JOIN school_database_registry r ON r.school_id=s.id ORDER BY s.id')->fetchAll();
    $domains = registryQuery('SELECT d.*,s.name AS school_name FROM school_domains d JOIN schools s ON s.id=d.school_id ORDER BY s.id,d.hostname')->fetchAll();
    $events = registryQuery('SELECT e.*,a.name AS admin_name FROM registry_events e LEFT JOIN admins a ON a.id=e.admin_id ORDER BY e.id DESC LIMIT 20')->fetchAll();
}
$flash = $_SESSION['parent_flash'] ?? ''; unset($_SESSION['parent_flash']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Parent database · School registry</title><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/parent.css"></head><body>
<div class="registry-layout"><aside class="registry-sidebar"><a class="registry-brand" href="parent.php">School network<span>Parent administration</span></a><nav><a href="#overview">Overview</a><a href="#schools">Child schools</a><a href="#domains">Domains</a><a href="#organizations">Parent organizations</a><a href="#activity">Activity</a></nav><p>Parent registry<br><strong><?=h(config('parent_db_name'))?></strong></p><?php if ($administrator): ?><p><?=h($administrator['name'])?></p><form method="post"><?php fields('logout'); ?><button class="btn outline">Sign out</button></form><?php endif; ?></aside>
<main class="registry-main"><header id="overview"><p class="eyebrow">ONE NETWORK · SEPARATE SCHOOL DATA</p><h1>Parent database &amp; child schools</h1><p>Manage the registry that connects each school’s hostname to its own database. School staff sign in on their school’s website.</p></header>
<?php if ($error): ?><p class="inline-error" role="alert"><?=h($error)?></p><?php endif; ?><?php if ($flash): ?><p class="registry-success" role="status"><?=h($flash)?></p><?php endif; ?>
<?php if (!$installed): ?><section class="panel registry-panel"><h2>Set up the parent registry</h2><?php if (config('production') || !$local): ?><p>Run <code>php bin/install-parent.php</code> with the parent database credentials on the server.</p><?php else: ?><p>Create the parent administrator. Existing Shahid and Aurora databases and accounts will be retained.</p><form method="post"><?php fields('setup'); ?><div class="form-grid"><label class="field wide">Parent organization<input name="organization" required maxlength="190" value="School Network"></label><label class="field">Administrator name<input name="name" required maxlength="150" autocomplete="name"></label><label class="field">Email<input name="email" type="email" required maxlength="190" autocomplete="username"></label><label class="field">Password<input name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label><label class="field">Confirm password<input name="confirm_password" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label></div><button class="btn">Create parent registry</button></form><?php endif; ?></section>
<?php elseif (!$administrator): ?><section class="panel registry-panel"><h2>Parent administrator sign-in</h2><p>Use the separate account created during parent registry setup.</p><form method="post"><?php fields('login'); ?><label class="field">Email<input name="email" type="email" required autocomplete="username"></label><label class="field">Password<input name="password" type="password" required autocomplete="current-password"></label><button class="btn">Sign in</button></form></section>
<?php else: ?>
<div class="registry-stats"><div><strong><?=count($parents)?></strong><span>Parent organizations</span></div><div><strong><?=count($schools)?></strong><span>Child databases</span></div><div><strong><?=count($domains)?></strong><span>Registered domains</span></div></div>
<section class="panel registry-panel" id="schools"><h2>Child schools</h2><p>Suspending a school blocks its website and API. Its database records stay saved.</p><div class="table-scroll"><table><thead><tr><th>School / key</th><th>Parent</th><th>Child database</th><th>Setup</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($schools as $s): ?><tr><td><strong><?=h($s['name'])?></strong><br><code><?=h($s['school_key'])?></code></td><td><?=h($s['parent_name'])?></td><td><code><?=h($s['database_name'])?></code></td><td><?=$s['installed_at'] ? 'Installed / upgraded' : 'Run school setup'?></td><td><?=$s['active'] && $s['parent_active'] ? 'Active' : 'Suspended'?></td><td><form method="post"><?php fields('toggle_school'); ?><input type="hidden" name="id" value="<?=h($s['id'])?>"><button class="btn small outline"><?=$s['active'] ? 'Suspend' : 'Activate'?></button></form><details><summary>Change registry label</summary><form method="post"><?php fields('rename_school'); ?><input type="hidden" name="id" value="<?=h($s['id'])?>"><input name="name" value="<?=h($s['name'])?>" required maxlength="190"><button class="btn small">Save label</button></form><p>Public identity is edited in the school’s School settings.</p></details></td></tr><?php endforeach; ?></tbody></table></div>
<details class="registry-editor"><summary>Register another child school</summary><form method="post"><?php fields('add_school'); ?><div class="form-grid"><label class="field">Parent organization<select name="parent_id" required><?php foreach ($parents as $p): if (!$p['active']) continue; ?><option value="<?=h($p['id'])?>"><?=h($p['name'])?></option><?php endforeach; ?></select></label><label class="field">School name<input name="name" required maxlength="190"></label><label class="field">Unique school key<input name="school_key" required pattern="[a-z][a-z0-9_-]{1,49}" placeholder="new_school"></label><label class="field">Unique child database<input name="database" required pattern="[a-z0-9_]{1,64}" placeholder="new_school_db"></label><label class="field">First hostname<input name="hostname" required maxlength="253" placeholder="newschool.localhost"></label><label class="registry-check"><input name="local_only" type="checkbox" value="1" checked> Local development hostname</label></div><p>After saving, map the hostname to this server and open that school’s <code>setup.php</code> to create its database and first staff administrator. New schools start with empty operational tables.</p><button class="btn">Register child school</button></form></details></section>
<section class="panel registry-panel" id="domains"><h2>School domains</h2><div class="table-scroll"><table><thead><tr><th>Hostname</th><th>School</th><th>Scope</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($domains as $d): ?><tr><td><code><?=h($d['hostname'])?></code></td><td><?=h($d['school_name'])?></td><td><?=$d['local_only'] ? 'Development' : 'All environments'?></td><td><?=$d['active'] ? 'Active' : 'Disabled'?></td><td><form method="post"><?php fields('toggle_domain'); ?><input type="hidden" name="id" value="<?=h($d['id'])?>"><button class="btn small outline"><?=$d['active'] ? 'Disable' : 'Enable'?></button></form></td></tr><?php endforeach; ?></tbody></table></div><details class="registry-editor"><summary>Add a domain</summary><form method="post"><?php fields('add_domain'); ?><div class="form-grid"><label class="field">School<select name="school_id"><?php foreach ($schools as $s): ?><option value="<?=h($s['id'])?>"><?=h($s['name'])?></option><?php endforeach; ?></select></label><label class="field">Hostname<input name="hostname" required maxlength="253" placeholder="school.example.com"></label><label class="registry-check"><input type="checkbox" name="local_only" value="1"> Local development only</label></div><button class="btn">Add domain</button></form></details></section>
<section class="panel registry-panel" id="organizations"><h2>Parent organizations</h2><div class="table-scroll"><table><thead><tr><th>Name</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($parents as $p): ?><tr><td><?=h($p['name'])?></td><td><?=$p['active'] ? 'Active' : 'Suspended'?></td><td><form method="post"><?php fields('toggle_parent'); ?><input type="hidden" name="id" value="<?=h($p['id'])?>"><button class="btn small outline"><?=$p['active'] ? 'Suspend all child schools' : 'Activate organization'?></button></form></td></tr><?php endforeach; ?></tbody></table></div><details class="registry-editor"><summary>Add a parent organization</summary><form method="post"><?php fields('add_parent'); ?><label class="field">Organization name<input name="name" required maxlength="190"></label><button class="btn">Add organization</button></form></details></section>
<section class="panel registry-panel" id="activity"><h2>Registry activity</h2><div class="table-scroll"><table><thead><tr><th>When</th><th>Administrator</th><th>Action</th><th>Detail</th></tr></thead><tbody><?php foreach ($events as $e): ?><tr><td><?=h($e['created_at'])?></td><td><?=h($e['admin_name'])?></td><td><?=h($e['action'])?></td><td><?=h($e['detail'])?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php endif; ?></main></div></body></html>
