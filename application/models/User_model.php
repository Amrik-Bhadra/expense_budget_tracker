<?php defined('BASEPATH') or exit('No direct script access allowed');

class User_model extends CI_Model
{
    const MAX_ATTEMPTS = 5;
    const LOCK_MINUTES = 15;

    /** Safe profile (no hash). */
    public function find($id)
    {
        return $this->db->select('id, name, email, created_at, password_changed_at')
            ->get_where('users', ['id' => (int) $id])->row();
    }

    /** Full row incl. hash. For login only. */
    public function find_by_email($email)
    {
        return $this->db->get_where('users', ['email' => $email])->row();
    }

    public function email_exists($email)
    {
        return $this->db->where('email', $email)->count_all_results('users') > 0;
    }

    /** New id, 0 if the email already exists, FALSE on other failure. */
    public function create($name, $email, $password)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok  = $this->db->insert('users', [
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $err = $this->db->error();
        $this->db->db_debug = $debug;

        if ($ok) {
            return (int) $this->db->insert_id();
        }
        return ((int) $err['code'] === 1062) ? 0 : FALSE;
    }

    public function is_locked($user)
    {
        return !empty($user->locked_until) && strtotime($user->locked_until) > time();
    }

    public function register_failure($id, $max, $lock_minutes)
    {
        $this->db->set('failed_attempts', 'failed_attempts + 1', FALSE)->where('id', (int) $id)->update('users');
        $row = $this->db->select('failed_attempts')->get_where('users', ['id' => (int) $id])->row();

        if ($row && (int) $row->failed_attempts >= $max) {
            $this->db->where('id', (int) $id)->update('users', [
                'failed_attempts' => 0,
                'locked_until'    => date('Y-m-d H:i:s', strtotime('+' . (int) $lock_minutes . ' minutes')),
            ]);
        }
    }

    public function register_success($id)
    {
        $this->db->where('id', (int) $id)->update('users', [
            'failed_attempts' => 0,
            'locked_until'    => NULL,
            'last_login_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function update_hash($id, $hash)
    {
        $this->db->where('id', (int) $id)->update('users', ['password_hash' => $hash]);
    }

    public function find_for_auth($id)
    {
        return $this->db->get_where('users', ['id' => (int) $id])->row();
    }

    public function update_name($id, $name)
    {
        return $this->db->where('id', (int) $id)->update('users', ['name' => $name]);
    }

    public function clear_failures($id)
    {
        $this->db->where('id', (int) $id)->update('users', ['failed_attempts' => 0, 'locked_until' => NULL]);
    }

    /** How much data the account owns (shown before deleting). */
    public function data_counts($id)
    {
        $id = (int) $id;
        return [
            'expenses'   => $this->db->where('user_id', $id)->count_all_results('expenses'),
            'categories' => $this->db->where('user_id', $id)->count_all_results('categories'),
            'budgets'    => $this->db->where('user_id', $id)->count_all_results('budgets'),
        ];
    }

    /** Removes the account and everything it owns, all or nothing. */
    public function delete_account($id)
    {
        $id = (int) $id;

        $this->db->trans_start();
        $this->db->delete('expenses',   ['user_id' => $id]);   // children first: the foreign keys
        $this->db->delete('budgets',    ['user_id' => $id]);   // would otherwise block the delete
        $this->db->delete('categories', ['user_id' => $id]);
        $this->db->delete('users',      ['id' => $id]);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    /** Real password change: also signs out every other session. */
    public function change_password($id, $hash)
    {
        return $this->db->where('id', (int) $id)->update('users', [
            'password_hash'       => $hash,
            'password_changed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** TRUE, 0 if the email is taken, FALSE on other failure. */
    public function update_email($id, $email)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok  = $this->db->where('id', (int) $id)->update('users', ['email' => $email]);
        $err = $this->db->error();
        $this->db->db_debug = $debug;

        if ($ok) {
            return TRUE;
        }
        return ((int) $err['code'] === 1062) ? 0 : FALSE;
    }
}
