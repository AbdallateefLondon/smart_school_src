DELETE rp
FROM `roles_permissions` rp
INNER JOIN `permission_category` pc ON pc.id = rp.perm_cat_id
WHERE pc.short_code IN ('game_type', 'game', 'game_challenge', 'game_report', 'simulation_library', 'game_participation', 'game_score', 'game_achievement', 'game_leaderboard');
