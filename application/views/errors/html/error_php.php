<?php defined('BASEPATH') OR exit('No direct script access allowed');
$code  = 500;
$title = 'Something went wrong';
if (ENVIRONMENT === 'production') {
    $text   = '<p>We hit a problem on our side. Please try again in a moment.</p>';
    $detail = '';
} else {
    $text   = '<p>A PHP error occurred (development mode).</p>';
    $detail = htmlspecialchars("Severity: $severity\nMessage:  $message\nFile:     $filepath\nLine:     $line", ENT_QUOTES);
}
include __DIR__ . '/_page.php';