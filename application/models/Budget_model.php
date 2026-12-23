<?php defined('BASEPATH') or exit('No direct script access allowed');

class Budget_model extends MY_Model
{
    public static function describe($limit, $spent)
    {
        $l = (int) round((float) $limit * 100);
        $s = (int) round((float) $spent * 100);

        if ($s > $l) {
            $level = 'red';
        } elseif ($s * 100 >= $l * 80) {
            $level = 'amber';
        } else {
            $level = 'green';
        }

        return (object) [
            'limit'     => $l / 100,
            'spent'     => $s / 100,
            'remaining' => ($l - $s) / 100,
            'percent'   => $l > 0 ? round($s / $l * 100, 1) : 0,
            'level'     => $level,
        ];
    }

    private function _range($month, $year)
    {
        $start = sprintf('%04d-%02d-01', (int) $year, (int) $month);
        return [$start, date('Y-m-d', strtotime($start . ' +1 month'))];
    }

    public function spent_in_month($category_id, $month, $year)
    {
        list($start, $end) = $this->_range($month, $year);

        $row = $this->db->select_sum('amount')
            ->where('user_id', $this->uid())
            ->where('category_id', (int) $category_id)
            ->where('expense_date >=', $start)
            ->where('expense_date <', $end)
            ->get('expenses')->row();

        return (float) ($row->amount ?: 0);
    }

    public function get_month_overview($month, $year)
    {
        list($start, $end) = $this->_range($month, $year);
        $uid = $this->uid();

        $sql = "SELECT * FROM (
                    SELECT c.id AS category_id, c.name, c.is_active,
                           b.id AS budget_id, b.limit_amount,
                           COALESCE((SELECT SUM(e.amount) FROM expenses e
                                     WHERE e.user_id = ? AND e.category_id = c.id
                                       AND e.expense_date >= ? AND e.expense_date < ?), 0) AS spent
                    FROM categories c
                    LEFT JOIN budgets b ON b.category_id = c.id AND b.user_id = ? AND b.month = ? AND b.year = ?
                    WHERE c.user_id = ?
                ) t
                WHERE t.is_active = 1 OR t.budget_id IS NOT NULL OR t.spent > 0
                ORDER BY t.name ASC";

        return $this->db->query($sql, [$uid, $start, $end, $uid, (int) $month, (int) $year, $uid])->result();
    }

    public function get_status($category_id, $month, $year)
    {
        $budget = $this->db->get_where('budgets', [
            'user_id'     => $this->uid(),
            'category_id' => (int) $category_id,
            'month'       => (int) $month,
            'year'        => (int) $year,
        ])->row();

        if (!$budget) {
            return NULL;
        }
        return self::describe($budget->limit_amount, $this->spent_in_month($category_id, $month, $year));
    }

    public function find($id)
    {
        return $this->db->get_where('budgets', ['id' => (int) $id, 'user_id' => $this->uid()])->row();
    }

    public function exists($category_id, $month, $year)
    {
        return $this->db->where([
            'user_id'     => $this->uid(),
            'category_id' => (int) $category_id,
            'month'       => (int) $month,
            'year'        => (int) $year,
        ])->count_all_results('budgets') > 0;
    }

    public function create(array $data)
    {
        $data['user_id'] = $this->uid();

        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok  = $this->db->insert('budgets', $data);
        $err = $this->db->error();
        $this->db->db_debug = $debug;

        if ($ok) {
            return (int) $this->db->insert_id();
        }
        return ((int) $err['code'] === 1062) ? 0 : FALSE;
    }

    public function update_limit($id, $limit)
    {
        return $this->db->where(['id' => (int) $id, 'user_id' => $this->uid()])
            ->update('budgets', ['limit_amount' => $limit]);
    }

    public function delete($id)
    {
        return $this->db->delete('budgets', ['id' => (int) $id, 'user_id' => $this->uid()]);
    }


    public function keys()
    {
        $set = [];
        $q = $this->db->select('category_id, month, year')->get_where('budgets', ['user_id' => $this->uid()])->result();
        foreach ($q as $r) {
            $set[$r->category_id . '-' . $r->year . '-' . $r->month] = TRUE;
        }
        return $set;
    }

    public function create_batch(array $rows)
    {
        foreach ($rows as &$r) {
            $r['user_id'] = $this->uid();
        }
        return $this->db->insert_batch('budgets', $rows);
    }
}
