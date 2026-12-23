(function () {
    var D = window.DASH;
    if (!D) return;

    var autosubmit = document.querySelector('[data-autosubmit]');
    if (autosubmit) {
        autosubmit.addEventListener('change', function () { if (autosubmit.value) autosubmit.form.submit(); });
    }
    if (typeof Chart === 'undefined' || !document.getElementById('chartDaily')) return;

    var inr = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2 });
    var inrShort = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };

    Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
    Chart.defaults.color = '#64748b';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;

    var centerText = {
        id: 'centerText',
        afterDraw: function (chart, args, opts) {
            if (!opts || !opts.text) return;
            var a = chart.chartArea, ctx = chart.ctx;
            var x = (a.left + a.right) / 2, y = (a.top + a.bottom) / 2;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#94a3b8';
            ctx.font = '600 11px system-ui';
            ctx.fillText(opts.label, x, y - 12);
            ctx.fillStyle = '#0f172a';
            ctx.font = '700 17px system-ui';
            ctx.fillText(opts.text, x, y + 8);
            ctx.restore();
        }
    };

    var yMoney = {
        beginAtZero: true,
        grid: { color: '#f1f5f9' },
        border: { display: false },
        ticks: { callback: function (v) { return inrShort(v); } }
    };

    function pointer(items) {
        return function (evt, els) { evt.native.target.style.cursor = els.length ? 'pointer' : 'default'; };
    }

    /* ---------- Daily / cumulative ---------- */
    var dailyChart = null;
    function buildDaily(mode) {
        if (dailyChart) dailyChart.destroy();
        var d = D.daily, cfg;

        if (mode === 'daily') {
            cfg = {
                type: 'bar',
                data: { labels: d.labels, datasets: [{
                    label: 'Spent', data: d.amounts, backgroundColor: '#6366f1', borderRadius: 4, maxBarThickness: 22
                }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { callbacks: {
                        title: function (i) { return 'Day ' + i[0].label; },
                        label: function (c) { return inr.format(c.parsed.y); } } } },
                    scales: { x: { grid: { display: false } }, y: yMoney }
                }
            };
        } else {
            var sets = [{
                label: 'Spent so far', data: d.cumulative, borderColor: '#4f46e5', borderWidth: 2.5,
                backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .3, pointRadius: 0, pointHoverRadius: 5
            }];
            if (d.projection && d.projection.length) {
                sets.push({
                    label: 'Projected', data: d.projection, borderColor: '#f59e0b', borderWidth: 2,
                    borderDash: [6, 5], fill: false, tension: 0, pointRadius: 0, pointHoverRadius: 4
                });
            }
            cfg = {
                type: 'line',
                data: { labels: d.labels, datasets: sets },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: sets.length > 1, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: { callbacks: {
                            title: function (i) { return 'Day ' + i[0].label; },
                            label: function (c) { return c.dataset.label + ': ' + inr.format(c.parsed.y); } } }
                    },
                    scales: { x: { grid: { display: false } }, y: yMoney }
                }
            };
        }
        dailyChart = new Chart(document.getElementById('chartDaily'), cfg);
    }
    buildDaily('cumulative');

    document.querySelectorAll('[data-daily-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-daily-mode]').forEach(function (b) { b.classList.toggle('active', b === btn); });
            buildDaily(btn.dataset.dailyMode);
        });
    });

    /* ---------- Doughnuts (category + payment) ---------- */
    function doughnut(canvasId, items, label) {
        var el = document.getElementById(canvasId);
        if (!el || !items.length) return;
        new Chart(el, {
            type: 'doughnut',
            data: { labels: items.map(function (i) { return i.name; }), datasets: [{
                data: items.map(function (i) { return i.total; }),
                backgroundColor: items.map(function (i) { return i.color; }),
                borderWidth: 3, borderColor: '#fff', hoverOffset: 6
            }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '68%',
                plugins: {
                    legend: { display: false },
                    centerText: { label: label, text: inrShort(D.total) },
                    tooltip: { callbacks: { label: function (c) {
                        var pct = D.total > 0 ? (c.parsed / D.total * 100).toFixed(1) : 0;
                        return ' ' + c.label + ': ' + inr.format(c.parsed) + ' (' + pct + '%)';
                    } } }
                },
                onHover: pointer(),
                onClick: function (e, els) { if (els.length) window.location.href = items[els[0].index].url; }
            },
            plugins: [centerText]
        });
    }
    doughnut('chartCategory', D.categories, 'Total');
    doughnut('chartPayment', D.payments, 'Total');

    /* ---------- 6-month trend ---------- */
    var tr = D.trend;
    new Chart(document.getElementById('chartTrend'), {
        type: 'bar',
        data: { labels: tr.labels, datasets: [{
            data: tr.totals, borderRadius: 6, maxBarThickness: 38,
            backgroundColor: tr.periods.map(function (p) { return p === D.period ? '#4f46e5' : '#c7d2fe'; })
        }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return inr.format(c.parsed.y); } } } },
            scales: { x: { grid: { display: false } }, y: yMoney },
            onHover: pointer(),
            onClick: function (e, els) {
                if (els.length) window.location.href = D.baseUrl + '?period=' + tr.periods[els[0].index];
            }
        }
    });

    /* ---------- Weekday pattern ---------- */
    var wd = D.weekday, wmax = Math.max.apply(null, wd.totals);
    new Chart(document.getElementById('chartWeekday'), {
        type: 'bar',
        data: { labels: wd.labels, datasets: [{
            data: wd.totals, borderRadius: 6, maxBarThickness: 30,
            backgroundColor: wd.totals.map(function (v) { return (v === wmax && v > 0) ? '#f59e0b' : '#e2e8f0'; })
        }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return inr.format(c.parsed.y); } } } },
            scales: { x: { grid: { display: false } }, y: yMoney }
        }
    });
})();