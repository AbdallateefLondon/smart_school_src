# Smart School Educational Games v1.2

This branch contains the `v1.2` release of the Smart School Educational Games system in two forms:

1. the live Smart School code integrated in this repository
2. a real Smart School addon package that can be uploaded through `Admin > Addons`

The release is designed to be practical to review, install, maintain, and recover without repeating the lifecycle bugs we hit during testing.

## Version Summary

`v1.2` includes the corrected Games addon/module code plus the installer lifecycle fixes we validated locally:

- uninstall now resets addon state correctly
- install no longer silently succeeds when SQL actually fails
- addon SQL now matches this Smart School schema
- sidebar/module/permission rows install correctly
- reinstall works after uninstall
- package metadata and updater flow are aligned to `v1.2`

## Release Contents

- Live addon source: `addons/smart_school_games`
- Uploadable install package: `build/smart_school_games_addon_v1_2/install_upload/smart_school_games.zip`
- Uploadable update package: `build/smart_school_games_addon_v1_2/update_upload/smart_school_games.zip`
- Install package source: `build/smart_school_games_addon_v1_2/install_package/smart_school_games`
- Update package source: `build/smart_school_games_addon_v1_2/update_package/smart_school_games`

## Important Files

### Core compatibility fixes

These are platform-level files that were changed because the Smart School addon manager itself needed hardening:

| File | Why it matters |
|---|---|
| `application/controllers/admin/Addons.php` | Fixes addon uninstall state reset so Smart School returns the addon to the `Install` state after uninstall. |
| `application/helpers/addon_helper.php` | Detects post-loop SQL errors during addon install/update so failed SQL cannot be reported as a fake success. |

### Canonical Games module source

| File | Purpose |
|---|---|
| `application/config/smart-school-games-config.php` | Games addon version/config marker, now set to `1.2`. |
| `application/controllers/admin/Games.php` | Main admin Games CRUD and question-management flow. |
| `application/controllers/admin/Gamereports.php` | Unified Games reporting controller. |
| `application/controllers/admin/Simulations.php` | Staff-facing simulation library access. |
| `application/controllers/user/Games.php` | Student Games library and gameplay flow. |
| `application/controllers/user/Simulations.php` | Student simulation library flow. |
| `application/models/Games_model.php` | Data access layer for games, scores, reports, achievements, and visibility. |
| `application/libraries/Gameengine_lib.php` | Question evaluation, scoring, ordering-question parsing, and gameplay rules. |
| `application/libraries/Simulation_lab_lib.php` | Fixed simulation library metadata and playback wiring. |
| `application/views/admin/games/*` | Admin UI for create/manage/report flows. |
| `application/views/user/games/*` | Student-facing Games UI. |
| `application/views/user/simulations/*` | Student simulation library/player UI. |
| `application/views/games/theme_css.php` | Shared theme adapter for backend theme compatibility. |
| `application/views/layout/student/header.php` | Student sidebar integration entry point for Games and simulations. |
| `application/language/English/app_files/games_lang.php` | English Games/simulations language pack. |
| `application/language/Arabic/app_files/games_lang.php` | Arabic Games/simulations language pack. |

### Database and packaging files

| File | Purpose |
|---|---|
| `database/games_module_full_install.sql` | Canonical install SQL used to build the addon package. |
| `database/games_module_cleanup_current_architecture.sql` | Cleanup SQL for deprecated game-type/module rows. |
| `database/games_module_student_library_update.sql` | Student library DB update script from earlier integration work. |
| `database/games_module_simulation_library_update.sql` | Simulation library DB update script from earlier integration work. |
| `addons/smart_school_games/addon_info.json` | Current addon root metadata for `v1.2`. |
| `addons/smart_school_games/installer/install/db/db.sql` | Fresh install SQL for the addon. |
| `addons/smart_school_games/installer/uninstall/db.sql` | Rollback SQL used during failed install/uninstall handling. |
| `addons/smart_school_games/uninstall/db.sql` | Full uninstall SQL. |
| `addons/smart_school_games/updater/v1_2/*` | Update payload for version `1.2`. |

## Files Created for the v1.2 Release

- `README.md`
- `INSTALLATION.md`
- `CHANGELOG.md`
- `TROUBLESHOOTING.md`
- `DEVELOPER_NOTES.md`
- `build/smart_school_games_addon_v1_2/...`

## Files Modified for the v1.2 Release

The main modified files are the Games module source files plus the Smart School addon lifecycle compatibility files:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/config/smart-school-games-config.php`
- `application/controllers/admin/Games.php`
- `application/libraries/Gameengine_lib.php`
- `application/models/Games_model.php`
- `application/views/admin/games/create.php`
- `application/views/admin/games/details.php`
- `application/views/admin/games/list.php`
- `application/views/admin/games/questions.php`
- `application/views/admin/games/reports.php`
- `application/views/layout/student/header.php`
- `application/views/user/games/details.php`
- `application/views/user/games/library.php`
- `application/views/user/games/list.php`
- `application/views/user/games/play.php`
- `application/language/English/app_files/system_lang.php`
- `application/language/Arabic/app_files/system_lang.php`

## Essential Release Rules

- use `student_session_id` as the gameplay identity, not raw `student_id`
- keep gameplay and reporting session-aware
- integrate via native Smart School permissions, sidebar metadata, and addon registry
- do not delete shared core layout files on uninstall
- use the packaged addon flow, not a standalone custom installer

See:

- `INSTALLATION.md`
- `TROUBLESHOOTING.md`
- `DEVELOPER_NOTES.md`
- `CHANGELOG.md`
