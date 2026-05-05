# Installation Guide

This guide covers the final Smart School Educational Games addon release `v1.3`.

## 1. Release Files

Use these package outputs:

- Install zip: `build/smart_school_games_addon_v1_3/install_upload/smart_school_games.zip`
- Update zip: `build/smart_school_games_addon_v1_3/update_upload/smart_school_games.zip`

Canonical addon source:

- `addons/smart_school_games`

## 2. Pre-upload Registry Step

Smart School validates addon uploads against the `addons` table before extraction.

Run:

- `build/smart_school_games_addon_v1_3/install_package/smart_school_games/docs/PREUPLOAD_REGISTRY_SEED.sql`

This ensures the addon registry row exists with:

- `directory = smart_school_games`
- `short_name = ssgames`
- `config_name = smart-school-games-config`

## 3. Install via Addons Menu

1. Run the pre-upload SQL.
2. Open `Admin > Addons`.
3. Upload `smart_school_games.zip` from `install_upload`.
4. After upload, click `Install`.
5. Wait for Smart School to finish file copy and SQL execution.
6. Refresh the admin panel or log out and back in if menus are cached.

## 4. Post-install Verification

Confirm these after install:

- admin Games menu appears
- admin report entry points work
- student Games menu appears according to portal permissions
- direct URLs resolve:
  - `/admin/games`
  - `/admin/gamereports`
  - `/admin/simulations`
  - `/report/games`
  - `/user/games`
  - `/user/simulations`

Database checks:

- `permission_group.short_code = 'games'`
- `permission_category` includes:
  - `game_type`
  - `game`
  - `game_challenge`
  - `game_report`
  - `simulation_library`
- `sidebar_menus.activate_menu = 'games'`
- `sidebar_sub_menus` rows exist for the Games pages
- `game_*` tables exist

## 5. Uninstall and Reinstall

Normal lifecycle should be:

1. upload
2. install
3. use the module
4. uninstall
5. addon returns to `Install`
6. install again cleanly

If reinstall is blocked, use `TROUBLESHOOTING.md`.

## 6. Shared Core Integration Note

This release includes shared Smart School files that are intentionally **not deleted** on uninstall because they are core integration points:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`
- `application/controllers/Report.php`
- `application/views/reports/_online_examinations.php`
- `application/views/layout/student/header.php`

That is intentional and documented behavior, not a failed uninstall.
