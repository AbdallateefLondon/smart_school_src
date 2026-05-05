# Changelog

## v1.3

### Product and workflow upgrades

- rebuilt Games management closer to Smart School Online Exam behavior
- added upcoming / closed lifecycle handling
- added assignment flow for class -> section -> selected students
- integrated Games reporting into the main Reports area
- added student result drill-down and printable report flow

### Scheduling and visibility

- aligned time parsing and runtime availability with Smart School datetime handling
- fixed incorrect saved date/time values
- fixed edit roundtrip so saved times stay loaded
- fixed timezone-sensitive access so games become available at the intended school time

### Results and attempts

- attempts are now consumed when the student enters the game
- open attempts resume correctly instead of allowing attempt bypass
- submit flow redirects students back to the Games Library
- submit confirmation now shows answered / unanswered counts
- result popup behavior is teacher-configurable
- hidden historical scores become visible if publishing is enabled later
- progression now uses the best score per game instead of summing every attempt

### Assignment and data integrity

- unassigning a student now removes that student’s game attempts, scores, achievements, and leaderboard history for that game
- reassigning the same student starts them with a clean game state
- editing a game no longer reinterprets earlier student results

### UI and UX

- removed pre-start question preview from the student game details page
- removed gameplay sidebar distractions such as My Scores, My Progress, and Leaderboard from the active play screen
- improved Create Game flow and template selection
- expanded simulation library to a larger fixed educational lab set
- replaced generic rank display with combined academic ladder labels such as `Level 1 - Explorer`
- removed `Recent Achievements` from the teacher Game Details page so reports remain the single source for that data

### Addon lifecycle and packaging

- fixed uninstall state reset so Smart School returns the addon to `Install` state after uninstall
- fixed install-success-without-visible-menu failure by correcting installer SQL integration
- added shared core lifecycle compatibility files to the addon package
- added full final v1.3 install/update/manual/troubleshooting documentation
