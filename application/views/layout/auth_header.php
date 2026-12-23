<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape(isset($title) ? $title : 'Account') ?> | Expense Tracker</title>
    <link href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-shell">
    <aside class="auth-brand d-none d-lg-flex">
        <div>
            <div class="auth-logo"><i class="bi bi-wallet2"></i> Expense Tracker</div>
            <h2 class="auth-headline">Know where your money goes.</h2>
            <ul class="auth-points">
                <li><i class="bi bi-check2-circle"></i> Track expenses by category and payment mode</li>
                <li><i class="bi bi-check2-circle"></i> Set monthly budgets with live alerts</li>
                <li><i class="bi bi-check2-circle"></i> See trends, projections and insights</li>
            </ul>
        </div>
    </aside>
    <main class="auth-main">
        <div class="auth-card">