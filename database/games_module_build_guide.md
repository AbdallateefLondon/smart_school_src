# Smart School Games Module Build Guide

This guide describes how to build the Games module from scratch as a native Smart School ERP module. It assumes a CodeIgniter-based Smart School codebase and follows the existing platform rules:

- Student gameplay identity uses `student_session_id`, not `students.id`.
- Every operational gameplay table includes `session_id`.
- Staff access uses Smart School RBAC: `permission_group`, `permission_category`, `roles_permissions`.
- Student portal visibility uses `permission_student` and `Studentmodule_lib`.
- Module activation uses `modules` and the existing module library/model.
- Admin navigation uses `sidebar_menus` and `sidebar_sub_menus`.
- No custom authentication, custom permission system, or isolated module engine.

## 1. Database Tables

Create the module tables with additive SQL only. Do not modify existing Smart School core tables except by adding module seed rows to existing configuration tables.

### 1.1 Game Types

`game_types` defines reusable educational templates and maps each template to an engine key.

```sql
CREATE TABLE IF NOT EXISTS `game_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `short_code` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `engine_key` varchar(100) NOT NULL,
  `scoring_mode` varchar(50) NOT NULL DEFAULT 'points',
  `participation_mode` varchar(50) NOT NULL DEFAULT 'individual',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_types_short_code` (`short_code`),
  KEY `idx_game_types_engine_key` (`engine_key`),
  KEY `idx_game_types_created_by` (`created_by`),
  CONSTRAINT `fk_game_types_created_by` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

Seed default templates:

```sql
INSERT INTO `game_types`
(`name`, `short_code`, `description`, `engine_key`, `scoring_mode`, `participation_mode`, `is_active`)
VALUES
('Choose the Correct Answer', 'choose_correct_answer', 'Multiple choice quiz game.', 'mcq_engine', 'points', 'individual', 1),
('Arrange the Sentence', 'arrange_sentence', 'Drag words into the correct sentence order.', 'sentence_builder', 'points', 'individual', 1),
('Flash Card Learning', 'flash_card_learning', 'Interactive flashcard learning mode.', 'flashcard_engine', 'completion', 'individual', 1),
('Match the Words', 'match_words', 'Match words with meanings, images, or related items.', 'matching_engine', 'points', 'individual', 1),
('Complete the Sentence', 'complete_sentence', 'Fill missing words using typed or draggable options.', 'cloze_engine', 'points', 'individual', 1),
('Speed Challenge', 'speed_challenge', 'Timed quiz competition.', 'timed_quiz_engine', 'points', 'individual', 1),
('Arrange in Order', 'arrange_in_order', 'Sort steps, events, or items into the correct order.', 'ordering_engine', 'points', 'individual', 1)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `description` = VALUES(`description`),
  `engine_key` = VALUES(`engine_key`),
  `is_active` = VALUES(`is_active`);
```

### 1.2 Games

`games` is the main teacher-created activity. It is session-scoped and template-driven.

```sql
CREATE TABLE IF NOT EXISTS `games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_type_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `short_code` varchar(120) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'easy',
  `visibility` enum('class','section','selected') NOT NULL DEFAULT 'section',
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `assigned_staff_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_games_session_id` (`session_id`),
  KEY `idx_games_game_type_id` (`game_type_id`),
  KEY `idx_games_status` (`status`),
  KEY `idx_games_difficulty` (`difficulty`),
  KEY `idx_games_created_by` (`created_by`),
  KEY `idx_games_assigned_staff_id` (`assigned_staff_id`),
  CONSTRAINT `fk_games_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_games_game_type_id` FOREIGN KEY (`game_type_id`) REFERENCES `game_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_games_created_by` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_games_assigned_staff_id` FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.3 Game Class Sections

`game_class_sections` assigns a game to valid class-section combinations.

```sql
CREATE TABLE IF NOT EXISTS `game_class_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `class_section_id` int(11) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `assigned_staff_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_class_sections` (`session_id`, `game_id`, `class_id`, `section_id`),
  KEY `idx_gcs_game_id` (`game_id`),
  KEY `idx_gcs_class_section_id` (`class_section_id`),
  KEY `idx_gcs_class_section` (`class_id`, `section_id`),
  KEY `idx_gcs_assigned_staff_id` (`assigned_staff_id`),
  CONSTRAINT `fk_gcs_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gcs_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gcs_class_section_id` FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gcs_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gcs_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gcs_assigned_staff_id` FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.4 Game Challenges

`game_challenges` stores playable challenge configuration. For most simple games, one game can have one default challenge. More advanced games can have multiple challenges.

```sql
CREATE TABLE IF NOT EXISTS `game_challenges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `challenge_type` varchar(100) NOT NULL DEFAULT 'standard',
  `scoring_mode` varchar(50) NOT NULL DEFAULT 'points',
  `score_policy` varchar(50) NOT NULL DEFAULT 'best_attempt',
  `max_attempts` int(11) NOT NULL DEFAULT 1,
  `time_limit_seconds` int(11) DEFAULT NULL,
  `rules_json` longtext DEFAULT NULL,
  `rules_version` int(11) NOT NULL DEFAULT 1,
  `score_policy_json` longtext DEFAULT NULL,
  `start_at` datetime DEFAULT NULL,
  `end_at` datetime DEFAULT NULL,
  `publish_result` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_challenges_session_id` (`session_id`),
  KEY `idx_game_challenges_game_id` (`game_id`),
  KEY `idx_game_challenges_status` (`status`),
  KEY `idx_game_challenges_created_by` (`created_by`),
  CONSTRAINT `fk_game_challenges_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_game_challenges_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_game_challenges_created_by` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_game_challenges_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.5 Game Questions

`game_questions` stores question content and interaction metadata. Teachers should never edit raw JSON in the UI; the builder writes these fields.

```sql
CREATE TABLE IF NOT EXISTS `game_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `question_type` varchar(50) NOT NULL DEFAULT 'mcq',
  `question_text` text NOT NULL,
  `media_url` varchar(255) DEFAULT NULL,
  `option_a` text DEFAULT NULL,
  `option_image_a` varchar(255) DEFAULT NULL,
  `option_b` text DEFAULT NULL,
  `option_image_b` varchar(255) DEFAULT NULL,
  `option_c` text DEFAULT NULL,
  `option_image_c` varchar(255) DEFAULT NULL,
  `option_d` text DEFAULT NULL,
  `option_image_d` varchar(255) DEFAULT NULL,
  `correct_answer` text DEFAULT NULL,
  `correct_json` longtext DEFAULT NULL,
  `interaction_json` longtext DEFAULT NULL,
  `ui_config_json` longtext DEFAULT NULL,
  `explanation` text DEFAULT NULL,
  `points` decimal(10,2) NOT NULL DEFAULT 1.00,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_questions_session_id` (`session_id`),
  KEY `idx_game_questions_game_id` (`game_id`),
  KEY `idx_game_questions_challenge_id` (`challenge_id`),
  KEY `idx_game_questions_type` (`question_type`),
  KEY `idx_game_questions_sort_order` (`sort_order`),
  CONSTRAINT `fk_game_questions_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_game_questions_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_game_questions_challenge_id` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_game_questions_created_by` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.6 Participants

`game_participants` is the participation identity table. It links games to `student_session_id`.

```sql
CREATE TABLE IF NOT EXISTS `game_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `student_session_id` int(11) NOT NULL,
  `class_section_id` int(11) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `status` enum('assigned','started','completed','blocked') NOT NULL DEFAULT 'assigned',
  `joined_at` datetime DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_participants` (`session_id`, `game_id`, `student_session_id`),
  KEY `idx_gp_game_id` (`game_id`),
  KEY `idx_gp_student_session_id` (`student_session_id`),
  KEY `idx_gp_class_section` (`class_id`, `section_id`),
  KEY `idx_gp_status` (`status`),
  CONSTRAINT `fk_gp_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gp_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gp_student_session_id` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gp_class_section_id` FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gp_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gp_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gp_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gp_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.7 Attempts

`game_attempts` stores submitted gameplay attempts and raw answer payloads.

```sql
CREATE TABLE IF NOT EXISTS `game_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `participant_id` int(11) NOT NULL,
  `student_session_id` int(11) NOT NULL,
  `attempt_no` int(11) NOT NULL DEFAULT 1,
  `started_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `duration_seconds` int(11) DEFAULT NULL,
  `raw_result_json` longtext DEFAULT NULL,
  `score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `status` enum('started','submitted','expired','invalid') NOT NULL DEFAULT 'started',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_attempts_session_game` (`session_id`, `game_id`),
  KEY `idx_attempts_challenge_id` (`challenge_id`),
  KEY `idx_attempts_participant_id` (`participant_id`),
  KEY `idx_attempts_student_session_id` (`student_session_id`),
  KEY `idx_attempts_status` (`status`),
  CONSTRAINT `fk_attempts_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempts_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempts_challenge_id` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempts_participant_id` FOREIGN KEY (`participant_id`) REFERENCES `game_participants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempts_student_session_id` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.8 Scores

`game_scores` is the scoring source of truth. Leaderboards are derived from scores.

```sql
CREATE TABLE IF NOT EXISTS `game_scores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) DEFAULT NULL,
  `participant_id` int(11) NOT NULL,
  `attempt_id` int(11) DEFAULT NULL,
  `student_session_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `points` int(11) NOT NULL DEFAULT 0,
  `rank_position` int(11) DEFAULT NULL,
  `score_source` varchar(50) NOT NULL DEFAULT 'attempt',
  `score_policy` varchar(50) NOT NULL DEFAULT 'best_attempt',
  `result_status` enum('pending','passed','failed') NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `scored_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_scores_attempt` (`attempt_id`),
  KEY `idx_scores_session_game` (`session_id`, `game_id`),
  KEY `idx_scores_student_session_id` (`student_session_id`),
  KEY `idx_scores_class_section` (`class_id`, `section_id`),
  KEY `idx_scores_points` (`points`),
  KEY `idx_scores_published` (`is_published`),
  CONSTRAINT `fk_scores_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_scores_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_scores_challenge_id` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_scores_participant_id` FOREIGN KEY (`participant_id`) REFERENCES `game_participants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_scores_attempt_id` FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_scores_student_session_id` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_scores_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_scores_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_scores_scored_by` FOREIGN KEY (`scored_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_scores_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.9 Leaderboard Cache

`game_leaderboard_cache` is a performance cache, not the source of truth.

```sql
CREATE TABLE IF NOT EXISTS `game_leaderboard_cache` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `student_session_id` int(11) NOT NULL,
  `leaderboard_scope` varchar(50) NOT NULL DEFAULT 'game',
  `scope_key` varchar(150) NOT NULL,
  `score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `points` int(11) NOT NULL DEFAULT 0,
  `percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `rank_position` int(11) NOT NULL,
  `calculated_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_leaderboard_scope_student` (`scope_key`, `student_session_id`),
  KEY `idx_lb_session_game` (`session_id`, `game_id`),
  KEY `idx_lb_class_section` (`class_id`, `section_id`),
  KEY `idx_lb_rank` (`rank_position`),
  CONSTRAINT `fk_lb_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lb_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lb_challenge_id` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lb_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lb_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lb_student_session_id` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

### 1.10 Achievements

`game_achievements` stores badges and awards. Reports can derive fallback achievement rows from published scores when no physical achievement row exists.

```sql
CREATE TABLE IF NOT EXISTS `game_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) DEFAULT NULL,
  `score_id` int(11) DEFAULT NULL,
  `student_session_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `achievement_type` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `badge_icon` varchar(255) DEFAULT NULL,
  `rank_position` int(11) DEFAULT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `awarded_by` int(11) DEFAULT NULL,
  `awarded_at` datetime DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_achievements_session_game` (`session_id`, `game_id`),
  KEY `idx_achievements_student_session_id` (`student_session_id`),
  KEY `idx_achievements_class_section` (`class_id`, `section_id`),
  KEY `idx_achievements_type` (`achievement_type`),
  CONSTRAINT `fk_achievements_session_id` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_achievements_game_id` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_achievements_challenge_id` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_achievements_score_id` FOREIGN KEY (`score_id`) REFERENCES `game_scores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_achievements_student_session_id` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_achievements_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_achievements_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_achievements_awarded_by` FOREIGN KEY (`awarded_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
```

## 2. Module, Permission, Student Portal, And Sidebar Seeds

Use the existing Smart School metadata tables. Keep short codes consistent because RBAC and menu access checks depend on them.

### 2.1 Module

```sql
INSERT INTO `modules` (`name`, `short_code`, `is_active`, `created_at`)
SELECT 'Games', 'games', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `modules` WHERE `short_code` = 'games');
```

If your Smart School version uses different module columns, match the existing table structure and keep `short_code = 'games'`.

### 2.2 Permission Group

```sql
INSERT INTO `permission_group` (`name`, `short_code`, `is_active`, `system`, `sort_order`)
SELECT 'Games', 'games', 1, 0, 100
WHERE NOT EXISTS (SELECT 1 FROM `permission_group` WHERE `short_code` = 'games');
```

### 2.3 Permission Categories

Recommended staff permissions:

```sql
INSERT INTO `permission_category`
(`perm_group_id`, `name`, `short_code`, `enable_view`, `enable_add`, `enable_edit`, `enable_delete`, `created_at`)
SELECT pg.id, x.name, x.short_code, x.enable_view, x.enable_add, x.enable_edit, x.enable_delete, NOW()
FROM `permission_group` pg
JOIN (
  SELECT 'Create Game' name, 'create_game' short_code, 1 enable_view, 1 enable_add, 1 enable_edit, 0 enable_delete
  UNION ALL SELECT 'Manage Games', 'manage_games', 1, 1, 1, 1
  UNION ALL SELECT 'Game Reports', 'game_reports', 1, 0, 0, 0
  UNION ALL SELECT 'Game Achievement', 'game_achievement', 1, 1, 1, 1
) x
WHERE pg.short_code = 'games'
AND NOT EXISTS (
  SELECT 1 FROM `permission_category` pc WHERE pc.short_code = x.short_code
);
```

### 2.4 Role Permissions

Grant Admin and Teacher permissions. Adjust role names to match your installation.

```sql
INSERT INTO `roles_permissions`
(`role_id`, `perm_cat_id`, `can_view`, `can_add`, `can_edit`, `can_delete`, `created_at`)
SELECT r.id, pc.id,
  1,
  pc.enable_add,
  pc.enable_edit,
  CASE WHEN r.name = 'Admin' THEN pc.enable_delete ELSE 0 END,
  NOW()
FROM `roles` r
JOIN `permission_category` pc ON pc.short_code IN ('create_game', 'manage_games', 'game_reports', 'game_achievement')
WHERE r.name IN ('Admin', 'Super Admin', 'Teacher')
AND NOT EXISTS (
  SELECT 1 FROM `roles_permissions` rp
  WHERE rp.role_id = r.id AND rp.perm_cat_id = pc.id
);
```

### 2.5 Student Portal Permission

```sql
INSERT INTO `permission_student`
(`name`, `short_code`, `student`, `parent`, `is_active`, `created_at`)
SELECT 'Games', 'games', 1, 1, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permission_student` WHERE `short_code` = 'games');
```

### 2.6 Admin Sidebar

Create a single clean admin menu with reports consolidated under Game Reports.

```sql
INSERT INTO `sidebar_menus`
(`permission_group_id`, `icon`, `menu`, `activate_menu`, `lang_key`, `system_level`, `level`, `sidebar_display`, `access_permissions`, `is_active`)
SELECT pg.id, 'fa fa-gamepad', 'Games', 'games', 'games', 0, 0, 1, 'games', 1
FROM `permission_group` pg
WHERE pg.short_code = 'games'
AND NOT EXISTS (SELECT 1 FROM `sidebar_menus` WHERE `activate_menu` = 'games');

INSERT INTO `sidebar_sub_menus`
(`sidebar_menu_id`, `menu`, `key`, `lang_key`, `url`, `level`, `access_permissions`, `permission_group_id`, `activate_controller`, `activate_methods`, `is_active`)
SELECT sm.id, x.menu, x.`key`, x.lang_key, x.url, x.level, x.access_permissions, sm.permission_group_id, x.activate_controller, x.activate_methods, 1
FROM `sidebar_menus` sm
JOIN (
  SELECT 'Create Game' menu, 'create_game' `key`, 'create_game' lang_key, 'admin/games/create' url, 1 level, 'create_game,can_add' access_permissions, 'games' activate_controller, 'create' activate_methods
  UNION ALL SELECT 'Manage Games', 'manage_games', 'manage_games', 'admin/games', 2, 'manage_games,can_view', 'games', 'index'
  UNION ALL SELECT 'Game Reports', 'game_reports', 'game_reports', 'admin/gamereports', 3, 'game_reports,can_view', 'gamereports', 'index'
) x
WHERE sm.activate_menu = 'games'
AND NOT EXISTS (SELECT 1 FROM `sidebar_sub_menus` WHERE `url` = x.url);
```

## 3. Routes

Smart School can use CodeIgniter default URI routing, but explicit routes make the module easier to audit. Add these to `application/config/routes.php`.

```php
// Admin games
$route['admin/games'] = 'admin/games/index';
$route['admin/games/create'] = 'admin/games/create';
$route['admin/games/edit/(:num)'] = 'admin/games/edit/$1';
$route['admin/games/view/(:num)'] = 'admin/games/view/$1';
$route['admin/games/delete/(:num)'] = 'admin/games/delete/$1';
$route['admin/games/questions/(:num)'] = 'admin/games/questions/$1';
$route['admin/games/questions/(:num)/(:num)'] = 'admin/games/questions/$1/$2';
$route['admin/games/delete_question/(:num)'] = 'admin/games/delete_question/$1';
$route['admin/games/move_question/(:num)/(up|down)'] = 'admin/games/move_question/$1/$2';
$route['admin/games/assign_class_sections/(:num)'] = 'admin/games/assign_class_sections/$1';

// Admin reports
$route['admin/gamereports'] = 'admin/gamereports/index';
$route['admin/gamereports/games'] = 'admin/gamereports/games';
$route['admin/gamereports/data'] = 'admin/gamereports/data';

// Student games
$route['user/games'] = 'user/games/index';
$route['user/games/view/(:num)'] = 'user/games/view/$1';
$route['user/games/challenges'] = 'user/games/challenges';
$route['user/games/challenges/(:num)'] = 'user/games/challenges/$1';
$route['user/games/play/(:num)'] = 'user/games/play/$1';
$route['user/games/submit/(:num)'] = 'user/games/submit/$1';
$route['user/games/scores'] = 'user/games/scores';
$route['user/games/achievements'] = 'user/games/achievements';
$route['user/games/leaderboard/(:num)'] = 'user/games/leaderboard/$1';
```

## 4. Model

Create `application/models/Games_model.php`.

The model should own all database access. Controllers should not query game tables directly.

Core responsibilities:

- Resolve current session.
- Check module status.
- List game types.
- Create/update/delete games.
- Assign games to class/section.
- Manage questions.
- Ensure a participant row exists for a `student_session_id`.
- Save attempts.
- Save scores.
- Rebuild leaderboard cache.
- Calculate level from total points.
- Return report datasets as associative arrays.

Important implementation rules:

```php
class Games_model extends MY_Model
{
    public function getCurrentSessionId()
    {
        $session = $this->setting_model->getCurrentSession();
        return isset($session) ? (int) $session : 0;
    }

    public function moduleActive()
    {
        $module = $this->module_model->getPermissionModule('games');
        return !empty($module) && (int) $module->is_active === 1;
    }

    public function calculateLevel($points)
    {
        $points = (int) $points;

        if ($points <= 100) {
            return 1;
        } elseif ($points <= 250) {
            return 2;
        } elseif ($points <= 500) {
            return 3;
        } elseif ($points <= 800) {
            return 4;
        } elseif ($points <= 1200) {
            return 5;
        } elseif ($points <= 1700) {
            return 6;
        } elseif ($points <= 2300) {
            return 7;
        } elseif ($points <= 3000) {
            return 8;
        } elseif ($points <= 4000) {
            return 9;
        }

        return 10;
    }
}
```

Do not declare methods with a stricter visibility than parent `MY_Model` methods. If a parent model has a protected method name, child methods with the same name must be protected or public, not private.

### Report Data Shape

Return associative rows for DataTables. Do not return numeric arrays.

```php
return array(
    'status' => true,
    'data' => array_values($rows),
    'message' => ''
);
```

Example row:

```php
array(
    'student_name' => 'Ahmed Ali',
    'class_name' => 'Grade 5',
    'section_name' => 'A',
    'points' => 450,
    'score' => 8,
    'percentage' => 80,
    'rank' => 3,
    'level' => 3,
    'attempts_count' => 2,
    'status' => 'completed'
);
```

## 5. Engine Library

Create `application/libraries/Gameengine_lib.php`.

The engine should calculate results from structured question data. It should not perform RBAC, session lookup, or database queries except through data passed from the controller/model.

Supported interaction types:

- `mcq`
- `image_choice`
- `true_false`
- `fill_blank`
- `fill_blank_drag`
- `drag_drop`
- `word_arrangement`
- `sentence_ordering`
- `sequencing`
- `matching`
- `flashcard`

Core methods:

```php
class Gameengine_lib
{
    public function calculateAttemptScore($questions, $answers)
    {
        $score = 0;
        $max_score = 0;
        $correct = 0;

        foreach ($questions as $question) {
            $points = isset($question['points']) ? (float) $question['points'] : 1;
            $max_score += $points;
            $answer = isset($answers[$question['id']]) ? $answers[$question['id']] : null;

            if ($this->isCorrect($question, $answer)) {
                $score += $points;
                $correct++;
            }
        }

        $percentage = $max_score > 0 ? round(($score / $max_score) * 100, 2) : 0;

        return array(
            'score' => $score,
            'max_score' => $max_score,
            'percentage' => $percentage,
            'correct_answers' => $correct,
            'total_questions' => count($questions)
        );
    }

    private function isCorrect($question, $answer)
    {
        // Dispatch by $question['question_type'].
        // MCQ compares selected option.
        // Reorder/drag compares normalized order arrays.
        // Matching compares normalized key-value pairs.
        // Flashcard can use completion flag.
    }
}
```

The countdown timer is enforced by the controller/model using `time_limit_seconds`, while the frontend auto-submits when the timer reaches zero.

## 6. Admin Controllers

Admin controllers must extend `Admin_Controller`.

Recommended controller files:

- `application/controllers/admin/Games.php`
- `application/controllers/admin/Gamereports.php`
- Optional compatibility controllers:
  - `Gametypes.php`
  - `Gamechallenges.php`
  - `Gameparticipants.php`
  - `Gamescores.php`
  - `Gameachievements.php`
  - `Gameleaderboard.php`

Keep the sidebar focused on:

- Create Game
- Manage Games
- Game Reports

### 6.1 Admin Guard

Use module + RBAC checks in every admin endpoint.

```php
private function guard($permission, $action = 'can_view')
{
    if (!$this->games_model->moduleActive()) {
        access_denied();
    }

    if (!$this->rbac->hasPrivilege($permission, $action)) {
        access_denied();
    }
}
```

### 6.2 Games Controller Skeleton

```php
class Games extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->load->library('gameengine_lib');
    }

    public function index()
    {
        $this->guard('manage_games', 'can_view');

        $data['games'] = $this->games_model->getGames(array(
            'session_id' => $this->games_model->getCurrentSessionId()
        ));

        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/list', $data);
        $this->load->view('layout/footer', $data);
    }

    public function create()
    {
        $this->guard('create_game', 'can_add');

        if ($this->input->server('REQUEST_METHOD') === 'POST') {
            $game_id = $this->games_model->createGame($this->input->post());
            redirect('admin/games/questions/' . $game_id);
        }

        $data['game_types'] = $this->games_model->getGameTypes();
        $data['classes'] = $this->class_model->get();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/create', $data);
        $this->load->view('layout/footer', $data);
    }

    public function view($id)
    {
        $this->guard('manage_games', 'can_view');

        $data['game'] = $this->games_model->getGame($id);
        $data['questions'] = $this->games_model->getGameQuestions($id);
        $data['summary'] = $this->games_model->getGameSummary($id);

        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/details', $data);
        $this->load->view('layout/footer', $data);
    }
}
```

### 6.3 Reports Controller

`Gamereports.php` should render the page on `index()` and return JSON only for AJAX data endpoints.

```php
class Gamereports extends Admin_Controller
{
    public function index()
    {
        $this->guard('game_reports', 'can_view');

        $data['classes'] = $this->class_model->get();
        $data['game_types'] = $this->games_model->getGameTypes();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/reports', $data);
        $this->load->view('layout/footer', $data);
    }

    public function games()
    {
        $this->guard('game_reports', 'can_view');
        $filters = $this->input->get();
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($this->games_model->getReportGames($filters)));
    }

    public function data()
    {
        $this->guard('game_reports', 'can_view');
        $filters = $this->input->get();
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($this->games_model->getUnifiedReport($filters)));
    }
}
```

## 7. Student Controller

Create `application/controllers/user/Games.php`. It must extend `Student_Controller`.

Student routes must render views for navigation pages. JSON should be used only for AJAX actions such as attempt submission.

```php
class Games extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->load->library('gameengine_lib');
    }

    private function guard()
    {
        if (!$this->games_model->moduleActive()) {
            redirect('user/user/dashboard');
        }

        if (!$this->studentmodule_lib->hasActive('games')) {
            redirect('user/user/dashboard');
        }
    }

    private function currentClass()
    {
        $current_class = $this->session->userdata('current_class');

        if (empty($current_class) || empty($current_class['student_session_id'])) {
            redirect('user/user/choose');
        }

        return $current_class;
    }

    public function index()
    {
        $this->guard();
        $current_class = $this->currentClass();

        $data['games'] = $this->games_model->getStudentLibrary(array(
            'session_id' => $this->games_model->getCurrentSessionId(),
            'student_session_id' => $current_class['student_session_id'],
            'class_id' => $current_class['class_id'],
            'section_id' => $current_class['section_id']
        ));

        $this->load->view('layout/student/header', $data);
        $this->load->view('user/games/library', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function view($game_id)
    {
        $this->guard();
        $current_class = $this->currentClass();

        $data['game'] = $this->games_model->getStudentGame($game_id, $current_class);

        $this->load->view('layout/student/header', $data);
        $this->load->view('user/games/details', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function submit($challenge_id)
    {
        $this->guard();
        $current_class = $this->currentClass();

        $result = $this->games_model->submitStudentAttempt(
            $challenge_id,
            $current_class['student_session_id'],
            $this->input->post()
        );

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($result));
    }
}
```

## 8. Views

Create Smart School layout-based views. Do not return raw JSON for normal page navigation.

### 8.1 Admin Views

Recommended files:

- `application/views/admin/games/list.php`
- `application/views/admin/games/create.php`
- `application/views/admin/games/details.php`
- `application/views/admin/games/questions.php`
- `application/views/admin/games/reports.php`

Admin list should include:

- Create Game button.
- Edit, Delete, View, Manage Questions actions.
- Status badges.
- Clickable details.

Game creation form should include:

- Separate Class dropdown.
- Separate Section dropdown.
- Section dropdown updates when class changes.
- Game type template dropdown.
- Title, image, difficulty, dates, instructions, description.
- Field help for every teacher-facing field.

Question builder should include:

- Question type selector.
- Structured fields per type.
- No raw JSON editing.
- Add/edit/delete/reorder actions.

Reports page should include:

- Filters in this order:
  1. Class
  2. Section
  3. Game Type
  4. Game
- Participants table.
- Leaderboard table.
- Achievements table.
- Attempts table.
- DataTables export buttons: copy, CSV, Excel, PDF, print.

DataTables must bind to named keys:

```javascript
$('#leaderboardTable').DataTable({
    data: response.data.leaderboard,
    columns: [
        { data: 'rank' },
        { data: 'student_name' },
        { data: 'points' },
        { data: 'level' }
    ]
});
```

Do not use numeric column mappings such as `{ data: 1 }`.

### 8.2 Student Views

Recommended files:

- `application/views/user/games/library.php`
- `application/views/user/games/details.php`
- `application/views/user/games/play.php`

Library page:

- Responsive card grid.
- Desktop: 3 or 4 columns.
- Tablet: 2 columns.
- Mobile: 1 column.
- Uniform image ratio.
- Filters for game type and difficulty.
- Sorting by newest and most played.
- Shows student level out of 10.
- Shows top 3 preview if available.

Details page:

- Large image.
- Description and instructions.
- Number of questions.
- Time limit.
- Start Game button.

Play page:

- Step-by-step question navigation.
- Question progress indicator.
- Countdown timer.
- Auto-submit on timeout.
- Drag/drop UI for interactive types.
- Final result: score, correct answers, total questions, time taken.

## 9. Student Menu Integration

Update `application/views/layout/student/header.php` and add Games only when module and portal permission allow it.

```php
<?php if ($this->module_lib->hasActive('games') && $this->studentmodule_lib->hasActive('games')) { ?>
    <li class="<?php echo set_Topmenu('Games'); ?>">
        <a href="<?php echo base_url(); ?>user/games">
            <i class="fa fa-gamepad"></i>
            <?php echo $this->lang->line('games'); ?>
        </a>
    </li>
<?php } ?>
```

If your Smart School version uses different menu helper names, follow the local student sidebar/header pattern.

## 10. Language Integration

All labels must use Smart School language keys. Do not hardcode UI labels.

Add keys to:

- `application/language/English/app_files/system_lang.php`
- `application/language/Arabic/app_files/system_lang.php`

Minimum keys:

```php
$lang['games'] = 'Games';
$lang['create_game'] = 'Create Game';
$lang['manage_games'] = 'Manage Games';
$lang['game_reports'] = 'Game Reports';
$lang['game_library'] = 'Game Library';
$lang['game_type'] = 'Game Type';
$lang['challenge'] = 'Challenge';
$lang['score'] = 'Score';
$lang['points'] = 'Points';
$lang['leaderboard'] = 'Leaderboard';
$lang['achievement'] = 'Achievement';
$lang['achievements'] = 'Achievements';
$lang['participation'] = 'Participation';
$lang['start_game'] = 'Start Game';
$lang['time_limit'] = 'Time Limit';
$lang['difficulty'] = 'Difficulty';
$lang['level'] = 'Level';
$lang['rank'] = 'Rank';
$lang['question'] = 'Question';
$lang['questions'] = 'Questions';
$lang['next_question'] = 'Next Question';
$lang['previous_question'] = 'Previous Question';
$lang['submit_game'] = 'Submit Game';
```

Arabic file should contain the corresponding Arabic translations. Keep layouts compatible with RTL by avoiding fixed left/right assumptions where possible.

## 11. Level System

Levels are dynamic and derived from total published `game_scores.points` within the same session.

Use exactly 10 levels:

| Level | Points |
| --- | --- |
| 1 | 0-100 |
| 2 | 101-250 |
| 3 | 251-500 |
| 4 | 501-800 |
| 5 | 801-1200 |
| 6 | 1201-1700 |
| 7 | 1701-2300 |
| 8 | 2301-3000 |
| 9 | 3001-4000 |
| 10 | 4001+ |

Show level in:

- Student library/header summary.
- Student leaderboard.
- Admin reports.
- Participant performance table.

## 12. Runtime Flow

### 12.1 Teacher Creates Game

1. Teacher opens `/admin/games/create`.
2. RBAC checks `create_game`.
3. Teacher selects game template, class, section, difficulty, dates, instructions.
4. System creates `games`.
5. System creates `game_class_sections`.
6. Teacher manages questions at `/admin/games/questions/{game_id}`.
7. Teacher publishes the game.

### 12.2 Student Plays Game

1. Student opens `/user/games`.
2. Controller reads `current_class.student_session_id`, `class_id`, `section_id`.
3. Library shows games assigned to that class/section/session or participant row.
4. Student opens `/user/games/view/{game_id}`.
5. Student starts challenge.
6. Timer starts from `time_limit_seconds`.
7. Student submits answers or timer auto-submits.
8. Engine calculates score.
9. Model saves `game_attempts`.
10. Model saves `game_scores`.
11. Model rebuilds `game_leaderboard_cache`.
12. Student sees result, level, rank, and achievements.

### 12.3 Admin Reports

1. Staff opens `/admin/gamereports`.
2. Selects Class.
3. Selects Section.
4. Selects Game Type.
5. Selects Game.
6. Page loads participants, leaderboard, achievements, and attempts.
7. Staff can export visible report data.

## 13. Validation Checklist

Before moving to production, verify:

- `student_session_id` is used for all student gameplay operations.
- No gameplay table depends directly on `students.id`.
- Every operational table has `session_id`.
- Admin controllers extend `Admin_Controller`.
- Student controller extends `Student_Controller`.
- Admin routes enforce module status and RBAC.
- Student routes enforce module status, portal permission, and `current_class`.
- Navigation pages render Smart School templates, not raw JSON.
- JSON is used only for AJAX endpoints.
- DataTables receive associative rows with named keys.
- Leaderboard is derived from scores, not used as source of truth.
- Level is calculated dynamically from points.
- Reports do not run heavy unfiltered queries.
- Student library only shows games for the active session/class/section context.
- Arabic and English labels use `lang()`.
- Sidebar contains only Create Game, Manage Games, and Game Reports.
- Game Reports consolidates participation, scores, achievements, leaderboards, and attempts.

## 14. Smoke Tests

Run PHP syntax checks:

```powershell
php -l application\models\Games_model.php
php -l application\libraries\Gameengine_lib.php
php -l application\controllers\admin\Games.php
php -l application\controllers\admin\Gamereports.php
php -l application\controllers\user\Games.php
```

Check routes in browser:

- `/admin/games`
- `/admin/games/create`
- `/admin/gamereports`
- `/user/games`

Expected unauthenticated behavior is redirect to login, not HTTP 500.

After login:

- Create a game.
- Assign class and section.
- Add multiple questions.
- Publish game.
- Open student library.
- Play game.
- Confirm attempt, score, leaderboard, level, and report rows appear.
