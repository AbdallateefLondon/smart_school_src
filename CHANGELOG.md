# Changelog

## v1.2

This release packages the Educational Games system as a production-ready Smart School addon release branch with corrected lifecycle behavior and full release documentation.

### Fixed

- addon uninstall state now resets correctly in `addons`
- Smart School no longer continues to show the Games addon as installed after uninstall
- install SQL now matches the actual Smart School schema in this deployment
- installer no longer depends on a nonexistent `modules` table
- installer no longer uses nonexistent `permission_group.sort_order`
- sidebar menu install SQL no longer fails due to column/value mismatch
- addon SQL runner now reports post-loop SQL errors instead of falsely showing success
- install now properly creates Games menu, permissions, and operational tables
- reinstall works after uninstall

### Included

- complete addon package source
- install zip
- update zip
- installation guide
- troubleshooting guide
- developer notes
- versioned `v1.2` addon metadata and updater path

### Preserved

- session-aware gameplay model
- student portal integration
- Games reports flow
- simulation library flow
- theme compatibility support

## v1.1

The previous package established the addon structure and initial install/update artifacts, but it still had lifecycle and installer integration issues that were corrected in `v1.2`.
