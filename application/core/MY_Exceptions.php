<?php defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Exceptions extends CI_Exceptions
{
    private function _wants_json()
    {
        return !is_cli()
            && isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function _json_body($status_code, $message)
    {
        set_status_header($status_code);
        header('Content-Type: application/json; charset=UTF-8');

        if ($status_code >= 500 && ENVIRONMENT === 'production') {
            $message = 'Something went wrong. Please try again.';
        } elseif ($status_code === 403) {
            $message = 'Your session may have expired. Reload the page and try again.';
        } else {
            $message = trim(strip_tags(is_array($message) ? implode(' ', $message) : (string) $message));
        }
        return json_encode(['status' => 'error', 'message' => $message]);
    }

    public function show_error($heading, $message, $template = 'error_general', $status_code = 500)
    {
        if ($this->_wants_json()) {
            return $this->_json_body($status_code, $message);
        }
        return parent::show_error($heading, $message, $template, $status_code);
    }

    public function show_404($page = '', $log_error = TRUE)
    {
        if ($this->_wants_json()) {
            if ($log_error) {
                log_message('error', '404 Page Not Found: ' . $page);
            }
            echo $this->_json_body(404, 'That item could not be found.');
            exit(4);
        }
        parent::show_404($page, $log_error);
    }

    /** In production nothing is displayed by PHP, so give uncaught exceptions and fatals a clean page. */
    public function log_exception($severity, $message, $filepath, $line)
    {
        parent::log_exception($severity, $message, $filepath, $line);

        if (ENVIRONMENT !== 'production' || is_cli() || headers_sent()) {
            return;
        }

        $fatal_mask = E_ERROR | E_PARSE | E_COMPILE_ERROR | E_CORE_ERROR | E_USER_ERROR;
        $is_fatal   = is_string($severity) || (($fatal_mask & (int) $severity) === (int) $severity);

        if ($is_fatal) {
            echo $this->show_error('Server error', 'Something went wrong.', 'error_general', 500);
        }
    }
}