<?php defined('BASEPATH') or exit('No direct script access allowed');

class Account extends Secure_Controller
{
    protected $active_menu = 'account';
    protected $post_only = ['profile', 'password', 'delete', 'email'];

    public function __construct()
    {
        parent::__construct();
        $this->load->model('token_model');
        $this->load->library('mailer');
        $this->form_validation->set_error_delimiters('', '');
    }

    public function index()
    {
        $this->_show();
    }

    public function profile()
    {
        $this->form_validation->set_rules('name', 'Name', 'trim|required|min_length[2]|max_length[100]');

        if ($this->form_validation->run() === FALSE) {
            return $this->_show(['open' => 'profile', 'errors' => $this->form_validation->error_array()]);
        }

        $this->user_model->update_name($this->user_id, trim($this->input->post('name')));
        $this->session->set_flashdata('success', 'Your name has been updated.');
        redirect('account');
    }

    public function password()
    {
        $v = $this->form_validation;
        $v->set_rules('current_password', 'Current password', 'required');
        $v->set_rules('new_password', 'New password', 'required|min_length[8]|max_length[72]|differs[current_password]', [
            'min_length' => 'Use at least 8 characters.',
            'max_length' => 'Use at most 72 characters.',
            'differs'    => 'The new password must be different from the current one.',
        ]);
        $v->set_rules('confirm_password', 'Confirm password', 'required|matches[new_password]', [
            'required' => 'Please confirm the new password.',
            'matches'  => 'Passwords do not match.',
        ]);

        if ($v->run() === FALSE) {
            return $this->_show(['open' => 'password', 'errors' => $v->error_array()]);
        }

        $error = '';
        if (!$this->_check_password((string) $this->input->post('current_password'), $error)) {
            return $this->_show(['open' => 'password', 'errors' => ['current_password' => $error]]);
        }

        $this->user_model->change_password($this->user_id, password_hash((string) $this->input->post('new_password'), PASSWORD_DEFAULT));
        $this->session->sess_regenerate(TRUE);
        $this->session->set_userdata('auth_at', time());

        $this->token_model->revoke_all($this->user_id, 'password_reset');
        $this->mailer->send($this->user->email, 'Your password was changed', [
            'heading' => 'Your password was changed',
            'lines'   => ['Hi ' . $this->user->name . ',', 'The password for your Expense Tracker account was just changed, and your other devices were signed out.'],
            'note'    => 'If this was not you, use "Forgot password" on the sign-in page right away.',
        ]);

        $this->session->set_flashdata('success', 'Your password has been changed. Other devices have been signed out.');
        redirect('account');
    }

    public function delete()
    {
        $v = $this->form_validation;
        $v->set_rules('delete_password', 'Password', 'required');
        $v->set_rules('confirm_text', 'Confirmation', 'required|callback__is_delete_word');

        if ($v->run() === FALSE) {
            return $this->_show(['open' => 'delete', 'errors' => $v->error_array()]);
        }

        $error = '';
        if (!$this->_check_password((string) $this->input->post('delete_password'), $error)) {
            return $this->_show(['open' => 'delete', 'errors' => ['delete_password' => $error]]);
        }

        if (!$this->user_model->delete_account($this->user_id)) {
            return $this->_show(['open' => 'delete', 'errors' => ['delete_password' => 'Could not delete the account. Nothing was removed. Please try again.']]);
        }

        $this->session->sess_destroy();
        redirect('login?deleted=1');
    }

    public function _is_delete_word($value)
    {
        if (strtoupper(trim($value)) !== 'DELETE') {
            $this->form_validation->set_message('_is_delete_word', 'Type DELETE to confirm.');
            return FALSE;
        }
        return TRUE;
    }

    private function _check_password($plain, &$error)
    {
        $row = $this->user_model->find_for_auth($this->user_id);

        if (!$row) {
            $error = 'Account not found.';
            return FALSE;
        }
        if ($this->user_model->is_locked($row)) {
            $mins  = max(1, (int) ceil((strtotime($row->locked_until) - time()) / 60));
            $error = 'Too many failed attempts. Try again in ' . $mins . ' minute' . ($mins === 1 ? '' : 's') . '.';
            return FALSE;
        }
        if (!password_verify($plain, $row->password_hash)) {
            $this->user_model->register_failure($row->id, User_model::MAX_ATTEMPTS, User_model::LOCK_MINUTES);
            $error = 'That password is incorrect.';
            return FALSE;
        }

        $this->user_model->clear_failures($row->id);
        return TRUE;
    }

    private function _show(array $extra = [])
    {
        $this->render('account/index', array_merge([
            'title'   => 'Account',
            'open'    => '',
            'errors'  => [],
            'counts'  => $this->user_model->data_counts($this->user_id),
            'pending' => $this->token_model->pending_email($this->user_id),
            'scripts' => ['assets/js/account.js'],
        ], $extra));
    }


    public function email()
    {
        $v = $this->form_validation;
        $v->set_rules('new_email', 'New email', 'trim|required|valid_email|max_length[190]|callback__email_available');
        $v->set_rules('email_password', 'Password', 'required');

        if ($v->run() === FALSE) {
            return $this->_show(['open' => 'email', 'errors' => $v->error_array()]);
        }

        $error = '';
        if (!$this->_check_password((string) $this->input->post('email_password'), $error)) {
            return $this->_show(['open' => 'email', 'errors' => ['email_password' => $error]]);
        }

        if ($this->token_model->cooldown_active($this->user_id, 'email_change', 120)) {
            return $this->_show(['open' => 'email', 'errors' => ['new_email' => 'Please wait two minutes before requesting another link.']]);
        }

        $new = strtolower(trim($this->input->post('new_email')));
        $raw = $this->token_model->issue($this->user_id, 'email_change', 60, $new);

        $this->mailer->send($new, 'Confirm your new email address', [
            'heading' => 'Confirm your new email',
            'lines'   => ['Hi ' . $this->user->name . ',', 'Click the button to use this address as your Expense Tracker sign-in email. The link works for 60 minutes.'],
            'button'  => 'Confirm email',
            'url'     => site_url('verify-email/' . $raw),
            'note'    => 'If you did not request this, ignore this email.',
        ]);
        $this->mailer->send($this->user->email, 'Email change requested', [
            'heading' => 'Email change requested',
            'lines'   => ['Someone asked to change your sign-in email to ' . $new . '.', 'Nothing changes unless that address confirms.'],
            'note'    => 'If this was not you, change your password now.',
        ]);

        $this->session->set_flashdata('success', 'We sent a confirmation link to ' . $new . '. Your email changes after you click it.');
        redirect('account');
    }

    public function _email_available($email)
    {
        $email = strtolower(trim($email));
        if ($email === strtolower($this->user->email)) {
            $this->form_validation->set_message('_email_available', 'That is already your email address.');
            return FALSE;
        }
        if ($this->user_model->email_exists($email)) {
            $this->form_validation->set_message('_email_available', 'An account with this email already exists.');
            return FALSE;
        }
        return TRUE;
    }
}
