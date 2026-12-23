<?php defined('BASEPATH') OR exit('No direct script access allowed');
$code = (int) http_response_code();
if ($code < 400) { $code = 500; }

if ($code === 403) {
    $title = 'Action not allowed';
    $text  = $message . '<p>Your session may have expired. Reload the page and try again.</p>';
} elseif ($code >= 500 && ENVIRONMENT === 'production') {
    $title = 'Something went wrong';
    $text  = '<p>We hit a problem on our side. Please try again in a moment.</p>';
} else {
    $title = $heading;
    $text  = $message;
}
include __DIR__ . '/_page.php';