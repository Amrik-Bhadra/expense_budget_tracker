<?php defined('BASEPATH') or exit('No direct script access allowed');

class Budgets extends Secure_Controller
{
    protected $active_menu = 'budgets';
    protected $post_only = ['store', 'update', 'delete'];

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['budget_model', 'category_model']);
        $this->form_validation->set_error_delimiters('', '');
    }

    public function index()
    {
        $p = $this->_parse_period($this->input->get('period'));
        list($year, $month) = $p ?: [(int) date('Y'), (int) date('n')];

        $rows = $this->budget_model->get_month_overview($month, $year);
        $tot  = ['budgeted' => 0, 'limit' => 0.0, 'spent' => 0.0, 'over' => 0];

        foreach ($rows as $r) {
            $r->spent = (float) $r->spent;
            $r->info  = NULL;
            if ($r->budget_id) {
                $r->info = Budget_model::describe($r->limit_amount, $r->spent);
                $tot['budgeted']++;
                $tot['limit'] += $r->info->limit;
                $tot['spent'] += $r->info->spent;
                if ($r->info->level === 'red') {
                    $tot['over']++;
                }
            }
        }

        $first = mktime(0, 0, 0, $month, 1, $year);

        $this->render('budgets/index', [
            'title'      => 'Budgets',
            'period'     => sprintf('%04d-%02d', $year, $month),
            'label'      => date('F Y', $first),
            'prev'       => date('Y-m', strtotime('-1 month', $first)),
            'next'       => date('Y-m', strtotime('+1 month', $first)),
            'rows'       => $rows,
            'totals'     => $tot,
            'categories' => $this->category_model->get_all(),
            'scripts'    => ['assets/js/budgets.js', 'assets/js/import.js'],
        ]);
    }

    public function store()
    {
        $v = $this->form_validation;
        $v->set_rules(
            'category_id',
            'Category',
            'required|is_natural_no_zero|callback__category_active|callback__budget_available',
            ['required' => 'Please select a category.', 'is_natural_no_zero' => 'Please select a category.']
        );
        $v->set_rules('period', 'Month', 'trim|required|callback__period_ok', ['required' => 'Choose a month.']);
        $this->_limit_rule();

        if ($v->run() === FALSE) {
            return $this->_json(['status' => 'error', 'errors' => $v->error_array()], 422);
        }

        list($year, $month) = $this->_parse_period($this->input->post('period'));
        $category_id = (int) $this->input->post('category_id');

        $id = $this->budget_model->create([
            'category_id'  => $category_id,
            'month'        => $month,
            'year'         => $year,
            'limit_amount' => trim($this->input->post('limit_amount')),
        ]);

        if ($id === 0) {
            return $this->_json(['status' => 'error', 'errors' => [
                'category_id' => 'A budget already exists for this category in ' . date('F Y', mktime(0, 0, 0, $month, 1, $year)) . '.',
            ]], 422);
        }
        if (!$id) {
            return $this->_json(['status' => 'error', 'message' => 'Could not save the budget.'], 500);
        }

        $this->session->set_flashdata('success', 'Budget saved.');
        return $this->_json(['status' => 'ok']);
    }

    public function update($id)
    {
        $budget = $this->budget_model->find($id);
        if (!$budget) {
            return $this->_json(['status' => 'error', 'message' => 'Budget not found.'], 404);
        }

        $this->_limit_rule();
        if ($this->form_validation->run() === FALSE) {
            return $this->_json(['status' => 'error', 'errors' => $this->form_validation->error_array()], 422);
        }

        if (!$this->budget_model->update_limit($id, trim($this->input->post('limit_amount')))) {
            return $this->_json(['status' => 'error', 'message' => 'Could not update the budget. Please try again.'], 500);
        }

        $this->session->set_flashdata('success', 'Budget limit updated.');
        return $this->_json(['status' => 'ok']);
    }

    public function delete($id)
    {
        if (!$this->budget_model->find($id)) {
            show_404();
        }
        $this->budget_model->delete($id);
        $this->session->set_flashdata('success', 'Budget removed.');

        $return = (string) $this->input->post('return_url');
        redirect(strpos($return, site_url('budgets')) === 0 ? $return : 'budgets');
    }

    private function _limit_rule()
    {
        $this->form_validation->set_rules(
            'limit_amount',
            'Limit',
            'trim|required|regex_match[/^-?\d{1,10}(\.\d{1,2})?$/]|greater_than[0]',
            [
                'required'     => 'Limit amount is required.',
                'regex_match'  => 'Enter a valid amount (up to 2 decimals).',
                'greater_than' => 'Limit must be greater than 0.',
            ]
        );
    }

    private function _parse_period($s)
    {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', (string) $s, $m) && $m[1] >= 2000 && $m[1] <= 2100) {
            return [(int) $m[1], (int) $m[2]];
        }
        return NULL;
    }

    public function _period_ok($p)
    {
        if ($this->_parse_period($p) === NULL) {
            $this->form_validation->set_message('_period_ok', 'Choose a valid month.');
            return FALSE;
        }
        return TRUE;
    }

    public function _category_active($id)
    {
        $cat = $this->category_model->find($id);
        if (!$cat || !$cat->is_active) {
            $this->form_validation->set_message('_category_active', 'Selected category is not available.');
            return FALSE;
        }
        return TRUE;
    }

    public function _budget_available($category_id)
    {
        $p = $this->_parse_period($this->input->post('period'));
        if ($p === NULL) {
            return TRUE; // the period rule reports its own error
        }
        list($year, $month) = $p;

        if ($this->budget_model->exists($category_id, $month, $year)) {
            $this->form_validation->set_message(
                '_budget_available',
                'A budget already exists for this category in ' . date('F Y', mktime(0, 0, 0, $month, 1, $year)) . '.'
            );
            return FALSE;
        }
        return TRUE;
    }
}
