# Developer Notes

These notes document the Smart School-specific rules we need to keep following for future Games addon work.

## 1. Addon Architecture Standard

This addon follows the Smart School addon structure reverse-engineered from the official reference addon pattern:

- root `addon_info.json`
- `installer/install/files/...`
- `installer/install/db/db.sql`
- `installer/uninstall/db.sql`
- `installer/uninstall/unistall_directory.json`
- `uninstall/db.sql`
- `uninstall/unistall_directory.json`
- `updater/v1_2/...`

## 2. Naming Rules

- addon directory: `smart_school_games`
- addon short name: `ssgames`
- config name: `smart-school-games-config`
- updater folder: `v1_2`

Keep names unique and stable. Smart School uses them during upload, install, uninstall, and update.

## 3. Smart School Rules for Future Development

- do not build a standalone installer
- do not replace Smart School RBAC
- do not bypass `permission_group`, `permission_category`, `roles_permissions`, `permission_student`
- do not bypass sidebar metadata tables
- keep operational student identity based on `student_session_id`
- keep data session-aware
- prefer conventional controller paths over unnecessary route hacks
- use `base_url()`, `site_url()`, and `FCPATH` for portability

## 4. Important Core Files

These files are part of the platform integration story and should be treated carefully:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/views/layout/student/header.php`

### Why the student header is special

`application/views/layout/student/header.php` is a shared platform file. The Games addon installs an updated version to expose the student menu integration, but uninstall intentionally does not delete that file because it is not addon-owned in the same way as dedicated controllers and views.

## 5. Why uninstall does not remove everything from core

The uninstall manifests remove dedicated addon-owned files only:

- Games controllers
- Games model
- Games libraries
- Games view folders
- Games language files
- Games config

They intentionally do not delete shared core files that could be used by the wider platform.

## 6. Versioning Notes

`v1.2` is the first release in this repo branch that includes:

- corrected uninstall state reset
- corrected installer SQL for this Smart School schema
- corrected addon SQL error reporting
- updater path normalized to `v1_2`

## 7. Recommended Workflow for Future Changes

1. change canonical live source under `application/...`
2. update canonical SQL under `database/...`
3. rebuild addon package source under `build/smart_school_games_addon_v1_2/...`
4. sync `addons/smart_school_games`
5. rebuild upload zips
6. test lifecycle:
   - upload
   - install
   - verify menus
   - uninstall
   - verify state reset
   - reinstall
