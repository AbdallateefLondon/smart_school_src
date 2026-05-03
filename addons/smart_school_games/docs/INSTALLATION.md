# Installation Guide

This guide covers the Smart School Educational Games addon `v1.2` end to end.

## 1. Release Artifacts

Use these package outputs:

- Install zip: `build/smart_school_games_addon_v1_2/install_upload/smart_school_games.zip`
- Update zip: `build/smart_school_games_addon_v1_2/update_upload/smart_school_games.zip`

Canonical addon source:

- `addons/smart_school_games`

## 2. Pre-upload SQL Requirement

Your Smart School addon manager checks the `addons` table before it accepts a zip upload.

Run this first:

- `build/smart_school_games_addon_v1_2/install_package/smart_school_games/docs/PREUPLOAD_REGISTRY_SEED.sql`

This creates or normalizes the addon registry row:

- `directory = smart_school_games`
- `short_name = ssgames`
- `config_name = smart-school-games-config`

Without this step, Smart School can reject the upload because the addon is unknown to the registry.

## 3. Install Flow

1. Run the pre-upload registry SQL.
2. Open `Admin > Addons`.
3. Upload `smart_school_games.zip` from the `install_upload` folder.
4. After the upload completes, click `Install`.
5. Confirm that Smart School creates:
   - Games tables
   - permission group + permission categories
   - role permissions
   - student permissions
   - admin sidebar menu rows
6. Log out/in or refresh the admin panel if needed.

## 4. Post-install Verification

After install, verify:

1. Admin sidebar shows Games entries.
2. Student sidebar shows Games / Simulation Library according to portal permissions.
3. Direct URLs resolve:
   - `/admin/games`
   - `/admin/gamereports`
   - `/admin/simulations`
   - `/user/games`
   - `/user/simulations`
4. Database contains:
   - `permission_group.short_code = 'games'`
   - relevant `permission_category` rows
   - `sidebar_menus.activate_menu = 'games'`
   - `sidebar_sub_menus` rows for Games pages
   - `game_*` tables

## 5. Update Flow

Use the update zip when upgrading an existing Games addon installation:

1. Confirm the addon already exists in `addons`.
2. Upload `build/smart_school_games_addon_v1_2/update_upload/smart_school_games.zip`
3. Run the addon update from `Admin > Addons`
4. Confirm the updater path is:
   - `./addons/smart_school_games/updater/v1_2`

## 6. Uninstall Flow

1. Open `Admin > Addons`
2. Click `Uninstall`
3. Confirm:
   - Games sidebar rows are removed
   - Games tables are removed
   - Games permissions are removed
   - `addons.current_version` becomes `NULL`
   - `addons.current_stage` becomes `0`

This last point is critical. Without it, Smart School still behaves as if the addon is installed.

## 7. Reinstall Flow

Normal lifecycle should now be:

1. upload
2. install
3. use the module
4. uninstall
5. see the addon return to `Install`
6. install again cleanly

If reinstall is blocked, check `TROUBLESHOOTING.md`.

## 8. Files Copied by the Addon Installer

The addon installer copies files from:

- `installer/install/files/...`

into the live Smart School application tree under `FCPATH`.

The Games addon uses this to install:

- controllers
- models
- libraries
- language files
- views
- config

## 9. Important Compatibility Notes

### Core compatibility patch

This release also includes platform-level fixes in:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`

These are not ordinary addon files; they harden the Smart School addon manager itself.

If another deployment has the old core behavior, install/uninstall status can break even if the Games addon package is correct.

### Shared core files intentionally not removed on uninstall

The student shared layout file:

- `application/views/layout/student/header.php`

is intentionally excluded from the uninstall delete manifest because it is a shared Smart School core file. Removing it during uninstall would be unsafe.
