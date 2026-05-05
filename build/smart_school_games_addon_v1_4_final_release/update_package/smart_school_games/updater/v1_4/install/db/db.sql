/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `game_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `short_code` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `engine_key` varchar(100) DEFAULT NULL,
  `scoring_mode` varchar(50) NOT NULL DEFAULT 'points',
  `participation_mode` varchar(50) NOT NULL DEFAULT 'individual',
  `is_active` int(11) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_types_short_code` (`short_code`),
  KEY `idx_game_types_active` (`is_active`),
  KEY `idx_game_types_created_by` (`created_by`),
  CONSTRAINT `game_types_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- ---------------------------------------------------------------------
-- Native Smart School integration seed data
-- Smart School uses `permission_group` as the module registry.
-- ---------------------------------------------------------------------

INSERT INTO `permission_group` (`name`, `short_code`, `is_active`, `system`, `created_at`)
SELECT 'Quiz', 'games', 1, 0, NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permission_group` WHERE `short_code` = 'games');

INSERT INTO `permission_category`
(`perm_group_id`, `name`, `short_code`, `enable_view`, `enable_add`, `enable_edit`, `enable_delete`, `created_at`)
SELECT pg.id, x.name, x.short_code, x.enable_view, x.enable_add, x.enable_edit, x.enable_delete, NOW()
FROM `permission_group` pg
JOIN (
    SELECT 'Quiz Types' name, 'game_type' short_code, 1 enable_view, 1 enable_add, 1 enable_edit, 1 enable_delete
    UNION ALL SELECT 'Quiz', 'game', 1, 1, 1, 1
    UNION ALL SELECT 'Quiz Assign / View Students', 'game_assign_view_student', 1, 0, 1, 0
    UNION ALL SELECT 'Quiz Activities', 'game_challenge', 1, 1, 1, 1
    UNION ALL SELECT 'Quiz Evaluation', 'game_evaluation', 1, 0, 1, 0
    UNION ALL SELECT 'Quiz Reports', 'game_report', 1, 0, 0, 0
    UNION ALL SELECT 'Quiz Result Publishing', 'game_publish_result', 1, 0, 1, 0
    UNION ALL SELECT 'Simulation Library', 'simulation_library', 1, 0, 0, 0
) x
WHERE pg.short_code = 'games'
AND NOT EXISTS (SELECT 1 FROM `permission_category` pc WHERE pc.short_code = x.short_code);

INSERT INTO `roles_permissions`
(`role_id`, `perm_cat_id`, `can_view`, `can_add`, `can_edit`, `can_delete`, `created_at`)
SELECT r.id, pc.id,
    1,
    CASE WHEN r.name IN ('Admin', 'Super Admin') THEN pc.enable_add ELSE CASE WHEN pc.short_code IN ('game', 'game_challenge') THEN pc.enable_add ELSE 0 END END,
    CASE WHEN r.name IN ('Admin', 'Super Admin') THEN pc.enable_edit ELSE CASE WHEN pc.short_code IN ('game', 'game_challenge') THEN pc.enable_edit ELSE 0 END END,
    CASE WHEN r.name IN ('Admin', 'Super Admin') THEN pc.enable_delete ELSE CASE WHEN pc.short_code IN ('game', 'game_challenge') THEN pc.enable_delete ELSE 0 END END,
    NOW()
FROM `roles` r
JOIN `permission_category` pc ON pc.short_code IN ('game_type', 'game', 'game_assign_view_student', 'game_challenge', 'game_evaluation', 'game_report', 'game_publish_result', 'simulation_library')
WHERE r.name IN ('Admin', 'Super Admin', 'Teacher')
AND NOT EXISTS (
    SELECT 1 FROM `roles_permissions` rp
    WHERE rp.role_id = r.id AND rp.perm_cat_id = pc.id
);

INSERT INTO `permission_student`
(`name`, `short_code`, `system`, `student`, `parent`, `group_id`, `created_at`)
SELECT x.name, x.short_code, 0, 1, 1, pg.id, NOW()
FROM `permission_group` pg
JOIN (
    SELECT 'Quiz' name, 'games' short_code
    UNION ALL SELECT 'Quiz Activities', 'game_challenges'
    UNION ALL SELECT 'Quiz Scores', 'game_scores'
    UNION ALL SELECT 'Quiz Achievements', 'game_achievements'
    UNION ALL SELECT 'Simulation Library', 'simulation_library'
) x
WHERE pg.short_code = 'games'
AND NOT EXISTS (SELECT 1 FROM `permission_student` ps WHERE ps.short_code = x.short_code);

UPDATE `permission_group`
SET `name` = 'Quiz'
WHERE `short_code` = 'games';

UPDATE `permission_category`
SET `name` = CASE `short_code`
    WHEN 'game_type' THEN 'Quiz Types'
    WHEN 'game' THEN 'Quiz'
    WHEN 'game_assign_view_student' THEN 'Quiz Assign / View Students'
    WHEN 'game_challenge' THEN 'Quiz Activities'
    WHEN 'game_evaluation' THEN 'Quiz Evaluation'
    WHEN 'game_report' THEN 'Quiz Reports'
    WHEN 'game_publish_result' THEN 'Quiz Result Publishing'
    WHEN 'simulation_library' THEN 'Simulation Library'
    ELSE `name`
END
WHERE `short_code` IN ('game_type', 'game', 'game_assign_view_student', 'game_challenge', 'game_evaluation', 'game_report', 'game_publish_result', 'simulation_library');

UPDATE `permission_student`
SET `name` = CASE `short_code`
    WHEN 'games' THEN 'Quiz'
    WHEN 'game_challenges' THEN 'Quiz Activities'
    WHEN 'game_scores' THEN 'Quiz Scores'
    WHEN 'game_achievements' THEN 'Quiz Achievements'
    WHEN 'simulation_library' THEN 'Simulation Library'
    ELSE `name`
END
WHERE `short_code` IN ('games', 'game_challenges', 'game_scores', 'game_achievements', 'simulation_library');

INSERT INTO `game_types`
(`name`, `short_code`, `description`, `engine_key`, `scoring_mode`, `participation_mode`, `is_active`, `created_at`)
SELECT x.name, x.short_code, x.description, x.engine_key, 'points', 'individual', 1, NOW()
FROM (
    SELECT 'Choose the Correct Answer' name, 'choose_correct_answer' short_code, 'Multiple choice quiz for English grammar, science questions, and math problems.' description, 'mcq_engine' engine_key
    UNION ALL SELECT 'Arrange the Sentence', 'arrange_sentence', 'Sentence ordering practice for grammar structure training.', 'sentence_builder'
    UNION ALL SELECT 'Flash Card Learning', 'flash_card_learning', 'Study cards for vocabulary, definitions, and translation practice.', 'flashcard_engine'
    UNION ALL SELECT 'Match the Words', 'match_words', 'Pairing game for word meanings, images, and terms.', 'matching_engine'
    UNION ALL SELECT 'Complete the Sentence', 'complete_sentence', 'Fill in the blank practice for missing words and grammar.', 'cloze_engine'
    UNION ALL SELECT 'Speed Challenge', 'speed_challenge', 'Timed quiz for fast answering and leaderboard competitions.', 'timed_quiz_engine'
    UNION ALL SELECT 'Arrange in Order', 'arrange_in_order', 'Ordering game for steps, timelines, and sequences.', 'ordering_engine'
) x
WHERE NOT EXISTS (SELECT 1 FROM `game_types` gt WHERE gt.short_code = x.short_code);

UPDATE `game_types`
SET `is_active` = 0
WHERE `engine_key` = 'simulation_lab'
   OR `short_code` LIKE 'sim\_%';

INSERT INTO `sidebar_menus`
(`product_name`, `permission_group_id`, `icon`, `menu`, `activate_menu`, `lang_key`, `system_level`, `level`, `sidebar_display`, `access_permissions`, `is_active`, `created_at`)
SELECT 'ssgames', pg.id, 'fa fa-gamepad', 'Quiz', 'games', 'games', 0, 32, 1,
       '(''game'', ''can_view'') || (''game'', ''can_add'') || (''game_report'', ''can_view'') || (''simulation_library'', ''can_view'')', 1, NOW()
FROM `permission_group` pg
WHERE pg.short_code = 'games'
AND NOT EXISTS (SELECT 1 FROM `sidebar_menus` WHERE `activate_menu` = 'games');

INSERT INTO `sidebar_sub_menus`
(`sidebar_menu_id`, `menu`, `key`, `lang_key`, `url`, `level`, `access_permissions`, `permission_group_id`, `activate_controller`, `activate_methods`, `is_active`)
SELECT sm.id, x.menu, x.menu_key, x.lang_key, x.url, x.level, x.access_permissions, sm.permission_group_id, x.activate_controller, x.activate_methods, 1
FROM `sidebar_menus` sm
JOIN (
    SELECT 'create_quiz' menu, 'create_quiz' menu_key, 'create_game' lang_key, 'admin/games/create' url, 1 level, '(''game'', ''can_add'')' access_permissions, 'games' activate_controller, 'create' activate_methods
    UNION ALL SELECT 'manage_quizzes', 'manage_quizzes', 'manage_games', 'admin/games', 2, '(''game'', ''can_view'')', 'games', 'index,edit,view,questions,bulk_delete'
    UNION ALL SELECT 'quiz_reports', 'quiz_reports', 'game_reports', 'admin/gamereports', 3, '(''game_report'', ''can_view'')', 'gamereports', 'index,games,data'
    UNION ALL SELECT 'simulation_library', 'simulation_library', 'simulation_library', 'admin/simulations', 4, '(''simulation_library'', ''can_view'')', 'simulations', 'index,play'
) x
WHERE sm.activate_menu = 'games'
AND NOT EXISTS (SELECT 1 FROM `sidebar_sub_menus` ssm WHERE ssm.url = x.url);

UPDATE `sidebar_menus`
SET `menu` = 'Quiz'
WHERE `activate_menu` = 'games';

UPDATE `sidebar_sub_menus`
SET `menu` = 'create_quiz', `key` = 'create_quiz', `lang_key` = 'create_game'
WHERE `url` = 'admin/games/create';

UPDATE `sidebar_sub_menus`
SET `menu` = 'manage_quizzes', `key` = 'manage_quizzes', `lang_key` = 'manage_games'
WHERE `url` = 'admin/games';

UPDATE `sidebar_sub_menus`
SET `menu` = 'quiz_reports', `key` = 'quiz_reports', `lang_key` = 'game_reports'
WHERE `url` = 'admin/gamereports';
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_type_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `short_code` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `difficulty` varchar(20) NOT NULL DEFAULT 'easy',
  `visibility` varchar(50) NOT NULL DEFAULT 'assigned',
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `assigned_staff_id` int(11) DEFAULT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_games_session` (`session_id`),
  KEY `idx_games_type` (`game_type_id`),
  KEY `idx_games_status` (`status`),
  KEY `idx_games_active` (`is_active`),
  KEY `idx_games_dates` (`start_date`,`end_date`),
  KEY `idx_games_created_by` (`created_by`),
  KEY `idx_games_assigned_staff` (`assigned_staff_id`),
  KEY `idx_games_difficulty` (`difficulty`),
  CONSTRAINT `games_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `games_ibfk_2` FOREIGN KEY (`game_type_id`) REFERENCES `game_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `games_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `games_ibfk_4` FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `game_class_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `class_section_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `assigned_staff_id` int(11) DEFAULT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_class_section` (`session_id`,`game_id`,`class_section_id`),
  KEY `idx_game_class_sections_session` (`session_id`),
  KEY `idx_game_class_sections_game` (`game_id`),
  KEY `idx_game_class_sections_class_section` (`class_section_id`),
  KEY `idx_game_class_sections_class` (`class_id`),
  KEY `idx_game_class_sections_section` (`section_id`),
  KEY `idx_game_class_sections_staff` (`assigned_staff_id`),
  CONSTRAINT `game_class_sections_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_class_sections_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_class_sections_ibfk_3` FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_class_sections_ibfk_4` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_class_sections_ibfk_5` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_class_sections_ibfk_6` FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `publish_result` int(11) NOT NULL DEFAULT 0,
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_challenges_session` (`session_id`),
  KEY `idx_game_challenges_game` (`game_id`),
  KEY `idx_game_challenges_status` (`status`),
  KEY `idx_game_challenges_active` (`is_active`),
  KEY `idx_game_challenges_window` (`start_at`,`end_at`),
  KEY `idx_game_challenges_created_by` (`created_by`),
  KEY `idx_game_challenges_approved_by` (`approved_by`),
  CONSTRAINT `game_challenges_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_challenges_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_challenges_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_challenges_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `game_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `question_type` varchar(50) NOT NULL DEFAULT 'mcq',
  `question_text` text NOT NULL,
  `media_url` varchar(255) DEFAULT NULL,
  `option_a` varchar(255) DEFAULT NULL,
  `option_image_a` varchar(255) DEFAULT NULL,
  `option_b` varchar(255) DEFAULT NULL,
  `option_image_b` varchar(255) DEFAULT NULL,
  `option_c` varchar(255) DEFAULT NULL,
  `option_image_c` varchar(255) DEFAULT NULL,
  `option_d` varchar(255) DEFAULT NULL,
  `option_image_d` varchar(255) DEFAULT NULL,
  `correct_answer` text DEFAULT NULL,
  `correct_json` longtext DEFAULT NULL,
  `interaction_json` longtext DEFAULT NULL,
  `ui_config_json` longtext DEFAULT NULL,
  `explanation` text DEFAULT NULL,
  `points` decimal(10,2) NOT NULL DEFAULT 1.00,
  `sort_order` int(11) NOT NULL DEFAULT 1,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_questions_session` (`session_id`),
  KEY `idx_game_questions_game` (`game_id`),
  KEY `idx_game_questions_challenge` (`challenge_id`),
  KEY `idx_game_questions_order` (`game_id`,`challenge_id`,`sort_order`),
  KEY `idx_game_questions_active` (`is_active`),
  KEY `idx_game_questions_created_by` (`created_by`),
  CONSTRAINT `game_questions_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_questions_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_questions_ibfk_3` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_questions_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `game_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `student_session_id` int(11) NOT NULL,
  `class_section_id` int(11) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'assigned',
  `joined_at` datetime DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_participant` (`session_id`,`game_id`,`student_session_id`),
  KEY `idx_game_participants_session` (`session_id`),
  KEY `idx_game_participants_game` (`game_id`),
  KEY `idx_game_participants_student_session` (`student_session_id`),
  KEY `idx_game_participants_class_section` (`class_section_id`),
  KEY `idx_game_participants_class` (`class_id`),
  KEY `idx_game_participants_section` (`section_id`),
  KEY `idx_game_participants_status` (`status`),
  KEY `idx_game_participants_assigned_by` (`assigned_by`),
  KEY `idx_game_participants_approved_by` (`approved_by`),
  CONSTRAINT `game_participants_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_participants_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_participants_ibfk_3` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_participants_ibfk_4` FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_participants_ibfk_5` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_participants_ibfk_6` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_participants_ibfk_7` FOREIGN KEY (`assigned_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_participants_ibfk_8` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `score` decimal(10,2) DEFAULT NULL,
  `max_score` decimal(10,2) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'started',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(250) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_attempt_no` (`participant_id`,`challenge_id`,`attempt_no`),
  KEY `idx_game_attempts_session` (`session_id`),
  KEY `idx_game_attempts_game` (`game_id`),
  KEY `idx_game_attempts_challenge` (`challenge_id`),
  KEY `idx_game_attempts_participant` (`participant_id`),
  KEY `idx_game_attempts_student_session` (`student_session_id`),
  KEY `idx_game_attempts_status` (`status`),
  KEY `idx_game_attempts_submitted` (`submitted_at`),
  CONSTRAINT `game_attempts_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempts_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempts_ibfk_3` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempts_ibfk_4` FOREIGN KEY (`participant_id`) REFERENCES `game_participants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempts_ibfk_5` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `game_attempt_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `student_session_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `question_type` varchar(50) NOT NULL DEFAULT 'mcq',
  `answer_text` longtext DEFAULT NULL,
  `answer_json` longtext DEFAULT NULL,
  `is_answered` int(11) NOT NULL DEFAULT 0,
  `is_correct` int(11) DEFAULT NULL,
  `auto_score_points` decimal(10,2) NOT NULL DEFAULT 0.00,
  `awarded_points` decimal(10,2) DEFAULT NULL,
  `max_points` decimal(10,2) NOT NULL DEFAULT 1.00,
  `evaluation_status` varchar(50) NOT NULL DEFAULT 'pending',
  `teacher_remark` text DEFAULT NULL,
  `evaluated_by` int(11) DEFAULT NULL,
  `evaluated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_attempt_answer` (`attempt_id`,`question_id`),
  KEY `idx_game_attempt_answers_session` (`session_id`),
  KEY `idx_game_attempt_answers_game` (`game_id`),
  KEY `idx_game_attempt_answers_challenge` (`challenge_id`),
  KEY `idx_game_attempt_answers_attempt` (`attempt_id`),
  KEY `idx_game_attempt_answers_student_session` (`student_session_id`),
  KEY `idx_game_attempt_answers_question` (`question_id`),
  KEY `idx_game_attempt_answers_eval` (`evaluation_status`),
  KEY `idx_game_attempt_answers_evaluated_by` (`evaluated_by`),
  CONSTRAINT `game_attempt_answers_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempt_answers_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempt_answers_ibfk_3` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempt_answers_ibfk_4` FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempt_answers_ibfk_5` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempt_answers_ibfk_6` FOREIGN KEY (`question_id`) REFERENCES `game_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_attempt_answers_ibfk_7` FOREIGN KEY (`evaluated_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `max_score` decimal(10,2) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `points` decimal(10,2) NOT NULL DEFAULT 0.00,
  `rank_position` int(11) DEFAULT NULL,
  `score_source` varchar(50) NOT NULL DEFAULT 'auto',
  `score_policy` varchar(50) NOT NULL DEFAULT 'best_attempt',
  `result_status` varchar(50) NOT NULL DEFAULT 'draft',
  `remarks` text DEFAULT NULL,
  `scored_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `is_published` int(11) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_score_attempt` (`attempt_id`),
  KEY `idx_game_scores_session` (`session_id`),
  KEY `idx_game_scores_game` (`game_id`),
  KEY `idx_game_scores_challenge` (`challenge_id`),
  KEY `idx_game_scores_participant` (`participant_id`),
  KEY `idx_game_scores_student_session` (`student_session_id`),
  KEY `idx_game_scores_class_section` (`class_id`,`section_id`),
  KEY `idx_game_scores_result_status` (`result_status`),
  KEY `idx_game_scores_published` (`is_published`,`published_at`),
  KEY `idx_game_scores_leaderboard` (`session_id`,`game_id`,`challenge_id`,`class_id`,`section_id`,`score`,`points`),
  KEY `idx_game_scores_scored_by` (`scored_by`),
  KEY `idx_game_scores_approved_by` (`approved_by`),
  KEY `game_scores_ibfk_8` (`section_id`),
  CONSTRAINT `game_scores_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_scores_ibfk_10` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_scores_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_scores_ibfk_3` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_scores_ibfk_4` FOREIGN KEY (`participant_id`) REFERENCES `game_participants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_scores_ibfk_5` FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_scores_ibfk_6` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_scores_ibfk_7` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_scores_ibfk_8` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_scores_ibfk_9` FOREIGN KEY (`scored_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `game_leaderboard_cache` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `challenge_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `student_session_id` int(11) NOT NULL,
  `leaderboard_scope` varchar(50) NOT NULL DEFAULT 'game',
  `scope_key` varchar(191) NOT NULL,
  `score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `points` decimal(10,2) NOT NULL DEFAULT 0.00,
  `percentage` decimal(5,2) DEFAULT NULL,
  `rank_position` int(11) NOT NULL,
  `calculated_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_leaderboard_scope_student` (`scope_key`,`student_session_id`),
  KEY `idx_game_leaderboard_session` (`session_id`),
  KEY `idx_game_leaderboard_game` (`game_id`),
  KEY `idx_game_leaderboard_challenge` (`challenge_id`),
  KEY `idx_game_leaderboard_class_section` (`class_id`,`section_id`),
  KEY `idx_game_leaderboard_student_session` (`student_session_id`),
  KEY `idx_game_leaderboard_rank` (`scope_key`,`rank_position`),
  KEY `game_leaderboard_cache_ibfk_5` (`section_id`),
  CONSTRAINT `game_leaderboard_cache_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_leaderboard_cache_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_leaderboard_cache_ibfk_3` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_leaderboard_cache_ibfk_4` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_leaderboard_cache_ibfk_5` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_leaderboard_cache_ibfk_6` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `game_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `game_id` int(11) DEFAULT NULL,
  `challenge_id` int(11) DEFAULT NULL,
  `score_id` int(11) DEFAULT NULL,
  `student_session_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `achievement_type` varchar(100) NOT NULL DEFAULT 'badge',
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `badge_icon` varchar(255) DEFAULT NULL,
  `rank_position` int(11) DEFAULT NULL,
  `points` decimal(10,2) NOT NULL DEFAULT 0.00,
  `awarded_by` int(11) DEFAULT NULL,
  `awarded_at` datetime DEFAULT NULL,
  `is_published` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_achievements_session` (`session_id`),
  KEY `idx_game_achievements_game` (`game_id`),
  KEY `idx_game_achievements_challenge` (`challenge_id`),
  KEY `idx_game_achievements_score` (`score_id`),
  KEY `idx_game_achievements_student_session` (`student_session_id`),
  KEY `idx_game_achievements_class_section` (`class_id`,`section_id`),
  KEY `idx_game_achievements_type` (`achievement_type`),
  KEY `idx_game_achievements_published` (`is_published`,`awarded_at`),
  KEY `idx_game_achievements_awarded_by` (`awarded_by`),
  KEY `game_achievements_ibfk_7` (`section_id`),
  CONSTRAINT `game_achievements_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_achievements_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_achievements_ibfk_3` FOREIGN KEY (`challenge_id`) REFERENCES `game_challenges` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_achievements_ibfk_4` FOREIGN KEY (`score_id`) REFERENCES `game_scores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `game_achievements_ibfk_5` FOREIGN KEY (`student_session_id`) REFERENCES `student_session` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_achievements_ibfk_6` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_achievements_ibfk_7` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_achievements_ibfk_8` FOREIGN KEY (`awarded_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
