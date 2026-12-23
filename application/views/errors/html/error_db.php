<?php defined('BASEPATH') OR exit('No direct script access allowed');
$code  = 500;
$title = 'Database problem';
$text  = (ENVIRONMENT === 'production')
    ? '<p>We could not complete your request. Please try again shortly.</p>'
    : $message;
include __DIR__ . '/_page.php';