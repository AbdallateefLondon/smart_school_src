# Smart School Games Module Installation Guide

This guide installs the current Games module architecture:

- Teacher-created games use `game_types`, `games`, `game_questions`, `game_challenges`, `game_participants`, `game_attempts`, `game_scores`, `game_leaderboard_cache`, and `game_achievements`.
- Student identity is always `student_session_id`.
- Every operational gameplay table is scoped by `session_id`.
- Fixed simulations are not teacher-created games. They live in the Simulation Library controllers and `Simulation_lab_lib`.
- Access uses Smart School modules, RBAC, student portal permissions, and database sidebar metadata.

## 1. Copy Files

Copy these files into the same relative paths in the target Smart School project.

Admin controllers:

- `application/controllers/admin/Games.php`
- `application/controllers/admin/Gamereports.php`
- `application/controllers/admin/Simulations.php`

Student controllers:

- `application/controllers/user/Games.php`
- `application/controllers/user/Simulations.php`

Models and libraries:

- `application/models/Games_model.php`
- `application/libraries/Gameengine_lib.php`
- `application/libraries/Simulation_lab_lib.php`

Views:

- `application/views/games/theme_css.php`
- `application/views/admin/games/create.php`
- `application/views/admin/games/details.php`
- `application/views/admin/games/list.php`
- `application/views/admin/games/questions.php`
- `application/views/admin/games/reports.php`
- `application/views/user/games/details.php`
- `application/views/user/games/library.php`
- `application/views/user/games/list.php`
- `application/views/user/games/play.php`
- `application/views/user/simulations/library.php`
- `application/views/user/simulations/player.php`

Language files:

- Add the Games and Simulation keys from `application/language/English/app_files/system_lang.php`
- Add the Arabic keys from `application/language/Arabic/app_files/system_lang.php`

## 2. Database Install

Run the full install SQL:

```sql
SOURCE database/games_module_full_install.sql;
```

For an existing installation that already has Games tables, run the cleanup/update scripts after backup:

```sql
SOURCE database/games_module_student_library_update.sql;
SOURCE database/games_module_simulation_library_update.sql;
SOURCE database/games_module_cleanup_current_architecture.sql;
```

The cleanup script deactivates deprecated `simulation_lab` game types. It does not delete rows, so old foreign-key references remain safe.

## 3. Routes

Add these routes to `application/config/routes.php`. They are base-path independent, so they work whether the project is installed as `/smart_school_src`, `/school`, `/erp`, or at domain root.

```php
$route['admin/games'] = 'admin/games/index';
$route['admin/games/create'] = 'admin/games/create';
$route['admin/games/edit/(:num)'] = 'admin/games/edit/$1';
$route['admin/games/view/(:num)'] = 'admin/games/view/$1';
$route['admin/games/delete/(:num)'] = 'admin/games/delete/$1';
$route['admin/games/bulk_delete'] = 'admin/games/bulk_delete';
$route['admin/games/questions/(:num)'] = 'admin/games/questions/$1';
$route['admin/games/questions/(:num)/(:num)'] = 'admin/games/questions/$1/$2';
$route['admin/games/delete_question/(:num)'] = 'admin/games/delete_question/$1';
$route['admin/games/move_question/(:num)/(up|down)'] = 'admin/games/move_question/$1/$2';
$route['admin/games/assign_class_sections/(:num)'] = 'admin/games/assign_class_sections/$1';
$route['admin/gamereports'] = 'admin/gamereports/index';
$route['admin/gamereports/games'] = 'admin/gamereports/games';
$route['admin/gamereports/data'] = 'admin/gamereports/data';
$route['admin/simulations'] = 'admin/simulations/index';
$route['admin/simulations/play/(:any)'] = 'admin/simulations/play/$1';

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
```

## 4. Sidebar Integration

Admin sidebar entries are inserted by SQL:

- Create Game
- Manage Games
- Game Reports
- Simulation Library

Student sidebar integration is in `application/views/layout/student/header.php` under the existing Games section.

## 5. Theme Compatibility

All Games views include:

```php
<?php $this->load->view('games/theme_css'); ?>
```

The CSS is scoped to `.games-theme` and reads Smart School backend theme variables:

- `--bs-card-bg`
- `--bs-body-color`
- `--bs-text-muted`
- `--bs-card-border-color`
- `--bs-gray-smoke-light`
- `--bs-primary`
- `--bs-primary-contrast`

This keeps the module compatible with light mode, dark mode, and backend theme settings from `schsettings/backendtheme`.

## 6. Portability Rules

Do not hardcode `/smart_school_src`, `localhost`, or a domain name.

Use:

- `site_url('admin/games')` for routes
- `base_url($path)` for local assets
- Controller routes without a base folder prefix

The module will then work if the project folder changes, for example:

- `/smart_school_src`
- `/school`
- `/portal`
- domain root

## 7. Post-Install Validation

Check the following:

- Admin can open `/admin/games`.
- Admin can create a game and add questions.
- Bulk delete appears only when the user has `game.can_delete`.
- `/admin/gamereports` only shows active creatable game types.
- `/admin/simulations` is visible to roles with `simulation_library.can_view`.
- `/user/simulations` is visible only when student portal permission allows it.
- Dark mode and light mode keep cards, tables, tabs, forms, and text readable.
- Student gameplay uses `student_session_id`; no gameplay flow should depend directly on `students.id`.

## 8. Simulation Library Note

The Simulation Library embeds verified PhET HTML5 simulations. It needs internet access unless the school separately mirrors permitted simulation assets according to PhET licensing terms.
