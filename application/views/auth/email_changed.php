<div class="text-center">
    <?php if ($ok): ?>
        <i class="bi bi-check-circle display-4 text-success"></i>
        <h1 class="h4 fw-bold mt-3">Email updated</h1>
    <?php else: ?>
        <i class="bi bi-x-circle display-4 text-danger"></i>
        <h1 class="h4 fw-bold mt-3">Email not changed</h1>
    <?php endif; ?>
    <p class="text-muted"><?= html_escape($message) ?></p>
    <a href="<?= site_url($logged_in ? 'account' : 'login') ?>" class="btn btn-primary"><?= $logged_in ? 'Go to your account' : 'Sign in' ?></a>
</div>