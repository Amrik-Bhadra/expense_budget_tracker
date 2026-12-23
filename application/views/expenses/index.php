<?php
$qs         = $this->input->server('QUERY_STRING');
$return_url = current_url() . ($qs ? '?' . $qs : '');
$badge      = ['Cash' => 'text-bg-success', 'UPI' => 'text-bg-primary', 'Card' => 'text-bg-info'];
$pm_icons = ['Cash' => 'bi-cash-coin', 'UPI' => 'bi-qr-code-scan', 'Card' => 'bi-credit-card-2-front'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h4 mb-0">Expenses</h2>
        <small class="text-muted">Record, search and filter your spending.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= html_escape($export_url) ?>" class="btn btn-outline-secondary"
            title="Download the expenses matching the current filters">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
            <i class="bi bi-upload me-1"></i>Import Expenses
        </button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expenseModal" data-mode="create">
            <i class="bi bi-plus-lg me-1"></i> Add Expense
        </button>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Matching expenses</div>
                <div class="fs-4 fw-semibold"><?= (int) $summary->cnt ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Total of matching</div>
                <div class="fs-4 fw-semibold">&#8377;<?= number_format((float) $summary->total, 2) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('expenses') ?>" class="row g-2 align-items-end">
            <div class="col-lg-3 col-md-6">
                <label class="form-label small text-muted mb-1">Search title or notes</label>
                <input type="text" name="q" class="form-control" value="<?= html_escape($filters['q']) ?>" placeholder="e.g. grocery">
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label small text-muted mb-1">Category</label>
                <select name="category_id" class="form-select">
                    <option value="0">All</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c->id ?>" <?= $filters['category_id'] == $c->id ? 'selected' : '' ?>>
                            <?= html_escape($c->name) ?><?= $c->is_active ? '' : ' (inactive)' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small text-muted mb-1">Payment mode</label>
                <select name="payment_mode" class="form-select">
                    <option value="">All</option>
                    <?php foreach (Expense_model::PAYMENT_MODES as $m): ?>
                        <option value="<?= $m ?>" <?= $filters['payment_mode'] === $m ? 'selected' : '' ?>><?= $m ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small text-muted mb-1">From</label>
                <input type="date" name="date_from" class="form-control" max="<?= $today ?>" value="<?= html_escape($filters['date_from']) ?>">
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small text-muted mb-1">To</label>
                <input type="date" name="date_to" class="form-control" max="<?= $today ?>" value="<?= html_escape($filters['date_to']) ?>">
            </div>
            <div class="col-lg-1 col-12 d-flex gap-2">
                <button class="btn btn-dark flex-fill" type="submit" title="Apply"><i class="bi bi-funnel"></i></button>
                <a href="<?= site_url('expenses') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Payment</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end" style="width:120px">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-receipt display-6 d-block mb-2"></i>No expenses found.
                        </td>
                    </tr>
                    <?php else: foreach ($expenses as $e): ?>
                        <tr>
                            <td class="text-nowrap text-muted"><?= date('d M Y', strtotime($e->expense_date)) ?></td>
                            <td>
                                <div class="fw-semibold"><?= html_escape($e->title) ?></div>
                                <?php if ($e->notes): ?>
                                    <div class="small text-muted text-truncate" style="max-width:320px"><?= html_escape($e->notes) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= html_escape($e->category_name) ?><?= $e->category_active ? '' : ' <span class="badge text-bg-secondary">inactive</span>' ?></td>
                            <td><span class="badge <?= $badge[$e->payment_mode] ?>"><?= $e->payment_mode ?></span></td>
                            <td class="text-end fw-semibold">&#8377;<?= number_format((float) $e->amount, 2) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" title="Edit"
                                        data-bs-toggle="modal" data-bs-target="#expenseModal" data-mode="edit"
                                        data-action="<?= site_url('expenses/' . $e->id) ?>"
                                        data-title="<?= html_escape($e->title) ?>"
                                        data-category="<?= (int) $e->category_id ?>"
                                        data-amount="<?= html_escape($e->amount) ?>"
                                        data-date="<?= $e->expense_date ?>"
                                        data-payment="<?= $e->payment_mode ?>"
                                        data-notes="<?= html_escape($e->notes) ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"
                                        data-bs-toggle="modal" data-bs-target="#deleteModal"
                                        data-action="<?= site_url('expenses/' . $e->id . '/delete') ?>"
                                        data-name="<?= html_escape($e->title) ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($summary->cnt > 0): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing <?= $from ?>&ndash;<?= $to ?> of <?= (int) $summary->cnt ?></small>
            <?= $links ?>
        </div>
    <?php endif; ?>
</div>

<!-- Add / Edit modal -->
<div class="modal fade" id="expenseModal" tabindex="-1" aria-labelledby="expenseModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:560px">
        <div class="modal-content">
            <?= form_open('expenses', [
                'id' => 'expenseForm',
                'novalidate' => 'novalidate',
                'data-store-url' => site_url('expenses'),
                'data-today' => $today,
                'class' => 'd-flex flex-column overflow-hidden',
            ]) ?>
            <div class="modal-header modal-header-modern">
                <div class="modal-icon"><i class="bi bi-plus-lg" id="exIcon"></i></div>
                <div>
                    <h5 class="modal-title mb-0" id="expenseModalTitle">Add expense</h5>
                    <div class="text-muted small" id="expenseModalSub">Record a new spend</div>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="alert alert-danger d-none py-2" id="exAlert" role="alert"></div>

                <div class="amount-hero text-center mb-4">
                    <label class="section-label" for="exAmount">Amount</label>
                    <div class="amount-wrap">
                        <span class="amount-symbol">&#8377;</span>
                        <input type="number" id="exAmount" name="amount" step="0.01" min="0.01"
                            inputmode="decimal" placeholder="0.00" class="form-control amount-input">
                    </div>
                    <div class="invalid-feedback" data-error-for="amount"></div>
                </div>

                <div class="mb-3">
                    <div class="form-floating">
                        <input type="text" id="exTitle" name="title" maxlength="150" class="form-control"
                            placeholder="Title" autocomplete="off">
                        <label for="exTitle">What was it for?</label>
                    </div>
                    <div class="invalid-feedback" data-error-for="title"></div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="form-floating">
                            <select id="exCategory" name="category_id" class="form-select">
                                <option value="">Select category</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c->id ?>" data-inactive="<?= $c->is_active ? 0 : 1 ?>">
                                        <?= html_escape($c->name) ?><?= $c->is_active ? '' : ' (inactive)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="exCategory">Category</label>
                        </div>
                        <div class="invalid-feedback" data-error-for="category_id"></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-floating">
                            <input type="date" id="exDate" name="expense_date" max="<?= $today ?>" class="form-control" placeholder="Date">
                            <label for="exDate">Date</label>
                        </div>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-light border rounded-pill" data-days-ago="0">Today</button>
                            <button type="button" class="btn btn-sm btn-light border rounded-pill" data-days-ago="1">Yesterday</button>
                        </div>
                        <div class="invalid-feedback" data-error-for="expense_date"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="section-label mb-2">Payment mode</div>
                    <div class="row g-2">
                        <?php foreach (Expense_model::PAYMENT_MODES as $m): ?>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="payment_mode" id="pm<?= $m ?>" value="<?= $m ?>" autocomplete="off">
                                <label class="pay-card" for="pm<?= $m ?>">
                                    <i class="bi <?= $pm_icons[$m] ?>"></i><span><?= $m ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="invalid-feedback" data-error-for="payment_mode"></div>
                </div>

                <div>
                    <div class="form-floating">
                        <textarea id="exNotes" name="notes" maxlength="1000" class="form-control"
                            placeholder="Notes" style="height:92px"></textarea>
                        <label for="exNotes">Notes (optional)</label>
                    </div>
                    <div class="d-flex">
                        <div class="invalid-feedback" data-error-for="notes"></div>
                        <small class="text-muted ms-auto mt-1" id="exNotesCount">0 / 1000</small>
                    </div>
                </div>
            </div>

            <div class="modal-footer modal-footer-modern">
                <button type="button" class="btn btn-link text-secondary text-decoration-none" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4" id="exSubmit">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="exSpin" aria-hidden="true"></span>
                    <span id="exSubmitLabel">Save expense</span>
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
            <?= form_open('expenses/0/delete') ?>
            <input type="hidden" name="return_url" value="<?= html_escape($return_url) ?>">
            <div class="modal-header">
                <h5 class="modal-title">Delete expense</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">Delete <strong data-modal-name></strong>? This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>


<?php $this->load->view('imports/modal', ['import_type' => 'expenses']); ?>