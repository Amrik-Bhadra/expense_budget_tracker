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

    var page = document.getElementById('accountPage');

    // Remember the selected tab in the URL (#profile, #email, #password, #danger)
    document.querySelectorAll('.account-nav [data-bs-toggle="pill"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            history.replaceState(null, '', '#' + btn.dataset.bsTarget.substring(1));
        });
    });

    // Open the tab named in the URL, unless a failed submit already chose one
    if (page && !page.dataset.open && /^#[a-z]+$/.test(location.hash)) {
        var tabBtn = document.querySelector('.account-nav [data-bs-target="' + location.hash + '"]');
        if (tabBtn) bootstrap.Tab.getOrCreateInstance(tabBtn).show();
    }

    // Delete-account modal
    var modalEl = document.getElementById('deleteAccountModal');
    if (!modalEl) return;

    var confirmInput = document.getElementById('confirmText');
    var deleteBtn = document.getElementById('deleteAccountBtn');

    function sync() {
        deleteBtn.disabled = confirmInput.value.trim().toUpperCase() !== 'DELETE';
    }
    confirmInput.addEventListener('input', sync);
    sync();

    if (modalEl.dataset.autoOpen === '1') {
        new bootstrap.Modal(modalEl).show();
    }
})();