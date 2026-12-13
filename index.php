<?php require __DIR__.'/app/page-identity.php'; ?>
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#19294a">
    <meta name="description" content="<?=h($identity['name_bn'].' · '.($identity['motto'] ?? $identity['address']))?>">
    <title><?=h($identity['name_bn'])?></title>
    <link rel="icon" href="<?=h($identity['logo_url'])?>">
    <script src="assets/preferences.js?v=1"></script>
    <link rel="stylesheet" href="assets/style.css">
    <script defer src="assets/data.js?v=6"></script>
    <script defer src="assets/api.js?v=4.0"></script>
    <link rel="stylesheet" href="assets/public.css?v=6">
    <script defer src="assets/translations.js?v=1"></script>
    <script defer src="assets/campus-motion.js?v=6"></script>
    <script defer src="assets/app.js?v=6"></script>
</head>
<body>
    <a class="skip" href="#main">মূল কনটেন্টে যান</a>
    <div id="app"><main class="wrap" style="padding:60px 0"><p>বিদ্যালয়ের তথ্য লোড হচ্ছে…</p></main></div>
    <dialog id="modal" aria-labelledby="modal-title"></dialog>
    <div id="toast" role="status" aria-live="polite"></div>
    <noscript>এই ওয়েবসাইট ব্যবহার করতে JavaScript চালু করুন।</noscript>
</body>
</html>
