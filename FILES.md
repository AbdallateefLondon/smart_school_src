# File Scope and Essential Files

## Essential Runtime Files

### Core logic

- `application/models/Games_model.php`
- `application/libraries/Gameengine_lib.php`
- `application/libraries/Simulation_lab_lib.php`

### Admin controllers

- `application/controllers/admin/Games.php`
- `application/controllers/admin/Gamereports.php`
- `application/controllers/admin/Gameachievements.php`
- `application/controllers/admin/Gamechallenges.php`
- `application/controllers/admin/Gameleaderboard.php`
- `application/controllers/admin/Gameparticipants.php`
- `application/controllers/admin/Gamescores.php`
- `application/controllers/admin/Gametypes.php`
- `application/controllers/admin/Simulations.php`

### Student controllers

- `application/controllers/user/Games.php`
- `application/controllers/user/Simulations.php`

### Shared Smart School integration files

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/controllers/Report.php`
- `application/views/reports/_online_examinations.php`
- `application/views/layout/student/header.php`
- `application/views/layout/sidebar.php`
- `application/views/layout/top_sidemenu.php`
- `application/language/English/app_files/system_lang.php`
- `application/language/Arabic/app_files/system_lang.php`

### Quiz admin views

- `application/views/admin/games/index.php`
- `application/views/admin/games/create.php`
- `application/views/admin/games/details.php`
- `application/views/admin/games/assign.php`
- `application/views/admin/games/questions.php`
- `application/views/admin/games/evaluation.php`
- `application/views/admin/games/reports.php`

### Student views

- `application/views/user/games/library.php`
- `application/views/user/games/details.php`
- `application/views/user/games/play.php`
- `application/views/user/games/list.php`
- `application/views/user/simulations/library.php`
- `application/views/user/simulations/player.php`

### Reports views

- `application/views/reports/games.php`
- `application/views/reports/_game_student_result.php`
- `application/views/reports/_game_student_result_print.php`

## Key Database / SQL Assets

- `addons/smart_school_games/installer/install/db/db.sql`
- `addons/smart_school_games/installer/uninstall/db.sql`
- `addons/smart_school_games/uninstall/db.sql`
- `addons/smart_school_games/updater/v1_2/install/db/db.sql`
- `addons/smart_school_games/updater/v1_3/install/db/db.sql`
- `addons/smart_school_games/updater/v1_4/install/db/db.sql`
- `database/games_module_full_install.sql`

## Important v1.4 Additions

- descriptive answer storage and evaluation workflow
- attachment support for descriptive answers
- richer student and teacher descriptive review flows
- refined Quiz RBAC categories
- Quiz wording in shared menus and language files
- upgraded student Quiz library filtering

## Files Intentionally Not Treated as Disposable Addon-Only Files

These are shared Smart School integration files and should not be handled like isolated addon-only files during manual cleanup:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/controllers/Report.php`
- `application/views/reports/_online_examinations.php`
- `application/views/layout/student/header.php`
- `application/views/layout/sidebar.php`
- `application/views/layout/top_sidemenu.php`
- `application/language/English/app_files/system_lang.php`
- `application/language/Arabic/app_files/system_lang.php`
