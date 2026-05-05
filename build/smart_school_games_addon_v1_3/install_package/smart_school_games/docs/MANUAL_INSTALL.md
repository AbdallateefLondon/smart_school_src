# Manual Installation Guide

Use this guide when the Addons upload flow is unavailable or when you need to patch an existing installation manually.

## 1. Database

Run these in order:

1. `install_package/smart_school_games/docs/PREUPLOAD_REGISTRY_SEED.sql` if you still want the addon known to the Addons manager
2. `install_package/smart_school_games/installer/install/db/db.sql`

## 2. Files

Copy everything from:

- `install_package/smart_school_games/installer/install/files/`

into your Smart School web root.

This package contains:

- Games controllers
- student controllers
- model and libraries
- language files
- admin views
- student views
- report views
- shared integration files

## 3. Shared Core Files

These files intentionally overwrite shared Smart School files because Games v1.3 now depends on native platform integration:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/controllers/Report.php`
- `application/views/reports/_online_examinations.php`
- `application/views/layout/student/header.php`

Back them up before copying if you want a manual rollback path.

## 4. Manual Update

For manual update from an older Games release:

1. back up database and files
2. copy files from `update_package/smart_school_games/updater/v1_3/install/files/`
3. run `update_package/smart_school_games/updater/v1_3/install/db/db.sql`

## 5. Manual Uninstall

1. run `install_package/smart_school_games/uninstall/db.sql`
2. delete files listed in:
   - `install_package/smart_school_games/uninstall/unistall_directory.json`

Do **not** blindly delete the shared core integration files listed above unless you are restoring your own backups.
