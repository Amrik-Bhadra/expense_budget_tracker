(function () {
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { if (el.value) el.form.submit(); });
    });


    var chips = document.querySelectorAll('[data-filter]');
    var items = document.querySelectorAll('.budget-item');
    var search = document.getElementById('budgetSearch');
    var empty = document.getElementById('noMatch');
    var current = 'all';

    function applyFilter() {
        var q = search ? search.value.trim().toLowerCase() : '';
        var shown = 0;
        items.forEach(function (it) {
            var ok = (current === 'all' || it.dataset.level === current) &&
                (!q || it.dataset.name.indexOf(q) !== -1);
            it.classList.toggle('d-none', !ok);
            if (ok) shown++;
        });
        if (empty) empty.classList.toggle('d-none', shown > 0);
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            current = chip.dataset.filter;
            chips.forEach(function (c) { c.classList.toggle('active', c === chip); });
            applyFilter();
        });
    });
    if (search) search.addEventListener('input', applyFilter);

    var modalEl = document.getElementById('budgetModal');
    if (!modalEl) return;

    var form = document.getElementById('budgetForm');
    var f = form.elements;
    var titleEl = document.getElementById('budgetModalTitle');
    var subEl = document.getElementById('budgetModalSub');
    var submitBtn = document.getElementById('bdSubmit');
    var spinEl = document.getElementById('bdSpin');
    var labelEl = document.getElementById('bdSubmitLabel');
    var alertEl = document.getElementById('bdAlert');
    var csrfInput = form.querySelector('input[name="csrf_token"]');
    var saveLabel = 'Save budget';

    function busy(state) {
        submitBtn.disabled = state;
        spinEl.classList.toggle('d-none', !state);
        labelEl.textContent = state ? 'Saving…' : saveLabel;
    }

    function clearErrors() {
        alertEl.classList.add('d-none');
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        form.querySelectorAll('[data-error-for]').forEach(function (el) {
            el.textContent = '';
            el.classList.remove('d-block');
        });
    }

    function showErrors(errors) {
        var known = false;
        Object.keys(errors).forEach(function (field) {
            var box = form.querySelector('[data-error-for="' + field + '"]');
            if (!box) return;
            known = true;
            box.textContent = errors[field];
            box.classList.add('d-block');
            var input = form.querySelector('[name="' + field + '"]');
            if (input) input.classList.add('is-invalid');
        });
        if (!known) {
            alertEl.textContent = errors.message || 'Could not save. Please try again.';
            alertEl.classList.remove('d-none');
        }
        var first = form.querySelector('.is-invalid');
        if (first) first.focus();
    }

    function setCategory(id) {
        Array.prototype.forEach.call(f.category_id.options, function (o) {
            var blocked = o.dataset.inactive === '1' && o.value !== id;
            o.disabled = blocked;
            o.hidden = blocked;
        });
        f.category_id.value = id || '';
    }

    modalEl.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget || { dataset: {} };
        var edit = btn.dataset.mode === 'edit';
        clearErrors();

        titleEl.textContent = edit ? 'Edit budget limit' : 'Set budget';
        subEl.textContent = edit ? 'Category and month are fixed once a budget exists' : 'One budget per category per month';
        saveLabel = edit ? 'Update budget' : 'Save budget';
        form.action = edit ? btn.dataset.action : form.dataset.storeUrl;

        setCategory(btn.dataset.category || '');
        f.period.value = btn.dataset.period || '';
        f.limit_amount.value = edit ? btn.dataset.limit : '';
        f.category_id.disabled = edit;
        f.period.disabled = edit;
        busy(false);
    });

    modalEl.addEventListener('shown.bs.modal', function () {
        f.limit_amount.focus();
        f.limit_amount.select();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearErrors();
        busy(true);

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
                if (r.ok) { window.location.reload(); return; }
                showErrors(r.data.errors || { message: r.data.message });
                busy(false);
            })
            .catch(function () {
                showErrors({ message: 'Request failed. Reload the page and try again.' });
                busy(false);
            });
    });
})();