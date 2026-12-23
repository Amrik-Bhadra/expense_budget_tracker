(function () {
    var root = document.documentElement;
    var toggle = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');

    if (toggle) {
        toggle.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                root.classList.toggle('sidebar-open');
            } else {
                var collapsed = root.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebar', collapsed ? 'collapsed' : 'expanded');
            }
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () { root.classList.remove('sidebar-open'); });
    }

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    document.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget;
        if (!btn || !btn.dataset.action) return;
        var form = e.target.querySelector('form');
        if (form) form.action = btn.dataset.action;
        var name = e.target.querySelector('[data-modal-name]');
        if (name) name.textContent = btn.dataset.name || '';
    });
})();