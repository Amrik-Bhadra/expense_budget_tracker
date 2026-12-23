<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Secure_Controller
{
    protected $active_menu = 'dashboard';

    private $palette = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#14b8a6', '#f43f5e'];
    private $mode_colors = ['Cash' => '#10b981', 'UPI' => '#6366f1', 'Card' => '#0ea5e9'];

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('app');
        $this->load->model(['dashboard_model', 'budget_model']);
    }

    public function index()
    {
        // ---- Period -------------------------------------------------
        $p = parse_period($this->input->get('period'));
        list($year, $month) = $p ?: [(int) date('Y'), (int) date('n')];

        $period     = sprintf('%04d-%02d', $year, $month);
        $is_current = ($period === date('Y-m'));
        $is_future  = ($period > date('Y-m'));
        $first      = mktime(0, 0, 0, $month, 1, $year);
        $start      = date('Y-m-d', $first);
        $end        = date('Y-m-d', strtotime('+1 month', $first));
        $last_day   = date('Y-m-d', strtotime($end . ' -1 day'));
        $dim        = (int) date('t', $first);
        $elapsed    = $is_current ? (int) date('j') : ($is_future ? 0 : $dim);

        // Like-for-like comparison window in the previous month
        $prev_first = strtotime('-1 month', $first);
        $pstart     = date('Y-m-d', $prev_first);
        $pdim       = (int) date('t', $prev_first);
        $pend       = ($elapsed > 0 && $elapsed < $dim)
            ? date('Y-m-d', strtotime($pstart . ' +' . min($elapsed, $pdim) . ' days'))
            : $start;

        // ---- Totals -------------------------------------------------
        $tot        = $this->dashboard_model->totals($start, $end);
        $prev_tot   = $this->dashboard_model->totals($pstart, $pend);
        $total      = (float) $tot->total;
        $prev_total = (float) $prev_tot->total;
        $count      = (int) $tot->cnt;
        $has_data   = $count > 0;

        $mom       = (!$is_future && $prev_total > 0) ? round(($total - $prev_total) / $prev_total * 100, 1) : NULL;
        $avg_day   = $elapsed > 0 ? $total / $elapsed : 0.0;
        $projected = $is_current ? $avg_day * $dim : $total;

        // ---- Categories (+ biggest increase vs last month) ----------
        $cats     = $this->dashboard_model->by_category($start, $end);
        $prev_map = [];
        foreach ($this->dashboard_model->by_category($pstart, $pend) as $pc) {
            $prev_map[$pc->id] = (float) $pc->total;
        }

        $top_increase = NULL;
        foreach ($cats as $c) {
            $c->total = (float) $c->total;
            $c->color = $this->palette[$c->id % count($this->palette)];
            $c->share = $total > 0 ? round($c->total / $total * 100, 1) : 0;
            $c->url   = site_url('expenses') . '?' . http_build_query([
                'category_id' => $c->id, 'date_from' => $start, 'date_to' => $last_day,
            ]);
            $prev = isset($prev_map[$c->id]) ? $prev_map[$c->id] : 0.0;
            $diff = $c->total - $prev;
            if ($diff > 0 && $prev > 0 && (!$top_increase || $diff > $top_increase['diff'])) {
                $top_increase = ['name' => $c->name, 'diff' => $diff, 'pct' => round($diff / $prev * 100)];
            }
        }

        // ---- Payment modes -----------------------------------------
        $payments = $this->dashboard_model->by_payment($start, $end);
        foreach ($payments as $pm) {
            $pm->total = (float) $pm->total;
            $pm->color = isset($this->mode_colors[$pm->mode]) ? $this->mode_colors[$pm->mode] : '#94a3b8';
            $pm->share = $total > 0 ? round($pm->total / $total * 100, 1) : 0;
            $pm->url   = site_url('expenses') . '?' . http_build_query([
                'payment_mode' => $pm->mode, 'date_from' => $start, 'date_to' => $last_day,
            ]);
        }

        // ---- Daily series, weekday pattern, peak day ----------------
        $daily_map  = $this->dashboard_model->daily($start, $end);
        $labels = $amounts = $cumulative = [];
        $running = 0.0;
        for ($d = 1; $d <= $dim; $d++) {
            $amt = isset($daily_map[sprintf('%s-%02d', $period, $d)]) ? $daily_map[sprintf('%s-%02d', $period, $d)] : 0.0;
            $labels[]  = $d;
            $amounts[] = round($amt, 2);
            if ($d <= $elapsed) {
                $running += $amt;
                $cumulative[] = round($running, 2);
            } else {
                $cumulative[] = NULL;
            }
        }

        $projection = [];
        if ($is_current && $elapsed > 0 && $elapsed < $dim) {
            for ($d = 1; $d <= $dim; $d++) {
                $projection[] = $d >= $elapsed ? round($running + $avg_day * ($d - $elapsed), 2) : NULL;
            }
        }

        $weekday = array_fill(0, 7, 0.0);
        foreach ($daily_map as $date => $amt) {
            $weekday[(int) date('N', strtotime($date)) - 1] += $amt;
        }
        $day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        $peak = NULL;
        if ($daily_map) {
            arsort($daily_map);
            $peak_date = key($daily_map);
            $peak = ['date' => $peak_date, 'amount' => $daily_map[$peak_date]];
        }
        $no_spend_days = max(0, $elapsed - count($daily_map));

        // ---- Budgets ------------------------------------------------
        $b_limit = $b_spent = 0.0;
        $health = $over_names = $at_risk = [];
        foreach ($this->budget_model->get_month_overview($month, $year) as $r) {
            if (!$r->budget_id) {
                continue;
            }
            $info = Budget_model::describe($r->limit_amount, $r->spent);
            $b_limit += $info->limit;
            $b_spent += $info->spent;
            $health[] = (object) [
                'name' => $r->name, 'info' => $info,
                'color' => $this->palette[$r->category_id % count($this->palette)],
            ];
            if ($info->level === 'red') {
                $over_names[] = $r->name;
            } elseif ($is_current && $elapsed > 0) {
                $proj = $info->spent / $elapsed * $dim;
                if ($proj > $info->limit) {
                    $at_risk[] = ['name' => $r->name, 'over' => $proj - $info->limit];
                }
            }
        }
        usort($health, function ($a, $b) { return $b->info->percent <=> $a->info->percent; });
        $budget_overall = $b_limit > 0 ? Budget_model::describe($b_limit, $b_spent) : NULL;

        // ---- Insights ----------------------------------------------
        $insights = [];
        $label = date('F Y', $first);

        if (!$has_data) {
            $insights[] = ['info', 'bi-info-circle', 'No expenses recorded for ' . $label . ' yet.'];
        } else {
            if ($over_names) {
                $insights[] = ['danger', 'bi-exclamation-octagon-fill',
                    count($over_names) . (count($over_names) === 1 ? ' category is' : ' categories are') . ' over budget: ' . implode(', ', array_slice($over_names, 0, 3)) . '.'];
            }
            foreach (array_slice($at_risk, 0, 2) as $risk) {
                $insights[] = ['warning', 'bi-speedometer2',
                    'At this pace, ' . $risk['name'] . ' will exceed its budget by about ' . money($risk['over']) . ' by month end.'];
            }
            if ($mom !== NULL) {
                $word = $is_current ? 'the same point last month' : 'the previous month';
                if ($mom > 0) {
                    $insights[] = ['warning', 'bi-graph-up-arrow', 'Spending is up ' . $mom . '% compared to ' . $word . ' (' . money($total) . ' vs ' . money($prev_total) . ').'];
                } elseif ($mom < 0) {
                    $insights[] = ['success', 'bi-graph-down-arrow', 'Spending is down ' . abs($mom) . '% compared to ' . $word . ' (' . money($total) . ' vs ' . money($prev_total) . ').'];
                }
            }
            if ($cats && $cats[0]->share >= 40) {
                $insights[] = ['info', 'bi-pie-chart', $cats[0]->name . ' makes up ' . round($cats[0]->share) . '% of this month\'s spending.'];
            }
            if ($top_increase) {
                $insights[] = ['info', 'bi-arrow-up-right-circle', $top_increase['name'] . ' is up ' . money($top_increase['diff']) . ' (' . $top_increase['pct'] . '%) versus last month.'];
            }
            if ($count >= 5 && max($weekday) > 0) {
                $wi = array_search(max($weekday), $weekday);
                $insights[] = ['info', 'bi-calendar-week', 'You spend the most on ' . $day_names[$wi] . 's (' . money($weekday[$wi]) . ' this month).'];
            }
            if ($elapsed >= 7 && $no_spend_days >= 3) {
                $insights[] = ['success', 'bi-emoji-smile', 'You had ' . $no_spend_days . ' no-spend days so far this month.'];
            }
        }
        $insights = array_slice($insights, 0, 6);

        // ---- 6-month trend ------------------------------------------
        $trend_labels = $trend_totals = $trend_periods = [];
        $tmap = $this->dashboard_model->monthly(date('Y-m-d', strtotime('-5 months', $first)), $end);
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime('-' . $i . ' months', $first);
            $ym = date('Y-m', $ts);
            $trend_labels[]  = date('M y', $ts);
            $trend_periods[] = $ym;
            $trend_totals[]  = isset($tmap[$ym]) ? round($tmap[$ym], 2) : 0;
        }

        // ---- Chart payload -----------------------------------------
        $chart = [
            'baseUrl' => site_url('dashboard'),
            'period'  => $period,
            'label'   => $label,
            'daily'   => ['labels' => $labels, 'amounts' => $amounts, 'cumulative' => $cumulative, 'projection' => $projection],
            'categories' => array_map(function ($c) {
                return ['name' => $c->name, 'total' => $c->total, 'color' => $c->color, 'url' => $c->url];
            }, $cats),
            'payments' => array_map(function ($pm) {
                return ['name' => $pm->mode, 'total' => $pm->total, 'color' => $pm->color, 'url' => $pm->url];
            }, $payments),
            'trend'   => ['labels' => $trend_labels, 'totals' => $trend_totals, 'periods' => $trend_periods],
            'weekday' => ['labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'totals' => array_map(function ($v) { return round($v, 2); }, $weekday)],
            'total'   => $total,
        ];

        $this->render('dashboard/index', [
            'title'          => 'Dashboard',
            'period'         => $period,
            'label'          => $label,
            'prev'           => date('Y-m', $prev_first),
            'next'           => date('Y-m', strtotime('+1 month', $first)),
            'is_current'     => $is_current,
            'is_future'      => $is_future,
            'has_data'       => $has_data,
            'total'          => $total,
            'prev_total'     => $prev_total,
            'mom'            => $mom,
            'count'          => $count,
            'biggest'        => (float) $tot->biggest,
            'avg_day'        => $avg_day,
            'projected'      => $projected,
            'elapsed'        => $elapsed,
            'dim'            => $dim,
            'peak'           => $peak,
            'cats'           => $cats,
            'payments'       => $payments,
            'health'         => array_slice($health, 0, 6),
            'budget_overall' => $budget_overall,
            'b_limit'        => $b_limit,
            'b_spent'        => $b_spent,
            'insights'       => $insights,
            'largest'        => $this->dashboard_model->largest($start, $end, 5),
            'recent'         => $this->dashboard_model->recent(6),
            'chart_json'     => json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            'scripts'        => ['assets/vendor/chartjs/chart.umd.js', 'assets/js/dashboard.js'],
        ]);
    }
}