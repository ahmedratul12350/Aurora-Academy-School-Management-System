<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
require ROOT.'/app/install.php';
try {
    $administrator = null;
    if (installationState() === 'new') {
        $name = trim((string)getenv('SCHOOL_ADMIN_NAME'));
        $email = strtolower(trim((string)getenv('SCHOOL_ADMIN_EMAIL')));
        if ($name === '' || strlen($name)>150 || strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set SCHOOL_ADMIN_NAME and SCHOOL_ADMIN_EMAIL for the first administrator.');
        }
        if (function_exists('stream_isatty') && stream_isatty(STDIN)) {
            throw new RuntimeException('Pipe the initial administrator password to stdin.');
        }
        $password = rtrim((string)fgets(STDIN), "\r\n");
        if (strlen($password)<12 || strlen($password)>72) {
            throw new RuntimeException('Supply an administrator password of 12–72 bytes.');
        }
        $administrator = compact('name','email','password');
    }
    installSchool($administrator, false);
    fwrite(STDOUT, config('school')['label']." is ready. Sign in at admin.php.\n");
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof PDOException ? 'Check the database name, grants and connection.' : $error->getMessage())."\n");
    exit(1);
}
