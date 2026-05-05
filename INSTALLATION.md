# Installation Guide

This guide covers fresh installation of the Smart School Quiz System addon `v1.4`.

## 1. Release Files

Use the install upload zip from the final release bundle:

- `install_upload/smart_school_games.zip`

Canonical addon source:

- `addons/smart_school_games`

## 2. Pre-upload Registry Step

Smart School validates addon uploads against the addon registry before extraction.

Run:

- `addons/smart_school_games/docs/PREUPLOAD_REGISTRY_SEED.sql`

This ensures the addon registry row exists for:

- `directory = smart_school_games`
- `short_name = ssgames`
- `config_name = smart-school-games-config`

## 3. Install Through the Addons Menu

1. Run the pre-upload SQL.
2. Open `Admin > Addons`.
3. Upload the install zip.
4. Click `Install`.
5. Wait for file copy, backup creation, and SQL execution to finish.
6. Refresh the admin session if menus appear cached.

## 4. Post-install Verification

Confirm all of these:

- admin Quiz menu appears
- student Quiz menu appears for permitted users
- Quiz Reports entry appears in Reports
- descriptive evaluation page opens for permitted roles
- direct routes resolve:
  - `/admin/games`
  - `/admin/games/create`
  - `/admin/games/evaluation/{id}`
  - `/report/games`
  - `/user/games`

## 5. Database Verification

Check that:

- `permission_group.short_code = 'games'`
- `permission_category` includes:
  - `game`
  - `game_assign_view_student`
  - `game_challenge`
  - `game_evaluation`
  - `game_report`
  - `game_publish_result`
  - `simulation_library`
- `sidebar_menus.activate_menu = 'games'`
- `game_attempt_answers` exists
- `game_*` runtime tables exist

## 6. First Functional Smoke Test

After install, verify:

1. create a Quiz
2. assign at least one student
3. start and submit one attempt as student
4. confirm the attempt appears in reports
5. if descriptive questions are present, confirm they appear in evaluation

## 7. Shared Core Integration Note

This addon includes some shared Smart School files for:

- addon lifecycle handling
- report integration
- Quiz wording in shared menus

Those files are backed up and replaced during install, but they are not treated as disposable standalone-addon files on uninstall.
