<?php
$hex    = ['green' => '#16a34a', 'amber' => '#f59e0b', 'red' => '#dc2626'];
$lvl_nm = ['green' => 'On track', 'amber' => 'Near limit', 'red' => 'Over budget'];
$mode_icon = ['Cash' => 'bi-cash-coin', 'UPI' => 'bi-qr-code-scan', 'Card' => 'bi-credit-card-2-front'];
$exp_url = site_url('expenses');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 mb-1">Dashboard &middot; <?= html_escape($label) ?></h2>
        <div class="text-muted small">Your spending, budgets and trends at a glance.</div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="btn-group" role="group" aria-label="Month">
            <a class="btn btn-light border" href="<?= site_url('dashboard') ?>?period=<?= $prev ?>" title="Previous month"><i class="bi bi-chevron-left"></i></a>
            <form method="get" action="<?= site_url('dashboard') ?>" class="m-0">
                <input type="month" name="period" value="<?= $period ?>" max="<?= date('Y-m') ?>"
                       class="form-control rounded-0 border-start-0 border-end-0 fw-semibold text-center"
                       data-autosubmit aria-label="Choose month">
            </form>
            <?php if ($is_current): ?>
                <span class="btn btn-light border disabled"><i class="bi bi-chevron-right"></i></span>
            <?php else: ?>
                <a class="btn btn-light border" href="<?= site_url('dashboard') ?>?period=<?= $next ?>" title="Next month"><i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php if (!$is_current): ?><a class="btn btn-outline-secondary" href="<?= site_url('dashboard') ?>">This month</a><?php endif; ?>
        <a class="btn btn-outline-primary" href="<?= site_url('budgets') ?>?period=<?= $period ?>"><i class="bi bi-piggy-bank me-1"></i>Budgets</a>
        <a class="btn btn-primary" href="<?= $exp_url ?>"><i class="bi bi-plus-lg me-1"></i>Add Expense</a>
    </div>
</div>

<?php if (!empty($insights)): ?>
<div class="row g-2 mb-4">
    <?php foreach ($insights as $in): ?>
        <div class="col-md-6 col-xl-4">
            <div class="insight insight-<?= $in[0] ?>">
                <i class="bi <?= $in[1] ?>"></i>
                <div><?= html_escape($in[2]) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- KPI cards -->
<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-4">
    <div class="col"><div class="kpi-card">
        <div class="kpi-top"><span>Total spent</span><span class="kpi-icon"><i class="bi bi-wallet2"></i></span></div>
        <div class="kpi-value"><?= money($total) ?></div>
        <div class="kpi-sub">
            <?php if ($mom !== NULL): ?>
                <span class="delta <?= $mom > 0 ? 'delta-up' : ($mom < 0 ? 'delta-down' : 'delta-flat') ?>">
                    <i class="bi <?= $mom > 0 ? 'bi-arrow-up-right' : ($mom < 0 ? 'bi-arrow-down-right' : 'bi-dash') ?>"></i><?= abs($mom) ?>%
                </span>
                vs <?= money($prev_total) ?> <?= $is_current ? 'same point last month' : 'previous month' ?>
            <?php else: ?>No earlier data to compare<?php endif; ?>
        </div>
    </div></div>

    <div class="col"><div class="kpi-card">
        <div class="kpi-top"><span>Daily average</span><span class="kpi-icon"><i class="bi bi-calendar-day"></i></span></div>
        <div class="kpi-value"><?= money($avg_day) ?></div>
        <div class="kpi-sub">over <?= $elapsed ?> day<?= $elapsed === 1 ? '' : 's' ?></div>
    </div></div>

    <div class="col"><div class="kpi-card">
        <?php if ($is_current): ?>
            <div class="kpi-top"><span>Projected month-end</span><span class="kpi-icon"><i class="bi bi-bullseye"></i></span></div>
            <div class="kpi-value"><?= money($projected) ?></div>
            <div class="kpi-sub">at the current daily pace (<?= $dim - $elapsed ?> days left)</div>
        <?php else: ?>
            <div class="kpi-top"><span>Highest spending day</span><span class="kpi-icon"><i class="bi bi-lightning-charge"></i></span></div>
            <div class="kpi-value"><?= $peak ? money($peak['amount']) : '—' ?></div>
            <div class="kpi-sub"><?= $peak ? date('D, d M', strtotime($peak['date'])) : 'No spending' ?></div>
        <?php endif; ?>
    </div></div>

    <div class="col"><div class="kpi-card">
        <div class="kpi-top"><span>Budget used</span><span class="kpi-icon"><i class="bi bi-piggy-bank"></i></span></div>
        <?php if ($budget_overall): $bo = $budget_overall; ?>
            <div class="kpi-value" style="color:<?= $hex[$bo->level] ?>"><?= $bo->percent ?>%</div>
            <div class="mini-bar my-1" style="--lvl:<?= $hex[$bo->level] ?>"><span style="width:<?= min(100, $bo->percent) ?>%"></span></div>
            <div class="kpi-sub"><?= money($b_spent) ?> of <?= money($b_limit) ?></div>
        <?php else: ?>
            <div class="kpi-value text-muted">—</div>
            <div class="kpi-sub"><a href="<?= site_url('budgets') ?>?period=<?= $period ?>">Set a budget</a> to track this</div>
        <?php endif; ?>
    </div></div>

    <div class="col"><div class="kpi-card">
        <div class="kpi-top"><span>Transactions</span><span class="kpi-icon"><i class="bi bi-receipt"></i></span></div>
        <div class="kpi-value"><?= $count ?></div>
        <div class="kpi-sub">avg <?= money($count ? $total / $count : 0) ?> &middot; largest <?= money($biggest) ?></div>
    </div></div>
</div>

<?php if (!$has_data): ?>
    <div class="chart-card text-center py-5 mb-4">
        <i class="bi bi-bar-chart-line display-5 text-muted d-block mb-2"></i>
        <h5 class="mb-1">Nothing to chart for <?= html_escape($label) ?></h5>
        <p class="text-muted">Add an expense and your trends will show up here.</p>
        <a class="btn btn-primary" href="<?= $exp_url ?>"><i class="bi bi-plus-lg me-1"></i>Add Expense</a>
    </div>
<?php else: ?>

<!-- Row: daily trend + category split -->
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="chart-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="chart-title">Spending over the month</div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Chart mode">
                    <button type="button" class="btn btn-outline-secondary active" data-daily-mode="cumulative">Cumulative</button>
                    <button type="button" class="btn btn-outline-secondary" data-daily-mode="daily">Daily</button>
                </div>
            </div>
            <div class="chart-box"><canvas id="chartDaily" aria-label="Spending over the month"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card">
            <div class="chart-title mb-2">By category</div>
            <div class="chart-box sm"><canvas id="chartCategory" aria-label="Spending by category"></canvas></div>
            <div class="mt-2">
                <?php foreach (array_slice($cats, 0, 6) as $c): ?>
                    <a class="legend-row" href="<?= html_escape($c->url) ?>">
                        <span class="legend-dot" style="background:<?= $c->color ?>"></span>
                        <span class="flex-grow-1 text-truncate"><?= html_escape($c->name) ?></span>
                        <span class="small text-muted"><?= $c->share ?>%</span>
                        <span class="fw-semibold small"><?= money($c->total) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row: 6-month trend + payment mode + weekday -->
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="chart-card">
            <div class="chart-title mb-2">Last 6 months <small class="text-muted fw-normal">&middot; click a bar to open that month</small></div>
            <div class="chart-box sm"><canvas id="chartTrend" aria-label="Six month trend"></canvas></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="chart-card">
            <div class="chart-title mb-2">Payment mode</div>
            <div class="chart-box sm"><canvas id="chartPayment" aria-label="Payment mode split"></canvas></div>
            <div class="mt-2">
                <?php foreach ($payments as $pm): ?>
                    <a class="legend-row" href="<?= html_escape($pm->url) ?>">
                        <span class="legend-dot" style="background:<?= $pm->color ?>"></span>
                        <i class="bi <?= isset($mode_icon[$pm->mode]) ? $mode_icon[$pm->mode] : 'bi-wallet' ?> text-muted"></i>
                        <span class="flex-grow-1"><?= html_escape($pm->mode) ?></span>
                        <span class="small text-muted"><?= $pm->share ?>%</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card">
            <div class="chart-title mb-2">Spending by weekday</div>
            <div class="chart-box sm"><canvas id="chartWeekday" aria-label="Spending by weekday"></canvas></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Row: budget health, largest, recent -->
<div class="row g-3">
    <div class="col-lg-4">
        <div class="chart-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="chart-title">Budget health</div>
                <a class="small" href="<?= site_url('budgets') ?>?period=<?= $period ?>">View all</a>
            </div>
            <?php if (empty($health)): ?>
                <div class="text-muted small py-4 text-center">No budgets set for this month.</div>
            <?php else: foreach ($health as $h): $i = $h->info; ?>
                <div class="list-row flex-column align-items-stretch gap-1">
                    <div class="d-flex justify-content-between">
                        <span class="fw-semibold text-truncate"><?= html_escape($h->name) ?></span>
                        <span class="status-pill status-<?= $i->level ?>"><i class="dot"></i><?= $i->percent ?>%</span>
                    </div>
                    <div class="mini-bar" style="--lvl:<?= $hex[$i->level] ?>"><span style="width:<?= min(100, $i->percent) ?>%"></span></div>
                    <div class="small text-muted"><?= money($i->spent) ?> of <?= money($i->limit) ?></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="chart-card">
            <div class="chart-title mb-2">Largest expenses</div>
            <?php if (empty($largest)): ?>
                <div class="text-muted small py-4 text-center">No expenses this month.</div>
            <?php else: foreach ($largest as $e): ?>
                <div class="list-row">
                    <div class="flex-grow-1" style="min-width:0">
                        <div class="fw-semibold text-truncate"><?= html_escape($e->title) ?></div>
                        <div class="small text-muted"><?= html_escape($e->category_name) ?> &middot; <?= date('d M', strtotime($e->expense_date)) ?></div>
                    </div>
                    <div class="fw-semibold"><?= money($e->amount) ?></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="chart-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="chart-title">Recent activity</div>
                <a class="small" href="<?= $exp_url ?>">All expenses</a>
            </div>
            <?php if (empty($recent)): ?>
                <div class="text-muted small py-4 text-center">Nothing recorded yet.</div>
            <?php else: foreach ($recent as $e): ?>
                <div class="list-row">
                    <div class="flex-grow-1" style="min-width:0">
                        <div class="fw-semibold text-truncate"><?= html_escape($e->title) ?></div>
                        <div class="small text-muted">
                            <?= html_escape($e->category_name) ?> &middot; <?= date('d M', strtotime($e->expense_date)) ?> &middot; <?= html_escape($e->payment_mode) ?>
                        </div>
                    </div>
                    <div class="fw-semibold"><?= money($e->amount) ?></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<script nonce="<?= $csp_nonce ?>">window.DASH = <?= $chart_json ?>;</script>