<?php defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('money')) {
    function money($n)
    {
        return '₹' . number_format((float) $n, 2);
    }
}

if (!function_exists('parse_period')) {
    /** 'YYYY-MM' => [year, month] or NULL */
    function parse_period($s)
    {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', (string) $s, $m) && $m[1] >= 2000 && $m[1] <= 2100) {
            return [(int) $m[1], (int) $m[2]];
        }
        return NULL;
    }
}