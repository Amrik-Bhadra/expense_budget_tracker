<?php $e_pw = form_error('password'); $e_cf = form_error('password_confirm'); ?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Choose a new password</h1>
    <p class="text-muted mb-0">You will be signed out everywhere else.</p>
</div>
<?= form_open('reset/' . $token, ['novalidate' => 'novalidate']) ?>
    <div class="mb-3">
        <div class="input-group has-validation">
            <div class="form-floating flex-grow-1">
                <input type="password" id="regPassword" name="password" class="form-control <?= $e_pw ? 'is-invalid' : '' ?>"
                       placeholder="New password" autocomplete="new-password" autofocus>
                <label for="regPassword">New password (min 8 characters)</label>
            </div>
            <button type="button" class="btn btn-outline-secondary" data-toggle-password="regPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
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
    <button type="submit" class="btn btn-primary w-100 py-2">Update password</button>
<?= form_close() ?>