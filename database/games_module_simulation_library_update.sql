-- Smart School Games Module: Simulation Library staff/student integration
-- Run after the main Games module SQL has been installed.

INSERT INTO `permission_category`
(`perm_group_id`, `name`, `short_code`, `enable_view`, `enable_add`, `enable_edit`, `enable_delete`, `created_at`)
SELECT pg.id, 'Simulation Library', 'simulation_library', 1, 0, 0, 0, NOW()
FROM `permission_group` pg
WHERE pg.short_code = 'games'
AND NOT EXISTS (
    SELECT 1 FROM `permission_category` pc WHERE pc.short_code = 'simulation_library'
);

INSERT INTO `roles_permissions`
(`role_id`, `perm_cat_id`, `can_view`, `can_add`, `can_edit`, `can_delete`, `created_at`)
SELECT r.id, pc.id, 1, 0, 0, 0, NOW()
FROM `roles` r
JOIN `permission_category` pc ON pc.short_code = 'simulation_library'
WHERE r.name IN ('Admin', 'Super Admin', 'Teacher')
AND NOT EXISTS (
    SELECT 1
    FROM `roles_permissions` rp
    WHERE rp.role_id = r.id
      AND rp.perm_cat_id = pc.id
);

INSERT INTO `permission_student`
(`name`, `short_code`, `system`, `student`, `parent`, `group_id`, `created_at`)
SELECT 'Simulation Library', 'simulation_library', 0, 1, 1, pg.id, NOW()
FROM `permission_group` pg
WHERE pg.short_code = 'games'
AND NOT EXISTS (
    SELECT 1 FROM `permission_student` WHERE `short_code` = 'simulation_library'
);

INSERT INTO `sidebar_sub_menus`
(`sidebar_menu_id`, `menu`, `key`, `lang_key`, `url`, `level`, `access_permissions`, `permission_group_id`, `activate_controller`, `activate_methods`, `is_active`)
SELECT sm.id, 'simulation_library', 'simulation_library', 'simulation_library', 'admin/simulations', 4, '(''simulation_library'', ''can_view'')', sm.permission_group_id, 'simulations', 'index,play', 1
FROM `sidebar_menus` sm
WHERE sm.activate_menu = 'games'
AND NOT EXISTS (
    SELECT 1 FROM `sidebar_sub_menus` WHERE `url` = 'admin/simulations'
);

UPDATE `sidebar_menus`
SET `access_permissions` = '(''game'', ''can_view'') || (''game'', ''can_add'') || (''game_report'', ''can_view'') || (''simulation_library'', ''can_view'')'
WHERE `activate_menu` = 'games';
