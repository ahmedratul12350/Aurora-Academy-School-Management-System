<?php
declare(strict_types=1);
require __DIR__.'/app/page-identity.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#113f37">
    <title>Staff workspace | <?=h($identity['name_en'])?></title>
    <link rel="icon" href="<?=h($identity['logo_url'])?>">
    <link rel="stylesheet" href="assets/workspace.css?v=5">
    <script defer src="assets/api.js?v=4.0"></script>
    <script defer src="assets/admin.js?v=4.1"></script>
    <script defer src="assets/workspace.js?v=6"></script>
</head>
<body>
    <a class="skip" href="#workspace-main">Skip to workspace</a>
    <div id="workspace"><main class="loading">Opening staff workspace…</main></div>
    <div id="feedback" role="status" aria-live="polite"></div>
    <noscript>Enable JavaScript to use the staff workspace.</noscript>
</body>
</html>
