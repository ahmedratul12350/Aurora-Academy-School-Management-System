<?php
declare(strict_types=1);

function registryDatabaseName(string $name): string
{
    if (!preg_match('/^[a-z0-9_]{1,64}$/D', $name)
        || in_array($name, ['mysql','sys','information_schema','performance_schema'], true)) {
        throw new InvalidArgumentException('Use a lowercase database name containing letters, digits and underscores.');
    }
    return $name;
}

function registryDb(bool $withDatabase = true): PDO
{
    static $connection;
    if ($withDatabase && $connection) { return $connection; }
    $name = registryDatabaseName((string)config('parent_db_name'));
    if (config('production') && (config('parent_db_user') === '' || config('parent_db_user') === 'root' || config('parent_db_password') === '')) {
        throw new RuntimeException('Configure a dedicated parent registry database account.');
    }
    $pdo = new PDO('mysql:host='.config('db_host').';port='.config('db_port')
        .($withDatabase ? ';dbname='.$name : '').';charset=utf8mb4',
        config('parent_db_user'), config('parent_db_password'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    $pdo->exec("SET time_zone = '+06:00'");
    if ($withDatabase) { $connection = $pdo; }
    return $pdo;
}

function registryQuery(string $sql, array $params = []): PDOStatement
{
    $statement = registryDb()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function registryInstalled(): bool
{
    try { return (bool)registryQuery('SELECT id FROM admins LIMIT 1')->fetch(); }
    catch (PDOException $e) {
        if (in_array($e->errorInfo[1] ?? 0, [1049,1146], true)) { return false; }
        throw $e;
    }
}

function registryHost(string $host): string
{
    $host = strtolower(rtrim(trim($host), '.'));
    if ($host === '[::1]') { return $host; }
    if (strlen($host) > 253 || !preg_match('/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/D', $host)) {
        throw new InvalidArgumentException('Enter a hostname without a scheme, port or path.');
    }
    foreach (explode('.', $host) as $label) {
        if (strlen($label) > 63 || !preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/D', $label)) {
            throw new InvalidArgumentException('Invalid hostname label.');
        }
    }
    return $host;
}

function requestSchoolHost(): ?string
{
    $authority = strtolower($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/^([a-z0-9.-]+|\[::1\])(?::([0-9]{1,5}))?$/D', $authority, $parts)
        || (isset($parts[2]) && ((int)$parts[2] < 1 || (int)$parts[2] > 65535))) { return null; }
    try { return registryHost($parts[1]); } catch (InvalidArgumentException) { return null; }
}

function registrySchool(array $row): array
{
    registryDatabaseName($row['database_name']);
    if ($row['database_name'] === config('parent_db_name')) {
        throw new RuntimeException('A child database cannot be the parent database.');
    }
    if (!preg_match('~^storage(?:/[a-z0-9_-]+)*$~D', $row['storage_path'])
        || preg_match('~^storage/parent(?:/|$)~', $row['storage_path'])) {
        throw new RuntimeException('Invalid child storage path.');
    }
    foreach (['seed_file','branding_seed','campus_seed'] as $field) {
        if ($row[$field] !== null && (!preg_match('/^[a-z0-9-]+\.sql$/D', $row[$field])
            || !is_file(ROOT.'/database/'.$row[$field]))) {
            throw new RuntimeException('Invalid school seed file.');
        }
    }
    return ['id'=>(int)$row['id'], 'parent_id'=>(int)$row['parent_id'], 'key'=>$row['school_key'],
        'label'=>$row['name'], 'database'=>$row['database_name'], 'storage'=>$row['storage_path'],
        'seed'=>$row['seed_file'], 'branding_seed'=>$row['branding_seed'], 'campus_seed'=>$row['campus_seed']];
}

function registerSchool(int $parentId, string $key, array $school): int
{
    if (!preg_match('/^[a-z][a-z0-9_-]{1,49}$/D', $key)) {
        throw new InvalidArgumentException('School key must start with a letter and contain 2–50 lowercase letters, digits, hyphens or underscores.');
    }
    $database = registryDatabaseName($school['database']);
    // Validate trusted bootstrap metadata and generated metadata with the same rules.
    registrySchool(['id'=>0,'parent_id'=>$parentId,'school_key'=>$key,'name'=>$school['label'],
        'database_name'=>$database,'storage_path'=>$school['storage'],'seed_file'=>$school['seed'],
        'branding_seed'=>$school['branding_seed'],'campus_seed'=>$school['campus_seed'] ?? null]);
    registryQuery('INSERT INTO schools (parent_id,school_key,name) VALUES (?,?,?)', [$parentId,$key,$school['label']]);
    $id = (int)registryDb()->lastInsertId();
    registryQuery('INSERT INTO school_database_registry (school_id,database_name,storage_path,seed_file,branding_seed,campus_seed) VALUES (?,?,?,?,?,?)',
        [$id,$database,$school['storage'],$school['seed'],$school['branding_seed'],$school['campus_seed'] ?? null]);
    return $id;
}

function registryAddDomain(int $schoolId, string $host, bool $localOnly): void
{
    $host = registryHost($host);
    registryQuery('INSERT INTO school_domains (school_id,hostname,local_only) VALUES (?,?,?)', [$schoolId,$host,(int)$localOnly]);
}

function installRegistry(array $administrator, string $organization, bool $allowCreateDatabase): void
{
    $name = registryDatabaseName((string)config('parent_db_name'));
    if ($allowCreateDatabase) {
        registryDb(false)->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $pdo = registryDb();
    $lock = 'parent_install_'.substr(hash('sha256',$name),0,32);
    if ((int)registryQuery('SELECT GET_LOCK(?,10)', [$lock])->fetchColumn() !== 1) {
        throw new RuntimeException('Another parent installation is running.');
    }
    try {
        $pdo->exec(file_get_contents(ROOT.'/database/parent-schema.sql'));
        if (registryInstalled()) { return; }
        $pdo->beginTransaction();
        registryQuery('INSERT INTO parents (name) VALUES (?)', [$organization]);
        $parentId = (int)$pdo->lastInsertId();
        registryQuery('INSERT INTO admins (name,email,password_hash) VALUES (?,?,?)',
            [$administrator['name'],$administrator['email'],password_hash($administrator['password'], PASSWORD_DEFAULT)]);
        $adminId = (int)$pdo->lastInsertId();
        // This file is only a one-time migration source, never the runtime router.
        foreach (require ROOT.'/config/schools.php' as $key=>$school) {
            $id = registerSchool($parentId, $key, $school);
            $hosts = [];
            foreach ($school['local_hosts'] as $host) { $hosts[registryHost($host)] = true; }
            foreach (array_filter(array_map('trim', explode(',', $school['domains']))) as $host) {
                $hosts[registryHost($host)] = false;
            }
            foreach ($hosts as $host=>$local) { registryAddDomain($id, $host, $local); }
        }
        registryQuery('INSERT INTO registry_events (admin_id,action,detail) VALUES (?, ?, ?)',
            [$adminId,'registry.install','Imported school routing; existing child records were retained.']);
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        registryQuery('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}
