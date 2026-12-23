<?php defined('BASEPATH') OR exit('No direct script access allowed');
$code  = 500;
$title = 'Something went wrong';
if (ENVIRONMENT === 'production') {
    $text   = '<p>We hit a problem on our side. Please try again in a moment.</p>';
    $detail = '';
} else {
    $text   = '<p>An uncaught exception occurred (development mode).</p>';
    $detail = htmlspecialchars(get_class($exception) . ': ' . $exception->getMessage() . "\n" . $exception->getFile() . ':' . $exception->getLine(), ENT_QUOTES);
}
include __DIR__ . '/_page.php';