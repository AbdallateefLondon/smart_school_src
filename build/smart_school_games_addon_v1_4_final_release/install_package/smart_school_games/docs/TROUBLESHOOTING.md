# Troubleshooting Guide

This guide covers the main addon lifecycle and Quiz workflow issues that were solved during development and testing.

## 1. Addon still shows as installed after uninstall

### Symptom

- Addons page still shows `Uninstall`
- reinstall is blocked

### Check

- `addons.current_version`
- `addons.current_stage`
- `addons.installation_by`

### Expected uninstall state

- `current_version = NULL`
- `current_stage = 0`
- `installation_by = NULL`

### Fix

This release includes the corrected addon lifecycle handling in shared Smart School integration files. If another deployment still has the old core behavior, redeploy the addon’s shared integration files or follow `MANUAL_INSTALL.md`.

## 2. Upload says success but install/update is rejected

### Symptom

- Addons menu says the zip is invalid
- or shows the old update-zip validation error

### Check

- install zip root must contain `installer`
- update zip root must contain `updater`
- both roots must contain `addon_info.json`

### Fix

Use the final release archives only. This `v1.4` bundle was rebuilt with clean install/update roots and validated again before delivery.

## 3. Install says success but Quiz menu does not appear

### Check

- `permission_group.short_code = 'games'`
- `permission_category` rows exist
- `roles_permissions` rows exist
- `sidebar_menus.activate_menu = 'games'`
- `sidebar_sub_menus` rows exist

### Fix

This usually means:

- installer SQL did not finish
- the environment already had conflicting legacy rows

Re-run with a clean DB backup path or use the manual SQL checks in `MANUAL_INSTALL.md`.

## 4. Reports link remains after uninstall

### Cause

Legacy report/menu rows or shared report UI files can leave a visible entry behind.

### Fix

This release includes improved uninstall SQL and report-menu gating. If an older environment still shows the report entry after uninstall, inspect:

- `sidebar_menus`
- `sidebar_sub_menus`
- `permission_group`
- `permission_category`

## 5. Quiz stays Upcoming after the start time

### Check

- `sch_settings.timezone`
- challenge `start_at`
- challenge `end_at`
- current platform time

### Fix

Quiz runtime is aligned with Smart School / Online Exam scheduling. If availability is still wrong, the school timezone is usually the first thing to verify.

## 6. Hidden results never become visible later

### Symptom

- student submitted while publishing was off
- teacher enabled publishing later
- old results stayed hidden

### Fix

`v1.4` includes synchronized publication state and published timestamps for historical rows. Check:

- `game_scores.is_published`
- `game_scores.result_status`
- `game_scores.published_at`

## 7. Attempts are consumed but no answers appear

### Cause

This was a submit-pipeline integrity issue.

### Fix

`v1.4` makes answer persistence mandatory during submit. A failed answer-save path now rolls back instead of silently consuming the attempt.

## 8. Descriptive answers show in reports but not in evaluation

### Cause

This was caused by mismatched teacher filtering in the evaluation query.

### Fix

`v1.4` aligns the evaluation retrieval path with the stored descriptive answer rows so reports and evaluation see the same data source.

## 9. Teacher permissions do not behave correctly

### Check

- `roles_permissions`
- `permission_category`
- Teacher Restricted Mode in `School Settings > Miscellaneous`

### Expected behavior

- direct URLs must be blocked if permission is missing
- if Teacher Restricted Mode is OFF, role permission is the main rule
- if Teacher Restricted Mode is ON, class/section ownership restrictions apply

## 10. Student still sees old records after unassignment

### Fix

`v1.4` removes the student’s game-specific attempts, scores, achievements, and cached ranking rows on unassignment so reassignment starts fresh.
