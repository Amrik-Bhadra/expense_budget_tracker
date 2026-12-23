<?php $e = form_error('email'); ?>
<?php if (!empty($sent)): ?>
    <div class="text-center">
        <i class="bi bi-envelope-check display-4 text-success"></i>
        <h1 class="h4 fw-bold mt-3">Check your inbox</h1>
        <p class="text-muted">If an account exists for <strong><?= html_escape($email) ?></strong>, we have sent a link to reset the password. It is valid for 60 minutes.</p>
        <a href="<?= site_url('login') ?>" class="btn btn-outline-secondary">Back to sign in</a>
    </div>
<?php else: ?>
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Forgot password?</h1>
        <p class="text-muted mb-0">Enter your email and we will send you a reset link.</p>
    </div>
    <?= form_open('forgot', ['novalidate' => 'novalidate']) ?>
        <div class="form-floating mb-3">
            <input type="email" id="email" name="email" class="form-control <?= $e ? 'is-invalid' : '' ?>"
                   placeholder="Email" value="<?= html_escape(set_value('email')) ?>" autocomplete="username" autofocus>
            <label for="email">Email address</label>
            <?php if ($e): ?><div class="invalid-feedback"><?= html_escape($e) ?></div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Send reset link</button>
    <?= form_close() ?>
    <p class="text-center text-muted mt-4 mb-0"><a href="<?= site_url('login') ?>">Back to sign in</a></p>
<?php endif; ?>