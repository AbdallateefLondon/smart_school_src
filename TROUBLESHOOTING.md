# Troubleshooting Guide

This guide documents the major issues found during the Games addon build and how to diagnose them.

## 1. Addon still shows as installed after uninstall

### Symptom

- Addons page still shows `Uninstall`
- reinstall is blocked

### Cause

Smart School can leave addon state in the `addons` table instead of clearing install state properly.

### Check

- `addons.current_version`
- `addons.current_stage`
- `addons.installation_by`

### Expected uninstall state

- `current_version = NULL`
- `current_stage = 0`
- `installation_by = NULL`

### Fix

This release includes the lifecycle compatibility update in:

- `application/controllers/admin/Addons.php`
- `application/helpers/addon_helper.php`

If another deployment still has the old core behavior, merge those files or use `MANUAL_INSTALL.md`.

## 2. Install says success but Games menu does not appear

### Symptom

- install success message shown
- sidebar menus missing

### Cause

Usually one of:

- installer SQL stopped on an error
- menu rows were not inserted
- permission rows were not inserted
- addon manager masked the SQL failure

### Check

- `permission_group.short_code = 'games'`
- `permission_category`
- `roles_permissions`
- `permission_student`
- `sidebar_menus`
- `sidebar_sub_menus`

### Fix

This release ships corrected installer SQL and the hardened SQL error path via `addon_helper.php`.

## 3. Game stays Upcoming after scheduled time

### Symptom

- game shows `Upcoming`
- Enter button never appears

### Cause

Usually:

- school timezone mismatch
- runtime comparison not aligned with Smart School time handling

### Check

- `sch_settings.timezone`
- challenge `start_at` / `end_at`
- current platform time

### Fix

Games v1.3 aligns runtime scheduling with the Smart School / Online Exam style. School timezone should also match the real school timezone.

## 4. Hidden results never become visible later

### Symptom

- student submitted while result publishing was off
- teacher later enables publishing
- old results still hidden

### Cause

Historical score rows were not synchronized after the publish flag changed.

### Fix

This release syncs existing stored score rows when publishing is enabled later. If needed, inspect:

- `game_scores.is_published`
- `game_scores.result_status`
- `game_scores.published_at`

## 5. Attempt count does not reduce correctly

### Symptom

- student starts a game
- submit completes
- attempts shown to student do not look reduced

### Cause

Attempt counts can drift if counted from a mutable participant row instead of the stable Smart School identity.

### Fix

v1.3 counts attempts using:

- `student_session_id`
- `challenge_id`
- `session_id`

That is now the canonical attempt identity path.

## 6. Student still sees old records after unassignment

### Symptom

- teacher unassigns a student
- attempts or scores still appear

### Fix

v1.3 purges game participation records on unassignment:

- attempts
- scores
- achievements
- leaderboard cache rows

Reassignment starts fresh.

## 7. Reports look empty or incomplete

### Check

- assignment exists
- selected class/section match the assigned cohort
- game has attempts or published scores where required
- report filters are fully selected

Remember:

- reports are filter-driven
- student visibility and published-result visibility are different concerns
