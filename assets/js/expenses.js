(function () {
    var modalEl = document.getElementById('expenseModal');
    if (!modalEl) return;

    var form       = document.getElementById('expenseForm');
    var f          = form.elements;
    var titleEl    = document.getElementById('expenseModalTitle');
    var subEl      = document.getElementById('expenseModalSub');
    var iconEl     = document.getElementById('exIcon');
    var submitBtn  = document.getElementById('exSubmit');
    var spinEl     = document.getElementById('exSpin');
    var labelEl    = document.getElementById('exSubmitLabel');
    var alertEl    = document.getElementById('exAlert');
    var countEl    = document.getElementById('exNotesCount');
    var csrfInput  = form.querySelector('input[name="csrf_token"]');
    var saveLabel  = 'Save expense';

    function pad(n) { return (n < 10 ? '0' : '') + n; }

    function dateFromToday(daysAgo) {
        var p = form.dataset.today.split('-');
        var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]) - daysAgo);
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    }

    function busy(state) {
        submitBtn.disabled = state;
        spinEl.classList.toggle('d-none', !state);
        labelEl.textContent = state ? 'Saving…' : saveLabel;
    }

    function updateCount() {
        countEl.textContent = f.notes.value.length + ' / 1000';
    }

    function clearErrors() {
        alertEl.classList.add('d-none');
        alertEl.textContent = '';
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
            if (input && input.type !== 'radio') input.classList.add('is-invalid');
        });
        if (!known) {
            alertEl.textContent = errors.message || 'Could not save. Please try again.';
            alertEl.classList.remove('d-none');
        }
        var first = form.querySelector('.is-invalid');
        if (first) first.focus();
    }

    function setPayment(value) {
        form.querySelectorAll('input[name="payment_mode"]').forEach(function (r) {
            r.checked = (r.value === value);
        });
    }

    function setCategory(id) {
        Array.prototype.forEach.call(f.category_id.options, function (o) {
            var blocked = o.dataset.inactive === '1' && o.value !== id;
            o.disabled = blocked;
            o.hidden = blocked;
        });
        f.category_id.value = id || '';
    }

    function setMode(mode) {
        var edit = mode === 'edit';
        titleEl.textContent = edit ? 'Edit expense' : 'Add expense';
        subEl.textContent   = edit ? 'Update the details below' : 'Record a new spend';
        iconEl.className    = 'bi ' + (edit ? 'bi-pencil' : 'bi-plus-lg');
        saveLabel           = edit ? 'Update expense' : 'Save expense';
        labelEl.textContent = saveLabel;
    }

    form.querySelectorAll('[data-days-ago]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            f.expense_date.value = dateFromToday(Number(btn.dataset.daysAgo));
        });
    });

    f.notes.addEventListener('input', updateCount);

    modalEl.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget;
        clearErrors();
        busy(false);

        if (btn && btn.dataset.mode === 'edit') {
            setMode('edit');
            form.action = btn.dataset.action;
            f.title.value = btn.dataset.title;
            setCategory(btn.dataset.category);
            f.amount.value = btn.dataset.amount;
            f.expense_date.value = btn.dataset.date;
            setPayment(btn.dataset.payment);
            f.notes.value = btn.dataset.notes;
        } else {
            setMode('create');
            form.action = form.dataset.storeUrl;
            f.title.value = '';
            setCategory('');
            f.amount.value = '';
            f.expense_date.value = form.dataset.today;
            setPayment('Cash');
            f.notes.value = '';
        }
        updateCount();
    });

    modalEl.addEventListener('shown.bs.modal', function () {
        f.amount.focus();
        f.amount.select();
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