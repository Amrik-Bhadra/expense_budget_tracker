(function () {
    var modalEl = document.getElementById('importModal');
    if (!modalEl) return;

    var base = modalEl.dataset.base;
    var form = document.getElementById('importForm');
    var csrf = form.querySelector('input[type="hidden"]');
    var MAX_BYTES = parseInt(modalEl.dataset.maxBytes, 10) || 2 * 1024 * 1024;
    var token = null;

    function $(id) { return document.getElementById(id); }

    var steps = { upload: $('impStepUpload'), busy: $('impStepBusy'), result: $('impStepResult') };

    function show(name) {
        Object.keys(steps).forEach(function (k) { steps[k].classList.toggle('d-none', k !== name); });
        $('impBack').classList.toggle('d-none', name !== 'result');
        $('impCommit').classList.toggle('d-none', name !== 'result');
    }

    function setError(msg) {
        var box = $('impError');
        box.textContent = msg || '';
        box.classList.toggle('d-none', !msg);
    }

    function post(url, fd) {
        return fetch(url, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            return res.json().catch(function () {
                return { status: 'error', message: 'Unexpected server response (HTTP ' + res.status + ').' };
            });
        });
    }

    function reset() {
        token = null;
        $('impFile').value = '';
        setError('');
        $('impCommitError').classList.add('d-none');
        $('impDrop').classList.remove('is-over');
        show('upload');
    }

    /* ---------- choosing / dropping a file ---------- */

    function handleFile(file) {
        if (!file) return;
        setError('');

        if (!/\.(xlsx|xls|csv)$/i.test(file.name)) {
            setError('Only .xlsx, .xls or .csv files are accepted.');
            return;
        }
        if (file.size > MAX_BYTES) {
            setError('The file is larger than ' + (modalEl.dataset.maxLabel || '2') + ' MB.');
            return;
        }

        $('impBusyText').textContent = file.name;
        show('busy');

        var fd = new FormData();
        fd.append('file', file);
        fd.append(csrf.name, csrf.value);

        post(base + '/preview', fd).then(function (r) {
            if (r.status !== 'ok') {
                show('upload');
                setError(r.message || 'Could not review the file.');
                return;
            }
            render(r);
        }).catch(function () {
            show('upload');
            setError('Network error. Please try again.');
        });
    }

    $('impFile').addEventListener('change', function () {
        handleFile(this.files[0]);
        this.value = '';
    });

    var drop = $('impDrop');
    ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); });
    });
    drop.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files.length) handleFile(e.dataTransfer.files[0]);
    });

    /* ---------- rendering results (textContent only, never innerHTML) ---------- */

    function addCell(tr, tag, text, cls) {
        var el = document.createElement(tag);
        el.textContent = text;
        if (cls) el.className = cls;
        tr.appendChild(el);
        return el;
    }

    function renderTable(head, body, columns, rows, withErrors) {
        head.textContent = '';
        body.textContent = '';

        var hr = document.createElement('tr');
        addCell(hr, 'th', 'Row');
        columns.forEach(function (c) { addCell(hr, 'th', c.label); });
        if (withErrors) addCell(hr, 'th', 'What to fix');
        head.appendChild(hr);

        rows.forEach(function (r) {
            var tr = document.createElement('tr');
            addCell(tr, 'td', String(r.line), 'text-muted');
            columns.forEach(function (c) {
                var v = r.cells[c.key];
                addCell(tr, 'td', v === null || v === undefined ? '' : String(v), 'imp-cell');
            });
            if (withErrors) {
                var td = document.createElement('td');
                var ul = document.createElement('ul');
                ul.className = 'imp-errors';
                r.errors.forEach(function (m) {
                    var li = document.createElement('li');
                    li.textContent = m;
                    ul.appendChild(li);
                });
                td.appendChild(ul);
                tr.appendChild(td);
            }
            body.appendChild(tr);
        });
    }

    function render(r) {
        token = r.token;

        $('impFileName').textContent = r.file;
        $('impTotal').textContent = r.total;
        $('impReady').textContent = r.valid.length;
        $('impBad').textContent = r.invalid.length;

        var ign = r.ignored || 0;
        $('impIgnored').textContent = ign;
        $('impIgnoredChip').classList.toggle('d-none', ign === 0);

        renderTable($('impOkHead'), $('impOkBody'), r.columns, r.valid, false);
        renderTable($('impBadHead'), $('impBadBody'), r.columns, r.invalid, true);

        $('impOkEmpty').classList.toggle('d-none', r.valid.length > 0);
        $('impBadEmpty').classList.toggle('d-none', r.invalid.length > 0);
        $('impErrLink').classList.toggle('d-none', r.invalid.length === 0);
        $('impErrLink').href = base + '/errors/' + r.token;

        var btn = $('impCommit');
        btn.disabled = r.valid.length === 0;
        btn.textContent = 'Import ' + r.valid.length + ' valid ' + (r.valid.length === 1 ? 'row' : 'rows');

        $('impCommitError').classList.add('d-none');
        show('result');

        var tab = r.valid.length > 0 ? $('impTabOk') : $('impTabBad');
        bootstrap.Tab.getOrCreateInstance(tab).show();
    }

    /* ---------- import the valid rows ---------- */

    $('impCommit').addEventListener('click', function () {
        if (!token) return;
        var btn = this;
        var label = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Importing...';

        var fd = new FormData();
        fd.append(csrf.name, csrf.value);
        fd.append('token', token);

        post(base + '/commit', fd).then(function (r) {
            if (r.status === 'ok') {
                window.location.reload();
                return;
            }
            var box = $('impCommitError');
            box.textContent = r.message || 'Import failed.';
            box.classList.remove('d-none');
            btn.disabled = false;
            btn.textContent = label;
        }).catch(function () {
            var box = $('impCommitError');
            box.textContent = 'Network error. Nothing was imported. Please try again.';
            box.classList.remove('d-none');
            btn.disabled = false;
            btn.textContent = label;
        });
    });

    $('impBack').addEventListener('click', reset);
    modalEl.addEventListener('show.bs.modal', reset);
})();