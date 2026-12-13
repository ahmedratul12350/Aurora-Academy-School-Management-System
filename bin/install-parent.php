<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('PARENT_CONTEXT',true);
require dirname(__DIR__).'/app/bootstrap.php';
require ROOT.'/app/parent-admin.php';
try {
    if (registryInstalled()) { fwrite(STDOUT,"Parent registry is already installed. Existing routing is unchanged.\n"); exit; }
    if (function_exists('stream_isatty') && stream_isatty(STDIN)) { throw new RuntimeException('Pipe the initial parent administrator password to stdin.'); }
    $password = rtrim((string)fgets(STDIN),"\r\n");
    $administrator = parentCredentials(['name'=>getenv('SCHOOL_PARENT_ADMIN_NAME'),
        'email'=>getenv('SCHOOL_PARENT_ADMIN_EMAIL'),'password'=>$password,'confirm_password'=>$password]);
    installRegistry($administrator,parentText(getenv('SCHOOL_PARENT_ORGANIZATION') ?: 'School Network'),in_array('--create-database',$argv,true));
    fwrite(STDOUT,"Parent registry installed. Existing child school data is unchanged.\n");
} catch (Throwable $e) {
    fwrite(STDERR,($e instanceof PDOException ? 'Check the parent database credentials and installation grants.' : $e->getMessage())."\n"); exit(1);
}
