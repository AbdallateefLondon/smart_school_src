# Smart School Quiz System Addon v1.4

This is the final `v1.4` Smart School addon release for the Quiz / Games system.

It is packaged for:

- fresh installation on a clean Smart School instance
- upgrade from older installed addon versions
- localhost deployment
- live hosting deployment

## Release Highlights

`v1.4` includes the full final working feature set:

- Quiz-first wording and UI polish
- Online Exam-style scheduling, assignment, publishing, and reporting flow
- descriptive / written-answer questions
- teacher manual evaluation with marks and remarks
- descriptive attachment upload and review
- student result visibility after publishing
- refined attempt, score, and leaderboard handling
- improved Quiz library filters
- finer-grained RBAC for assignment, evaluation, reports, and publishing

## Packaging Standard

This release follows the Smart School addon contract:

- `addon_info.json` at zip root
- install package root contains `installer` and `uninstall`
- update package root contains `updater`
- SQL-driven install / update / uninstall flow
- shared Smart School integration files included where required

## Main Deliverables

- install package source
- install upload zip
- update package source
- update upload zip
- source addon snapshot
- validation reports

## Included Documentation

- `README.md`
- `CHANGELOG.md`
- `INSTALLATION.md`
- `UPDATE.md`
- `TROUBLESHOOTING.md`
- `MANUAL_INSTALL.md`
- `FILES.md`
- `PREUPLOAD_REGISTRY_SEED.sql`

## Important Integration Note

This addon includes a few shared Smart School integration files so the module works correctly in reports, menus, addon lifecycle handling, and Quiz wording. These shared files are backed up during install/update, but they are intentionally not treated like disposable standalone-addon files.

Start with:

- fresh install: `INSTALLATION.md`
- updating older versions: `UPDATE.md`
- manual deployment / emergency recovery: `MANUAL_INSTALL.md`
- debugging lifecycle issues: `TROUBLESHOOTING.md`
