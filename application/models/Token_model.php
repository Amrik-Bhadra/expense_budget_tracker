<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Token_model extends CI_Model
{
    /** Creates a token and returns the RAW value (only its hash is stored). */
    public function issue($user_id, $type, $minutes, $new_email = NULL)
    {
        $this->db->delete('user_tokens', ['user_id' => (int) $user_id, 'type' => $type, 'used_at' => NULL]);
        $this->db->where('expires_at <', date('Y-m-d H:i:s', strtotime('-1 day')))->delete('user_tokens');

        $raw = bin2hex(random_bytes(32));
        $this->db->insert('user_tokens', [
            'user_id'    => (int) $user_id,
            'type'       => $type,
            'token_hash' => hash('sha256', $raw),
            'new_email'  => $new_email,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+' . (int) $minutes . ' minutes')),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $raw;
    }

    public function cooldown_active($user_id, $type, $seconds)
    {
        $row = $this->db->select('created_at')
            ->where(['user_id' => (int) $user_id, 'type' => $type, 'used_at' => NULL])
            ->order_by('id', 'DESC')->limit(1)->get('user_tokens')->row();

        return $row && strtotime($row->created_at) > time() - (int) $seconds;
    }

    public function find_valid($raw, $type)
    {
        if (!preg_match('/^[a-f0-9]{64}$/', (string) $raw)) {
            return NULL;
        }
        return $this->db->where(['token_hash' => hash('sha256', $raw), 'type' => $type, 'used_at' => NULL])
                        ->where('expires_at >', date('Y-m-d H:i:s'))
                        ->get('user_tokens')->row();
    }

    public function consume($id)
    {
        $this->db->where('id', (int) $id)->update('user_tokens', ['used_at' => date('Y-m-d H:i:s')]);
    }

    public function revoke_all($user_id, $type)
    {
        $this->db->delete('user_tokens', ['user_id' => (int) $user_id, 'type' => $type, 'used_at' => NULL]);
    }

    /** The unexpired, unused email-change request for this user, if any. */
    public function pending_email($user_id)
    {
        return $this->db->select('new_email, expires_at')
            ->where(['user_id' => (int) $user_id, 'type' => 'email_change', 'used_at' => NULL])
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->order_by('id', 'DESC')->limit(1)->get('user_tokens')->row();
    }
}