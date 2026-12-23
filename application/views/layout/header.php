<?php
$menu = [
    'dashboard'  => ['Dashboard',  'bi-speedometer2', 'dashboard'],
    'expenses'   => ['Expenses',   'bi-receipt',      'expenses'],
    'categories' => ['Categories', 'bi-tags',         'categories'],
    'budgets'    => ['Budgets',    'bi-piggy-bank',   'budgets'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape(isset($title) ? $title : 'Expense Tracker') ?> | Expense Tracker</title>
    <link href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <script nonce="<?= $csp_nonce ?>">
        if (localStorage.getItem('sidebar') === 'collapsed') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-wallet2"></i>
            <span class="label">Expense Tracker</span>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as $key => $item): ?>
                <a href="<?= site_url($item[2]) ?>"
                   class="<?= ($active_menu === $key) ? 'active' : '' ?>"
                   title="<?= $item[0] ?>">
                    <i class="bi <?= $item[1] ?>"></i>
                    <span class="label"><?= $item[0] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-light btn-sm" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="h5 mb-0 ms-3"><?= html_escape(isset($title) ? $title : '') ?></h1>

            <?php if (isset($current_user)): ?>
            <div class="ms-auto dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="user-avatar"><?= html_escape(mb_strtoupper(mb_substr($current_user->name, 0, 1))) ?></span>
                    <span class="d-none d-sm-inline fw-semibold"><?= html_escape($current_user->name) ?></span>
                    <i class="bi bi-chevron-down small"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li class="px-3 py-2 small text-muted"><?= html_escape($current_user->email) ?></li>
                    <li><a class="dropdown-item" href="<?= site_url('account') ?>"><i class="bi bi-person-gear me-2"></i>Account settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <?= form_open('logout', ['class' => 'm-0']) ?>
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                        <?= form_close() ?>
                    </li>
                </ul>
            </div>
            <?php endif; ?>
        </header>

        <div class="content">
            <?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $type => $cls): ?>
                <?php if ($msg = $this->session->flashdata($type)): ?>
                    <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert">
                        <?= html_escape($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>