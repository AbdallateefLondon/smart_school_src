# Manual Install / Recovery Guide

Use this guide if the Addons menu cannot complete install/update normally, or if you need to recover a broken older environment.

## 1. Before You Start

- back up the database
- back up the current project files
- confirm the target addon directory is `addons/smart_school_games`

## 2. Manual Fresh Install

1. Run `docs/PREUPLOAD_REGISTRY_SEED.sql`.
2. Copy the contents of `installer/install/files/` into the Smart School root.
3. Run `installer/install/db/db.sql`.
4. Confirm `addons.current_version` becomes `1.4` after normal addon install, or update it manually if you are finishing a broken lifecycle recovery.

## 3. Manual Update

If the Addons menu update path cannot be used:

1. Copy the latest addon source into `addons/smart_school_games`.
2. Copy the needed updater files from:
   - `updater/v1_3/install/files/`
   - `updater/v1_4/install/files/`
3. Run:
   - `updater/v1_3/install/db/db.sql` when upgrading from `1.2`
   - `updater/v1_4/install/db/db.sql`
4. Update `addons.current_version` to `1.4`.

## 4. Manual Uninstall Recovery

If uninstall partially ran:

1. run `installer/uninstall/db.sql`
2. run `uninstall/db.sql` if a final cleanup pass is still needed
3. reset addon state in `addons`:
   - `current_version = NULL`
   - `current_stage = 0`
   - `installation_by = NULL`
   - `addon_ver = NULL`
   - `addon_prod = NULL`

## 5. Files That Usually Need Attention in Recovery

Shared integration files:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/controllers/Report.php`
- `application/views/reports/_online_examinations.php`
- `application/views/layout/student/header.php`
- `application/views/layout/sidebar.php`
- `application/views/layout/top_sidemenu.php`
- `application/language/English/app_files/system_lang.php`
- `application/language/Arabic/app_files/system_lang.php`

Quiz runtime files:

- `application/models/Games_model.php`
- `application/libraries/Gameengine_lib.php`
- `application/controllers/admin/Games.php`
- `application/controllers/user/Games.php`

## 6. Manual Validation Checklist

After manual recovery, confirm:

- admin Quiz pages load
- student Quiz library loads
- reports load
- evaluation page loads
- descriptive answer table exists
- role permissions for Quiz categories exist
