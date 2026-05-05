INSERT INTO `addons`
(`product_id`, `image`, `name`, `config_name`, `short_name`, `directory`, `description`, `price`, `current_version`, `article_link`, `installation_by`, `uninstall_version`, `unistall_by`, `addon_prod`, `addon_ver`, `last_update`, `current_stage`, `product_order`)
SELECT
    70011001,
    'backend/images/default.jpg',
    'Smart School Quiz System',
    'smart-school-games-config',
    'ssgames',
    'smart_school_games',
    'Smart School Quiz System addon with scheduling, reporting, descriptive evaluation, and simulation library support.',
    0.00,
    NULL,
    'https://github.com/AbdallateefLondon/smart-school-games-module',
    NULL,
    NULL,
    NULL,
    NULL,
    NULL,
    NOW(),
    0,
    11
WHERE NOT EXISTS (
    SELECT 1 FROM `addons` WHERE `product_id` = 70011001 OR `directory` = 'smart_school_games'
);

DELETE FROM `addon_versions`
WHERE `addon_id` IN (
    SELECT `id` FROM `addons` WHERE `product_id` = 70011001
);
