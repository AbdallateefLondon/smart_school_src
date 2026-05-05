<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function my_autoloader($class)
{

    if (substr($class, 0, 9) == "MY_Addon_") {
   
       if (file_exists($file = APPPATH . 'core/' . $class . '.php')) {
            include $file;
        }
    }
}
spl_autoload_register('my_autoloader');

$route['default_controller'] = 'welcome/index';
$route['user/resetpassword/([a-z]+)/(:any)'] = 'site/resetpassword/$1/$2';
$route['admin/resetpassword/(:any)'] = 'site/admin_resetpassword/$1';
$route['admin/unauthorized'] = 'admin/admin/unauthorized';
$route['parent/unauthorized'] = 'parent/parents/unauthorized';
$route['student/unauthorized'] = 'user/user/unauthorized';
$route['teacher/unauthorized'] = 'teacher/teacher/unauthorized';
$route['accountant/unauthorized'] = 'accountant/accountant/unauthorized';
$route['librarian/unauthorized'] = 'librarian/librarian/unauthorized';
$route['theme.css'] = 'theme/css';
$route['fronttheme.css'] = 'FrontTheme/css';
// $route['404_override'] = '';
$route['404_override'] = 'welcome/show_404';

$route['translate_uri_dashes'] = FALSE;
$route['cron/(:any)'] = 'cron/index/$1';

//======= front url rewriting==========
$route['page/(:any)'] = 'welcome/page/$1';
$route['read/(:any)'] = 'welcome/read/$1';
$route['online_admission'] = 'welcome/admission';
$route['examresult'] = 'welcome/examresult';
$route['frontend'] = 'welcome';
$route['cbseexam'] = 'welcome/cbseexam';
$route['online_course'] = 'course';
$route['annual_calendar'] = 'welcome/annual_calendar'; 


$route['download-receipt/(:any)'] = 'site/download_fee_receipt_token/$1';
$route['download-marksheet/(:any)'] = 'site/download_cbseexam_marksheet_token/$1';
$route['download-exam-marksheet/(:any)'] = 'site/download_marksheet_token/$1';

// Games Module Routes
$route['admin/games'] = 'admin/games/index';
$route['admin/games/create'] = 'admin/games/create';
$route['admin/games/edit/(:num)'] = 'admin/games/edit/$1';
$route['admin/games/view/(:num)'] = 'admin/games/view/$1';
$route['admin/games/delete/(:num)'] = 'admin/games/delete/$1';
$route['admin/games/bulk_delete'] = 'admin/games/bulk_delete';
$route['admin/games/assign/(:num)'] = 'admin/games/assign/$1';
$route['admin/games/save_assignments'] = 'admin/games/save_assignments';
$route['admin/games/questions/(:num)'] = 'admin/games/questions/$1';
$route['admin/games/questions/(:num)/(:num)'] = 'admin/games/questions/$1/$2';
$route['admin/games/evaluation/(:num)'] = 'admin/games/evaluation/$1';
$route['admin/games/save_evaluation'] = 'admin/games/save_evaluation';
$route['admin/games/delete_question/(:num)'] = 'admin/games/delete_question/$1';
$route['admin/games/move_question/(:num)/(up|down)'] = 'admin/games/move_question/$1/$2';
$route['admin/games/assign_class_sections/(:num)'] = 'admin/games/assign_class_sections/$1';
$route['admin/simulations'] = 'admin/simulations/index';
$route['admin/simulations/play/(:any)'] = 'admin/simulations/play/$1';
$route['admin/gamereports'] = 'admin/gamereports/index';
$route['admin/gamereports/games'] = 'admin/gamereports/games';
$route['admin/gamereports/data'] = 'admin/gamereports/data';
$route['user/games'] = 'user/games/index';
$route['user/games/view/(:num)'] = 'user/games/view/$1';
$route['user/games/challenges'] = 'user/games/challenges';
$route['user/games/challenges/(:num)'] = 'user/games/challenges/$1';
$route['user/games/play/(:num)'] = 'user/games/play/$1';
$route['user/games/submit/(:num)'] = 'user/games/submit/$1';
$route['user/games/scores'] = 'user/games/scores';
$route['user/games/achievements'] = 'user/games/achievements';
$route['user/games/leaderboard/(:num)'] = 'user/games/leaderboard/$1';
$route['user/simulations'] = 'user/simulations/index';
$route['user/simulations/play/(:any)'] = 'user/simulations/play/$1';

// Resource Library Routes
$route['resource_library'] = 'resource_library/index';
$route['resource_library/index'] = 'resource_library/index';
$route['resource_library/view/(:any)'] = 'resource_library/view/$1';
$route['resource_library/ajax_filter'] = 'resource_library/ajax_filter';

// Admin Routes
$route['admin/resource_library'] = 'admin/resource_library/index';
$route['admin/resource_library/form'] = 'admin/resource_library/form';
$route['admin/resource_library/form/(:num)'] = 'admin/resource_library/form/$1';
$route['admin/resource_library/delete/(:num)'] = 'admin/resource_library/delete/$1';
$route['admin/resource_library/categories'] = 'admin/resource_library/categories';
$route['admin/resource_library/settings'] = 'admin/resource_library/settings';
