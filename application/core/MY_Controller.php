<?php defined('BASEPATH') or exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
    protected $active_menu = '';
    protected $post_only   = [];

    public function __construct()
    {
        parent::__construct();

        if (
            $this->post_only
            && in_array($this->router->fetch_method(), $this->post_only, TRUE)
            && $this->input->method() !== 'post'
        ) {
            show_404();
        }

        $this->_send_security_headers();
    }

    private function _send_security_headers()
    {
        $nonce = base64_encode(random_bytes(16));
        $this->load->vars(['csp_nonce' => $nonce]);

        $csp = "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; "
            . "style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; "
            . "connect-src 'self'; object-src 'none'; base-uri 'self'; "
            . "form-action 'self'; frame-ancestors 'self'";

        $this->output
            ->set_header('Content-Security-Policy: ' . $csp)
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_header('X-Frame-Options: SAMEORIGIN')
            ->set_header('Referrer-Policy: strict-origin-when-cross-origin')
            ->set_header('Permissions-Policy: geolocation=(), camera=(), microphone=()');

        if (is_https()) {
            $this->output->set_header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    protected function render($view, array $data = [])
    {
        $data['active_menu'] = isset($data['active_menu']) ? $data['active_menu'] : $this->active_menu;
        $this->load->view('layout/header', $data);
        $this->load->view($view, $data);
        $this->load->view('layout/footer', $data);
    }

    protected function _json(array $payload, $status = 200)
    {
        $payload['csrf'] = $this->security->get_csrf_hash();
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json')
            ->set_output(json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE));
    }

    protected function render_auth($view, array $data = [])
    {
        $this->load->view('layout/auth_header', $data);
        $this->load->view($view, $data);
        $this->load->view('layout/auth_footer', $data);
    }
}

class Secure_Controller extends MY_Controller
{
    protected $user;
    protected $user_id = 0;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('user_model');

        $uid  = (int) $this->session->userdata('user_id');
        $user = $uid > 0 ? $this->user_model->find($uid) : NULL;

        if (
            $user && !empty($user->password_changed_at)
            && strtotime($user->password_changed_at) > (int) $this->session->userdata('auth_at')
        ) {
            $this->session->set_flashdata('info', 'Your password was changed, so you were signed out. Please sign in again.');
            $user = NULL;
        }

        if (!$user) {
            $this->_deny();
        }

        $this->user    = $user;
        $this->user_id = (int) $user->id;
        $this->load->vars(['current_user' => $user]);

        $this->output
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_header('Pragma: no-cache');
    }

    private function _deny()
    {
        $this->session->unset_userdata('user_id');

        $ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if ($ajax) {
            $this->_json(['status' => 'error', 'message' => 'Your session has expired. Please sign in again.'], 401);
            $this->output->_display();
            exit;
        }

        if ($this->input->method() === 'get') {
            $qs = $this->input->server('QUERY_STRING');
            $this->session->set_userdata('intended', current_url() . ($qs ? '?' . $qs : ''));
        }
        redirect('login');
    }
}
