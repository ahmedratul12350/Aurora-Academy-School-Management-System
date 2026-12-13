<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
$config = require ROOT . '/config.php';
require ROOT . '/app/school.php';
require ROOT . '/app/registry.php';
if (!defined('PARENT_CONTEXT')) {
    try {
        $config['school'] = resolveSchool();
        $config['db_name'] = $config['school']['database'];
    } catch (Throwable $error) {
        error_log('Parent registry: '.$error->getMessage());
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'Check the parent registry connection and the active SCHOOL_KEY. Install the registry with bin/install-parent.php first.'.PHP_EOL);
            exit(1);
        }
        fail(503, config('production') ? 'The school registry is unavailable.'
            : 'Start MySQL, then open parent.php on localhost to set up the parent registry.');
    }
}
date_default_timezone_set($config['timezone']);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

function config(string $key): mixed
{
    global $config;
    return $config[$key] ?? null;
}

function db(bool $withDatabase = true): PDO
{
    static $connection;
    if ($withDatabase && $connection) {
        return $connection;
    }
    if (config('production') && (config('db_user') === '' || config('db_user') === 'root' || config('db_password') === '')) {
        throw new RuntimeException('Set a dedicated database account for production.');
    }
    $dsn = 'mysql:host=' . config('db_host') . ';port=' . config('db_port')
        . ($withDatabase ? ';dbname=' . config('db_name') : '') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, config('db_user'), config('db_password'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+06:00'");
    if ($withDatabase) {
        $connection = $pdo;
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function rows(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

function one(string $sql, array $params = []): ?array
{
    return query($sql, $params)->fetch() ?: null;
}

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function ok(mixed $data = null, int $status = 200, array $extra = []): never
{
    respond(['success' => true, 'data' => $data] + $extra, $status);
}

function fail(int $status, string $message, array $errors = []): never
{
    respond(['success' => false, 'message' => $message, 'errors' => (object) $errors], $status);
}

function body(): array
{
    if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        fail(415, 'Send Content-Type: application/json.');
    }
    $raw = file_get_contents('php://input');
    if (strlen($raw) > 1048576) {
        fail(413, 'JSON body is too large.');
    }
    try {
        $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        fail(400, 'The request body must be valid JSON.');
    }
    if (!is_array($data) || !str_starts_with(ltrim($raw), '{')) {
        fail(400, 'The JSON body must be an object.');
    }
    return $data;
}

function projectPath(): string
{
    $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return str_ends_with($path, '/api') ? substr($path, 0, -4) . '/' : rtrim($path, '/') . '/';
}

function sessionStart(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $directory = schoolStorage() . '/sessions';
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('The session directory is not writable.');
    }
    session_save_path($directory);
    session_name('school_session');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => projectPath(),
        'httponly' => true, 'secure' => config('production') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrfToken(): string
{
    sessionStart();
    $token = $_SESSION['csrf'];
    session_write_close();
    return $token;
}

function checkCsrf(): void
{
    $token = csrfToken();
    if (!hash_equals($token, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        fail(403, 'The security token expired. Refresh the page and try again.');
    }
}

function tokenCookie(string $token, int $expires): void
{
    setcookie('school_token', $token, [
        'expires' => $expires, 'path' => projectPath(), 'httponly' => true,
        'secure' => config('production') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'samesite' => 'Lax',
    ]);
}

function bearer(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$header && function_exists('getallheaders')) {
        foreach (getallheaders() as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $header = $value;
            }
        }
    }
    return preg_match('/^Bearer\s+(\S+)$/i', $header, $match) ? $match[1] : null;
}

function currentUser(bool $required = false): ?array
{
    static $loaded = false, $user;
    if (!$loaded) {
        $loaded = true;
        $token = bearer() ?? ($_COOKIE['school_token'] ?? '');
        if ($token !== '') {
            $user = one('SELECT u.id, u.name, u.email, u.role, u.active, t.id AS token_id '
                . 'FROM api_tokens t JOIN users u ON u.id=t.user_id '
                . 'WHERE t.token_hash=? AND t.expires_at>NOW() AND u.active=1', [hash('sha256', $token)]);
        }
    }
    if ($required && !$user) {
        fail(401, 'Please sign in to continue.');
    }
    return $user;
}

function admin(): array
{
    $user = currentUser(true);
    if ($user['role'] !== 'admin') {
        fail(403, 'Administrator access is required.');
    }
    return $user;
}

function mutationGuard(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $actual = parse_url($origin);
        $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
        $port = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_PORT);
        $expectedPort = $port ?: ((config('production') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')) ? 443 : 80);
        $originPort = $actual['port'] ?? (($actual['scheme'] ?? '') === 'https' ? 443 : 80);
        if (($actual['host'] ?? '') !== $host || $originPort !== $expectedPort) {
            fail(403, 'Cross-origin writes are not allowed.');
        }
    }
    if (!bearer() && !empty($_COOKIE['school_token'])) {
        checkCsrf();
    }
}

function audit(string $action, string $entity, int $entityId = 0): void
{
    $user = currentUser();
    query('INSERT INTO audit_events (user_id,action,entity,entity_id) VALUES (?,?,?,?)',
        [$user['id'] ?? null, $action, $entity, $entityId ?: null]);
}

function publicUser(array $user): array
{
    return array_intersect_key($user, array_flip(['id','name','email','role','active']));
}

function textValue(mixed $value, string $name, int $max = 255, bool $required = true): ?string
{
    if ($value === null && !$required) {
        return null;
    }
    if (!is_scalar($value) || is_bool($value)) {
        fail(422, 'Check the highlighted fields.', [$name => 'Must be text.']);
    }
    $value = trim((string) $value);
    if (($required && $value === '') || (preg_match_all('/./us', $value) === false || preg_match_all('/./us', $value) > $max)) {
        fail(422, 'Check the highlighted fields.', [$name => "Required; maximum $max characters."]);
    }
    return $value === '' && !$required ? null : $value;
}

function emailValue(mixed $value, string $name = 'email', bool $required = true): ?string
{
    $value = textValue($value, $name, 190, $required);
    if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        fail(422, 'Invalid email address.', [$name => 'Enter a valid email.']);
    }
    return $value === null ? null : strtolower($value);
}

function passwordValue(mixed $value): string
{
    if (!is_string($value) || strlen($value) < 8 || strlen($value) > 72) {
        fail(422, 'Password must contain 8–72 bytes.', ['password' => 'Use at least 8 characters.']);
    }
    return $value;
}

function recordOr404(string $table, int $id): array
{
    return one("SELECT * FROM `$table` WHERE id=?", [$id]) ?? fail(404, 'The record was not found.');
}
