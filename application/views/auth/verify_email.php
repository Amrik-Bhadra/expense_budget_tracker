<div class="text-center">
    <i class="bi bi-envelope-at display-4 text-primary"></i>
    <h1 class="h4 fw-bold mt-3">Confirm your new email</h1>
    <p class="text-muted">Use <strong><?= html_escape($new_email) ?></strong> as your sign-in email?</p>
    <?= form_open('verify-email/' . $token) ?>
        <button type="submit" class="btn btn-primary px-4">Yes, change my email</button>
    <?= form_close() ?>
</div>