<?php defined('BASEPATH') OR exit('No direct script access allowed');

// Upload limit for the import feature, in megabytes (set IMPORT_MAX_MB in .env)
$import_mb = isset($_ENV['IMPORT_MAX_MB']) ? $_ENV['IMPORT_MAX_MB']
           : (isset($_SERVER['IMPORT_MAX_MB']) ? $_SERVER['IMPORT_MAX_MB'] : getenv('IMPORT_MAX_MB'));

// Fall back to 2 MB if missing or invalid; never allow more than 50 MB
$import_mb = (is_numeric($import_mb) && $import_mb > 0) ? min((float) $import_mb, 50) : 2;

$config['import_max_mb']    = $import_mb;
$config['import_max_bytes'] = (int) round($import_mb * 1048576);