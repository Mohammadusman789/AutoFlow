<?php
// Expects $pageTitle and $activeModule in the including scope.
$pageTitle = $pageTitle ?? 'AutoFlow';
$activeModule = $activeModule ?? '';
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="utf-8">
<script>try{var t=localStorage.getItem('af_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | AutoFlow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div id="pageLoader"><div class="spinner-border text-primary"></div></div>
<div class="app-shell">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="app-main">
<?php require __DIR__ . '/navbar.php'; ?>
<main class="app-content">
<?php foreach (flashes() as $f): ?>
<div class="alert alert-<?= e($f['t']) ?> alert-dismissible fade show" role="alert"><?= e($f['m']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endforeach; ?>
