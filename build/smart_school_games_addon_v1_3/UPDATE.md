# Update Guide

Use this guide when updating an existing Educational Games installation to `v1.3`.

## 1. Update Artifact

- `build/smart_school_games_addon_v1_3/update_upload/smart_school_games.zip`

## 2. Expected Source Version

This update package is intended for existing Smart School Games addon installations, especially `v1.2`, that already have:

- addon registry row present
- Games tables already created
- addon directory `smart_school_games`

## 3. Update Flow

1. Back up your database.
2. Back up the current Smart School codebase.
3. Open `Admin > Addons`.
4. Upload `smart_school_games.zip` from `update_upload`.
5. Run the addon update.
6. Confirm the update path used by Smart School is:
   - `./addons/smart_school_games/updater/v1_3`

## 4. What the Update Includes

- latest Games controllers, model, libraries, views, and language files
- reports integration files
- addon lifecycle compatibility files
- refreshed addon metadata
- updated uninstall manifests

## 5. Recommended Post-update Checks

Check these after updating:

- addon still appears installed normally
- admin Games menu still appears
- report screen works from `Report > Games`
- student Games Library loads
- scheduling and result publication behavior still work

## 6. If the Update Appears Successful but Menus Do Not Appear

Check:

- `permission_group` / `permission_category` rows
- `sidebar_menus` / `sidebar_sub_menus`
- whether the Smart School SQL runner stopped on an error

Use `TROUBLESHOOTING.md` for the full checklist.
