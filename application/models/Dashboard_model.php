<?php defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard_model extends MY_Model
{
    private function _in($start, $end)
    {
        $this->db->where('e.user_id', $this->uid())
            ->where('e.expense_date >=', $start)
            ->where('e.expense_date <', $end);
    }

    public function totals($start, $end)
    {
        $this->db->select('COUNT(*) AS cnt, COALESCE(SUM(e.amount),0) AS total, COALESCE(MAX(e.amount),0) AS biggest', FALSE)
            ->from('expenses e');
        $this->_in($start, $end);
        return $this->db->get()->row();
    }

    public function by_category($start, $end)
    {
        $this->db->select('c.id, c.name, SUM(e.amount) AS total, COUNT(*) AS cnt', FALSE)
            ->from('expenses e')->join('categories c', 'c.id = e.category_id');
        $this->_in($start, $end);
        return $this->db->group_by('c.id, c.name')->order_by('total', 'DESC')->get()->result();
    }

    public function by_payment($start, $end)
    {
        $this->db->select('e.payment_mode AS mode, SUM(e.amount) AS total, COUNT(*) AS cnt', FALSE)->from('expenses e');
        $this->_in($start, $end);
        return $this->db->group_by('e.payment_mode')->order_by('total', 'DESC')->get()->result();
    }

    /** ['2026-12-05' => 450.00, ...] only days that have spending */
    public function daily($start, $end)
    {
        $this->db->select('e.expense_date AS d, SUM(e.amount) AS total', FALSE)->from('expenses e');
        $this->_in($start, $end);
        $map = [];
        foreach ($this->db->group_by('e.expense_date')->get()->result() as $r) {
            $map[$r->d] = (float) $r->total;
        }
        return $map;
    }

    /** ['2026-12' => 12345.00, ...] */
    public function monthly($start, $end)
    {
        $this->db->select("DATE_FORMAT(e.expense_date, '%Y-%m') AS ym, SUM(e.amount) AS total", FALSE)->from('expenses e');
        $this->_in($start, $end);
        $map = [];
        foreach ($this->db->group_by('ym')->get()->result() as $r) {
            $map[$r->ym] = (float) $r->total;
        }
        return $map;
    }

    public function largest($start, $end, $limit = 5)
    {
        $this->db->select('e.*, c.name AS category_name')->from('expenses e')->join('categories c', 'c.id = e.category_id');
        $this->_in($start, $end);
        return $this->db->order_by('e.amount', 'DESC')->order_by('e.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    public function recent($limit = 6)
    {
        return $this->db->select('e.*, c.name AS category_name')->from('expenses e')
            ->join('categories c', 'c.id = e.category_id')
            ->where('e.user_id', $this->uid())
            ->order_by('e.expense_date', 'DESC')->order_by('e.id', 'DESC')
            ->limit((int) $limit)->get()->result();
    }
}
