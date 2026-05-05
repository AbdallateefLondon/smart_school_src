# Update Guide

This guide covers upgrading older installed Quiz / Games addon versions to `v1.4`.

## 1. Supported Upgrade Cases

`v1.4` is prepared to update from:

- `v1.2`
- `v1.3`
- partially customized installs that still use the same addon directory and product id

## 2. Use the Update Upload Zip

Upload:

- `update_upload/smart_school_games.zip`

Do not use the install zip for an already installed addon.

## 3. Update Package Structure

The update zip contains:

- `addon_info.json`
- `docs/`
- `updater/`

The updater includes cumulative paths so Smart School can step through older versions as needed:

- `updater/v1_2`
- `updater/v1_3`
- `updater/v1_4`

## 4. Recommended Update Process

1. Back up the database.
2. Back up the current `addons/smart_school_games` directory if it exists.
3. Open `Admin > Addons`.
4. Upload the update zip.
5. Click `Update`.
6. Wait for Smart School to finish the sequential updater stages.
7. Refresh the admin session.

## 5. What the Update Covers

The update path refreshes:

- Quiz runtime files
- RBAC categories and role-permission seeds
- report integration files
- Quiz wording in shared UI files
- descriptive-question support and related table handling
- result visibility / publishing behavior
- report and evaluation workflow

## 6. Post-update Verification

Confirm:

- `addons.current_version = 1.4`
- admin Quiz pages load
- student Quiz library loads
- reports load
- evaluation page loads for permitted users
- hidden results can become visible after publishing is enabled later

## 7. If Updating from a Broken Older State

If an older installation had:

- addon uninstall state issues
- missing sidebar rows
- hidden historical results
- stale permission rows

`v1.4` is intended to normalize those areas, but use `TROUBLESHOOTING.md` if the legacy environment is already inconsistent before the update starts.
