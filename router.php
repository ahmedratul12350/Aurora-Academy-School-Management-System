<?php
// Optional PHP development-server router. XAMPP uses .htaccess instead.
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?: '/');
if (preg_match('~^/(app|bin|config|database|docs|postman|storage|tests)(/|$)~',$path) || preg_match('~(^|/)\.~',$path) || in_array($path,['/config.php','/README.md','/router.php'],true)) {
    http_response_code(403);echo 'Forbidden';return true;
}
if (preg_match('~^/api/(?!index\.php)(.+)$~',$path,$match)) {
    $_GET['route']=$match[1];$_SERVER['SCRIPT_NAME']='/api/index.php';
    require __DIR__.'/api/index.php';return true;
}
if ($path==='/' || is_file(__DIR__.$path)) {return false;}
http_response_code(404);echo 'Page not found';
