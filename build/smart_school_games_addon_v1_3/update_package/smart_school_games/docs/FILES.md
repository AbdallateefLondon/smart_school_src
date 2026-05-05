# File Scope and Essential Files

## Essential Addon Runtime Files

### Core logic

- `application/models/Games_model.php`
- `application/libraries/Gameengine_lib.php`
- `application/libraries/Simulation_lab_lib.php`

### Admin controllers

- `application/controllers/admin/Games.php`
- `application/controllers/admin/Gamereports.php`
- `application/controllers/admin/Gameparticipants.php`
- `application/controllers/admin/Gamescores.php`
- `application/controllers/admin/Gameachievements.php`
- `application/controllers/admin/Gameleaderboard.php`
- `application/controllers/admin/Gametypes.php`
- `application/controllers/admin/Gamechallenges.php`
- `application/controllers/admin/Simulations.php`

### Student controllers

- `application/controllers/user/Games.php`
- `application/controllers/user/Simulations.php`

### Shared integration files

- `application/controllers/admin/Addons.php`
- `application/controllers/Report.php`
- `application/helpers/addon_helper.php`
- `application/views/layout/student/header.php`
- `application/views/reports/_online_examinations.php`

### Admin views

- `application/views/admin/games/index.php`
- `application/views/admin/games/assign.php`
- `application/views/admin/games/create.php`
- `application/views/admin/games/details.php`
- `application/views/admin/games/questions.php`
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

## Important v1.3 File Changes

### Modified for final gameplay and results behavior

- `application/models/Games_model.php`
- `application/controllers/admin/Games.php`
- `application/controllers/user/Games.php`
- `application/views/user/games/details.php`
- `application/views/user/games/play.php`
- `application/views/user/games/library.php`
- `application/views/user/games/list.php`
- `application/views/admin/games/details.php`
- `application/views/reports/games.php`

### Packaging and lifecycle support

- `addons/smart_school_games/addon_info.json`
- `addons/smart_school_games/installer/install/backup/backup_info.json`
- `addons/smart_school_games/installer/uninstall/unistall_directory.json`
- `addons/smart_school_games/uninstall/unistall_directory.json`
- `addons/smart_school_games/updater/v1_3/...`

## Files intentionally kept after uninstall

These are shared Smart School files and are intentionally not removed automatically:

- `application/controllers/admin/Addons.php`
- `application/controllers/Report.php`
- `application/helpers/addon_helper.php`
- `application/views/layout/student/header.php`
- `application/views/reports/_online_examinations.php`
