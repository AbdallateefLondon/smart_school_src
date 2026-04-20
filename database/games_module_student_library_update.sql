ALTER TABLE `games`
    ADD COLUMN IF NOT EXISTS `image` varchar(255) NULL AFTER `instructions`,
    ADD COLUMN IF NOT EXISTS `difficulty` varchar(20) NOT NULL DEFAULT 'easy' AFTER `image`,
    ADD INDEX IF NOT EXISTS `idx_games_difficulty` (`difficulty`);

ALTER TABLE `game_questions`
    ADD COLUMN IF NOT EXISTS `media_url` varchar(255) NULL AFTER `question_text`,
    ADD COLUMN IF NOT EXISTS `option_image_a` varchar(255) NULL AFTER `option_a`,
    ADD COLUMN IF NOT EXISTS `option_image_b` varchar(255) NULL AFTER `option_b`,
    ADD COLUMN IF NOT EXISTS `option_image_c` varchar(255) NULL AFTER `option_c`,
    ADD COLUMN IF NOT EXISTS `option_image_d` varchar(255) NULL AFTER `option_d`,
    ADD COLUMN IF NOT EXISTS `interaction_json` longtext NULL AFTER `correct_json`,
    ADD COLUMN IF NOT EXISTS `ui_config_json` longtext NULL AFTER `interaction_json`;

UPDATE `sidebar_sub_menus`
SET `is_active` = 0
WHERE `url` IN (
    'admin/gametypes',
    'admin/gamechallenges',
    'admin/gameparticipants',
    'admin/gamescores',
    'admin/gameachievements',
    'admin/gameleaderboard'
);

UPDATE `sidebar_sub_menus`
SET `menu` = 'manage_games',
    `lang_key` = 'manage_games',
    `activate_methods` = 'index,edit,view,questions'
WHERE `url` = 'admin/games';

UPDATE `sidebar_sub_menus`
SET `menu` = 'game_reports',
    `lang_key` = 'game_reports',
    `activate_controller` = 'gamereports',
    `activate_methods` = 'index,games,data'
WHERE `url` = 'admin/gamereports';

INSERT INTO `sidebar_sub_menus` (`sidebar_menu_id`, `menu`, `lang_key`, `url`, `level`, `access_permissions`, `permission_group_id`, `activate_controller`, `activate_methods`, `is_active`)
SELECT 38, 'create_game', 'create_game', 'admin/games/create', 1, '(''game'', ''can_add'')', 32, 'games', 'create', 1
WHERE NOT EXISTS (
    SELECT 1 FROM `sidebar_sub_menus` WHERE `url` = 'admin/games/create'
);

UPDATE `sidebar_menus`
SET `access_permissions` = '(''game'', ''can_view'') || (''game'', ''can_add'') || (''game_report'', ''can_view'')'
WHERE `id` = 38;
