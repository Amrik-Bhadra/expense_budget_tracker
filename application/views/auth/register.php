<?php
$e_name = form_error('name'); $e_email = form_error('email');
$e_pw = form_error('password'); $e_cf = form_error('password_confirm');
if (!empty($email_taken)) { $e_email = 'An account with this email already exists.'; }
?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Create your account</h1>
    <p class="text-muted mb-0">It takes less than a minute.</p>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2" role="alert"><?= html_escape($error) ?></div>
<?php endif; ?>

<?= form_open('register', ['novalidate' => 'novalidate']) ?>
    <div class="form-floating mb-3">
        <input type="text" id="name" name="name" class="form-control <?= $e_name ? 'is-invalid' : '' ?>"
               placeholder="Name" value="<?= html_escape(set_value('name')) ?>" maxlength="100" autocomplete="name" autofocus>
        <label for="name">Full name</label>
        <?php if ($e_name): ?><div class="invalid-feedback"><?= html_escape($e_name) ?></div><?php endif; ?>
    </div>

    <div class="form-floating mb-3">
        <input type="email" id="email" name="email" class="form-control <?= $e_email ? 'is-invalid' : '' ?>"
               placeholder="Email" value="<?= html_escape(set_value('email')) ?>" maxlength="190" autocomplete="username">
        <label for="email">Email address</label>
        <?php if ($e_email): ?><div class="invalid-feedback"><?= html_escape($e_email) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <div class="input-group has-validation">
            <div class="form-floating flex-grow-1">
                <input type="password" id="regPassword" name="password" class="form-control <?= $e_pw ? 'is-invalid' : '' ?>"
                       placeholder="Password" autocomplete="new-password">
                <label for="regPassword">Password (min 8 characters)</label>
            </div>
            <button type="button" class="btn btn-outline-secondary" data-toggle-password="regPassword" aria-label="Show password">
                <i class="bi bi-eye"></i>
            </button>
            <?php if ($e_pw): ?><div class="invalid-feedback"><?= html_escape($e_pw) ?></div><?php endif; ?>
        </div>
        <div class="pw-meter mt-2"><span id="pwMeterBar"></span></div>
        <div class="small text-muted mt-1" id="pwMeterLabel">Use a long, unique password.</div>
    </div>

    <div class="form-floating mb-4">
        <input type="password" id="password_confirm" name="password_confirm" class="form-control <?= $e_cf ? 'is-invalid' : '' ?>"
               placeholder="Confirm password" autocomplete="new-password">
        <label for="password_confirm">Confirm password</label>
        <?php if ($e_cf): ?><div class="invalid-feedback"><?= html_escape($e_cf) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2">Create account</button>
<?= form_close() ?>

<p class="text-center text-muted mt-4 mb-0">Already registered? <a href="<?= site_url('login') ?>">Sign in</a></p>