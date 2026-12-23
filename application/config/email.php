<?php defined('BASEPATH') OR exit('No direct script access allowed');

$config['protocol']     = 'smtp';
$config['smtp_host']    = env('SMTP_HOST', '127.0.0.1');
$config['smtp_port']    = (int) env('SMTP_PORT', 1025);
$config['smtp_user']    = env('SMTP_USER', '');
$config['smtp_pass']    = env('SMTP_PASS', '');
$config['smtp_crypto']  = env('SMTP_CRYPTO', '');
$config['smtp_timeout'] = 10;
$config['mailtype']     = 'html';
$config['charset']      = 'utf-8';
$config['newline']      = "\r\n";
$config['crlf']         = "\r\n";
$config['wordwrap']     = TRUE;