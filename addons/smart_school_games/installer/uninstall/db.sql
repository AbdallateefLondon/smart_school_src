SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `game_achievements`;
DROP TABLE IF EXISTS `game_leaderboard_cache`;
DROP TABLE IF EXISTS `game_scores`;
DROP TABLE IF EXISTS `game_attempt_answers`;
DROP TABLE IF EXISTS `game_attempts`;
DROP TABLE IF EXISTS `game_participants`;
DROP TABLE IF EXISTS `game_questions`;
DROP TABLE IF EXISTS `game_challenges`;
DROP TABLE IF EXISTS `game_class_sections`;
DROP TABLE IF EXISTS `games`;
DROP TABLE IF EXISTS `game_types`;

DELETE rp
FROM `roles_permissions` rp
INNER JOIN `permission_category` pc ON pc.id = rp.perm_cat_id
WHERE pc.short_code IN ('game_type', 'game', 'game_assign_view_student', 'game_challenge', 'game_evaluation', 'game_report', 'game_publish_result', 'simulation_library', 'game_participation', 'game_score', 'game_achievement', 'game_leaderboard');

DELETE FROM `sidebar_sub_menus`
WHERE `url` IN (
    'admin/gametypes',
    'admin/gamechallenges',
    'admin/gameparticipants',
    'admin/gamescores',
    'admin/gameachievements',
    'admin/gameleaderboard',
    'admin/games/create',
    'admin/games',
    'admin/gamereports',
    'admin/simulations'
);

DELETE FROM `sidebar_menus`
WHERE `activate_menu` = 'games';

DELETE FROM `permission_student`
WHERE `short_code` IN ('games', 'game_challenges', 'game_scores', 'game_achievements', 'game_leaderboard', 'simulation_library');

DELETE FROM `permission_category`
WHERE `short_code` IN ('game_type', 'game', 'game_assign_view_student', 'game_challenge', 'game_evaluation', 'game_report', 'game_publish_result', 'simulation_library', 'game_participation', 'game_score', 'game_achievement', 'game_leaderboard');

DELETE FROM `permission_group`
WHERE `short_code` = 'games';

SET FOREIGN_KEY_CHECKS=1;
