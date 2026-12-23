<?php
$level_name = ['green' => 'On track', 'amber' => 'Near limit', 'red' => 'Over budget'];
$hex        = ['green' => '#16a34a', 'amber' => '#f59e0b', 'red' => '#dc2626'];
$palette    = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#14b8a6', '#f43f5e'];
$return_url = site_url('budgets') . '?period=' . $period;
$money      = function ($n) {
    return '&#8377;' . number_format((float) $n, 2);
};

$is_current = ($period === date('Y-m'));
$days_left  = max(1, (int) date('t') - (int) date('j') + 1);

$counts = ['red' => 0, 'amber' => 0, 'green' => 0, 'none' => 0];
foreach ($rows as $r) {
    $counts[$r->info ? $r->info->level : 'none']++;
}
$overall = $totals['limit'] > 0 ? Budget_model::describe($totals['limit'], $totals['spent']) : NULL;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 mb-1">Budgets</h2>
        <div class="text-muted small">Track spending against your monthly limits.</div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="btn-group" role="group" aria-label="Month">
            <a class="btn btn-light border" href="<?= site_url('budgets') ?>?period=<?= $prev ?>" title="Previous month"><i class="bi bi-chevron-left"></i></a>
            <form method="get" action="<?= site_url('budgets') ?>" class="m-0">
                <input type="month" name="period" value="<?= $period ?>" class="form-control rounded-0 border-start-0 border-end-0 fw-semibold text-center" data-autosubmit aria-label="Choose month">
            </form>
            <a class="btn btn-light border" href="<?= site_url('budgets') ?>?period=<?= $next ?>" title="Next month"><i class="bi bi-chevron-right"></i></a>
        </div>
        <?php if (!$is_current): ?>
            <a class="btn btn-outline-secondary" href="<?= site_url('budgets') ?>">This month</a>
        <?php endif; ?>
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
            <i class="bi bi-upload me-1"></i>Import Budgets
        </button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#budgetModal"
            data-mode="create" data-period="<?= $period ?>">
            <i class="bi bi-plus-lg me-1"></i> Set Budget
        </button>
    </div>
</div>

<?php if ($counts['red'] > 0): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div><strong><?= $counts['red'] ?></strong> <?= $counts['red'] === 1 ? 'category is' : 'categories are' ?> over budget in <?= html_escape($label) ?>.</div>
    </div>
<?php endif; ?>

<!-- Summary banner -->
<div class="hero-card mb-4">
    <div class="row align-items-center g-4">
        <div class="col-auto">
            <?php $p = $overall ? min(100, $overall->percent) : 0;
            $c = $overall ? $hex[$overall->level] : '#cbd5e1'; ?>
            <div class="ring" style="--p:<?= $p ?>; --c:<?= $c ?>">
                <div class="ring-inner">
                    <div class="ring-pct"><?= $overall ? $overall->percent : 0 ?>%</div>
                    <div class="ring-sub">used</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="section-label"><?= html_escape($label) ?></div>
            <div class="hero-amount">
                <?= $money($totals['spent']) ?>
                <span>of <?= $money($totals['limit']) ?> budgeted</span>
            </div>
            <div class="text-muted small mt-1">
                <?php if (!$overall): ?>
                    No budgets set for this month yet. Set one to start tracking.
                <?php elseif ($overall->remaining >= 0): ?>
                    <?= $money($overall->remaining) ?> remaining<?php if ($is_current && $overall->remaining > 0): ?>
                    &middot; about <?= $money($overall->remaining / $days_left) ?> a day for the next <?= $days_left ?> days<?php endif; ?>
                <?php else: ?>
                    <span class="text-danger fw-semibold"><?= $money(abs($overall->remaining)) ?> over the combined budget</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="row g-2 text-center">
                <div class="col-4">
                    <div class="stat-tile">
                        <div class="stat-num" style="color:#16a34a"><?= $counts['green'] ?></div>
                        <div class="stat-lbl">On track</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-tile">
                        <div class="stat-num" style="color:#d97706"><?= $counts['amber'] ?></div>
                        <div class="stat-lbl">Near limit</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-tile">
                        <div class="stat-num" style="color:#dc2626"><?= $counts['red'] ?></div>
                        <div class="stat-lbl">Over budget</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="chip-filter active" data-filter="all">All <span class="ms-1 text-muted"><?= count($rows) ?></span></button>
        <button type="button" class="chip-filter" data-filter="red">Over <span class="ms-1 text-muted"><?= $counts['red'] ?></span></button>
        <button type="button" class="chip-filter" data-filter="amber">Near limit <span class="ms-1 text-muted"><?= $counts['amber'] ?></span></button>
        <button type="button" class="chip-filter" data-filter="green">On track <span class="ms-1 text-muted"><?= $counts['green'] ?></span></button>
        <button type="button" class="chip-filter" data-filter="none">No budget <span class="ms-1 text-muted"><?= $counts['none'] ?></span></button>
    </div>
    <div class="position-relative" style="min-width:220px">
        <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-muted"></i>
        <input type="search" id="budgetSearch" class="form-control rounded-pill ps-5" placeholder="Search category" aria-label="Search category">
    </div>
</div>

<?php if (empty($rows)): ?>
    <div class="card shadow-sm border-0">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-piggy-bank display-6 d-block mb-2"></i>No categories yet. Add a category first.
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($rows as $r):
            $i     = $r->info;
            $lvl   = $i ? $i->level : 'none';
            $color = $i ? $hex[$lvl] : '#94a3b8';
            $av    = $palette[$r->category_id % count($palette)];
            $initial = mb_strtoupper(mb_substr($r->name, 0, 1));
        ?>
            <div class="col-md-6 col-xl-4 budget-item" data-level="<?= $lvl ?>" data-name="<?= html_escape(mb_strtolower($r->name)) ?>">
                <div class="bcard bcard-<?= $lvl ?>" style="--lvl:<?= $color ?>">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bavatar" style="--av:<?= $av ?>"><?= html_escape($initial) ?></div>
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="fw-semibold text-truncate">
                                <?= html_escape($r->name) ?>
                                <?php if (!$r->is_active): ?><span class="badge text-bg-secondary ms-1">inactive</span><?php endif; ?>
                            </div>
                            <?php if ($i): ?>
                                <span class="status-pill status-<?= $lvl ?>"><i class="dot"></i><?= $level_name[$lvl] ?></span>
                            <?php else: ?>
                                <span class="status-pill status-none"><i class="dot"></i>No budget</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($i): ?>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown" aria-label="Actions for <?= html_escape($r->name) ?>">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#budgetModal"
                                            data-mode="edit"
                                            data-action="<?= site_url('budgets/' . $r->budget_id) ?>"
                                            data-category="<?= (int) $r->category_id ?>"
                                            data-period="<?= $period ?>"
                                            data-limit="<?= html_escape($r->limit_amount) ?>">
                                            <i class="bi bi-pencil me-2"></i>Edit limit</button></li>
                                    <li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                            data-action="<?= site_url('budgets/' . $r->budget_id . '/delete') ?>"
                                            data-name="<?= html_escape($r->name) ?> (<?= html_escape($label) ?>)">
                                            <i class="bi bi-trash me-2"></i>Remove budget</button></li>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($i): ?>
                        <div class="d-flex justify-content-between align-items-baseline mt-3">
                            <div><span class="b-spent"><?= $money($i->spent) ?></span> <span class="text-muted small">of <?= $money($i->limit) ?></span></div>
                            <div class="b-pct"><?= $i->percent ?>%</div>
                        </div>
                        <div class="bbar mt-2" role="progressbar" aria-valuenow="<?= min(100, $i->percent) ?>" aria-valuemin="0" aria-valuemax="100"
                            aria-label="<?= html_escape($r->name) ?> budget used">
                            <span style="width:<?= min(100, $i->percent) ?>%"></span>
                            <i class="mark" title="80% mark"></i>
                        </div>
                        <div class="d-flex justify-content-between small mt-2">
                            <?php if ($i->remaining >= 0): ?>
                                <span class="text-muted"><?= $money($i->remaining) ?> left</span>
                                <span class="text-muted"><?= ($is_current && $i->remaining > 0) ? '~' . $money($i->remaining / $days_left) . '/day' : '' ?></span>
                            <?php else: ?>
                                <span class="fw-semibold" style="color:#dc2626"><?= $money(abs($i->remaining)) ?> over</span>
                                <span></span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted small">Spent<br><span class="fw-semibold text-dark fs-6"><?= $money($r->spent) ?></span></div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                data-bs-toggle="modal" data-bs-target="#budgetModal" data-mode="create"
                                data-category="<?= (int) $r->category_id ?>" data-period="<?= $period ?>">
                                <i class="bi bi-plus-lg me-1"></i>Set budget
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div id="noMatch" class="text-center text-muted py-5 d-none">
        <i class="bi bi-search display-6 d-block mb-2"></i>No categories match your filter.
    </div>
<?php endif; ?>

<!-- Budget modal -->
<div class="modal fade" id="budgetModal" tabindex="-1" aria-labelledby="budgetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px">
        <div class="modal-content">
            <?= form_open('budgets', [
                'id' => 'budgetForm',
                'novalidate' => 'novalidate',
                'data-store-url' => site_url('budgets'),
                'class' => 'd-flex flex-column',
            ]) ?>
            <div class="modal-header modal-header-modern">
                <div class="modal-icon"><i class="bi bi-piggy-bank" id="bdIcon"></i></div>
                <div>
                    <h5 class="modal-title mb-0" id="budgetModalTitle">Set budget</h5>
                    <div class="text-muted small" id="budgetModalSub">One budget per category per month</div>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none py-2" id="bdAlert" role="alert"></div>

                <div class="amount-hero text-center mb-4">
                    <label class="section-label" for="bdLimit">Monthly limit</label>
                    <div class="amount-wrap">
                        <span class="amount-symbol">&#8377;</span>
                        <input type="number" id="bdLimit" name="limit_amount" step="0.01" min="0.01"
                            inputmode="decimal" placeholder="0.00" class="form-control amount-input">
                    </div>
                    <div class="invalid-feedback" data-error-for="limit_amount"></div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-7">
                        <div class="form-floating">
                            <select id="bdCategory" name="category_id" class="form-select">
                                <option value="">Select category</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c->id ?>" data-inactive="<?= $c->is_active ? 0 : 1 ?>">
                                        <?= html_escape($c->name) ?><?= $c->is_active ? '' : ' (inactive)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="bdCategory">Category</label>
                        </div>
                        <div class="invalid-feedback" data-error-for="category_id"></div>
                    </div>
                    <div class="col-sm-5">
                        <div class="form-floating">
                            <input type="month" id="bdPeriod" name="period" class="form-control" placeholder="Month">
                            <label for="bdPeriod">Month</label>
                        </div>
                        <div class="invalid-feedback" data-error-for="period"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer modal-footer-modern">
                <button type="button" class="btn btn-link text-secondary text-decoration-none" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4" id="bdSubmit">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="bdSpin" aria-hidden="true"></span>
                    <span id="bdSubmitLabel">Save budget</span>
                </button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- Delete modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <?= form_open('budgets/0/delete') ?>
            <input type="hidden" name="return_url" value="<?= html_escape($return_url) ?>">
            <div class="modal-header">
                <h5 class="modal-title">Remove budget</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">Remove the budget for <strong data-modal-name></strong>? Your expenses are not affected.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Remove</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?php $this->load->view('imports/modal', [
    'import_type'   => 'budgets',
    'import_period' => $period,
]); ?>