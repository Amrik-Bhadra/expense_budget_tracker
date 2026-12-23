<?php defined('BASEPATH') or exit('No direct script access allowed');

class Expense_model extends MY_Model
{
    const PAYMENT_MODES = ['Cash', 'UPI', 'Card'];

    private function _apply_filters(array $f)
    {
        $this->db->from('expenses e')
            ->join('categories c', 'c.id = e.category_id')
            ->where('e.user_id', $this->uid());

        if ($f['category_id'] > 0) {
            $this->db->where('e.category_id', $f['category_id']);
        }
        if ($f['payment_mode'] !== '') {
            $this->db->where('e.payment_mode', $f['payment_mode']);
        }
        if ($f['date_from'] !== '') {
            $this->db->where('e.expense_date >=', $f['date_from']);
        }
        if ($f['date_to'] !== '') {
            $this->db->where('e.expense_date <=', $f['date_to']);
        }
        if ($f['q'] !== '') {
            $this->db->group_start()
                ->like('e.title', $f['q'])
                ->or_like('e.notes', $f['q'])
                ->group_end();
        }
    }

    public function get_list(array $f, $limit, $offset)
    {
        $this->db->select('e.*, c.name AS category_name, c.is_active AS category_active');
        $this->_apply_filters($f);
        return $this->db->order_by('e.expense_date', 'DESC')->order_by('e.id', 'DESC')
            ->limit((int) $limit, (int) $offset)->get()->result();
    }

    public function get_summary(array $f)
    {
        $this->db->select('COUNT(*) AS cnt, COALESCE(SUM(e.amount), 0) AS total', FALSE);
        $this->_apply_filters($f);
        return $this->db->get()->row();
    }

    public function find($id)
    {
        return $this->db->get_where('expenses', ['id' => (int) $id, 'user_id' => $this->uid()])->row();
    }

    public function create(array $data)
    {
        $data['user_id'] = $this->uid();
        $this->db->insert('expenses', $data);
        return $this->db->insert_id();
    }

    public function update($id, array $data)
    {
        unset($data['user_id']);
        return $this->db->where(['id' => (int) $id, 'user_id' => $this->uid()])->update('expenses', $data);
    }

    public function delete($id)
    {
        return $this->db->delete('expenses', ['id' => (int) $id, 'user_id' => $this->uid()]);
    }

    public function create_batch(array $rows)
    {
        foreach ($rows as &$r) {
            $r['user_id'] = $this->uid();
        }
        return $this->db->insert_batch('expenses', $rows);
    }
}
