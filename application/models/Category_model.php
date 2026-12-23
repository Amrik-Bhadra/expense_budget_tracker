<?php defined('BASEPATH') or exit('No direct script access allowed');

class Category_model extends MY_Model
{
    protected $table = 'categories';

    public function get_all($search = '', $status = '')
    {
        $this->db->select('c.*, (SELECT COUNT(*) FROM expenses e WHERE e.category_id = c.id) AS expense_count', FALSE);
        $this->db->from($this->table . ' c')->where('c.user_id', $this->uid());

        if ($search !== '') {
            $this->db->like('c.name', $search);
        }
        if ($status === 'active') {
            $this->db->where('c.is_active', 1);
        } elseif ($status === 'inactive') {
            $this->db->where('c.is_active', 0);
        }
        return $this->db->order_by('c.name', 'ASC')->get()->result();
    }

    public function find($id)
    {
        return $this->db->get_where($this->table, ['id' => (int) $id, 'user_id' => $this->uid()])->row();
    }

    public function name_exists($name, $ignore_id = 0)
    {
        $this->db->where(['name' => $name, 'user_id' => $this->uid()]);
        if ($ignore_id > 0) {
            $this->db->where('id !=', (int) $ignore_id);
        }
        return $this->db->count_all_results($this->table) > 0;
    }

    public function create($name)
    {
        $this->db->insert($this->table, ['user_id' => $this->uid(), 'name' => $name, 'is_active' => 1]);
        return $this->db->insert_id();
    }

    /** Starter categories for a brand-new account. */
    public function seed_defaults()
    {
        $rows = [];
        foreach (['Food', 'Transport', 'Rent', 'Bills', 'Shopping', 'Health', 'Entertainment'] as $name) {
            $rows[] = ['user_id' => $this->uid(), 'name' => $name, 'is_active' => 1];
        }
        return $this->db->insert_batch($this->table, $rows);
    }

    public function update($id, $name, $is_active)
    {
        return $this->db->where(['id' => (int) $id, 'user_id' => $this->uid()])
            ->update($this->table, ['name' => $name, 'is_active' => (int) $is_active]);
    }

    public function set_active($id, $flag)
    {
        return $this->db->where(['id' => (int) $id, 'user_id' => $this->uid()])
            ->update($this->table, ['is_active' => (int) $flag]);
    }

    public function expense_count($id)
    {
        return $this->db->where(['category_id' => (int) $id, 'user_id' => $this->uid()])->count_all_results('expenses');
    }

    public function delete($id)
    {
        if ($this->expense_count($id) > 0) {
            return FALSE;
        }
        $uid = $this->uid();

        $this->db->trans_start();
        $this->db->delete('budgets', ['category_id' => (int) $id, 'user_id' => $uid]);
        $this->db->delete($this->table, ['id' => (int) $id, 'user_id' => $uid]);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function name_map()
    {
        $map = [];
        foreach ($this->db->get_where($this->table, ['user_id' => $this->uid()])->result() as $r) {
            $map[mb_strtolower($r->name)] = $r;
        }
        return $map;
    }

    public function create_batch(array $rows)
    {
        foreach ($rows as &$r) {
            $r['user_id'] = $this->uid();
        }
        return $this->db->insert_batch($this->table, $rows);
    }
}
