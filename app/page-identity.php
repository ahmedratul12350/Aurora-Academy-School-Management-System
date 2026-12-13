<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require __DIR__.'/website.php';

try {
    $identity = websiteIdentity(schoolSettings());
} catch (PDOException $e) {
    error_log('School profile unavailable: '.$e->getMessage());
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>School website unavailable</h1>';
    echo config('production') ? '<p>Please try again later.</p>' : '<p>Start MySQL and complete <a href="setup.php">setup for this school</a>.</p>';
    exit;
}
function h(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
