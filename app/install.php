<?php
declare(strict_types=1);

// The registry selects both seed files. Only the first installation inserts
// historic/school content. An upgrade adds branding without re-seeding records.
function installationState(): string
{
    try {
        if (!one("SELECT id FROM users WHERE role='admin' LIMIT 1")) {
            return 'new';
        }
    } catch (PDOException $e) {
        if (in_array($e->errorInfo[1] ?? 0, [1049, 1146], true)) { return 'new'; }
        throw $e;
    }
    try {
        $registered = registryQuery('SELECT installed_at FROM school_database_registry WHERE school_id=?', [config('school')['id']])->fetchColumn();
        return $registered && one('SELECT id FROM branding WHERE id=1') && one('SELECT version FROM template_updates WHERE version=6') ? 'ready' : 'upgrade';
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1146) { return 'upgrade'; }
        throw $e;
    }
}

function installSchool(?array $administrator, bool $allowCreateDatabase): void
{
    $name = config('db_name');
    if ($allowCreateDatabase) {
        try { db(); }
        catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1049) { throw $e; }
            db(false)->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    }
    $pdo = db();
    $lock = 'school_install_'.substr(hash('sha256', $name), 0, 32);
    if ((int)one('SELECT GET_LOCK(?,10) AS acquired', [$lock])['acquired'] !== 1) {
        throw new RuntimeException('Another installation is in progress.');
    }
    try {
        $state = installationState();
        if ($state === 'ready') { return; }
        if ($state === 'new' && !$administrator) {
            throw new RuntimeException('An administrator is required for a new school.');
        }
        $school = config('school');
        $pdo->exec(file_get_contents(ROOT.'/database/schema.sql'));
        $pdo->exec(file_get_contents(ROOT.'/database/website-schema.sql'));
        $pdo->beginTransaction();
        if ($state === 'new') {
            $pdo->exec(file_get_contents(ROOT.'/database/'.$school['seed']));
            if ($school['seed'] === 'generic.sql') {
                query('UPDATE settings SET name_en=?,name_bn=? WHERE id=1', [$school['label'],$school['label']]);
            }
            query("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'admin')", [
                $administrator['name'], $administrator['email'], password_hash($administrator['password'], PASSWORD_DEFAULT)
            ]);
        }
        if (!one('SELECT id FROM branding WHERE id=1')) {
            $pdo->exec(file_get_contents(ROOT.'/database/'.$school['branding_seed']));
        }
        if (!one('SELECT version FROM template_updates WHERE version=5')) {
            if (!empty($school['campus_seed'])) {
                $pdo->exec(file_get_contents(ROOT.'/database/'.$school['campus_seed']));
            }
            query('INSERT INTO template_updates (version) VALUES (5)');
        }
        query('INSERT IGNORE INTO template_updates (version) VALUES (6)');
        $pdo->commit();
        registryQuery('UPDATE school_database_registry SET installed_at=COALESCE(installed_at,NOW()) WHERE school_id=?', [$school['id']]);
    } finally {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        query('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}
