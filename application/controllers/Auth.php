<?php defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends MY_Controller
{
    const MAX_ATTEMPTS = 5;
    const LOCK_MINUTES = 15;
    protected $post_only = ['attempt', 'store', 'logout', 'send_reset', 'reset_submit', 'confirm_email'];

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['user_model', 'token_model']);
        $this->load->library('mailer');
        $this->form_validation->set_error_delimiters('', '');
    }

    public function login()
    {
        if ($this->session->userdata('user_id')) {
            redirect('dashboard');
        }
        $this->render_auth('auth/login', ['title' => 'Sign in']);
    }

    public function attempt()
    {
        $v = $this->form_validation;
        $v->set_rules('email', 'Email', 'trim|required|valid_email');
        $v->set_rules('password', 'Password', 'required');

        if ($v->run() === FALSE) {
            return $this->render_auth('auth/login', ['title' => 'Sign in']);
        }

        $email    = strtolower(trim($this->input->post('email')));
        $password = (string) $this->input->post('password');
        $user     = $this->user_model->find_by_email($email);

        if ($user && $this->user_model->is_locked($user)) {
            $mins = max(1, (int) ceil((strtotime($user->locked_until) - time()) / 60));
            return $this->_login_fail('Too many failed attempts. Try again in ' . $mins . ' minute' . ($mins === 1 ? '' : 's') . '.');
        }

        if (!$user) {
            password_hash($password, PASSWORD_DEFAULT); // same cost as a real check, so timing doesn't reveal unknown emails
            return $this->_login_fail('Invalid email or password.');
        }

        if (!password_verify($password, $user->password_hash)) {
            $this->user_model->register_failure($user->id, self::MAX_ATTEMPTS, self::LOCK_MINUTES);
            return $this->_login_fail('Invalid email or password.');
        }

        if (password_needs_rehash($user->password_hash, PASSWORD_DEFAULT)) {
            $this->user_model->update_hash($user->id, password_hash($password, PASSWORD_DEFAULT));
        }
        $this->user_model->register_success($user->id);

        $intended = $this->session->userdata('intended');
        $this->session->sess_regenerate(TRUE);
        $this->session->set_userdata('user_id', (int) $user->id);
        $this->session->set_userdata('auth_at', time());
        $this->session->unset_userdata('intended');

        if (is_string($intended) && strpos($intended, site_url()) === 0) {
            redirect($intended);
        }
        redirect('dashboard');
    }

    public function register()
    {
        if ($this->session->userdata('user_id')) {
            redirect('dashboard');
        }
        $this->render_auth('auth/register', ['title' => 'Create account']);
    }

    public function store()
    {
        $v = $this->form_validation;
        $v->set_rules('name', 'Name', 'trim|required|min_length[2]|max_length[100]');
        $v->set_rules('email', 'Email', 'trim|required|valid_email|max_length[190]|callback__email_free');
        $v->set_rules(
            'password',
            'Password',
            'required|min_length[8]|max_length[72]',
            ['min_length' => 'Use at least 8 characters.', 'max_length' => 'Use at most 72 characters.']
        );
        $v->set_rules(
            'password_confirm',
            'Confirm password',
            'required|matches[password]',
            ['required' => 'Please confirm your password.', 'matches' => 'Passwords do not match.']
        );

        if ($v->run() === FALSE) {
            return $this->render_auth('auth/register', ['title' => 'Create account']);
        }

        $name  = trim($this->input->post('name'));
        $email = strtolower(trim($this->input->post('email')));
        $id    = $this->user_model->create($name, $email, (string) $this->input->post('password'));

        if ($id === 0) {
            return $this->render_auth('auth/register', ['title' => 'Create account', 'email_taken' => TRUE]);
        }
        if (!$id) {
            return $this->render_auth('auth/register', ['title' => 'Create account', 'error' => 'Could not create your account. Please try again.']);
        }

        $this->session->sess_regenerate(TRUE);
        $this->session->set_userdata('user_id', $id);
        $this->session->set_userdata('auth_at', time());

        $this->load->model('category_model');
        $this->category_model->seed_defaults();

        $this->session->set_flashdata('success', 'Welcome, ' . $name . '! We added a few starter categories to get you going.');
        redirect('dashboard');
    }

    public function logout()
    {
        $this->session->sess_destroy();
        redirect('login');
    }

    public function _email_free($email)
    {
        if ($this->user_model->email_exists(strtolower(trim($email)))) {
            $this->form_validation->set_message('_email_free', 'An account with this email already exists.');
            return FALSE;
        }
        return TRUE;
    }

    private function _login_fail($message)
    {
        return $this->render_auth('auth/login', ['title' => 'Sign in', 'error' => $message]);
    }

    public function forgot()
    {
        if ($this->session->userdata('user_id')) {
            redirect('account');
        }
        $this->render_auth('auth/forgot', ['title' => 'Forgot password']);
    }

    public function send_reset()
    {
        $this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email');
        if ($this->form_validation->run() === FALSE) {
            return $this->render_auth('auth/forgot', ['title' => 'Forgot password']);
        }

        $email = strtolower(trim($this->input->post('email')));
        $user  = $this->user_model->find_by_email($email);

        if ($user && !$this->token_model->cooldown_active($user->id, 'password_reset', 120)) {
            $raw = $this->token_model->issue($user->id, 'password_reset', 60);
            $this->mailer->send($user->email, 'Reset your Expense Tracker password', [
                'heading' => 'Reset your password',
                'lines'   => ['Hi ' . $user->name . ',', 'We received a request to reset your password. The link below works for 60 minutes and can be used once.'],
                'button'  => 'Choose a new password',
                'url'     => site_url('reset/' . $raw),
                'note'    => 'If you did not ask for this, ignore this email. Your password will not change.',
            ]);
        }

        // Same answer whether or not the account exists
        $this->render_auth('auth/forgot', ['title' => 'Forgot password', 'sent' => TRUE, 'email' => $email]);
    }

    public function reset($token = '')
    {
        $this->_token_headers();
        if (!$this->token_model->find_valid($token, 'password_reset')) {
            return $this->_link_invalid('This reset link is invalid or has expired.', 'Request a new link', site_url('forgot'));
        }
        $this->render_auth('auth/reset', ['title' => 'Choose a new password', 'token' => $token]);
    }

    public function reset_submit($token = '')
    {
        $this->_token_headers();
        $row = $this->token_model->find_valid($token, 'password_reset');
        if (!$row) {
            return $this->_link_invalid('This reset link is invalid or has expired.', 'Request a new link', site_url('forgot'));
        }

        $v = $this->form_validation;
        $v->set_rules(
            'password',
            'Password',
            'required|min_length[8]|max_length[72]',
            ['min_length' => 'Use at least 8 characters.', 'max_length' => 'Use at most 72 characters.']
        );
        $v->set_rules(
            'password_confirm',
            'Confirm password',
            'required|matches[password]',
            ['required' => 'Please confirm your password.', 'matches' => 'Passwords do not match.']
        );

        if ($v->run() === FALSE) {
            return $this->render_auth('auth/reset', ['title' => 'Choose a new password', 'token' => $token]);
        }

        $this->user_model->change_password($row->user_id, password_hash((string) $this->input->post('password'), PASSWORD_DEFAULT));
        $this->user_model->clear_failures($row->user_id);
        $this->token_model->consume($row->id);

        $user = $this->user_model->find($row->user_id);
        if ($user) {
            $this->mailer->send($user->email, 'Your password was changed', [
                'heading' => 'Your password was changed',
                'lines'   => ['Hi ' . $user->name . ',', 'The password for your Expense Tracker account was just reset, and all devices were signed out.'],
                'note'    => 'If this was not you, use "Forgot password" right away to secure your account.',
            ]);
        }

        $this->session->set_flashdata('success', 'Password updated. Sign in with your new password.');
        redirect('login');
    }

    public function verify_email($token = '')
    {
        $this->_token_headers();
        $row = $this->token_model->find_valid($token, 'email_change');
        if (!$row) {
            return $this->_link_invalid('This confirmation link is invalid or has expired.', 'Go to your account', site_url('account'));
        }
        $this->render_auth('auth/verify_email', ['title' => 'Confirm new email', 'token' => $token, 'new_email' => $row->new_email]);
    }

    public function confirm_email($token = '')
    {
        $this->_token_headers();
        $row = $this->token_model->find_valid($token, 'email_change');
        if (!$row) {
            return $this->_link_invalid('This confirmation link is invalid or has expired.', 'Go to your account', site_url('account'));
        }

        $user    = $this->user_model->find($row->user_id);
        $old     = $user ? $user->email : '';
        $result  = $this->user_model->update_email($row->user_id, $row->new_email);

        if ($result !== TRUE) {
            return $this->render_auth('auth/email_changed', [
                'title' => 'Email not changed',
                'ok' => FALSE,
                'message' => $result === 0 ? 'That email address is already used by another account.' : 'Something went wrong. Please try again.',
                'logged_in' => (bool) $this->session->userdata('user_id'),
            ]);
        }

        $this->token_model->consume($row->id);

        if ($old !== '') {
            $this->mailer->send($old, 'Your email address was changed', [
                'heading' => 'Your email address was changed',
                'lines'   => ['Your Expense Tracker sign-in email is now ' . $row->new_email . '.'],
                'note'    => 'If this was not you, contact support immediately.',
            ]);
        }

        $this->render_auth('auth/email_changed', [
            'title' => 'Email updated',
            'ok' => TRUE,
            'message' => 'Your sign-in email is now ' . $row->new_email . '.',
            'logged_in' => (bool) $this->session->userdata('user_id'),
        ]);
    }

    private function _token_headers()
    {
        $this->output
            ->set_header('Cache-Control: no-store')
            ->set_header('Referrer-Policy: no-referrer');
    }

    private function _link_invalid($message, $link_text, $link_url)
    {
        return $this->render_auth('auth/link_invalid', [
            'title' => 'Link problem',
            'message' => $message,
            'link_text' => $link_text,
            'link_url' => $link_url,
        ]);
    }
}
