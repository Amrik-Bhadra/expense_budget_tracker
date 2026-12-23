<?php
$err = function ($f) use ($errors) { return isset($errors[$f]) ? $errors[$f] : ''; };

$pwfield = function ($id, $name, $label, $autocomplete) use ($err) {
    $e = $err($name);
    ob_start(); ?>
    <div class="input-group has-validation">
        <div class="form-floating flex-grow-1">
            <input type="password" id="<?= $id ?>" name="<?= $name ?>" class="form-control <?= $e ? 'is-invalid' : '' ?>"
                   placeholder="<?= html_escape($label) ?>" autocomplete="<?= $autocomplete ?>">
            <label for="<?= $id ?>"><?= html_escape($label) ?></label>
        </div>
        <button type="button" class="btn btn-outline-secondary" data-toggle-password="<?= $id ?>" aria-label="Show password">
            <i class="bi bi-eye"></i>
        </button>
        <?php if ($e): ?><div class="invalid-feedback"><?= html_escape($e) ?></div><?php endif; ?>
    </div>
    <?php return ob_get_clean();
};

// Which tab is open when the page loads (a failed submit re-opens its own tab)
$tab_for = ['profile' => 'profile', 'email' => 'email', 'password' => 'password', 'delete' => 'danger'];
$active  = isset($tab_for[$open]) ? $tab_for[$open] : 'profile';
$pane    = function ($id) use ($active) { return $id === $active ? ' show active' : ''; };
$nav     = function ($id) use ($active) { return $id === $active ? ' active' : ''; };
$sel     = function ($id) use ($active) { return $id === $active ? 'true' : 'false'; };

$initial = mb_strtoupper(mb_substr($current_user->name, 0, 1));
$pw_text = !empty($current_user->password_changed_at)
    ? 'Password changed ' . date('d M Y', strtotime($current_user->password_changed_at))
    : 'Password never changed';
$e_name  = $err('name');
$e_email = $err('new_email');
?>
<div id="accountPage" data-open="<?= html_escape($open) ?>">

    <!-- Identity -->
    <div class="identity-card mb-3">
        <div class="avatar-xl"><?= html_escape($initial) ?></div>
        <div class="identity-info">
            <h1><?= html_escape($current_user->name) ?></h1>
            <div class="identity-email"><i class="bi bi-envelope me-1"></i><?= html_escape($current_user->email) ?></div>
            <div class="identity-badges">
                <span class="soft-badge"><i class="bi bi-calendar3"></i>Member since <?= date('F Y', strtotime($current_user->created_at)) ?></span>
                <span class="soft-badge"><i class="bi bi-shield-check"></i><?= html_escape($pw_text) ?></span>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <a class="stat-card" href="<?= site_url('expenses') ?>">
                <div class="stat-card-icon tone-indigo"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="stat-card-value"><?= number_format((int) $counts['expenses']) ?></div>
                    <div class="stat-card-label">Expenses recorded</div>
                </div>
                <i class="bi bi-arrow-right stat-card-arrow"></i>
            </a>
        </div>
        <div class="col-sm-4">
            <a class="stat-card" href="<?= site_url('categories') ?>">
                <div class="stat-card-icon tone-emerald"><i class="bi bi-tags"></i></div>
                <div>
                    <div class="stat-card-value"><?= number_format((int) $counts['categories']) ?></div>
                    <div class="stat-card-label">Categories</div>
                </div>
                <i class="bi bi-arrow-right stat-card-arrow"></i>
            </a>
        </div>
        <div class="col-sm-4">
            <a class="stat-card" href="<?= site_url('budgets') ?>">
                <div class="stat-card-icon tone-amber"><i class="bi bi-piggy-bank"></i></div>
                <div>
                    <div class="stat-card-value"><?= number_format((int) $counts['budgets']) ?></div>
                    <div class="stat-card-label">Budgets set</div>
                </div>
                <i class="bi bi-arrow-right stat-card-arrow"></i>
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Tabs -->
        <div class="col-lg-3">
            <div class="nav-card">
                <div class="account-nav nav flex-column" role="tablist" aria-label="Account sections">
                    <button class="nav-link<?= $nav('profile') ?>" id="tab-profile" data-bs-toggle="pill" data-bs-target="#profile"
                            type="button" role="tab" aria-controls="profile" aria-selected="<?= $sel('profile') ?>">
                        <i class="bi bi-person"></i>Profile
                    </button>
                    <button class="nav-link<?= $nav('email') ?>" id="tab-email" data-bs-toggle="pill" data-bs-target="#email"
                            type="button" role="tab" aria-controls="email" aria-selected="<?= $sel('email') ?>">
                        <i class="bi bi-envelope"></i>Email address
                    </button>
                    <button class="nav-link<?= $nav('password') ?>" id="tab-password" data-bs-toggle="pill" data-bs-target="#password"
                            type="button" role="tab" aria-controls="password" aria-selected="<?= $sel('password') ?>">
                        <i class="bi bi-key"></i>Password
                    </button>
                    <button class="nav-link danger<?= $nav('danger') ?>" id="tab-danger" data-bs-toggle="pill" data-bs-target="#danger"
                            type="button" role="tab" aria-controls="danger" aria-selected="<?= $sel('danger') ?>">
                        <i class="bi bi-exclamation-triangle"></i>Delete account
                    </button>
                </div>
            </div>
        </div>

        <!-- Panels -->
        <div class="col-lg-9">
            <div class="tab-content">

                <!-- Profile -->
                <div class="tab-pane fade<?= $pane('profile') ?>" id="profile" role="tabpanel" aria-labelledby="tab-profile" tabindex="0">
                    <section class="settings-card">
                        <div class="settings-head">
                            <div class="settings-icon"><i class="bi bi-person"></i></div>
                            <div><h2>Profile</h2><p>The name shown across the app.</p></div>
                        </div>
                        <?= form_open('account/profile', ['novalidate' => 'novalidate']) ?>
                            <div class="settings-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="form-floating">
                                            <input type="text" id="name" name="name" maxlength="100" placeholder="Full name"
                                                   class="form-control <?= $e_name ? 'is-invalid' : '' ?>"
                                                   value="<?= html_escape(set_value('name', $current_user->name)) ?>" autocomplete="name">
                                            <label for="name">Full name</label>
                                            <?php if ($e_name): ?><div class="invalid-feedback"><?= html_escape($e_name) ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="settings-foot">
                                <span class="small text-muted">Changes apply immediately.</span>
                                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save changes</button>
                            </div>
                        <?= form_close() ?>
                    </section>
                </div>

                <!-- Email -->
                <div class="tab-pane fade<?= $pane('email') ?>" id="email" role="tabpanel" aria-labelledby="tab-email" tabindex="0">
                    <section class="settings-card">
                        <div class="settings-head">
                            <div class="settings-icon"><i class="bi bi-envelope"></i></div>
                            <div><h2>Email address</h2><p>Your sign-in email. A change takes effect after you confirm it from the new inbox.</p></div>
                        </div>
                        <?= form_open('account/email', ['novalidate' => 'novalidate']) ?>
                            <div class="settings-body">
                                <div class="current-value mb-3">
                                    <span class="small text-muted">Current email</span>
                                    <strong><?= html_escape($current_user->email) ?></strong>
                                </div>

                                <?php if (!empty($pending)): ?>
                                    <div class="alert alert-info py-2 small d-flex align-items-center gap-2">
                                        <i class="bi bi-hourglass-split"></i>
                                        <div>Waiting for you to confirm <strong><?= html_escape($pending->new_email) ?></strong>.
                                        The link expires at <?= date('H:i', strtotime($pending->expires_at)) ?>.</div>
                                    </div>
                                <?php endif; ?>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="email" id="new_email" name="new_email" maxlength="190" placeholder="New email"
                                                   class="form-control <?= $e_email ? 'is-invalid' : '' ?>"
                                                   value="<?= html_escape(set_value('new_email')) ?>" autocomplete="off">
                                            <label for="new_email">New email address</label>
                                            <?php if ($e_email): ?><div class="invalid-feedback"><?= html_escape($e_email) ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <?= $pwfield('email_password', 'email_password', 'Current password', 'current-password') ?>
                                    </div>
                                </div>
                            </div>
                            <div class="settings-foot">
                                <span class="small text-muted">We also notify your current address.</span>
                                <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Send confirmation link</button>
                            </div>
                        <?= form_close() ?>
                    </section>
                </div>

                <!-- Password -->
                <div class="tab-pane fade<?= $pane('password') ?>" id="password" role="tabpanel" aria-labelledby="tab-password" tabindex="0">
                    <section class="settings-card">
                        <div class="settings-head">
                            <div class="settings-icon"><i class="bi bi-key"></i></div>
                            <div><h2>Password</h2><p>Changing it signs you out on all other devices.</p></div>
                        </div>
                        <?= form_open('account/password', ['novalidate' => 'novalidate']) ?>
                            <div class="settings-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <?= $pwfield('current_password', 'current_password', 'Current password', 'current-password') ?>
                                    </div>
                                </div>
                                <div class="row g-3 mt-0">
                                    <div class="col-md-6">
                                        <?= $pwfield('new_password', 'new_password', 'New password', 'new-password') ?>
                                    </div>
                                    <div class="col-md-6">
                                        <?= $pwfield('confirm_password', 'confirm_password', 'Confirm new password', 'new-password') ?>
                                    </div>
                                </div>
                                <div class="form-text mt-3">Use at least 8 characters. A longer, unique password is safer than a short complex one.</div>
                            </div>
                            <div class="settings-foot">
                                <span class="small text-muted">You stay signed in on this device.</span>
                                <button type="submit" class="btn btn-primary"><i class="bi bi-shield-lock me-1"></i>Update password</button>
                            </div>
                        <?= form_close() ?>
                    </section>
                </div>

                <!-- Danger -->
                <div class="tab-pane fade<?= $pane('danger') ?>" id="danger" role="tabpanel" aria-labelledby="tab-danger" tabindex="0">
                    <section class="settings-card danger">
                        <div class="settings-head">
                            <div class="settings-icon"><i class="bi bi-exclamation-triangle"></i></div>
                            <div><h2>Delete account</h2><p>Permanently remove your profile and all of your data.</p></div>
                        </div>
                        <div class="settings-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div class="small text-muted">
                                This deletes <strong><?= (int) $counts['expenses'] ?></strong> expenses,
                                <strong><?= (int) $counts['categories'] ?></strong> categories and
                                <strong><?= (int) $counts['budgets'] ?></strong> budgets. It cannot be undone.
                            </div>
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                <i class="bi bi-trash me-1"></i>Delete my account
                            </button>
                        </div>
                    </section>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Delete account modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountTitle" aria-hidden="true"
     data-auto-open="<?= $open === 'delete' ? '1' : '0' ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <?= form_open('account/delete', ['novalidate' => 'novalidate']) ?>
                <div class="modal-header modal-header-modern">
                    <div class="modal-icon" style="background:#fee2e2;color:#dc2626"><i class="bi bi-trash"></i></div>
                    <div>
                        <h5 class="modal-title mb-0" id="deleteAccountTitle">Delete your account?</h5>
                        <div class="text-muted small">This is permanent.</div>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger py-2 small">
                        You will lose <strong><?= (int) $counts['expenses'] ?></strong> expenses,
                        <strong><?= (int) $counts['categories'] ?></strong> categories and
                        <strong><?= (int) $counts['budgets'] ?></strong> budgets.
                    </div>
                    <p class="small mb-3">
                        Want a copy first? <a href="<?= site_url('expenses/export') ?>">Download all your expenses as CSV</a>.
                    </p>

                    <div class="mb-3"><?= $pwfield('delete_password', 'delete_password', 'Your password', 'current-password') ?></div>

                    <div class="form-floating">
                        <input type="text" id="confirmText" name="confirm_text" autocomplete="off" placeholder="Type DELETE"
                               class="form-control <?= $err('confirm_text') ? 'is-invalid' : '' ?>">
                        <label for="confirmText">Type DELETE to confirm</label>
                        <?php if ($err('confirm_text')): ?><div class="invalid-feedback"><?= html_escape($err('confirm_text')) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer modal-footer-modern">
                    <button type="button" class="btn btn-link text-secondary text-decoration-none" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger px-4" id="deleteAccountBtn" disabled>Delete everything</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>