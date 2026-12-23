(function () {
    var modalEl = document.getElementById('categoryModal');
    if (!modalEl) return;

    var form       = document.getElementById('categoryForm');
    var title      = document.getElementById('categoryModalTitle');
    var nameInput  = document.getElementById('catName');
    var nameError  = document.getElementById('catNameError');
    var activeWrap = document.getElementById('catActiveWrap');
    var activeBox  = document.getElementById('catActive');
    var submitBtn  = document.getElementById('catSubmit');
    var csrfInput  = form.querySelector('input[name="csrf_token"]');

    function showError(msg) {
        nameInput.classList.add('is-invalid');
        nameError.textContent = msg;
    }
    function clearError() {
        nameInput.classList.remove('is-invalid');
        nameError.textContent = '';
    }

    modalEl.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget;
        clearError();
        if (btn && btn.dataset.mode === 'edit') {
            title.textContent = 'Edit category';
            form.action = btn.dataset.action;
            nameInput.value = btn.dataset.name;
            activeBox.checked = btn.dataset.active === '1';
            activeWrap.classList.remove('d-none');
        } else {
            title.textContent = 'Add category';
            form.action = form.dataset.storeUrl;
            nameInput.value = '';
            activeBox.checked = true;
            activeWrap.classList.add('d-none');
        }
    });

    modalEl.addEventListener('shown.bs.modal', function () {
        nameInput.focus();
        nameInput.select();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearError();
        submitBtn.disabled = true;

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(function (res) {
            return res.json().then(function (data) { return { ok: res.ok, data: data }; });
        })
        .then(function (r) {
            if (r.data.csrf && csrfInput) csrfInput.value = r.data.csrf;
            if (r.ok) {
                window.location.reload();
                return;
            }
            showError((r.data.errors && r.data.errors.name) || r.data.message || 'Could not save. Please try again.');
            submitBtn.disabled = false;
        })
        .catch(function () {
            showError('Request failed. Reload the page and try again.');
            submitBtn.disabled = false;
        });
    });
})();