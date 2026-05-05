# Smart School Educational Games Addon v1.3

This is the final Smart School addon release package for the Educational Games system `v1.3`.

## Release Artifacts

- Install package source: `build/smart_school_games_addon_v1_3/install_package/smart_school_games`
- Install upload zip: `build/smart_school_games_addon_v1_3/install_upload/smart_school_games.zip`
- Update package source: `build/smart_school_games_addon_v1_3/update_package/smart_school_games`
- Update upload zip: `build/smart_school_games_addon_v1_3/update_upload/smart_school_games.zip`

## Included Documentation

- `README.md`
- `CHANGELOG.md`
- `INSTALLATION.md`
- `UPDATE.md`
- `TROUBLESHOOTING.md`
- `MANUAL_INSTALL.md`
- `FILES.md`

## What v1.3 Adds

- Online Exam-style game scheduling and availability handling
- student assignment by class, section, and selected students
- attempt consumption from the moment the game starts
- result visibility control with historical hidden results becoming visible after later publishing
- richer reports integrated into the main Smart School Reports workflow
- improved memory/flashcard and multi-answer gameplay behavior
- expanded simulation lab library
- academic level ladder with combined numeric level and rank title

## Packaging Standard

This release follows the Smart School addon architecture already validated against the reference addon pattern:

- `addon_info.json` at package root
- `installer/install/files`
- `installer/install/db/db.sql`
- `installer/uninstall`
- `uninstall`
- `updater/v1_3`

## Shared Core Integration Files

This addon intentionally ships a few shared Smart School integration files because v1.3 now depends on native report integration and hardened addon lifecycle behavior:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/controllers/Report.php`
- `application/views/reports/_online_examinations.php`
- `application/views/layout/student/header.php`

These files are included so the addon works as delivered, but they are intentionally **not** deleted on uninstall.

## Starting Points

Use these documents next:

- install or reinstall: `INSTALLATION.md`
- update from older Games releases: `UPDATE.md`
- manual deployment or emergency recovery: `MANUAL_INSTALL.md`
- debugging known lifecycle and visibility issues: `TROUBLESHOOTING.md`
- file-level scope and essential files: `FILES.md`
