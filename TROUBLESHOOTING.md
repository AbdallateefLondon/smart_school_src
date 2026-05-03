# Troubleshooting

This document records the exact issues we hit during real Smart School testing and how to diagnose them.

## 1. Uninstall finishes, but the addon still looks installed

### Symptom

- Addons page still shows `Uninstall`
- Games cannot be installed again
- Smart School behaves as if the addon is still active

### Root cause

`addons.current_version` was not being cleared during uninstall.

### Check

Inspect the addon row:

```sql
SELECT id, directory, current_version, installation_by, addon_prod, addon_ver, current_stage
FROM addons
WHERE directory = 'smart_school_games';
```

### Correct state after uninstall

- `current_version = NULL`
- `installation_by = NULL`
- `addon_prod = NULL`
- `addon_ver = NULL`
- `current_stage = 0`

### Fix

Use the patched:

- `application/controllers/admin/Addons.php`

## 2. Install says success, but Games does not appear in the sidebar

### Symptom

- success message appears
- no Games menu in admin or student UI
- addon files may exist, but the module is not visible

### Root cause

Installer SQL failed partway through because it targeted the wrong schema:

- nonexistent `modules` table
- nonexistent `permission_group.sort_order`
- broken `sidebar_menus` insert

Smart School still reported success because the addon SQL runner was not surfacing the last SQL error.

### Check

Confirm these records exist:

```sql
SELECT * FROM permission_group WHERE short_code = 'games';
SELECT * FROM sidebar_menus WHERE activate_menu = 'games';
SELECT * FROM sidebar_sub_menus WHERE url IN ('admin/games/create', 'admin/games', 'admin/gamereports', 'admin/simulations');
```

### Fix

Use:

- corrected install SQL in `database/games_module_full_install.sql`
- patched `application/helpers/addon_helper.php`

## 3. Upload works, but Smart School will not accept the addon package

### Symptom

- upload rejected
- addon is not recognized

### Root cause

Smart School checks the addon registry before it accepts the uploaded zip.

### Fix

Run:

- `build/smart_school_games_addon_v1_2/install_package/smart_school_games/docs/PREUPLOAD_REGISTRY_SEED.sql`

## 4. Direct URL works, but the sidebar menu is missing

### Symptom

- `/admin/games` opens
- menu does not appear

### Likely cause

- missing `sidebar_menus` row
- missing `sidebar_sub_menus` row
- missing `roles_permissions`
- missing `permission_student`

### Check

```sql
SELECT * FROM sidebar_menus WHERE activate_menu = 'games';
SELECT * FROM roles_permissions WHERE role_id IN (1,2,7) AND perm_cat_id IN (
  SELECT id FROM permission_category WHERE short_code IN ('game','game_report','simulation_library')
);
SELECT * FROM permission_student WHERE short_code IN ('games','game_challenges','game_scores','game_achievements','simulation_library');
```

## 5. Addon files are copied, but pages still fail

### Check direct paths

- `/admin/games`
- `/admin/gamereports`
- `/admin/simulations`
- `/user/games`
- `/user/simulations`

If these routes return login redirects rather than `404`, controller wiring is present and the problem is usually menu/permission state, not routing.

## 6. Cache confusion

### Symptom

- permissions look correct in DB
- sidebar still seems stale

### What to do

- hard refresh browser
- log out and back in
- verify that the active role actually has the new permissions

## 7. What a healthy lifecycle should look like

### Install

- addon row exists
- `current_version = 1.2`
- `permission_group.short_code = 'games'`
- sidebar rows exist
- `game_*` tables exist

### Uninstall

- `current_version = NULL`
- Games sidebar rows removed
- Games permission rows removed
- `game_*` tables removed

### Reinstall

- install button appears again
- install completes
- menus reappear
- pages resolve normally
