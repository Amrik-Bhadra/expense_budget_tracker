<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h4 mb-0">Categories</h2>
        <small class="text-muted">Group your expenses. Categories with expenses can be deactivated, not deleted.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
            <i class="bi bi-upload me-1"></i>Import Categories
        </button>
        <button type="button" class="btn btn-primary"
            data-bs-toggle="modal" data-bs-target="#categoryModal" data-mode="create">
            <i class="bi bi-plus-lg me-1"></i>Add Category
        </button>
    </div>
</div>

<div class="card shadow-sm border-0 mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('categories') ?>" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Category name"
                    value="<?= html_escape($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" <?= $status === 'active'   ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-dark flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= site_url('categories') ?>" class="btn btn-outline-secondary flex-fill">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:60px">#</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th class="text-center">Expenses</th>
                    <th>Created</th>
                    <th class="text-end" style="width:220px">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-tags display-6 d-block mb-2"></i>
                            No categories found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $i => $c): ?>
                        <tr>
                            <td class="text-muted"><?= $i + 1 ?></td>
                            <td class="fw-semibold"><?= html_escape($c->name) ?></td>
                            <td>
                                <?php if ($c->is_active): ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= (int) $c->expense_count ?></td>
                            <td class="text-muted"><?= date('d M Y', strtotime($c->created_at)) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" title="Edit"
                                        data-bs-toggle="modal" data-bs-target="#categoryModal"
                                        data-mode="edit"
                                        data-action="<?= site_url('categories/' . $c->id) ?>"
                                        data-name="<?= html_escape($c->name) ?>"
                                        data-active="<?= (int) $c->is_active ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <?= form_open('categories/' . $c->id . '/toggle', ['class' => 'd-inline']) ?>
                                    <button type="submit"
                                        class="btn btn-sm <?= $c->is_active ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                        title="<?= $c->is_active ? 'Deactivate' : 'Activate' ?>">
                                        <i class="bi <?= $c->is_active ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                                    </button>
                                    <?= form_close() ?>

                                    <?php if ((int) $c->expense_count > 0): ?>
                                        <span data-bs-toggle="tooltip" title="Has expenses. Deactivate instead.">
                                            <button class="btn btn-sm btn-outline-danger" disabled><i class="bi bi-trash"></i></button>
                                        </span>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"
                                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                                            data-action="<?= site_url('categories/' . $c->id . '/delete') ?>"
                                            data-name="<?= html_escape($c->name) ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <?= form_open('categories/0/delete') ?>
            <div class="modal-header">
                <h5 class="modal-title">Delete category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Delete <strong data-modal-name></strong>? Any budgets set for it will be removed too. This cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <?= form_open('categories', [
                'id'             => 'categoryForm',
                'novalidate'     => 'novalidate',
                'data-store-url' => site_url('categories'),
            ]) ?>
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalTitle">Add category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="catName" class="form-label">Category name <span class="text-danger">*</span></label>
                    <input type="text" id="catName" name="name" maxlength="100" class="form-control"
                        placeholder="e.g. Groceries" autocomplete="off">
                    <div class="invalid-feedback" id="catNameError"></div>
                </div>
                <div class="form-check form-switch d-none" id="catActiveWrap">
                    <input class="form-check-input" type="checkbox" role="switch" id="catActive" name="is_active" value="1">
                    <label class="form-check-label" for="catActive">Active (available when adding expenses)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="catSubmit">Save</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?php $this->load->view('imports/modal', ['import_type' => 'categories']); ?>