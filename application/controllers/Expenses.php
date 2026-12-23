<?php defined('BASEPATH') or exit('No direct script access allowed');

class Expenses extends Secure_Controller
{
    protected $active_menu = 'expenses';
    protected $post_only = ['store', 'update', 'delete'];

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['expense_model', 'category_model', 'budget_model']);
        $this->form_validation->set_error_delimiters('', '');
    }

    public function index()
    {
        $filters  = $this->_read_filters();
        $summary  = $this->expense_model->get_summary($filters);
        $per_page = 10;
        $pages    = max(1, (int) ceil($summary->cnt / $per_page));
        $page     = min(max(1, (int) $this->input->get('page')), $pages);
        $offset   = ($page - 1) * $per_page;

        $this->load->library('pagination');
        $this->pagination->initialize([
            'base_url'   => site_url('expenses'),
            'total_rows' => (int) $summary->cnt,
            'per_page'   => $per_page,
        ]);

        $active_filters = array_filter($filters, function ($v) { return $v !== '' && $v !== 0; });
        $export_url     = site_url('expenses/export') . ($active_filters ? '?' . http_build_query($active_filters) : '');

        $this->render('expenses/index', [
            'title'      => 'Expenses',
            'filters'    => $filters,
            'summary'    => $summary,
            'expenses'   => $this->expense_model->get_list($filters, $per_page, $offset),
            'categories' => $this->category_model->get_all(),
            'links'      => $this->pagination->create_links(),
            'from'       => $summary->cnt ? $offset + 1 : 0,
            'to'         => min($offset + $per_page, (int) $summary->cnt),
            'today'      => date('Y-m-d'),
            'scripts' => ['assets/js/expenses.js', 'assets/js/import.js'],
            'export_url' => $export_url,
        ]);
    }

    public function store()
    {
        $this->_set_rules(0);

        if ($this->form_validation->run() === FALSE) {
            return $this->_json(['status' => 'error', 'errors' => $this->form_validation->error_array()], 422);
        }

        $data = $this->_collect_input();

        if (!$this->expense_model->create($data)) {
            return $this->_json(['status' => 'error', 'message' => 'Could not save the expense. Please try again.'], 500);
        }

        $this->session->set_flashdata('success', 'Expense "' . $data['title'] . '" added.');
        $this->_budget_check($data['category_id'], $data['expense_date']);
        return $this->_json(['status' => 'ok']);
    }

    public function update($id)
    {
        $expense = $this->expense_model->find($id);
        if (!$expense) {
            return $this->_json(['status' => 'error', 'message' => 'Expense not found.'], 404);
        }

        $this->_set_rules((int) $id);

        if ($this->form_validation->run() === FALSE) {
            return $this->_json(['status' => 'error', 'errors' => $this->form_validation->error_array()], 422);
        }

        $data = $this->_collect_input();

        if (!$this->expense_model->update($id, $data)) {
            return $this->_json(['status' => 'error', 'message' => 'Could not update the expense. Please try again.'], 500);
        }

        $this->session->set_flashdata('success', 'Expense "' . $data['title'] . '" updated.');
        $this->_budget_check($data['category_id'], $data['expense_date']);
        return $this->_json(['status' => 'ok']);
    }

    public function delete($id)
    {
        $expense = $this->expense_model->find($id);
        if (!$expense) {
            show_404();
        }

        $this->expense_model->delete($id);
        $this->session->set_flashdata('success', 'Expense "' . $expense->title . '" deleted.');

        $return = (string) $this->input->post('return_url');
        redirect(strpos($return, site_url('expenses')) === 0 ? $return : 'expenses');
    }

    private function _set_rules($expense_id)
    {
        $v = $this->form_validation;

        $v->set_rules('title', 'Title', 'trim|required|min_length[2]|max_length[150]');
        $v->set_rules(
            'category_id',
            'Category',
            'required|is_natural_no_zero|callback__category_usable[' . (int) $expense_id . ']',
            ['required' => 'Please select a category.', 'is_natural_no_zero' => 'Please select a category.']
        );
        $v->set_rules(
            'amount',
            'Amount',
            'trim|required|regex_match[/^-?\d{1,10}(\.\d{1,2})?$/]|greater_than[0]',
            [
                'required'     => 'Amount is required.',
                'regex_match'  => 'Enter a valid amount (up to 2 decimals).',
                'greater_than' => 'Amount must be greater than 0.',
            ]
        );
        $v->set_rules(
            'expense_date',
            'Date',
            'trim|required|callback__expense_date_ok',
            ['required' => 'Date is required.']
        );
        $v->set_rules(
            'payment_mode',
            'Payment mode',
            'required|in_list[' . implode(',', Expense_model::PAYMENT_MODES) . ']',
            ['required' => 'Choose a payment mode.', 'in_list' => 'Choose a valid payment mode.']
        );
        $v->set_rules('notes', 'Notes', 'trim|max_length[1000]');
    }

    private function _collect_input()
    {
        $notes = trim((string) $this->input->post('notes'));
        return [
            'title'        => trim($this->input->post('title')),
            'category_id'  => (int) $this->input->post('category_id'),
            'amount'       => trim($this->input->post('amount')),
            'expense_date' => trim($this->input->post('expense_date')),
            'payment_mode' => $this->input->post('payment_mode'),
            'notes'        => $notes === '' ? NULL : $notes,
        ];
    }

    public function _category_usable($category_id, $expense_id)
    {
        $cat = $this->category_model->find($category_id);

        if (!$cat) {
            $this->form_validation->set_message('_category_usable', 'Selected category does not exist.');
            return FALSE;
        }
        if ($cat->is_active) {
            return TRUE;
        }
        if ((int) $expense_id > 0) {
            $existing = $this->expense_model->find($expense_id);
            if ($existing && (int) $existing->category_id === (int) $category_id) {
                return TRUE;
            }
        }
        $this->form_validation->set_message('_category_usable', 'Selected category is inactive.');
        return FALSE;
    }

    public function _expense_date_ok($date)
    {
        if (!$this->_is_date($date)) {
            $this->form_validation->set_message('_expense_date_ok', 'Enter a valid date.');
            return FALSE;
        }
        if ($date > date('Y-m-d')) {
            $this->form_validation->set_message('_expense_date_ok', 'Date cannot be in the future.');
            return FALSE;
        }
        return TRUE;
    }

    private function _is_date($d)
    {
        $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }

    private function _read_filters()
    {
        $f = [
            'q'            => trim((string) $this->input->get('q')),
            'category_id'  => (int) $this->input->get('category_id'),
            'payment_mode' => (string) $this->input->get('payment_mode'),
            'date_from'    => (string) $this->input->get('date_from'),
            'date_to'      => (string) $this->input->get('date_to'),
        ];

        if (!in_array($f['payment_mode'], Expense_model::PAYMENT_MODES, TRUE)) {
            $f['payment_mode'] = '';
        }
        foreach (['date_from', 'date_to'] as $k) {
            if (!$this->_is_date($f[$k])) {
                $f[$k] = '';
            }
        }
        if ($f['date_from'] !== '' && $f['date_to'] !== '' && $f['date_from'] > $f['date_to']) {
            list($f['date_from'], $f['date_to']) = [$f['date_to'], $f['date_from']];
        }
        return $f;
    }

    private function _budget_check($category_id, $expense_date)
    {
        $ts = strtotime($expense_date);
        $status = $this->budget_model->get_status($category_id, (int) date('n', $ts), (int) date('Y', $ts));

        if ($status && $status->level === 'red') {
            $cat = $this->category_model->find($category_id);
            $this->session->set_flashdata('warning', sprintf(
                'Over budget: "%s" has spent %s of %s (%s%%) for %s.',
                $cat ? $cat->name : 'Category',
                '₹' . number_format($status->spent, 2),
                '₹' . number_format($status->limit, 2),
                $status->percent,
                date('F Y', $ts)
            ));
        }
    }

    public function export()
    {
        $filters  = $this->_read_filters();
        $filename = 'expenses_' . date('Y-m-d_His') . '.csv';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and other characters correctly
        fputcsv($out, ['Date', 'Title', 'Category', 'Payment mode', 'Amount', 'Notes']);

        $chunk  = 1000;
        $offset = 0;
        do {
            $rows = $this->expense_model->get_list($filters, $chunk, $offset);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->expense_date,
                    $this->_csv_safe($r->title),
                    $this->_csv_safe($r->category_name),
                    $r->payment_mode,
                    number_format((float) $r->amount, 2, '.', ''),
                    $this->_csv_safe((string) $r->notes),
                ]);
            }
            $offset += $chunk;
        } while (count($rows) === $chunk);

        fclose($out);
        exit;
    }

    /** Stop spreadsheet apps from running user text as a formula (CSV injection). */
    private function _csv_safe($value)
    {
        $value = (string) $value;
        return ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false) ? "'" . $value : $value;
    }
}
