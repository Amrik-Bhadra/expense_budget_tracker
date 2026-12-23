(function () {
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePassword);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('i').className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye');
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    var pw = document.getElementById('regPassword');
    var bar = document.getElementById('pwMeterBar');
    var label = document.getElementById('pwMeterLabel');
    if (!pw || !bar) return;

    var levels = [
        { w: '8%',   c: '#dc2626', t: 'Too short' },
        { w: '30%',  c: '#dc2626', t: 'Weak' },
        { w: '55%',  c: '#f59e0b', t: 'Fair' },
        { w: '80%',  c: '#16a34a', t: 'Good' },
        { w: '100%', c: '#15803d', t: 'Strong' }
    ];

    pw.addEventListener('input', function () {
        var v = pw.value, score = 0;
        if (v.length >= 8) score++;
        if (v.length >= 12) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
        if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) score++;
        var lvl = v.length === 0 ? null : levels[v.length < 8 ? 0 : Math.min(score, 4)];
        bar.style.width = lvl ? lvl.w : '0';
        bar.style.background = lvl ? lvl.c : 'transparent';
        label.textContent = lvl ? lvl.t : 'Use a long, unique password.';
    });
})();