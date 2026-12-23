<?php defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Model extends CI_Model
{
    /** The logged-in user's id. Fails closed: no user, no query. */
    protected function uid()
    {
        $id = (int) $this->session->userdata('user_id');
        if ($id < 1) {
            throw new RuntimeException('An authenticated user is required.');
        }
        return $id;
    }
}