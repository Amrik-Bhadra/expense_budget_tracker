<?php defined('BASEPATH') or exit('No direct script access allowed');

class Imports extends Secure_Controller
{
    protected $post_only = ['preview', 'commit'];

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['category_model', 'expense_model', 'budget_model']);
        $this->load->library('importer');
    }

    /* ---------- Template download ---------- */
    public function template($type)
    {
        $spec     = $this->_spec($type);
        $format   = ($this->input->get('format') === 'csv') ? 'csv' : 'xlsx';
        $filename = $type . '_template';

        if ($type === 'budgets') {
            list($y, $m) = $this->_period_param($this->input->get('period'));
            $filename = 'budget_' . strtolower(date('M', mktime(0, 0, 0, $m, 1, $y))) . '_' . $y . '_template';

            $spec['samples'] = $this->_budget_template_rows($y, $m);

            if (!$spec['samples']) {
                array_unshift(
                    $spec['notes'],
                    'Every active category already has a budget for ' . date('F Y', mktime(0, 0, 0, $m, 1, $y))
                        . ', so no rows are pre-filled. Choose another month on the Budgets screen.'
                );
            }
        }
        $this->importer->template($filename, $spec['columns'], $spec['samples'], $spec['notes'], $format, $spec['lists']);
    }

    /** Accepts YYYY-MM; anything else falls back to the current month. */
    private function _period_param($v)
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', (string) $v, $mt)) {
            $y = (int) $mt[1];
            $m = (int) $mt[2];
            if ($m >= 1 && $m <= 12 && $y >= 2000 && $y <= 2100) {
                return [$y, $m];
            }
        }
        return [(int) date('Y'), (int) date('n')];
    }

    /** One row per active category with no budget yet for the given month. Limit is left blank. */
    private function _budget_template_rows($y, $m)
    {
        $period   = sprintf('%04d-%02d', $y, $m);
        $existing = $this->budget_model->keys();

        $rows = [];
        foreach ($this->category_model->name_map() as $c) {
            if (!(int) $c->is_active) {
                continue;
            }
            if (isset($existing[$c->id . '-' . $y . '-' . $m])) {
                continue;
            }
            $rows[] = [$c->name, $period, ''];
        }
        usort($rows, function ($a, $b) {
            return strcasecmp($a[0], $b[0]);
        });
        return $rows;
    }

    /* ---------- Step 1: upload and review (nothing is saved to the database) ---------- */

    public function preview($type)
    {
        $max_bytes = (int) $this->config->item('import_max_bytes');
        $spec = $this->_spec($type);
        $this->importer->purge_old();

        $f = isset($_FILES['file']) ? $_FILES['file'] : NULL;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return $this->_json(['status' => 'error', 'message' => 'Choose a file to upload.'], 422);
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return $this->_json(['status' => 'error', 'message' => 'The upload failed. The file may be larger than the server allows.'], 422);
        }
        if ($f['size'] > $max_bytes) {
            $label = rtrim(rtrim(number_format((float) $this->config->item('import_max_mb'), 2, '.', ''), '0'), '.');
            return $this->_json(['status' => 'error', 'message' => 'The file is larger than ' . $label . ' MB.'], 422);
        }

        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], TRUE)) {
            return $this->_json(['status' => 'error', 'message' => 'Only .xlsx, .xls or .csv files are accepted.'], 422);
        }
        if (!$this->importer->sniff($f['tmp_name'], $ext)) {
            return $this->_json(['status' => 'error', 'message' => 'This does not look like a real .' . $ext . ' file.'], 422);
        }

        $parsed = $this->importer->parse($f['tmp_name'], $ext, $spec['columns']);
        if (isset($parsed['error'])) {
            return $this->_json(['status' => 'error', 'message' => $parsed['error']], 422);
        }

        $ignored = 0;
        if ($type === 'budgets') {
            $parsed['rows'] = array_values(array_filter($parsed['rows'], function ($r) use (&$ignored) {
                if (trim($r['raw']['limit']) === '') {
                    $ignored++;
                    return FALSE;
                }
                return TRUE;
            }));
        }

        if (!$parsed['rows']) {
            $msg = $ignored > 0
                ? 'No budget limits were filled in. Enter a Limit on at least one row.'
                : 'No data rows were found below the header row.';
            return $this->_json(['status' => 'error', 'message' => $msg], 422);
        }

        list($valid, $invalid) = $this->_validate_all($type, $parsed['rows']);

        $name  = mb_substr(basename(str_replace('\\', '/', $f['name'])), 0, 120);
        $token = $this->importer->store($this->user_id, [
            'type'    => $type,
            'file'    => $name,
            'valid'   => array_map(function ($r) {
                return ['line' => $r['line'], 'raw' => $r['raw']];
            }, $valid),
            'invalid' => $invalid,
        ]);

        $columns = [];
        foreach ($spec['columns'] as $key => $def) {
            $columns[] = ['key' => $key, 'label' => $def[0]];
        }

        return $this->_json([
            'status'  => 'ok',
            'token'   => $token,
            'file'    => $name,
            'columns' => $columns,
            'total'   => count($valid) + count($invalid),
            'valid'   => array_map(function ($r) {
                return ['line' => $r['line'], 'cells' => $r['cells']];
            }, $valid),
            'invalid' => array_map(function ($r) {
                return ['line' => $r['line'], 'cells' => $r['raw'], 'errors' => $r['errors']];
            }, $invalid),
            'ignored' => $ignored,
        ]);
    }

    /* ---------- Step 2: import the valid rows ---------- */

    public function commit($type)
    {
        $spec  = $this->_spec($type);
        $token = (string) $this->input->post('token');
        $saved = $this->importer->load($this->user_id, $token);

        if (!$saved || $saved['type'] !== $type) {
            return $this->_json(['status' => 'error', 'message' => 'This review has expired. Please upload the file again.'], 410);
        }

        // Re-check everything now: the data may have changed since the review
        list($valid, $invalid_now) = $this->_validate_all($type, $saved['valid']);

        if (!$valid) {
            return $this->_json(['status' => 'error', 'message' => 'None of the rows can be imported any more. Please upload the file again.'], 422);
        }

        $data = array_map(function ($r) {
            return $r['data'];
        }, $valid);

        $this->db->trans_start();
        $this->_insert($type, $data);
        $this->db->trans_complete();

        if (!$this->db->trans_status()) {
            return $this->_json(['status' => 'error', 'message' => 'Could not save the rows. Nothing was imported. Please try again.'], 500);
        }

        $this->importer->delete($this->user_id, $token);

        $n       = count($valid);
        $skipped = count($saved['invalid']) + count($invalid_now);
        $message = 'Imported ' . $n . ' ' . ($n === 1 ? $spec['one'] : $spec['many']) . '.';
        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' row' . ($skipped === 1 ? ' was' : 's were') . ' skipped.';
        }
        $this->session->set_flashdata('success', $message);

        if ($type === 'expenses') {
            $this->_budget_warning($data);
        }
        return $this->_json(['status' => 'ok', 'imported' => $n]);
    }

    /* ---------- Error report (CSV of the rows that need fixing) ---------- */

    public function errors($type, $token = '')
    {
        $spec  = $this->_spec($type);
        $saved = $this->importer->load($this->user_id, $token);
        if (!$saved || $saved['type'] !== $type) {
            show_404();
        }

        $header = ['Row'];
        foreach ($spec['columns'] as $def) {
            $header[] = $def[0];
        }
        $header[] = 'Problems';

        $rows = [];
        foreach ($saved['invalid'] as $r) {
            $row = [$r['line']];
            foreach ($spec['columns'] as $key => $def) {
                $row[] = isset($r['raw'][$key]) ? $r['raw'][$key] : '';
            }
            $row[] = implode(' | ', $r['errors']);
            $rows[] = $row;
        }
        $this->importer->download_csv('import-problems-' . $type . '.csv', $header, $rows);
    }

    /* ================= Specification per import type ================= */

    private function _spec($type)
    {
        $today     = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $month     = date('Y-m');

        $all = [
            'categories' => [
                'one' => 'category',
                'many' => 'categories',
                'columns' => [
                    'name'   => ['Name',   ['category', 'category name'], TRUE],
                    'active' => ['Active', ['status', 'is active'],       FALSE],
                ],
                'samples' => [['Groceries', 'Yes'], ['Pet Care', 'Yes']],
                'lists'   => [2 => 'Yes,No'],
                'notes'   => [
                    'Name: required, 2 to 100 characters, and must not already exist (case is ignored).',
                    'Active: Yes or No. Leave blank for Yes.',
                    'Delete the two sample rows before importing your own data.',
                ],
            ],
            'expenses' => [
                'one' => 'expense',
                'many' => 'expenses',
                'columns' => [
                    'date'         => ['Date',         ['expense date'],                       TRUE],
                    'title'        => ['Title',        ['description', 'name'],                TRUE],
                    'category'     => ['Category',     [],                                     TRUE],
                    'amount'       => ['Amount',       ['amount inr', 'value'],                TRUE],
                    'payment_mode' => ['Payment Mode', ['payment', 'mode', 'payment method'], TRUE],
                    'notes'        => ['Notes',        ['note', 'remarks'],                    FALSE],
                ],
                'samples' => [
                    [$yesterday, 'Weekly groceries', 'Food', 1250.50, 'UPI', 'Sample row - delete me'],
                    [$today, 'Auto fare', 'Transport', 85, 'Cash', ''],
                ],
                'lists'   => [5 => 'Cash,UPI,Card'],
                'notes'   => [
                    'Date: YYYY-MM-DD (for example 2026-12-20) or DD/MM/YYYY, day first. Not in the future.',
                    'Title: required, 2 to 150 characters.',
                    'Category: must already exist and be active. Match the name shown in the Categories screen.',
                    'Amount: a number greater than 0, up to 2 decimals.',
                    'Payment Mode: Cash, UPI or Card.',
                    'Notes: optional, up to 1000 characters.',
                    'Delete the two sample rows before importing your own data.',
                ],
            ],
            'budgets' => [
                'one' => 'budget',
                'many' => 'budgets',
                'columns' => [
                    'category' => ['Category', [],                                   TRUE],
                    'month'    => ['Month',    ['period', 'month year'],             TRUE],
                    'limit'    => ['Limit',    ['limit amount', 'budget', 'amount'], TRUE],
                ],
                'samples' => [],
                'lists'   => [],
                'notes'   => [
                    'The Category column is pre-filled with your active categories that have no budget this month.',
                    'Limit: enter an amount greater than 0 (up to 2 decimals) for each budget you want. Rows left without a Limit are ignored.',
                    'Month: YYYY-MM (for example 2026-12). You can change it to budget a different month.',
                    'Category: must already exist and be active. A name that is not in your categories is reported as a problem.',
                    'Only one budget per category per month. Existing budgets are not overwritten.',
                ],
            ],
        ];

        if (!isset($all[$type])) {
            show_404();
        }
        return $all[$type];
    }

    /* ================= Validation (shared by review and import) ================= */

    private function _validate_all($type, array $rows)
    {
        $ctx    = $this->_context($type);
        $method = '_v_' . $type;
        $valid  = $invalid = [];

        foreach ($rows as $row) {
            list($data, $cells, $errors) = $this->$method($row['raw'], $row['line'], $ctx);
            if ($errors) {
                $invalid[] = ['line' => $row['line'], 'raw' => $row['raw'], 'errors' => $errors];
            } else {
                $valid[] = ['line' => $row['line'], 'raw' => $row['raw'], 'data' => $data, 'cells' => $cells];
            }
        }
        return [$valid, $invalid];
    }

    private function _context($type)
    {
        switch ($type) {
            case 'categories':
                return ['existing' => $this->category_model->name_map(), 'seen' => []];
            case 'expenses':
                return ['cats' => $this->category_model->name_map()];
            default: // budgets
                return [
                    'cats'     => $this->category_model->name_map(),
                    'existing' => $this->budget_model->keys(),
                    'seen'     => [],
                ];
        }
    }

    private function _v_categories(array $raw, $line, array &$ctx)
    {
        $errors = [];
        $name = trim(preg_replace('/\s+/u', ' ', $raw['name']));
        $key  = mb_strtolower($name);
        $len  = mb_strlen($name);

        if ($name === '') {
            $errors[] = 'Name is required.';
        } elseif ($len < 2 || $len > 100) {
            $errors[] = 'Name must be 2 to 100 characters.';
        } elseif (isset($ctx['existing'][$key])) {
            $errors[] = 'A category named "' . $name . '" already exists.';
        } elseif (isset($ctx['seen'][$key])) {
            $errors[] = 'Duplicate of row ' . $ctx['seen'][$key] . ' in this file.';
        }

        $active = $this->_yes_no($raw['active']);
        if ($active === NULL) {
            $errors[] = 'Active must be Yes or No.';
        }

        if ($errors) {
            return [NULL, [], $errors];
        }
        $ctx['seen'][$key] = $line;
        return [
            ['name' => $name, 'is_active' => $active],
            ['name' => $name, 'active' => $active ? 'Yes' : 'No'],
            [],
        ];
    }

    private function _v_expenses(array $raw, $line, array &$ctx)
    {
        $errors = [];

        $date = $this->_parse_date($raw['date']);
        if ($raw['date'] === '') {
            $errors[] = 'Date is required.';
        } elseif ($date === NULL) {
            $errors[] = 'Date "' . $this->_clip($raw['date']) . '" is not valid. Use YYYY-MM-DD or DD/MM/YYYY.';
        } elseif ($date > date('Y-m-d')) {
            $errors[] = 'Date cannot be in the future.';
        }

        $title = trim(preg_replace('/\s+/u', ' ', $raw['title']));
        $tlen  = mb_strlen($title);
        if ($title === '') {
            $errors[] = 'Title is required.';
        } elseif ($tlen < 2 || $tlen > 150) {
            $errors[] = 'Title must be 2 to 150 characters.';
        }

        $category = $this->_find_category($raw['category'], $ctx['cats'], $errors);

        list($amount, $amount_err) = $this->_parse_amount($raw['amount'], 'Amount');
        if ($amount_err) {
            $errors[] = $amount_err;
        }

        $mode = NULL;
        foreach (['Cash', 'UPI', 'Card'] as $m) {
            if (strcasecmp($m, trim($raw['payment_mode'])) === 0) {
                $mode = $m;
            }
        }
        if ($mode === NULL) {
            $errors[] = trim($raw['payment_mode']) === ''
                ? 'Payment Mode is required (Cash, UPI or Card).'
                : 'Payment Mode "' . $this->_clip($raw['payment_mode']) . '" is not valid. Use Cash, UPI or Card.';
        }

        $notes = trim($raw['notes']);
        if (mb_strlen($notes) > 1000) {
            $errors[] = 'Notes must be 1000 characters or fewer.';
        }

        if ($errors) {
            return [NULL, [], $errors];
        }
        return [
            [
                'title'        => $title,
                'category_id'  => (int) $category->id,
                'amount'       => $amount,
                'expense_date' => $date,
                'payment_mode' => $mode,
                'notes'        => $notes === '' ? NULL : $notes,
            ],
            [
                'date'         => $date,
                'title'        => $title,
                'category'     => $category->name,
                'amount'       => number_format((float) $amount, 2),
                'payment_mode' => $mode,
                'notes'        => $notes,
            ],
            [],
        ];
    }

    private function _v_budgets(array $raw, $line, array &$ctx)
    {
        $errors = [];

        $category = $this->_find_category($raw['category'], $ctx['cats'], $errors);

        $period = $this->_parse_period($raw['month']);
        if ($raw['month'] === '') {
            $errors[] = 'Month is required.';
        } elseif ($period === NULL) {
            $errors[] = 'Month "' . $this->_clip($raw['month']) . '" is not valid. Use YYYY-MM, for example 2026-12.';
        }

        list($limit, $limit_err) = $this->_parse_amount($raw['limit'], 'Limit');
        if ($limit_err) {
            $errors[] = $limit_err;
        }

        $key = NULL;
        if ($category && $period) {
            $key   = $category->id . '-' . $period[0] . '-' . $period[1];
            $label = date('F Y', mktime(0, 0, 0, $period[1], 1, $period[0]));
            if (isset($ctx['existing'][$key])) {
                $errors[] = 'A budget for "' . $category->name . '" in ' . $label . ' already exists.';
            } elseif (isset($ctx['seen'][$key])) {
                $errors[] = 'Duplicate of row ' . $ctx['seen'][$key] . ' in this file.';
            }
        }

        if ($errors) {
            return [NULL, [], $errors];
        }
        $ctx['seen'][$key] = $line;
        return [
            ['category_id' => (int) $category->id, 'month' => $period[1], 'year' => $period[0], 'limit_amount' => $limit],
            [
                'category' => $category->name,
                'month'    => date('M Y', mktime(0, 0, 0, $period[1], 1, $period[0])),
                'limit'    => number_format((float) $limit, 2),
            ],
            [],
        ];
    }

    /* ---------- small helpers ---------- */

    private function _find_category($name, array $cats, array &$errors)
    {
        $name = trim($name);
        if ($name === '') {
            $errors[] = 'Category is required.';
            return NULL;
        }
        $key = mb_strtolower($name);
        if (!isset($cats[$key])) {
            $errors[] = 'Category "' . $this->_clip($name) . '" is not in your categories. Add it on the Categories screen first, or correct the spelling.';
            return NULL;
        }
        if (!(int) $cats[$key]->is_active) {
            $errors[] = 'Category "' . $cats[$key]->name . '" is inactive.';
            return NULL;
        }
        return $cats[$key];
    }

    private function _clip($v)
    {
        $v = (string) $v;
        return mb_strlen($v) > 40 ? mb_substr($v, 0, 40) . '...' : $v;
    }

    private function _yes_no($v)
    {
        $v = mb_strtolower(trim($v));
        if ($v === '' || in_array($v, ['yes', 'y', '1', 'true', 'active'], TRUE)) {
            return 1;
        }
        if (in_array($v, ['no', 'n', '0', 'false', 'inactive'], TRUE)) {
            return 0;
        }
        return NULL;
    }

    private function _parse_date($v)
    {
        $v = trim(preg_replace('/[ T]\d{1,2}:\d{2}.*$/', '', trim($v)));
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $v, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
        } elseif (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $v, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
        } else {
            return NULL;
        }
        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : NULL;
    }

    private function _parse_period($v)
    {
        $v = trim($v);
        if (preg_match('/^(\d{4})-(\d{1,2})(-\d{1,2})?$/', $v, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
        } elseif (preg_match('/^(\d{1,2})[\/\-](\d{4})$/', $v, $m)) {
            $mo = (int) $m[1];
            $y = (int) $m[2];
        } else {
            $dt = FALSE;
            foreach (['!M Y', '!F Y', '!M-Y', '!F-Y', '!M-y'] as $fmt) {
                $dt = DateTime::createFromFormat($fmt, $v);
                if ($dt) {
                    break;
                }
            }
            if (!$dt) {
                return NULL;
            }
            $y = (int) $dt->format('Y');
            $mo = (int) $dt->format('n');
        }
        return ($mo >= 1 && $mo <= 12 && $y >= 2000 && $y <= 2100) ? [$y, $mo] : NULL;
    }

    /** @return array [normalized string|NULL, error|NULL] */
    private function _parse_amount($v, $label)
    {
        $v = preg_replace('/[\s,₹]/u', '', (string) $v);
        if ($v === '') {
            return [NULL, $label . ' is required.'];
        }
        if (!preg_match('/^-?\d+(\.\d+)?$/', $v)) {
            return [NULL, $label . ' "' . $this->_clip($v) . '" is not a number.'];
        }
        $n = (float) $v;
        if ($n <= 0) {
            return [NULL, $label . ' must be greater than 0.'];
        }
        if (abs($n - round($n, 2)) > 0.000001) {
            return [NULL, $label . ' can have at most 2 decimal places.'];
        }
        if ($n > 9999999999.99) {
            return [NULL, $label . ' is too large.'];
        }
        return [number_format($n, 2, '.', ''), NULL];
    }

    /* ---------- saving ---------- */

    private function _insert($type, array $rows)
    {
        switch ($type) {
            case 'categories':
                return $this->category_model->create_batch($rows);
            case 'expenses':
                return $this->expense_model->create_batch($rows);
            default:
                return $this->budget_model->create_batch($rows);
        }
    }

    /** After importing expenses, warn about budgets that are now exceeded (never blocks the import). */
    private function _budget_warning(array $rows)
    {
        $pairs = [];
        foreach ($rows as $d) {
            $ts = strtotime($d['expense_date']);
            $y  = (int) date('Y', $ts);
            $m  = (int) date('n', $ts);
            $pairs[$d['category_id'] . '-' . $y . '-' . $m] = [$d['category_id'], $y, $m];
        }

        $names = [];
        foreach ($this->category_model->name_map() as $c) {
            $names[$c->id] = $c->name;
        }

        $over = [];
        foreach (array_slice($pairs, 0, 60) as $p) {
            $start = sprintf('%04d-%02d-01', $p[1], $p[2]);
            $end   = date('Y-m-t', strtotime($start));
            $row = $this->db->query(
                'SELECT b.limit_amount,
                        (SELECT COALESCE(SUM(e.amount), 0) FROM expenses e
                          WHERE e.user_id = b.user_id AND e.category_id = b.category_id
                            AND e.expense_date >= ? AND e.expense_date <= ?) AS spent
                   FROM budgets b
                  WHERE b.user_id = ? AND b.category_id = ? AND b.month = ? AND b.year = ?',
                [$start, $end, $this->user_id, $p[0], $p[2], $p[1]]
            )->row();

            if ($row && (float) $row->spent > (float) $row->limit_amount) {
                $over[] = (isset($names[$p[0]]) ? $names[$p[0]] : 'Category') . ' (' . date('M Y', strtotime($start)) . ')';
            }
        }

        if ($over) {
            $text = implode(', ', array_slice($over, 0, 5));
            if (count($over) > 5) {
                $text .= ' and ' . (count($over) - 5) . ' more';
            }
            $this->session->set_flashdata('warning', 'Over budget after this import: ' . $text . '.');
        }
    }
}
