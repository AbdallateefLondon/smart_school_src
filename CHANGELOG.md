# Changelog

## v1.4

### Product and workflow

- finalized Quiz-first wording across the module, menus, reports, and student library
- improved student Quiz Library filtering with Quiz Type, availability filters, and title search
- polished theme-safe input and control styling for light and dark Smart School themes

### Descriptive questions and evaluation

- added descriptive / written-answer question type
- added descriptive answer storage per attempt and per question
- added teacher manual evaluation page with marks and remarks
- added evaluation filters, status filtering, answers-per-page, and pagination
- added descriptive answer rich-text editor support
- added descriptive attachment upload with platform file validation
- added teacher attachment view/download actions in evaluation and reports

### Results, reports, and publishing

- fixed submit pipeline so attempts are not silently consumed without stored answer records
- improved student feedback visibility and publish-state transitions
- fixed historical hidden results so they become visible after publishing is enabled later
- fixed published timestamp handling for historically hidden results
- improved participant, leaderboard, and detailed-attempt reporting logic
- improved student attempt-history display so published attempts can be reviewed correctly

### Scheduling and attempts

- retained the corrected Smart School / Online Exam-style time handling
- kept attempt consumption tied to actual quiz entry
- preserved best-score-per-quiz progression logic

### RBAC and ownership

- added fine-grained Quiz permissions for assignment, evaluation, and result publishing
- fixed direct-URL assignment access leakage
- aligned teacher ownership restrictions with Smart School Teacher Restricted Mode
- prevented request-time permission reseeding from overwriting role changes

### Packaging and lifecycle

- refreshed addon metadata to `v1.4`
- added cumulative updater path through `v1_4`
- refreshed install/update SQL and package manifests
- rebuilt clean install/update archives for Addons menu compatibility

## v1.3

- final Smart School-native Quiz / Games integration release
- scheduling, assignment, reporting, publishing, attempts, and simulation library foundations

## v1.2

- initial Smart School addon packaging and lifecycle stabilization release
