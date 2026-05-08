<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireAuth();
$user = currentUser();
$currentPage = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($pageTitle ?? APP_NAME) ?> — <?= APP_COMPANY ?></title>
<link rel="stylesheet" href="<?= APP_BASE_URL ?>/assets/css/main.css">
<link rel="icon" type="image/svg+xml" href="<?= APP_BASE_URL ?>/assets/img/favicon.svg">
</head>
<body>
<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-logo">
      <svg viewBox="0 0 40 40" fill="none"><rect width="40" height="40" rx="10" fill="#4f46e5"/><path d="M8 28L14 16L20 22L26 12L32 20" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <div>
      <div class="sidebar-title"><?= APP_NAME ?></div>
      <div class="sidebar-subtitle"><?= APP_COMPANY ?></div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Principal</div>
    <a href="<?= APP_BASE_URL ?>/modules/dashboard/" class="nav-item <?= $currentPage==='dashboard'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1" fill="currentColor"/><rect x="14" y="3" width="7" height="7" rx="1" fill="currentColor"/><rect x="3" y="14" width="7" height="7" rx="1" fill="currentColor"/><rect x="14" y="14" width="7" height="7" rx="1" fill="currentColor"/></svg>
      Dashboard
    </a>

    <?php if (hasPermission('agences','view')): ?>
    <div class="nav-section-label">Activité</div>
    <a href="<?= APP_BASE_URL ?>/modules/agences/" class="nav-item <?= $currentPage==='agences'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Agences
    </a>
    <?php endif; ?>

    <?php if (hasPermission('commercial','view')): ?>
    <a href="<?= APP_BASE_URL ?>/modules/commercial/" class="nav-item <?= $currentPage==='commercial'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Commercial
    </a>
    <?php endif; ?>

    <?php if (hasPermission('qualite','view')): ?>
    <a href="<?= APP_BASE_URL ?>/modules/qualite/" class="nav-item <?= $currentPage==='qualite'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Qualité
    </a>
    <?php endif; ?>

    <div class="nav-section-label">Pilotage</div>

    <?php if (hasPermission('evenements','view')): ?>
    <a href="<?= APP_BASE_URL ?>/modules/evenements/" class="nav-item <?= $currentPage==='evenements'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Événements
    </a>
    <?php endif; ?>

    <?php if (hasPermission('validation','view')): ?>
    <a href="<?= APP_BASE_URL ?>/modules/validation/" class="nav-item <?= $currentPage==='validation'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Validation
    </a>
    <?php endif; ?>

    <?php if (hasPermission('rapports','view')): ?>
    <a href="<?= APP_BASE_URL ?>/modules/rapports/" class="nav-item <?= $currentPage==='rapports'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zM14 2v6h6M16 13H8M16 17H8M10 9H8" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Rapports
    </a>
    <?php endif; ?>

    <a href="<?= APP_BASE_URL ?>/modules/modifications/" class="nav-item <?= $currentPage==='modifications'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Modifications
    </a>

    <?php if (hasPermission('admin','view')): ?>
    <div class="nav-section-label">Administration</div>
    <a href="<?= APP_BASE_URL ?>/modules/admin/" class="nav-item <?= $currentPage==='admin'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.5" fill="none"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
      Administration
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 2)) ?></div>
    <div class="user-info">
      <div class="user-name"><?= sanitize($user['name']) ?></div>
      <div class="user-role"><?= sanitize($user['role']) ?></div>
    </div>
    <a href="<?= APP_BASE_URL ?>/logout.php" class="btn-logout" title="Déconnexion">
      <svg viewBox="0 0 24 24" width="18" height="18"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </a>
  </div>
</aside>

<!-- MAIN -->
<div class="main-wrapper">
  <header class="topbar">
    <button class="sidebar-toggle" id="sidebarToggle">
      <svg viewBox="0 0 24 24" width="20" height="20"><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="2"/><line x1="3" y1="12" x2="21" y2="12" stroke="currentColor" stroke-width="2"/><line x1="3" y1="18" x2="21" y2="18" stroke="currentColor" stroke-width="2"/></svg>
    </button>
    <div class="topbar-title"><?= sanitize($pageTitle ?? '') ?></div>
    <div class="topbar-right">
      <span class="topbar-date"><?= date('l d M Y', strtotime('today')) ?></span>
    </div>
  </header>
  <main class="main-content">
