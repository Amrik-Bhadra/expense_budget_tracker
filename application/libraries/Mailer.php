<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Mailer
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('email');
    }

    /** $data: heading, lines[], optional button, url, note. Returns TRUE/FALSE, never throws. */
    public function send($to, $subject, array $data)
    {
        $data += ['lines' => [], 'button' => '', 'url' => '', 'note' => ''];

        $html = $this->CI->load->view('emails/message', $data, TRUE);
        $alt  = $data['heading'] . "\n\n" . implode("\n\n", $data['lines'])
              . ($data['url'] ? "\n\n" . $data['url'] : '')
              . ($data['note'] ? "\n\n" . $data['note'] : '');

        $this->CI->email->clear(TRUE);
        $this->CI->email->from(env('MAIL_FROM', 'no-reply@localhost'), env('MAIL_FROM_NAME', 'Expense Tracker'));
        $this->CI->email->to($to);
        $this->CI->email->subject($subject);
        $this->CI->email->message($html);
        $this->CI->email->set_alt_message($alt);

        if (ENVIRONMENT === 'development' && $data['url']) {
            log_message('debug', '[DEV MAIL] to ' . $to . ': ' . $data['url']);
        }

        $ok = $this->CI->email->send(FALSE);
        if (!$ok) {
            log_message('error', 'Mail to ' . $to . ' failed: ' . strip_tags($this->CI->email->print_debugger(['headers'])));
        }
        return $ok;
    }
}