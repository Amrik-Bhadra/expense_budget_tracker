<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'dashboard';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

$route['login']['get']     = 'auth/login';
$route['login']['post']    = 'auth/attempt';
$route['register']['get']  = 'auth/register';
$route['register']['post'] = 'auth/store';
$route['logout']['post']   = 'auth/logout';
$route['forgot']['get']                  = 'auth/forgot';
$route['forgot']['post']                 = 'auth/send_reset';
$route['reset/(:any)']['get']            = 'auth/reset/$1';
$route['reset/(:any)']['post']           = 'auth/reset_submit/$1';
$route['verify-email/(:any)']['get']     = 'auth/verify_email/$1';
$route['verify-email/(:any)']['post']    = 'auth/confirm_email/$1';
$route['account/email']['post']          = 'account/email';

$route['dashboard'] = 'dashboard/index';

$route['budgets']['get']                = 'budgets/index';
$route['budgets']['post']               = 'budgets/store';
$route['budgets/(:num)']['post']        = 'budgets/update/$1';
$route['budgets/(:num)/delete']['post'] = 'budgets/delete/$1';


$route['expenses']['get']                   = 'expenses/index';
$route['expenses']['post']                  = 'expenses/store';
$route['expenses/(:num)']['post']           = 'expenses/update/$1';
$route['expenses/(:num)/delete']['post']    = 'expenses/delete/$1';

$route['categories']['get']                 = 'categories/index';
$route['categories']['post']                = 'categories/store';
$route['categories/(:num)']['post']         = 'categories/update/$1';
$route['categories/(:num)/toggle']['post']  = 'categories/toggle/$1';
$route['categories/(:num)/delete']['post']  = 'categories/delete/$1';


$route['expenses/export']['get'] = 'expenses/export';


$route['account']['get']           = 'account/index';
$route['account/profile']['post']  = 'account/profile';
$route['account/password']['post'] = 'account/password';
$route['account/delete']['post']   = 'account/delete';


$route['imports/([a-z]+)/template']['get']             = 'imports/template/$1';
$route['imports/([a-z]+)/preview']['post']            = 'imports/preview/$1';
$route['imports/([a-z]+)/commit']['post']             = 'imports/commit/$1';
$route['imports/([a-z]+)/errors/([a-f0-9]{32})']['get'] = 'imports/errors/$1/$2';