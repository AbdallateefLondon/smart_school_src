-- Smart School Games Module cleanup for the current architecture.
-- Simulations are fixed virtual labs, not teacher-created game types.

UPDATE `game_types`
SET `is_active` = 0
WHERE `engine_key` = 'simulation_lab'
   OR `short_code` LIKE 'sim\_%';

UPDATE `permission_category`
SET `enable_view` = 0,
    `enable_add` = 0,
    `enable_edit` = 0,
    `enable_delete` = 0
WHERE `short_code` IN (
    'game_participation',
    'game_score',
    'game_achievement',
    'game_leaderboard'
);

UPDATE `roles_permissions` rp
INNER JOIN `permission_category` pc ON pc.id = rp.perm_cat_id
SET rp.`can_view` = 0,
    rp.`can_add` = 0,
    rp.`can_edit` = 0,
    rp.`can_delete` = 0
WHERE pc.`short_code` IN (
    'game_participation',
    'game_score',
    'game_achievement',
    'game_leaderboard'
);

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
SET `is_active` = 1,
    `menu` = 'manage_games',
    `lang_key` = 'manage_games',
    `activate_controller` = 'games',
    `activate_methods` = 'index,edit,view,questions,create,bulk_delete'
WHERE `url` = 'admin/games';

UPDATE `sidebar_sub_menus`
SET `is_active` = 1,
    `menu` = 'game_reports',
    `lang_key` = 'game_reports',
    `activate_controller` = 'gamereports',
    `activate_methods` = 'index,games,data'
WHERE `url` = 'admin/gamereports';

UPDATE `sidebar_sub_menus`
SET `is_active` = 1,
    `menu` = 'simulation_library',
    `lang_key` = 'simulation_library',
    `activate_controller` = 'simulations',
    `activate_methods` = 'index,play'
WHERE `url` = 'admin/simulations';
