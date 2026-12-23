<?php defined('BASEPATH') OR exit('No direct script access is allowed');

$config['per_page'] = 10;
$config['page_query_string'] = TRUE;
$config['use_page_number'] = TRUE;
$config['query_string_seqment'] = 'page';
$config['reuse_query_string'] = TRUE;

$config['full_tag_open']  = '<ul class="pagination pagination-sm mb-0">';
$config['full_tag_close'] = '</ul>';
$config['first_link']     = FALSE;
$config['last_link']      = FALSE;
$config['next_link']      = '&rsaquo;';
$config['prev_link']      = '&lsaquo;';
$config['next_tag_open']  = '<li class="page-item">';
$config['next_tag_close'] = '</li>';
$config['prev_tag_open']  = '<li class="page-item">';
$config['prev_tag_close'] = '</li>';
$config['num_tag_open']   = '<li class="page-item">';
$config['num_tag_close']  = '</li>';
$config['cur_tag_open']   = '<li class="page-item active"><span class="page-link">';
$config['cur_tag_close']  = '</span></li>';
$config['attributes']     = ['class' => 'page-link'];