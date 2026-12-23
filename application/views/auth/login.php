<?php $email_err = form_error('email');
$pw_err = form_error('password'); ?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Welcome back</h1>
    <p class="text-muted mb-0">Sign in to your expense tracker.</p>
</div>

<?php if ($msg = $this->session->flashdata('success')): ?>
    <div class="alert alert-success py-2"><?= html_escape($msg) ?></div>
<?php endif; ?>

<?php if ($msg = $this->session->flashdata('info')): ?>
    <div class="alert alert-info py-2"><?= html_escape($msg) ?></div>
<?php endif; ?>

<?php if ($this->input->get('deleted')): ?>
    <div class="alert alert-info py-2">Your account and all its data have been permanently deleted.</div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?= html_escape($error) ?></div>
<?php endif; ?>

<?= form_open('login', ['novalidate' => 'novalidate']) ?>
<div class="form-floating mb-3">
    <input type="email" id="email" name="email" class="form-control <?= $email_err ? 'is-invalid' : '' ?>"
        placeholder="Email" value="<?= html_escape(set_value('email')) ?>" autocomplete="username" autofocus>
    <label for="email">Email address</label>
    <?php if ($email_err): ?><div class="invalid-feedback"><?= html_escape($email_err) ?></div><?php endif; ?>
</div>

<div class="input-group mb-3 has-validation">
    <div class="form-floating flex-grow-1">
        <input type="password" id="password" name="password" class="form-control <?= $pw_err ? 'is-invalid' : '' ?>"
            placeholder="Password" autocomplete="current-password">
        <label for="password">Password</label>
    </div>
    <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Show password">
        <i class="bi bi-eye"></i>
    </button>
    <?php if ($pw_err): ?><div class="invalid-feedback"><?= html_escape($pw_err) ?></div><?php endif; ?>
</div>

<div class="text-end mb-3"><a href="<?= site_url('forgot') ?>" class="small">Forgot password?</a></div>

<button type="submit" class="btn btn-primary w-100 py-2">Sign in</button>
<?= form_close() ?>

<p class="text-center text-muted mt-4 mb-0">New here? <a href="<?= site_url('register') ?>">Create an account</a></p>