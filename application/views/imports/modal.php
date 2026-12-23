<?php
$titles = ['expenses' => 'Import Expenses', 'categories' => 'Import Categories', 'budgets' => 'Import Budgets'];
$guides = [
    'categories' => [
        ['Name', 'Required', '2 to 100 characters. Must not already exist.'],
        ['Active', 'Optional', 'Yes or No. Blank means Yes.'],
    ],
    'expenses' => [
        ['Date', 'Required', 'YYYY-MM-DD or DD/MM/YYYY. Not in the future.'],
        ['Title', 'Required', '2 to 150 characters.'],
        ['Category', 'Required', 'Must already exist and be active.'],
        ['Amount', 'Required', 'Greater than 0, up to 2 decimals.'],
        ['Payment Mode', 'Required', 'Cash, UPI or Card.'],
        ['Notes', 'Optional', 'Up to 1000 characters.'],
    ],
    'budgets' => [
        ['Category', 'Required', 'Must already exist and be active.'],
        ['Month', 'Required', 'YYYY-MM, for example 2026-12.'],
        ['Limit', 'Required', 'Greater than 0, up to 2 decimals. One budget per category per month.'],
    ],
];
$title = $titles[$import_type];
$guide = $guides[$import_type];
$q = !empty($import_period) ? '&period=' . urlencode($import_period) : '';
$max_bytes = (int) $this->config->item('import_max_bytes');
$max_label = rtrim(rtrim(number_format((float) $this->config->item('import_max_mb'), 2, '.', ''), '0'), '.');
?>
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalTitle" aria-hidden="true"
     data-base="<?= site_url('imports/' . $import_type) ?>"
     data-max-bytes="<?= $max_bytes ?>" data-max-label="<?= html_escape($max_label) ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header modal-header-modern">
                <div class="modal-icon"><i class="bi bi-upload"></i></div>
                <div>
                    <h5 class="modal-title mb-0" id="importModalTitle"><?= html_escape($title) ?></h5>
                    <div class="text-muted small">Upload an Excel or CSV file. You review it before anything is saved.</div>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <?= form_open_multipart('imports/' . $import_type . '/preview', ['id' => 'importForm', 'novalidate' => 'novalidate']) ?>

                <!-- Step 1: upload -->
                <div id="impStepUpload">
                    <div class="imp-template">
                        <div class="imp-template-icon"><i class="bi bi-file-earmark-spreadsheet"></i></div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">Start with the template</div>
                            <?php if (!empty($import_period)): ?>
                                <div class="small text-muted">Template month: <strong><?= date('F Y', strtotime($import_period . '-01')) ?></strong></div>
                            <?php endif; ?>
                            <div class="small text-muted">
                                <?= $import_type === 'budgets'
                                    ? 'Pre-filled with your categories. Enter a limit for each budget you want to set.'
                                    : 'It has the right columns and 2 sample rows. Replace them with your data.' ?>
                            </div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="btn btn-primary btn-sm" href="<?= site_url('imports/' . $import_type . '/template') . '?format=xlsx' . $q ?>">
                                <i class="bi bi-download me-1"></i>Excel template
                            </a>
                            <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('imports/' . $import_type . '/template') . '?format=csv' . $q ?>"><i class="bi bi-download me-1"></i>CSV template</a>
                        </div>
                    </div>

                    <label for="impFile" id="impDrop" class="imp-drop">
                        <input type="file" id="impFile" class="visually-hidden" accept=".xlsx,.xls,.csv">
                        <i class="bi bi-cloud-arrow-up imp-drop-icon"></i>
                        <div class="imp-drop-title">Drag and drop your file here, or <span>browse</span></div>
                        <div class="small text-muted">Excel (.xlsx, .xls) or CSV &middot; up to <?= html_escape($max_label) ?> MB &middot; up to 1,000 rows</div>
                    </label>

                    <div id="impError" class="alert alert-danger py-2 small mt-3 d-none" role="alert"></div>

                    <details class="imp-guide mt-3">
                        <summary>Column guide</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Column</th>
                                        <th>Needed</th>
                                        <th>Rule</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($guide as $g): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= html_escape($g[0]) ?></td>
                                            <td><?= html_escape($g[1]) ?></td>
                                            <td><?= html_escape($g[2]) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>

                <!-- Step 2: reviewing -->
                <div id="impStepBusy" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary mb-3" role="status" aria-hidden="true"></div>
                    <div class="fw-semibold">Reviewing your file&hellip;</div>
                    <div class="small text-muted" id="impBusyText"></div>
                </div>

                <!-- Step 3: results -->
                <div id="impStepResult" class="d-none">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="imp-chip"><i class="bi bi-file-earmark-spreadsheet"></i><span id="impFileName"></span></span>
                        <span class="imp-chip">Rows <strong id="impTotal">0</strong></span>
                        <span class="imp-chip ok"><i class="bi bi-check-circle"></i>Ready <strong id="impReady">0</strong></span>
                        <span class="imp-chip bad"><i class="bi bi-exclamation-circle"></i>Need fixing <strong id="impBad">0</strong></span>
                        <span class="imp-chip d-none" id="impIgnoredChip"><i class="bi bi-dash-circle"></i>Ignored (no limit) <strong id="impIgnored">0</strong></span>
                    </div>

                    <ul class="nav nav-tabs imp-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="impTabOk" data-bs-toggle="tab" data-bs-target="#impPaneOk" type="button" role="tab">
                                <i class="bi bi-check-circle me-1"></i>Ready to import
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="impTabBad" data-bs-toggle="tab" data-bs-target="#impPaneBad" type="button" role="tab">
                                <i class="bi bi-exclamation-circle me-1"></i>Needs fixing
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content pt-3">
                        <div class="tab-pane fade show active" id="impPaneOk" role="tabpanel">
                            <div class="imp-table-wrap">
                                <table class="table table-sm align-middle mb-0">
                                    <thead id="impOkHead"></thead>
                                    <tbody id="impOkBody"></tbody>
                                </table>
                            </div>
                            <div id="impOkEmpty" class="text-center text-muted py-4 d-none">No valid rows in this file.</div>
                        </div>
                        <div class="tab-pane fade" id="impPaneBad" role="tabpanel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="small text-muted">These rows will be skipped. Fix them in your file and upload it again.</div>
                                <a id="impErrLink" class="btn btn-outline-secondary btn-sm" href="#">
                                    <i class="bi bi-download me-1"></i>Download problem report
                                </a>
                            </div>
                            <div class="imp-table-wrap">
                                <table class="table table-sm align-middle mb-0">
                                    <thead id="impBadHead"></thead>
                                    <tbody id="impBadBody"></tbody>
                                </table>
                            </div>
                            <div id="impBadEmpty" class="text-center text-muted py-4 d-none">No problems found. Every row looks good.</div>
                        </div>
                    </div>

                    <div id="impCommitError" class="alert alert-danger py-2 small mt-3 d-none" role="alert"></div>
                </div>

                <?= form_close() ?>
            </div>

            <div class="modal-footer modal-footer-modern">
                <button type="button" class="btn btn-link text-secondary text-decoration-none me-auto d-none" id="impBack">
                    <i class="bi bi-arrow-left me-1"></i>Choose another file
                </button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary d-none" id="impCommit" disabled>Import</button>
            </div>
        </div>
    </div>
</div>