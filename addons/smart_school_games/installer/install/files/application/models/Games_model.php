<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Games_model extends MY_Model
{
    protected $current_session;
    protected $quiz_permission_cache = null;
    protected $teacher_restricted_mode_cache = null;

    public function __construct()
    {
        parent::__construct();
        $this->current_session = $this->resolveCurrentSession();
    }

    public function moduleActive()
    {
        if (!$this->db->table_exists('permission_group')) {
            return false;
        }

        $module = $this->Module_model->getPermissionByModulename('games');
        return !empty($module) && (int) $module['is_active'] === 1;
    }

    public function ensureQuizPermissions()
    {
        if ($this->quiz_permission_cache !== null) {
            return $this->quiz_permission_cache;
        }

        if (!$this->tablesReady(array('permission_group', 'permission_category', 'roles', 'roles_permissions'))) {
            $this->quiz_permission_cache = false;
            return false;
        }

        $group = $this->db->get_where('permission_group', array('short_code' => 'games'))->row_array();
        if (empty($group)) {
            $this->quiz_permission_cache = false;
            return false;
        }

        $definitions = array(
            'game_assign_view_student' => array(
                'name'          => 'Quiz Assign / View Students',
                'enable_view'   => 1,
                'enable_add'    => 0,
                'enable_edit'   => 1,
                'enable_delete' => 0,
            ),
            'game_evaluation' => array(
                'name'          => 'Quiz Evaluation',
                'enable_view'   => 1,
                'enable_add'    => 0,
                'enable_edit'   => 1,
                'enable_delete' => 0,
            ),
            'game_publish_result' => array(
                'name'          => 'Quiz Result Publishing',
                'enable_view'   => 1,
                'enable_add'    => 0,
                'enable_edit'   => 1,
                'enable_delete' => 0,
            ),
        );

        $role_defaults = array(
            'Admin'       => array('can_view' => 1, 'can_add' => 0, 'can_edit' => 1, 'can_delete' => 0),
            'Super Admin' => array('can_view' => 1, 'can_add' => 0, 'can_edit' => 1, 'can_delete' => 0),
            'Teacher'     => array('can_view' => 1, 'can_add' => 0, 'can_edit' => 1, 'can_delete' => 0),
        );

        $roles = $this->db->select('id, name')->from('roles')->where_in('name', array_keys($role_defaults))->get()->result_array();

        foreach ($definitions as $short_code => $definition) {
            $payload = array(
                'perm_group_id' => (int) $group['id'],
                'name'          => $definition['name'],
                'short_code'    => $short_code,
                'enable_view'   => $definition['enable_view'],
                'enable_add'    => $definition['enable_add'],
                'enable_edit'   => $definition['enable_edit'],
                'enable_delete' => $definition['enable_delete'],
            );

            $existing = $this->db->get_where('permission_category', array('short_code' => $short_code))->row_array();
            if (empty($existing)) {
                $this->db->insert('permission_category', $payload);
                $perm_cat_id = (int) $this->db->insert_id();
            } else {
                $perm_cat_id = (int) $existing['id'];
                $payload['id'] = $perm_cat_id;
                $this->db->where('id', $perm_cat_id)->update('permission_category', $payload);
            }

            foreach ($roles as $role) {
                $defaults = $role_defaults[$role['name']];
                $row = $this->db->get_where('roles_permissions', array(
                    'role_id'     => (int) $role['id'],
                    'perm_cat_id' => $perm_cat_id,
                ))->row_array();

                $permission_row = array(
                    'role_id'     => (int) $role['id'],
                    'perm_cat_id' => $perm_cat_id,
                    'can_view'    => $defaults['can_view'],
                    'can_add'     => $definition['enable_add'] ? $defaults['can_add'] : 0,
                    'can_edit'    => $definition['enable_edit'] ? $defaults['can_edit'] : 0,
                    'can_delete'  => $definition['enable_delete'] ? $defaults['can_delete'] : 0,
                );

                if (empty($row)) {
                    $this->db->insert('roles_permissions', $permission_row);
                }
            }
        }

        $this->quiz_permission_cache = true;
        return true;
    }

    public function getCurrentSessionId()
    {
        return $this->current_session;
    }

    public function getCurrentClassSessionId($current_class)
    {
        return $this->current_sessionFromCurrentClass((array) $current_class);
    }

    public function levelThresholds()
    {
        return array(
            1  => array('min' => 0,    'max' => 100),
            2  => array('min' => 101,  'max' => 250),
            3  => array('min' => 251,  'max' => 500),
            4  => array('min' => 501,  'max' => 800),
            5  => array('min' => 801,  'max' => 1200),
            6  => array('min' => 1201, 'max' => 1700),
            7  => array('min' => 1701, 'max' => 2300),
            8  => array('min' => 2301, 'max' => 3000),
            9  => array('min' => 3001, 'max' => 4000),
            10 => array('min' => 4001, 'max' => null),
        );
    }

    public function levelRankDefinitions()
    {
        return array(
            1  => array('title' => 'Explorer',         'icon' => 'fa fa-compass'),
            2  => array('title' => 'Learner',          'icon' => 'fa fa-pencil'),
            3  => array('title' => 'Thinker',          'icon' => 'fa fa-lightbulb-o'),
            4  => array('title' => 'Scholar',          'icon' => 'fa fa-book'),
            5  => array('title' => 'Achiever',         'icon' => 'fa fa-trophy'),
            6  => array('title' => 'Researcher',       'icon' => 'fa fa-flask'),
            7  => array('title' => 'Mentor',           'icon' => 'fa fa-users'),
            8  => array('title' => 'Innovator',        'icon' => 'fa fa-rocket'),
            9  => array('title' => 'Academic Leader',  'icon' => 'fa fa-certificate'),
            10 => array('title' => 'Master Scholar',   'icon' => 'fa fa-graduation-cap'),
        );
    }

    public function calculateLevel($points)
    {
        $points     = max(0, (float) $points);
        $thresholds = $this->levelThresholds();
        $ranks      = $this->levelRankDefinitions();
        $level      = 1;

        foreach ($thresholds as $candidate_level => $range) {
            if ($points >= $range['min']) {
                $level = $candidate_level;
            }
        }

        $range       = $thresholds[$level];
        $next_level  = $level < 10 ? $level + 1 : null;
        $rank        = isset($ranks[$level]) ? $ranks[$level] : array('title' => 'Explorer', 'icon' => 'fa fa-compass');
        $next_rank   = $next_level !== null && isset($ranks[$next_level]) ? $ranks[$next_level] : null;
        $points_next = 0;
        $progress    = 100;

        if ($next_level !== null) {
            $next_min    = $thresholds[$next_level]['min'];
            $span        = max(1, $next_min - $range['min']);
            $progress    = min(99, max(0, (int) floor((($points - $range['min']) / $span) * 100)));
            $points_next = max(0, $next_min - $points);
        }

        return array(
            'level'             => $level,
            'level_label'       => 'Level ' . $level . ' - ' . $rank['title'],
            'level_number_label'=> 'Level ' . $level,
            'level_tier'        => $this->levelTier($level),
            'rank_title'        => $rank['title'],
            'rank_icon'         => $rank['icon'],
            'level_min_points'  => $range['min'],
            'level_max_points'  => $range['max'],
            'next_level'        => $next_level,
            'next_rank_title'   => $next_rank !== null ? $next_rank['title'] : null,
            'points_to_next'    => $points_next,
            'progress_percent'  => $progress,
            'progress_label'    => $next_level === null ? $rank['title'] . ' achieved' : $rank['title'] . ' to ' . $next_rank['title'],
        );
    }

    public function defaultGameTypeDefinitions()
    {
        return array(
            array(
                'name'               => 'Choose the Correct Answer',
                'short_code'         => 'choose_correct_answer',
                'category'           => 'Quiz',
                'engine_key'         => 'mcq_engine',
                'scoring_mode'       => 'points',
                'participation_mode' => 'individual',
                'description'        => 'Multiple choice quiz for English grammar, science questions, and math problems.',
                'use_case'           => 'English grammar, science questions, math problems',
            ),
            array(
                'name'               => 'Arrange the Sentence',
                'short_code'         => 'arrange_sentence',
                'category'           => 'Language Game',
                'engine_key'         => 'sentence_builder',
                'scoring_mode'       => 'points',
                'participation_mode' => 'individual',
                'description'        => 'Sentence ordering practice for grammar structure training.',
                'use_case'           => 'Reordering words, grammar structure training',
            ),
            array(
                'name'               => 'Flash Card Learning',
                'short_code'         => 'flash_card_learning',
                'category'           => 'Memory / Study',
                'engine_key'         => 'flashcard_engine',
                'scoring_mode'       => 'points',
                'participation_mode' => 'individual',
                'description'        => 'Study cards for vocabulary, definitions, and translation practice.',
                'use_case'           => 'Vocabulary, definitions, Arabic to English translation',
            ),
            array(
                'name'               => 'Match the Words',
                'short_code'         => 'match_words',
                'category'           => 'Matching Game',
                'engine_key'         => 'matching_engine',
                'scoring_mode'       => 'points',
                'participation_mode' => 'individual',
                'description'        => 'Pairing game for word meanings, images, and terms.',
                'use_case'           => 'Word to meaning, image to word',
            ),
            array(
                'name'               => 'Complete the Sentence',
                'short_code'         => 'complete_sentence',
                'category'           => 'Grammar Exercise',
                'engine_key'         => 'cloze_engine',
                'scoring_mode'       => 'points',
                'participation_mode' => 'individual',
                'description'        => 'Fill in the blank practice for missing words and grammar.',
                'use_case'           => 'Missing words, grammar practice',
            ),
            array(
                'name'               => 'Speed Challenge',
                'short_code'         => 'speed_challenge',
                'category'           => 'Competition Game',
                'engine_key'         => 'timed_quiz_engine',
                'scoring_mode'       => 'points',
                'participation_mode' => 'individual',
                'description'        => 'Timed quiz for fast answering and leaderboard competitions.',
                'use_case'           => 'Fast answering, leaderboard competitions',
            ),
            array(
                'name'               => 'Arrange in Order',
                'short_code'         => 'arrange_in_order',
                'category'           => 'Logical Thinking',
                'engine_key'         => 'ordering_engine',
                'scoring_mode'       => 'points',
                'participation_mode' => 'individual',
                'description'        => 'Ordering game for steps, timelines, and sequences.',
                'use_case'           => 'Science steps, historical events, math sequences',
            ),
        );
    }

    public function ensureDefaultGameTypes($staff_id = null)
    {
        if (!$this->tablesReady(array('game_types'))) {
            return false;
        }

        foreach ($this->defaultGameTypeDefinitions() as $definition) {
            $existing = $this->db->query(
                'SELECT id FROM game_types WHERE short_code = ? LIMIT 1',
                array($definition['short_code'])
            )->row_array();

            if (!empty($existing)) {
                continue;
            }

            $this->db->insert('game_types', array(
                'name'               => $definition['name'],
                'short_code'         => $definition['short_code'],
                'description'        => $definition['category'] . ': ' . $definition['description'],
                'engine_key'         => $definition['engine_key'],
                'scoring_mode'       => $definition['scoring_mode'],
                'participation_mode' => $definition['participation_mode'],
                'is_active'          => 1,
                'created_by'         => $staff_id,
            ));
        }

        return true;
    }

    public function getTemplateGameTypes()
    {
        $this->ensureDefaultGameTypes($this->customlib->getStaffID());
        $definitions = array();
        foreach ($this->defaultGameTypeDefinitions() as $definition) {
            $definitions[$definition['short_code']] = $definition;
        }

        $template_types = array();
        foreach ($this->listGameTypes(true) as $type) {
            if (!isset($definitions[$type['short_code']])) {
                continue;
            }

            $template_types[] = array_merge($definitions[$type['short_code']], $type);
        }

        return $template_types;
    }

    public function getClassSectionOptions()
    {
        if (!$this->tablesReady(array('class_sections', 'classes', 'sections'))) {
            return array();
        }

        $teacher_sections = $this->currentTeacherClassSections();
        $this->db->select('class_sections.id, class_sections.class_id, class_sections.section_id, classes.class, sections.section')
            ->from('class_sections')
            ->join('classes', 'classes.id = class_sections.class_id')
            ->join('sections', 'sections.id = class_sections.section_id')
            ->order_by('classes.class', 'asc')
            ->order_by('sections.section', 'asc');
        $this->applyTeacherClassSectionRowsFilter('class_sections', $teacher_sections);

        return $this->safeResultArray();
    }

    public function getReportFilterOptions()
    {
        return array(
            'class_sections' => $this->getClassSectionOptions(),
            'game_types'     => $this->getTemplateGameTypes(),
        );
    }

    public function getReportGames($filters)
    {
        if (!$this->tablesReady(array('games', 'game_class_sections'))) {
            return array();
        }

        if (empty($filters['class_id']) || empty($filters['section_id']) || empty($filters['game_type_id'])) {
            return array();
        }

        $this->db->select('games.id, games.title, games.status, games.start_date, games.end_date')
            ->from('games')
            ->join('game_class_sections', 'game_class_sections.game_id = games.id')
            ->where('games.session_id', $this->filterSession($filters))
            ->where('games.game_type_id', $filters['game_type_id'])
            ->where('game_class_sections.class_id', $filters['class_id'])
            ->where('game_class_sections.section_id', $filters['section_id'])
            ->where('game_class_sections.is_active', 1)
            ->order_by('games.title', 'asc');

        return $this->safeResultArray();
    }

    public function currentStaffCanManageGame($game_id)
    {
        $userdata = $this->customlib->getUserData();
        if (empty($userdata['role_id']) || (int) $userdata['role_id'] !== 2 || !$this->teacherRestrictedModeEnabled()) {
            return true;
        }

        $staff_id = $userdata['id'];
        $game     = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        if (!empty($game['assigned_staff_id']) && (int) $game['assigned_staff_id'] === (int) $staff_id) {
            return true;
        }

        $assigned = $this->db->where(array(
            'game_id'           => $game_id,
            'assigned_staff_id' => $staff_id,
            'session_id'        => $game['session_id'],
        ))->get('game_class_sections')->num_rows();

        if ($assigned > 0) {
            return true;
        }

        $sections = $this->db->get_where('game_class_sections', array(
            'game_id'    => $game_id,
            'session_id' => $game['session_id'],
            'is_active'  => 1,
        ))->result_array();

        foreach ($sections as $section) {
            if ($this->staffCanManageClassSection($staff_id, $section['class_id'], $section['section_id'], $game['session_id'])) {
                return true;
            }
        }

        return false;
    }

    public function currentStaffCanManageClassSection($class_id, $section_id, $session_id = null)
    {
        $userdata = $this->customlib->getUserData();
        if (empty($userdata['role_id']) || (int) $userdata['role_id'] !== 2 || !$this->teacherRestrictedModeEnabled()) {
            return true;
        }

        return $this->staffCanManageClassSection($userdata['id'], $class_id, $section_id, $session_id ?: $this->current_session);
    }

    public function listGameTypes($active_only = false)
    {
        if (!$this->tablesReady(array('game_types'))) {
            return array();
        }

        $this->db->select('game_types.*, staff.name as created_by_name, staff.surname as created_by_surname')
            ->from('game_types')
            ->order_by('game_types.name', 'asc');

        if ($this->db->table_exists('staff')) {
            $this->db->join('staff', 'staff.id = game_types.created_by', 'left');
        }

        if ($active_only) {
            $this->db->where('game_types.is_active', 1);
        }

        return $this->safeResultArray();
    }

    public function getGameType($id)
    {
        return $this->db->get_where('game_types', array('id' => $id))->row_array();
    }

    public function saveGameType($data)
    {
        return $this->saveRecord('game_types', $data, 'game type');
    }

    public function deleteGameType($id)
    {
        return $this->deleteRecord('game_types', $id, 'game type');
    }

    public function listGames($filters = array())
    {
        if (!$this->tablesReady(array('games', 'game_types', 'game_class_sections', 'classes', 'sections', 'staff'))) {
            return array();
        }

        $teacher_sections = $this->currentTeacherClassSections();
        $question_count_sql = $this->db->table_exists('game_questions')
            ? '(SELECT COUNT(*) FROM game_questions WHERE game_questions.game_id = games.id AND game_questions.is_active = 1)'
            : '0';
        $participant_count_sql = $this->db->table_exists('game_participants')
            ? '(SELECT COUNT(*) FROM game_participants WHERE game_participants.game_id = games.id AND game_participants.session_id = games.session_id AND game_participants.is_active = 1)'
            : '0';
        $challenge_join = "primary_challenge.id = (SELECT gc.id FROM game_challenges gc WHERE gc.game_id = games.id AND gc.is_active = 1 ORDER BY gc.id ASC LIMIT 1)";

        $this->db->select('games.*, game_types.name as game_type_name, game_types.engine_key, game_class_sections.class_id as assigned_class_id, game_class_sections.section_id as assigned_section_id, classes.class, sections.section, staff.name as staff_name, staff.surname as staff_surname, primary_challenge.id as challenge_id, primary_challenge.start_at as challenge_start_at, primary_challenge.end_at as challenge_end_at, primary_challenge.max_attempts, primary_challenge.time_limit_seconds, primary_challenge.publish_result, primary_challenge.score_policy')
            ->select($question_count_sql . ' as questions_count', false)
            ->select($participant_count_sql . ' as participants_count', false)
            ->from('games')
            ->where('games.session_id', $this->filterSession($filters))
            ->order_by('games.id', 'desc');

        $this->db->join('game_types', 'game_types.id = games.game_type_id', 'left')
            ->join('game_class_sections', 'game_class_sections.game_id = games.id', 'left')
            ->join('classes', 'classes.id = game_class_sections.class_id', 'left')
            ->join('sections', 'sections.id = game_class_sections.section_id', 'left')
            ->join('staff', 'staff.id = games.assigned_staff_id', 'left')
            ->join('game_challenges primary_challenge', $challenge_join, 'left', false);

        $this->applyCommonGameFilters($filters, 'games');
        $this->applyTeacherClassSectionRowsFilter('game_class_sections', $teacher_sections);

        $rows = $this->dedupeRowsById($this->safeResultArray());
        foreach ($rows as $index => $row) {
            $rows[$index]['runtime_status'] = $this->gameRuntimeStatus($row);
            $rows[$index]['teacher_name'] = trim((isset($row['staff_name']) ? $row['staff_name'] : '') . ' ' . (isset($row['staff_surname']) ? $row['staff_surname'] : ''));
        }

        return $rows;
    }

    public function getGame($id)
    {
        return $this->db->select('games.*, game_types.name as game_type_name')
            ->from('games')
            ->join('game_types', 'game_types.id = games.game_type_id', 'left')
            ->where('games.id', $id)
            ->get()
            ->row_array();
    }

    public function getGameClassSections($game_id)
    {
        if (!$this->tablesReady(array('game_class_sections', 'classes', 'sections'))) {
            return array();
        }

        return $this->db->select('game_class_sections.*, classes.class, sections.section')
            ->from('game_class_sections')
            ->join('classes', 'classes.id = game_class_sections.class_id')
            ->join('sections', 'sections.id = game_class_sections.section_id')
            ->where('game_class_sections.game_id', $game_id)
            ->where('game_class_sections.is_active', 1)
            ->order_by('classes.class', 'asc')
            ->order_by('sections.section', 'asc')
            ->get()
            ->result_array();
    }

    public function getPrimaryChallenge($game_id)
    {
        if (!$this->db->table_exists('game_challenges')) {
            return array();
        }

        return $this->db->where('game_id', $game_id)
            ->order_by('id', 'asc')
            ->limit(1)
            ->get('game_challenges')
            ->row_array();
    }

    public function saveGame($data)
    {
        if (empty($data['session_id'])) {
            $data['session_id'] = $this->current_session;
        }

        return $this->saveRecord('games', $data, 'game');
    }

    public function deleteGame($id)
    {
        if ($this->db->table_exists('game_attempts') && $this->db->table_exists('game_attempt_answers')) {
            $attempt_ids = $this->db->select('id')->from('game_attempts')->where('game_id', (int) $id)->get()->result_array();
            foreach ($attempt_ids as $attempt_row) {
                $this->deleteAttemptAnswerAttachments((int) $attempt_row['id']);
            }
        }
        return $this->deleteRecord('games', $id, 'game');
    }

    public function deleteGames($ids)
    {
        $deleted = 0;
        foreach (array_values(array_unique(array_map('intval', (array) $ids))) as $id) {
            if ($id <= 0) {
                continue;
            }

            if ($this->deleteGame($id)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    public function assignClassSections($game_id, $class_section_ids, $assigned_staff_id = null)
    {
        $game = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        $inserted = 0;
        $this->db->trans_start();
        $this->db->trans_strict(false);

        foreach ((array) $class_section_ids as $class_section_id) {
            $class_section = $this->db->get_where('class_sections', array('id' => $class_section_id))->row_array();
            if (empty($class_section)) {
                continue;
            }

            $exists = $this->db->where(array(
                'session_id'       => $game['session_id'],
                'game_id'          => $game_id,
                'class_section_id' => $class_section_id,
            ))->get('game_class_sections')->num_rows();

            if ($exists > 0) {
                continue;
            }

            $this->db->insert('game_class_sections', array(
                'session_id'         => $game['session_id'],
                'game_id'            => $game_id,
                'class_section_id'   => $class_section_id,
                'class_id'           => $class_section['class_id'],
                'section_id'         => $class_section['section_id'],
                'assigned_staff_id'  => $assigned_staff_id,
                'is_active'          => 1,
            ));
            $inserted++;
        }

        $this->log(INSERT_RECORD_CONSTANT . ' On game class sections for game id ' . $game_id, $game_id, 'Insert');
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return $inserted;
    }

    public function replaceClassSections($game_id, $class_section_ids, $assigned_staff_id = null)
    {
        $game = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        $this->db->where('game_id', $game_id)->delete('game_class_sections');
        return $this->assignClassSections($game_id, $class_section_ids, $assigned_staff_id);
    }

    public function getGameParticipantCount($game_id)
    {
        if (!$this->db->table_exists('game_participants')) {
            return 0;
        }

        return (int) $this->db->where(array('game_id' => $game_id, 'is_active' => 1))->count_all_results('game_participants');
    }

    public function getGameScoreSummary($game_id)
    {
        if (!$this->db->table_exists('game_scores')) {
            return array('score_count' => 0, 'published_count' => 0, 'total_points' => 0, 'avg_percentage' => 0);
        }

        $row = $this->db->select('COUNT(*) as score_count, SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published_count, COALESCE(SUM(points), 0) as total_points, COALESCE(AVG(percentage), 0) as avg_percentage')
            ->from('game_scores')
            ->where('game_id', $game_id)
            ->get()
            ->row_array();

        return array(
            'score_count'    => !empty($row['score_count']) ? (int) $row['score_count'] : 0,
            'published_count'=> !empty($row['published_count']) ? (int) $row['published_count'] : 0,
            'total_points'   => !empty($row['total_points']) ? round((float) $row['total_points'], 2) : 0,
            'avg_percentage' => !empty($row['avg_percentage']) ? round((float) $row['avg_percentage'], 2) : 0,
        );
    }

    public function gameHasAttempts($game_id)
    {
        if (!$this->db->table_exists('game_attempts')) {
            return false;
        }

        return (bool) $this->db->where('game_id', (int) $game_id)->count_all_results('game_attempts');
    }

    public function getGameAchievementRows($game_id, $limit = 10)
    {
        if (!$this->tablesReady(array('game_achievements', 'student_session', 'students'))) {
            return array();
        }

        $this->db->select('game_achievements.*, students.admission_no, students.firstname, students.middlename, students.lastname')
            ->from('game_achievements')
            ->join('student_session', 'student_session.id = game_achievements.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->where('game_achievements.game_id', $game_id)
            ->order_by('game_achievements.awarded_at', 'desc')
            ->order_by('game_achievements.id', 'desc');

        if ((int) $limit > 0) {
            $this->db->limit((int) $limit);
        }

        return $this->safeResultArray();
    }

    public function listChallenges($filters = array())
    {
        if (!$this->tablesReady(array('game_challenges', 'games'))) {
            return array();
        }

        $this->db->select('game_challenges.*, games.title as game_title')
            ->from('game_challenges')
            ->join('games', 'games.id = game_challenges.game_id')
            ->where('game_challenges.session_id', $this->filterSession($filters))
            ->order_by('game_challenges.id', 'desc');

        if (!empty($filters['game_id'])) {
            $this->db->where('game_challenges.game_id', $filters['game_id']);
        }

        if (!empty($filters['status'])) {
            $this->db->where('game_challenges.status', $filters['status']);
        }

        return $this->safeResultArray();
    }

    public function getChallenge($id)
    {
        return $this->db->select('game_challenges.*, games.title as game_title')
            ->from('game_challenges')
            ->join('games', 'games.id = game_challenges.game_id')
            ->where('game_challenges.id', $id)
            ->get()
            ->row_array();
    }

    public function listQuestions($game_id, $active_only = false)
    {
        if (!$this->db->table_exists('game_questions')) {
            return array();
        }

        $this->db->where('game_id', $game_id)
            ->order_by('sort_order', 'asc')
            ->order_by('id', 'asc');

        if ($active_only) {
            $this->db->where('is_active', 1);
        }

        return $this->db->get('game_questions')->result_array();
    }

    public function getQuestion($id)
    {
        if (!$this->db->table_exists('game_questions')) {
            return array();
        }

        return $this->db->get_where('game_questions', array('id' => $id))->row_array();
    }

    public function listDescriptiveQuestions($game_id)
    {
        if (!$this->db->table_exists('game_questions')) {
            return array();
        }

        return $this->db->where('game_id', (int) $game_id)
            ->where('question_type', 'descriptive')
            ->where('is_active', 1)
            ->order_by('sort_order', 'asc')
            ->order_by('id', 'asc')
            ->get('game_questions')
            ->result_array();
    }

    public function getDescriptiveUploadSettings()
    {
        $config = $this->config->item('file_validate');
        $extensions = !empty($config['allowed_extension']) && is_array($config['allowed_extension']) ? $config['allowed_extension'] : array();
        $mime_types = !empty($config['allowed_mime_type']) && is_array($config['allowed_mime_type']) ? $config['allowed_mime_type'] : array();
        $max_size = !empty($config['upload_size']) ? (int) $config['upload_size'] : 0;

        if ($this->db->table_exists('filetypes')) {
            $row = $this->db->select('file_extension, file_mime, file_size')->from('filetypes')->get()->row_array();
            if (!empty($row)) {
                if (!empty($row['file_extension'])) {
                    $extensions = array_map('trim', explode(',', $row['file_extension']));
                }
                if (!empty($row['file_mime'])) {
                    $mime_types = array_map('trim', explode(',', $row['file_mime']));
                }
                if (!empty($row['file_size'])) {
                    $max_size = (int) $row['file_size'];
                }
            }
        }

        $extensions = array_values(array_unique(array_filter(array_map(function ($value) {
            return strtolower(trim((string) $value));
        }, $extensions))));
        $mime_types = array_values(array_unique(array_filter(array_map('trim', $mime_types))));

        $accept = array();
        foreach ($extensions as $extension) {
            $accept[] = '.' . ltrim($extension, '.');
        }

        return array(
            'allowed_extensions' => $extensions,
            'allowed_mime_types' => $mime_types,
            'max_size'           => $max_size,
            'accept'             => implode(',', $accept),
        );
    }

    public function getAttemptAnswerRows($attempt_id)
    {
        if (!$this->db->table_exists('game_attempt_answers')) {
            return array();
        }

        return $this->db->where('attempt_id', (int) $attempt_id)
            ->order_by('id', 'asc')
            ->get('game_attempt_answers')
            ->result_array();
    }

    public function getAttemptAnswerRow($id)
    {
        if (!$this->db->table_exists('game_attempt_answers')) {
            return array();
        }

        return $this->db->get_where('game_attempt_answers', array('id' => (int) $id))->row_array();
    }

    public function saveQuestion($data)
    {
        if (empty($data['session_id']) || empty($data['game_id']) || empty($data['challenge_id'])) {
            return false;
        }

        if (empty($data['sort_order'])) {
            $data['sort_order'] = $this->nextQuestionSortOrder($data['game_id']);
        }

        return $this->saveRecord('game_questions', $data, 'game question');
    }

    public function syncChallengeInteractionRules($challenge_id)
    {
        $challenge = $this->getChallenge($challenge_id);
        if (empty($challenge) || !$this->db->table_exists('game_questions')) {
            return false;
        }

        $questions = $this->listQuestions($challenge['game_id'], true);
        $types = array();
        $items = array();
        $ui_config = array(
            'show_timer'  => !empty($challenge['time_limit_seconds']),
            'enable_drag' => false,
            'use_images'  => false,
        );

        foreach ($questions as $question) {
            $type = !empty($question['question_type']) ? $question['question_type'] : 'mcq';
            $types[$type] = true;
            $interaction = !empty($question['interaction_json']) ? json_decode($question['interaction_json'], true) : array();
            $interaction = is_array($interaction) ? $interaction : array();
            $question_ui = !empty($question['ui_config_json']) ? json_decode($question['ui_config_json'], true) : array();
            $question_ui = is_array($question_ui) ? $question_ui : array();

            if (!empty($question_ui['enable_drag'])) {
                $ui_config['enable_drag'] = true;
            }
            if (!empty($question_ui['use_images']) || !empty($question['media_url'])) {
                $ui_config['use_images'] = true;
            }

            $items[] = array(
                'id'        => (int) $question['id'],
                'type'      => $type,
                'data'      => $interaction,
                'ui_config' => $question_ui,
            );
        }

        $type_keys = array_keys($types);
        $rules = array(
            'type'      => count($type_keys) === 1 ? $type_keys[0] : 'mixed',
            'engine'    => !empty($challenge['challenge_type']) ? $challenge['challenge_type'] : 'interactive',
            'data'      => array('questions' => $items),
            'ui_config' => $ui_config,
        );

        return $this->db->where('id', $challenge_id)->update('game_challenges', array(
            'rules_json'    => json_encode($rules),
            'rules_version' => 2,
        ));
    }

    public function deleteQuestion($id)
    {
        return $this->deleteRecord('game_questions', $id, 'game question');
    }

    public function moveQuestion($id, $direction)
    {
        $question = $this->getQuestion($id);
        if (empty($question)) {
            return false;
        }

        $operator = $direction === 'up' ? '<' : '>';
        $order    = $direction === 'up' ? 'DESC' : 'ASC';
        $swap = $this->db->query(
            'SELECT * FROM game_questions WHERE game_id = ? AND challenge_id = ? AND sort_order ' . $operator . ' ? ORDER BY sort_order ' . $order . ' LIMIT 1',
            array($question['game_id'], $question['challenge_id'], $question['sort_order'])
        )->row_array();

        if (empty($swap)) {
            return false;
        }

        $this->db->where('id', $question['id'])->update('game_questions', array('sort_order' => $swap['sort_order']));
        $this->db->where('id', $swap['id'])->update('game_questions', array('sort_order' => $question['sort_order']));
        return true;
    }

    public function getStudentChallengeScores($current_class, $challenge_id)
    {
        if (!$this->tablesReady(array('game_scores', 'game_challenges'))) {
            return array();
        }

        return $this->db->select('game_scores.*, game_challenges.title as challenge_title')
            ->from('game_scores')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->where('game_scores.student_session_id', $current_class['student_session_id'])
            ->where('game_scores.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_scores.challenge_id', $challenge_id)
            ->order_by('game_scores.created_at', 'desc')
            ->get()
            ->result_array();
    }

    public function nextQuestionSortOrder($game_id)
    {
        if (!$this->db->table_exists('game_questions')) {
            return 1;
        }

        $row = $this->db->select('COALESCE(MAX(sort_order), 0) + 1 as next_order')
            ->from('game_questions')
            ->where('game_id', $game_id)
            ->get()
            ->row_array();

        return !empty($row['next_order']) ? (int) $row['next_order'] : 1;
    }

    public function saveChallenge($data)
    {
        if (empty($data['session_id'])) {
            $data['session_id'] = $this->current_session;
        }

        return $this->saveRecord('game_challenges', $data, 'game challenge');
    }

    public function deleteChallenge($id)
    {
        return $this->deleteRecord('game_challenges', $id, 'game challenge');
    }

    public function listParticipants($filters = array())
    {
        if (!$this->tablesReady(array('game_participants', 'games', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $teacher_sections = $this->currentTeacherClassSections();

        $this->db->select('game_participants.*, games.title as game_title, classes.class, sections.section, students.admission_no, students.firstname, students.middlename, students.lastname')
            ->from('game_participants')
            ->join('games', 'games.id = game_participants.game_id')
            ->join('student_session', 'student_session.id = game_participants.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->join('classes', 'classes.id = game_participants.class_id')
            ->join('sections', 'sections.id = game_participants.section_id')
            ->where('game_participants.session_id', $this->filterSession($filters))
            ->order_by('game_participants.id', 'desc');

        $this->applyParticipantFilters($filters);
        $this->applyTeacherClassSectionRowsFilter('game_participants', $teacher_sections);

        return $this->safeResultArray();
    }

    public function assignClassStudents($game_id, $class_id, $section_id, $assigned_by = null)
    {
        $game = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        $students = $this->db->select('student_session.*')
            ->from('student_session')
            ->join('students', 'students.id = student_session.student_id')
            ->where('student_session.session_id', $game['session_id'])
            ->where('student_session.class_id', $class_id)
            ->where('student_session.section_id', $section_id)
            ->where('students.is_active', 'yes')
            ->get()
            ->result_array();

        return $this->assignStudentSessions($game_id, array_column($students, 'id'), $assigned_by);
    }

    public function searchAssignableStudents($game_id, $class_id, $section_id)
    {
        if (!$this->tablesReady(array('game_participants', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $game = $this->getGame($game_id);
        if (empty($game)) {
            return array();
        }

        $sql = 'SELECT student_session.id as student_session_id,
                    students.admission_no,
                    students.firstname,
                    students.middlename,
                    students.lastname,
                    students.father_name,
                    students.gender,
                    classes.class,
                    sections.section,
                    participant.id as participant_id,
                    participant.status as participant_status,
                    participant.is_active as participant_is_active
                FROM student_session
                INNER JOIN students ON students.id = student_session.student_id
                INNER JOIN classes ON classes.id = student_session.class_id
                INNER JOIN sections ON sections.id = student_session.section_id
                LEFT JOIN game_participants participant ON participant.student_session_id = student_session.id
                    AND participant.game_id = ?
                    AND participant.session_id = ?
                WHERE student_session.session_id = ?
                    AND student_session.class_id = ?
                    AND student_session.section_id = ?
                    AND students.is_active = ?
                ORDER BY students.firstname ASC, students.lastname ASC';

        $rows = $this->db->query($sql, array(
            $game_id,
            $game['session_id'],
            $game['session_id'],
            (int) $class_id,
            (int) $section_id,
            'yes',
        ))->result_array();

        foreach ($rows as $index => $row) {
            $rows[$index]['student_name'] = $this->studentNameFromRow($row);
            $rows[$index]['is_assigned'] = !empty($row['participant_id']) && (int) $row['participant_is_active'] === 1;
        }

        return $rows;
    }

    public function syncAssignedStudents($game_id, $class_id, $section_id, $student_session_ids, $assigned_by = null)
    {
        $game = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        $selected_ids = array_values(array_unique(array_filter(array_map('intval', (array) $student_session_ids))));
        $valid_ids = $this->db->select('student_session.id')
            ->from('student_session')
            ->join('students', 'students.id = student_session.student_id')
            ->where('student_session.session_id', $game['session_id'])
            ->where('student_session.class_id', (int) $class_id)
            ->where('student_session.section_id', (int) $section_id)
            ->where('students.is_active', 'yes')
            ->get()
            ->result_array();
        $selected_ids = array_values(array_intersect($selected_ids, array_map('intval', array_column($valid_ids, 'id'))));
        $existing_rows = $this->db->where(array(
            'session_id' => $game['session_id'],
            'game_id'    => $game_id,
            'class_id'   => (int) $class_id,
            'section_id' => (int) $section_id,
        ))->get('game_participants')->result_array();

        $existing_by_student = array();
        foreach ($existing_rows as $row) {
            $existing_by_student[(int) $row['student_session_id']] = $row;
        }

        $this->db->trans_start();
        $this->db->trans_strict(false);

        foreach ($existing_by_student as $student_session_id => $row) {
            if (in_array($student_session_id, $selected_ids, true)) {
                $this->db->where('id', $row['id'])->update('game_participants', array(
                    'status'      => 'assigned',
                    'assigned_by' => $assigned_by,
                    'is_active'   => 1,
                ));
                continue;
            }

            $this->purgeStudentGameData($game_id, $student_session_id, $row);
            $this->db->where('id', $row['id'])->update('game_participants', array(
                'status'    => 'unassigned',
                'is_active' => 0,
            ));
        }

        $missing_ids = array_values(array_diff($selected_ids, array_keys($existing_by_student)));
        if (!empty($missing_ids)) {
            $this->assignStudentSessions($game_id, $missing_ids, $assigned_by);
        }

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return true;
    }

    public function assignStudentSessions($game_id, $student_session_ids, $assigned_by = null)
    {
        $game = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        $inserted = 0;
        $this->db->trans_start();
        $this->db->trans_strict(false);

        foreach ((array) $student_session_ids as $student_session_id) {
            $session = $this->db->get_where('student_session', array('id' => $student_session_id))->row_array();
            if (empty($session) || (int) $session['session_id'] !== (int) $game['session_id']) {
                continue;
            }

            $class_section = $this->db->get_where('class_sections', array(
                'class_id'   => $session['class_id'],
                'section_id' => $session['section_id'],
            ))->row_array();

            $exists = $this->db->where(array(
                'session_id'          => $game['session_id'],
                'game_id'             => $game_id,
                'student_session_id'  => $student_session_id,
            ))->get('game_participants')->row_array();

            if (!empty($exists)) {
                $this->db->where('id', $exists['id'])->update('game_participants', array(
                    'class_section_id' => !empty($class_section) ? $class_section['id'] : null,
                    'class_id'         => $session['class_id'],
                    'section_id'       => $session['section_id'],
                    'status'           => 'assigned',
                    'assigned_by'      => $assigned_by,
                    'is_active'        => 1,
                ));
                continue;
            }

            $this->db->insert('game_participants', array(
                'session_id'          => $game['session_id'],
                'game_id'             => $game_id,
                'student_session_id'  => $student_session_id,
                'class_section_id'    => !empty($class_section) ? $class_section['id'] : null,
                'class_id'            => $session['class_id'],
                'section_id'          => $session['section_id'],
                'status'              => 'assigned',
                'assigned_by'         => $assigned_by,
                'is_active'           => 1,
            ));
            $inserted++;
        }

        $this->log(INSERT_RECORD_CONSTANT . ' On game participants for game id ' . $game_id, $game_id, 'Insert');
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return $inserted;
    }

    public function getParticipant($game_id, $student_session_id)
    {
        return $this->db->get_where('game_participants', array(
            'game_id'            => $game_id,
            'student_session_id' => $student_session_id,
            'is_active'          => 1,
        ))->row_array();
    }

    public function syncChallengeScorePublication($challenge_id, $publish)
    {
        if (!$this->tablesReady(array('game_scores', 'game_challenges'))) {
            return false;
        }

        $challenge = $this->getChallenge($challenge_id);
        if (empty($challenge)) {
            return false;
        }

        return $this->syncGameScorePublication($challenge['game_id'], $publish, array((int) $challenge_id));
    }

    public function syncGameScorePublication($game_id, $publish, $challenge_ids = null)
    {
        if (!$this->tablesReady(array('game_scores', 'game_challenges'))) {
            return false;
        }

        $game = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        $publish_value = $publish ? 1 : 0;
        $published_at  = $publish ? date('Y-m-d H:i:s') : null;

        $this->db->trans_start();
        $this->db->trans_strict(false);
        if ($publish) {
            if (is_array($challenge_ids) && !empty($challenge_ids)) {
                $this->db->where_in('challenge_id', array_map('intval', $challenge_ids));
            } else {
                $this->db->where('game_id', (int) $game_id);
            }
            $this->db->where('game_scores.result_status <>', 'pending_evaluation');
            $this->db->where('(game_scores.is_published = 0 OR game_scores.published_at IS NULL OR game_scores.result_status <> \'published\')', null, false);
            $this->db->set('is_published', 1);
            $this->db->set('result_status', 'published');
            $this->db->set('published_at', 'COALESCE(published_at, ' . $this->db->escape($published_at) . ')', false);
            $this->db->update('game_scores');
        } else {
            if (is_array($challenge_ids) && !empty($challenge_ids)) {
                $this->db->where_in('challenge_id', array_map('intval', $challenge_ids));
            } else {
                $this->db->where('game_id', (int) $game_id);
            }
            $this->db->update('game_scores', array(
                'is_published'  => $publish_value,
                'result_status' => 'evaluated',
                'published_at'  => null,
            ));
            $this->db->where('game_id', (int) $game_id)->where('result_status', 'pending_evaluation')->update('game_scores', array(
                'is_published' => 0,
                'published_at' => null,
            ));
        }

        if ($this->db->table_exists('game_achievements')) {
            if ($publish) {
                if (is_array($challenge_ids) && !empty($challenge_ids)) {
                    $this->db->where_in('challenge_id', array_map('intval', $challenge_ids));
                } else {
                    $this->db->where('game_id', (int) $game_id);
                }
                $this->db->where('(game_achievements.is_published = 0 OR game_achievements.published_at IS NULL)', null, false);
                $this->db->set('is_published', 1);
                $this->db->set('published_at', 'COALESCE(published_at, ' . $this->db->escape($published_at) . ')', false);
                $this->db->update('game_achievements');
            } else {
                if (is_array($challenge_ids) && !empty($challenge_ids)) {
                    $this->db->where_in('challenge_id', array_map('intval', $challenge_ids));
                } else {
                    $this->db->where('game_id', (int) $game_id);
                }
                $this->db->update('game_achievements', array(
                    'is_published' => 0,
                    'published_at' => null,
                ));
            }
        }

        if (is_array($challenge_ids) && !empty($challenge_ids)) {
            $this->db->where_in('id', array_map('intval', $challenge_ids));
        } else {
            $this->db->where('game_id', (int) $game_id);
        }
        $this->db->update('game_challenges', array(
            'publish_result' => $publish_value,
        ));
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $scope_rows = $this->db->distinct()
            ->select('challenge_id, class_id, section_id')
            ->from('game_scores')
            ->where('session_id', $game['session_id'])
            ->where('game_id', (int) $game_id);

        if (is_array($challenge_ids) && !empty($challenge_ids)) {
            $scope_rows->where_in('challenge_id', array_map('intval', $challenge_ids));
        }

        $scope_rows = $scope_rows->get()->result_array();

        $this->rebuildLeaderboard(array(
            'session_id' => $game['session_id'],
            'game_id'    => $game_id,
        ));

        foreach ($scope_rows as $scope_row) {
            $challenge_id = !empty($scope_row['challenge_id']) ? (int) $scope_row['challenge_id'] : null;
            $class_id     = !empty($scope_row['class_id']) ? (int) $scope_row['class_id'] : null;
            $section_id   = !empty($scope_row['section_id']) ? (int) $scope_row['section_id'] : null;

            $this->rebuildLeaderboard(array(
                'session_id' => $game['session_id'],
                'game_id'    => $game_id,
                'class_id'   => $class_id,
                'section_id' => $section_id,
            ));

            if (!empty($challenge_id)) {
                $this->rebuildLeaderboard(array(
                    'session_id'   => $game['session_id'],
                    'game_id'      => $game_id,
                    'challenge_id' => $challenge_id,
                    'class_id'     => $class_id,
                    'section_id'   => $section_id,
                ));
            }
        }

        return true;
    }

    private function backfillPublishedScoreMetadata($session_id, $student_session_id = null, $game_id = null)
    {
        if (!$this->tablesReady(array('game_scores', 'game_challenges'))) {
            return;
        }

        $published_at = date('Y-m-d H:i:s');
        $sql = "UPDATE game_scores
                LEFT JOIN game_challenges ON game_challenges.id = game_scores.challenge_id
                SET game_scores.is_published = 1,
                    game_scores.result_status = 'published',
                    game_scores.published_at = COALESCE(game_scores.published_at, ?)
                WHERE game_scores.session_id = ?
                  AND COALESCE(game_challenges.publish_result, 0) = 1
                  AND game_scores.result_status <> 'pending_evaluation'
                  AND (game_scores.is_published = 0 OR game_scores.published_at IS NULL OR game_scores.result_status <> 'published')";
        $params = array($published_at, (int) $session_id);
        if (!empty($student_session_id)) {
            $sql .= " AND game_scores.student_session_id = ?";
            $params[] = (int) $student_session_id;
        }
        if (!empty($game_id)) {
            $sql .= " AND game_scores.game_id = ?";
            $params[] = (int) $game_id;
        }
        $this->db->query($sql, $params);
    }

    public function getOpenAttempt($challenge_id, $student_session_id)
    {
        if (!$this->db->table_exists('game_attempts')) {
            return array();
        }

        return $this->db->where('challenge_id', (int) $challenge_id)
            ->where('student_session_id', (int) $student_session_id)
            ->where('status', 'started')
            ->where('submitted_at IS NULL', null, false)
            ->order_by('id', 'desc')
            ->get('game_attempts')
            ->row_array();
    }

    private function countChallengeAttempts($challenge_id, $student_session_id, $session_id = null)
    {
        if (!$this->db->table_exists('game_attempts')) {
            return 0;
        }

        $this->db->from('game_attempts')
            ->where('challenge_id', (int) $challenge_id)
            ->where('student_session_id', (int) $student_session_id);

        if (!empty($session_id)) {
            $this->db->where('session_id', (int) $session_id);
        }

        return (int) $this->db->count_all_results();
    }

    public function studentCanAccessChallenge($challenge_id, $student_session_id)
    {
        $state = $this->getStudentChallengeAccessState($challenge_id, $student_session_id);
        return !empty($state['allowed']);
    }

    public function getStudentChallengeAccessState($challenge_id, $student_session_id)
    {
        $challenge = $this->getChallenge($challenge_id);
        if (empty($challenge) || (int) $challenge['is_active'] !== 1 || $challenge['status'] !== 'published') {
            return array('allowed' => false, 'status' => 'inactive', 'message' => 'This game is not active right now.');
        }

        $game = $this->getGame($challenge['game_id']);
        if (empty($game) || (int) $game['is_active'] !== 1 || $game['status'] !== 'published') {
            return array('allowed' => false, 'status' => 'inactive', 'message' => 'This game is not published.');
        }

        $student_session = $this->db->get_where('student_session', array('id' => $student_session_id))->row_array();
        if (empty($student_session) || (int) $student_session['session_id'] !== (int) $challenge['session_id']) {
            return array('allowed' => false, 'status' => 'invalid_session', 'message' => 'The game does not belong to the current academic session.');
        }

        $participant = $this->getParticipant($challenge['game_id'], $student_session_id);
        if (empty($participant)) {
            return array('allowed' => false, 'status' => 'not_assigned', 'message' => 'You are not assigned to this game.');
        }

        return $this->buildChallengeAccessState($challenge, $game, $student_session, $participant);
    }

    public function submitAttempt($challenge_id, $student_session_id, $raw_result, $request_meta = array())
    {
        $challenge = $this->getChallenge($challenge_id);
        if (empty($challenge)) {
            return false;
        }
        $challenge['questions'] = $this->listQuestions($challenge['game_id'], true);
        $participant = $this->getParticipant($challenge['game_id'], $student_session_id);

        if (empty($participant)) {
            return false;
        }

        $attempt_id = !empty($request_meta['attempt_id']) ? (int) $request_meta['attempt_id'] : 0;
        $active_attempt = array();
        if ($attempt_id > 0) {
            $active_attempt = $this->db->get_where('game_attempts', array(
                'id'                 => $attempt_id,
                'challenge_id'       => $challenge_id,
                'student_session_id' => $student_session_id,
                'status'             => 'started',
            ))->row_array();
        }
        if (empty($active_attempt)) {
            $active_attempt = $this->getOpenAttempt($challenge_id, $student_session_id);
        }
        if (empty($active_attempt)) {
            return false;
        }

        $attempt_count = $this->countChallengeAttempts($challenge_id, $student_session_id, $challenge['session_id']);

        $this->load->library('gameengine_lib');
        $started_at   = !empty($active_attempt['started_at']) ? $active_attempt['started_at'] : date('Y-m-d H:i:s');
        $submitted_at = date('Y-m-d H:i:s');
        $validation   = $this->gameengine_lib->validateAttempt(
            $challenge,
            max(0, $attempt_count - 1),
            $started_at,
            $submitted_at,
            isset($request_meta['duration_seconds']) ? $request_meta['duration_seconds'] : null
        );

        if (!$validation['valid']) {
            return false;
        }

        $score = $this->gameengine_lib->calculateAttemptScore($challenge, $raw_result);

        $attempt = array(
            'id'                 => $active_attempt['id'],
            'session_id'         => $challenge['session_id'],
            'game_id'            => $challenge['game_id'],
            'challenge_id'       => $challenge_id,
            'participant_id'     => $participant['id'],
            'student_session_id' => $student_session_id,
            'attempt_no'         => $active_attempt['attempt_no'],
            'started_at'         => $started_at,
            'submitted_at'       => $submitted_at,
            'duration_seconds'   => isset($request_meta['duration_seconds']) ? $request_meta['duration_seconds'] : null,
            'raw_result_json'    => json_encode($raw_result),
            'score'              => $score['score'],
            'max_score'          => $score['max_score'],
            'percentage'         => $score['percentage'],
            'status'             => 'submitted',
            'ip_address'         => isset($request_meta['ip_address']) ? $request_meta['ip_address'] : null,
            'user_agent'         => isset($request_meta['user_agent']) ? $request_meta['user_agent'] : null,
        );

        $this->db->trans_start();
        $this->db->trans_strict(false);
        $attempt_saved = $this->saveRecord('game_attempts', $attempt, 'game attempt');
        $attempt_id = $active_attempt['id'];
        $answers_saved = $this->replaceAttemptAnswers($attempt, $challenge['questions'], $raw_result, $score);
        $score_summary = $answers_saved ? $this->recalculateAttemptOutcome($attempt_id) : false;
        $score_id = ($answers_saved && $score_summary !== false) ? $this->upsertScoreFromAttempt($attempt_id, $score_summary ?: $score) : false;
        if ($score_id) {
            $this->rebuildLeaderboard(array(
                'session_id'   => $challenge['session_id'],
                'game_id'      => $challenge['game_id'],
                'challenge_id' => $challenge_id,
                'class_id'     => $participant['class_id'],
                'section_id'   => $participant['section_id'],
            ));
            $this->rebuildLeaderboard(array(
                'session_id' => $challenge['session_id'],
                'game_id'    => $challenge['game_id'],
                'class_id'   => $participant['class_id'],
                'section_id' => $participant['section_id'],
            ));
        }
        $this->log(INSERT_RECORD_CONSTANT . ' On game attempt id ' . $attempt_id, $attempt_id, 'Insert');
        $this->db->trans_complete();

        if ($this->db->trans_status() === false || empty($attempt_saved) || !$answers_saved || $score_summary === false || empty($score_id)) {
            $this->db->trans_rollback();
            return false;
        }

        return $attempt_id;
    }

    public function beginAttempt($challenge_id, $student_session_id, $request_meta = array())
    {
        $state = $this->getStudentChallengeAccessState($challenge_id, $student_session_id);
        if (empty($state['allowed'])) {
            return false;
        }

        $existing = $this->getOpenAttempt($challenge_id, $student_session_id);
        if (!empty($existing)) {
            return $existing;
        }

        $challenge = $this->getChallenge($challenge_id);
        if (empty($challenge)) {
            return false;
        }

        $participant = $this->getParticipant($challenge['game_id'], $student_session_id);
        if (empty($participant)) {
            return false;
        }

        $attempt_count = $this->countChallengeAttempts($challenge_id, $student_session_id, $challenge['session_id']);

        if ((int) $challenge['max_attempts'] > 0 && $attempt_count >= (int) $challenge['max_attempts']) {
            return false;
        }

        $data = array(
            'session_id'         => $challenge['session_id'],
            'game_id'            => $challenge['game_id'],
            'challenge_id'       => $challenge_id,
            'participant_id'     => $participant['id'],
            'student_session_id' => $student_session_id,
            'attempt_no'         => $attempt_count + 1,
            'started_at'         => date('Y-m-d H:i:s'),
            'status'             => 'started',
            'ip_address'         => isset($request_meta['ip_address']) ? $request_meta['ip_address'] : null,
            'user_agent'         => isset($request_meta['user_agent']) ? $request_meta['user_agent'] : null,
        );

        $attempt_id = $this->saveRecord('game_attempts', $data, 'game attempt');
        if (empty($attempt_id)) {
            return false;
        }

        return $this->db->get_where('game_attempts', array('id' => $attempt_id))->row_array();
    }

    public function upsertScoreFromAttempt($attempt_id, $score)
    {
        $attempt = $this->db->get_where('game_attempts', array('id' => $attempt_id))->row_array();
        if (empty($attempt)) {
            return false;
        }

        $participant = $this->db->get_where('game_participants', array('id' => $attempt['participant_id']))->row_array();
        if (empty($participant)) {
            return false;
        }

        $challenge = $this->getChallenge($attempt['challenge_id']);
        $publish   = !empty($challenge['publish_result']);
        $effective_status = isset($score['result_status']) ? $score['result_status'] : ($publish ? 'published' : 'submitted');
        $is_published = $publish && $effective_status !== 'pending_evaluation';
        $published_at = $is_published ? date('Y-m-d H:i:s') : null;

        $data = array(
            'session_id'         => $attempt['session_id'],
            'game_id'            => $attempt['game_id'],
            'challenge_id'       => $attempt['challenge_id'],
            'participant_id'     => $attempt['participant_id'],
            'attempt_id'         => $attempt_id,
            'student_session_id' => $attempt['student_session_id'],
            'class_id'           => $participant['class_id'],
            'section_id'         => $participant['section_id'],
            'score'              => $score['score'],
            'max_score'          => $score['max_score'],
            'percentage'         => $score['percentage'],
            'points'             => $score['points'],
            'score_source'       => !empty($score['score_source']) ? $score['score_source'] : 'auto',
            'result_status'      => $effective_status,
            'is_published'       => $is_published ? 1 : 0,
            'published_at'       => $published_at,
            'remarks'            => isset($score['remarks']) ? $score['remarks'] : null,
            'scored_by'          => isset($score['scored_by']) ? $score['scored_by'] : null,
        );

        $existing = $this->db->get_where('game_scores', array('attempt_id' => $attempt_id))->row_array();
        if (!empty($existing)) {
            $data['id'] = $existing['id'];
            if (!empty($existing['published_at']) && $is_published) {
                $data['published_at'] = $existing['published_at'];
            }
            if (!empty($existing['scored_by']) && empty($data['scored_by'])) {
                $data['scored_by'] = $existing['scored_by'];
            }
        }

        return $this->saveRecord('game_scores', $data, 'game score');
    }

    public function saveDescriptiveEvaluation($answer_id, $marks, $remark, $staff_id)
    {
        $answer_row = $this->getAttemptAnswerRow($answer_id);
        if (empty($answer_row) || $answer_row['question_type'] !== 'descriptive') {
            return false;
        }

        $marks = round((float) $marks, 2);
        if ($marks < 0) {
            $marks = 0;
        }
        if ($marks > (float) $answer_row['max_points']) {
            $marks = (float) $answer_row['max_points'];
        }

        $data = array(
            'id'                => (int) $answer_id,
            'awarded_points'    => $marks,
            'evaluation_status' => 'evaluated',
            'teacher_remark'    => $remark,
            'evaluated_by'      => $staff_id ?: null,
            'evaluated_at'      => date('Y-m-d H:i:s'),
        );

        $this->db->trans_start();
        $this->db->trans_strict(false);
        $this->saveRecord('game_attempt_answers', $data, 'game attempt answer');
        $this->recalculateAttemptOutcome((int) $answer_row['attempt_id'], $staff_id ?: null);
        $this->db->trans_complete();

        return $this->db->trans_status() !== false;
    }

    private function replaceAttemptAnswers($attempt, $questions, $raw_result, $review)
    {
        if (!$this->db->table_exists('game_attempt_answers')) {
            return false;
        }

        $answers = isset($raw_result['answers']) && is_array($raw_result['answers']) ? $raw_result['answers'] : array();
        $detail_map = array();
        foreach ((array) $review['details'] as $detail) {
            if (!isset($detail['question_id'])) {
                continue;
            }
            $detail_map[(int) $detail['question_id']] = $detail;
        }

        $rows = array();
        foreach ((array) $questions as $question) {
            if ((int) $question['is_active'] !== 1) {
                continue;
            }

            $question_id = (int) $question['id'];
            $answer = isset($answers[$question_id]) ? $answers[$question_id] : null;
            $detail = isset($detail_map[$question_id]) ? $detail_map[$question_id] : array();
            $question_type = !empty($question['question_type']) ? $question['question_type'] : 'mcq';
            $is_descriptive = $question_type === 'descriptive';
            $answer_json = $this->jsonAnswerValue($answer);
            $awarded_points = $is_descriptive
                ? null
                : (!empty($detail) && isset($detail['earned_points']) ? (float) $detail['earned_points'] : 0);
            $auto_points = !empty($detail) && isset($detail['earned_points']) ? (float) $detail['earned_points'] : 0;

            $rows[] = array(
                'session_id'         => (int) $attempt['session_id'],
                'game_id'            => (int) $attempt['game_id'],
                'challenge_id'       => (int) $attempt['challenge_id'],
                'attempt_id'         => (int) $attempt['id'],
                'student_session_id' => (int) $attempt['student_session_id'],
                'question_id'        => $question_id,
                'question_type'      => $question_type,
                'answer_text'        => $this->stringAnswerValue($question_type, $answer),
                'answer_json'        => $answer_json,
                'is_answered'        => $this->answerProvided($answer) ? 1 : 0,
                'is_correct'         => $is_descriptive ? null : (!empty($detail) && isset($detail['is_correct']) ? (int) $detail['is_correct'] : 0),
                'auto_score_points'  => round($auto_points, 2),
                'awarded_points'     => $awarded_points,
                'max_points'         => isset($question['points']) ? round((float) $question['points'], 2) : 1.00,
                'evaluation_status'  => $is_descriptive ? 'pending' : 'auto_scored',
                'teacher_remark'     => null,
            );
        }

        $this->deleteAttemptAnswerAttachments((int) $attempt['id']);
        $this->db->where('attempt_id', (int) $attempt['id'])->delete('game_attempt_answers');
        if ($this->db->error()['code']) {
            return false;
        }

        if (!empty($rows)) {
            $inserted = $this->db->insert_batch('game_attempt_answers', $rows);
            if ($inserted === false || $this->db->error()['code']) {
                return false;
            }
        }

        $saved_count = (int) $this->db->where('attempt_id', (int) $attempt['id'])->count_all_results('game_attempt_answers');
        return $saved_count === count($rows);
    }

    private function recalculateAttemptOutcome($attempt_id, $staff_id = null)
    {
        $attempt = $this->db->get_where('game_attempts', array('id' => (int) $attempt_id))->row_array();
        if (empty($attempt)) {
            return false;
        }

        $challenge = $this->getChallenge($attempt['challenge_id']);
        if (empty($challenge)) {
            return false;
        }

        $answer_rows = $this->getAttemptAnswerRows($attempt_id);
        if (empty($answer_rows)) {
            return false;
        }

        $points = 0.0;
        $max_points = 0.0;
        $pending_manual_count = 0;
        $has_descriptive = false;
        foreach ($answer_rows as $row) {
            $max_points += (float) $row['max_points'];
            if ($row['question_type'] === 'descriptive') {
                $has_descriptive = true;
                if ($row['evaluation_status'] !== 'evaluated') {
                    $pending_manual_count++;
                }
            }

            if ($row['awarded_points'] !== null && $row['awarded_points'] !== '') {
                $points += (float) $row['awarded_points'];
            } else {
                $points += (float) $row['auto_score_points'];
            }
        }

        $percentage = $max_points > 0 ? round(($points / $max_points) * 100, 2) : 0;
        $result_status = 'submitted';
        if ($has_descriptive && $pending_manual_count > 0) {
            $result_status = 'pending_evaluation';
        } elseif (!empty($challenge['publish_result'])) {
            $result_status = 'published';
        } elseif ($has_descriptive) {
            $result_status = 'evaluated';
        }

        $attempt_status = $has_descriptive && $pending_manual_count > 0 ? 'pending_evaluation' : 'submitted';
        $attempt_update = array(
            'id'         => (int) $attempt_id,
            'score'      => round($points, 2),
            'max_score'  => round($max_points, 2),
            'percentage' => $percentage,
            'status'     => $attempt_status,
        );
        $this->saveRecord('game_attempts', $attempt_update, 'game attempt');

        $score_summary = array(
            'score'         => round($points, 2),
            'max_score'     => round($max_points, 2),
            'percentage'    => $percentage,
            'points'        => round($points, 2),
            'result_status' => $result_status,
            'score_source'  => $has_descriptive ? 'mixed' : 'auto',
            'scored_by'     => $staff_id ?: null,
            'remarks'       => $has_descriptive && $pending_manual_count > 0 ? 'Awaiting descriptive evaluation.' : null,
        );

        $score_id = $this->upsertScoreFromAttempt($attempt_id, $score_summary);
        $participant = $this->db->get_where('game_participants', array('id' => $attempt['participant_id']))->row_array();
        if ($score_id && !empty($participant)) {
            $this->rebuildLeaderboard(array(
                'session_id'   => $attempt['session_id'],
                'game_id'      => $attempt['game_id'],
                'challenge_id' => $attempt['challenge_id'],
                'class_id'     => $participant['class_id'],
                'section_id'   => $participant['section_id'],
            ));
            $this->rebuildLeaderboard(array(
                'session_id' => $attempt['session_id'],
                'game_id'    => $attempt['game_id'],
                'class_id'   => $participant['class_id'],
                'section_id' => $participant['section_id'],
            ));
        }

        $score_summary['pending_manual_count'] = $pending_manual_count;
        return $score_summary;
    }

    public function listScores($filters = array())
    {
        if (!$this->tablesReady(array('game_scores', 'games', 'game_challenges', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $teacher_sections = $this->currentTeacherClassSections();

        $this->db->select('game_scores.*, games.title as game_title, game_challenges.title as challenge_title, students.admission_no, students.firstname, students.middlename, students.lastname, classes.class, sections.section')
            ->from('game_scores')
            ->join('games', 'games.id = game_scores.game_id')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->join('student_session', 'student_session.id = game_scores.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->join('classes', 'classes.id = game_scores.class_id')
            ->join('sections', 'sections.id = game_scores.section_id')
            ->where('game_scores.session_id', $this->filterSession($filters))
            ->order_by('game_scores.id', 'desc');

        $this->applyScoreFilters($filters);
        $this->applyTeacherClassSectionRowsFilter('game_scores', $teacher_sections);

        return $this->safeResultArray();
    }

    public function getScore($id)
    {
        return $this->db->get_where('game_scores', array('id' => $id))->row_array();
    }

    public function saveManualScore($data)
    {
        if (empty($data['session_id'])) {
            $data['session_id'] = $this->current_session;
        }
        $data['score_source'] = isset($data['score_source']) ? $data['score_source'] : 'manual';

        return $this->saveRecord('game_scores', $data, 'game score');
    }

    public function updateScoreStatus($score_id, $status, $staff_id = null, $publish = null)
    {
        $score = $this->db->get_where('game_scores', array('id' => $score_id))->row_array();
        if (empty($score)) {
            return false;
        }

        $data = array(
            'id'            => $score_id,
            'result_status' => $status,
        );

        if ($staff_id !== null && $status === 'approved') {
            $data['approved_by'] = $staff_id;
        }

        if ($publish !== null) {
            $data['is_published'] = $publish ? 1 : 0;
            $data['published_at'] = $publish ? date('Y-m-d H:i:s') : null;
        }

        $saved_id = $this->saveRecord('game_scores', $data, 'game score');

        if ($saved_id && $publish !== null) {
            $this->rebuildLeaderboard(array(
                'session_id'    => $score['session_id'],
                'game_id'       => $score['game_id'],
                'challenge_id'  => $score['challenge_id'],
                'class_id'      => $score['class_id'],
                'section_id'    => $score['section_id'],
            ));
            $this->rebuildLeaderboard(array(
                'session_id' => $score['session_id'],
                'game_id'    => $score['game_id'],
                'class_id'   => $score['class_id'],
                'section_id' => $score['section_id'],
            ));
        }

        return $saved_id;
    }

    public function listAchievements($filters = array())
    {
        if (!$this->tablesReady(array('game_achievements', 'games', 'game_challenges', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $teacher_sections = $this->currentTeacherClassSections();

        $this->db->select('game_achievements.*, games.title as game_title, game_challenges.title as challenge_title, students.admission_no, students.firstname, students.middlename, students.lastname, classes.class, sections.section')
            ->from('game_achievements')
            ->join('games', 'games.id = game_achievements.game_id', 'left')
            ->join('game_challenges', 'game_challenges.id = game_achievements.challenge_id', 'left')
            ->join('student_session', 'student_session.id = game_achievements.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->join('classes', 'classes.id = COALESCE(game_achievements.class_id, student_session.class_id)', 'left', false)
            ->join('sections', 'sections.id = COALESCE(game_achievements.section_id, student_session.section_id)', 'left', false)
            ->where('game_achievements.session_id', $this->filterSession($filters))
            ->order_by('game_achievements.id', 'desc');

        if (!empty($filters['student_session_id'])) {
            $this->db->where('game_achievements.student_session_id', $filters['student_session_id']);
        }
        if (!empty($filters['game_id'])) {
            $this->db->where('game_achievements.game_id', $filters['game_id']);
        }

        if (!empty($filters['class_id'])) {
            $this->db->where('COALESCE(game_achievements.class_id, student_session.class_id) =', (int) $filters['class_id'], false);
        }
        if (!empty($filters['section_id'])) {
            $this->db->where('COALESCE(game_achievements.section_id, student_session.section_id) =', (int) $filters['section_id'], false);
        }

        $this->applyTeacherClassSectionCoalesceFilter('game_achievements', 'student_session', $teacher_sections);
        $rows = $this->safeResultArray();
        return !empty($rows) ? $rows : $this->deriveAchievementRowsFromScores($filters, $teacher_sections);
    }

    public function getAchievement($id)
    {
        return $this->db->get_where('game_achievements', array('id' => $id))->row_array();
    }

    public function saveAchievement($data)
    {
        if (empty($data['session_id'])) {
            $data['session_id'] = $this->current_session;
        }

        return $this->saveRecord('game_achievements', $data, 'game achievement');
    }

    public function publishAchievement($achievement_id, $publish = true)
    {
        return $this->saveRecord('game_achievements', array(
            'id'           => $achievement_id,
            'is_published' => $publish ? 1 : 0,
        ), 'game achievement');
    }

    public function rebuildLeaderboard($filters)
    {
        if (!$this->tablesReady(array('game_scores', 'game_leaderboard_cache'))) {
            return false;
        }

        $session_id   = $this->filterSession($filters);
        $game_id      = isset($filters['game_id']) ? $filters['game_id'] : null;
        $challenge_id = isset($filters['challenge_id']) ? $filters['challenge_id'] : null;
        $class_id     = isset($filters['class_id']) ? $filters['class_id'] : null;
        $section_id   = isset($filters['section_id']) ? $filters['section_id'] : null;

        if (empty($game_id)) {
            return false;
        }

        $scope_key = $this->leaderboardScopeKey($session_id, $game_id, $challenge_id, $class_id, $section_id);

        $this->db->select('game_scores.student_session_id, game_scores.challenge_id, game_scores.score, game_scores.max_score, game_scores.points, game_scores.percentage, game_scores.created_at, game_challenges.score_policy')
            ->from('game_scores')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->where('game_scores.session_id', $session_id)
            ->where('game_scores.game_id', $game_id)
            ->where('game_scores.result_status <>', 'pending_evaluation');

        if (!empty($challenge_id)) {
            $this->db->where('game_scores.challenge_id', $challenge_id);
        }
        if (!empty($class_id)) {
            $this->db->where('game_scores.class_id', $class_id);
        }
        if (!empty($section_id)) {
            $this->db->where('game_scores.section_id', $section_id);
        }

        $score_rows = $this->db->get()->result_array();
        $rows       = $this->buildLeaderboardRows($score_rows);

        $this->db->trans_start();
        $this->db->trans_strict(false);
        $this->db->where('scope_key', $scope_key)->delete('game_leaderboard_cache');

        $rank = 1;
        foreach ($rows as $row) {
            $this->db->insert('game_leaderboard_cache', array(
                'session_id'          => $session_id,
                'game_id'             => $game_id,
                'challenge_id'        => $challenge_id,
                'class_id'            => $class_id,
                'section_id'          => $section_id,
                'student_session_id'  => $row['student_session_id'],
                'leaderboard_scope'   => empty($challenge_id) ? 'game' : 'challenge',
                'scope_key'           => $scope_key,
                'score'               => $row['score'],
                'points'              => $row['points'],
                'percentage'          => $row['percentage'],
                'rank_position'       => $rank,
                'calculated_at'       => date('Y-m-d H:i:s'),
            ));
            $rank++;
        }

        $this->log(UPDATE_RECORD_CONSTANT . ' On game leaderboard ' . $scope_key, $game_id, 'Update');
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return count($rows);
    }

    public function getLeaderboard($filters)
    {
        if (!$this->tablesReady(array('game_leaderboard_cache', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $session_id = $this->filterSession($filters);
        $scope_key  = $this->leaderboardScopeKey(
            $session_id,
            isset($filters['game_id']) ? $filters['game_id'] : null,
            isset($filters['challenge_id']) ? $filters['challenge_id'] : null,
            isset($filters['class_id']) ? $filters['class_id'] : null,
            isset($filters['section_id']) ? $filters['section_id'] : null
        );

        $rows = $this->db->select('game_leaderboard_cache.*, students.admission_no, students.firstname, students.middlename, students.lastname, classes.class, sections.section')
            ->from('game_leaderboard_cache')
            ->join('student_session', 'student_session.id = game_leaderboard_cache.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->join('classes', 'classes.id = student_session.class_id')
            ->join('sections', 'sections.id = student_session.section_id')
            ->where('game_leaderboard_cache.scope_key', $scope_key)
            ->order_by('game_leaderboard_cache.rank_position', 'asc')
            ->get()
            ->result_array();

        if (empty($rows) && !empty($filters['game_id'])) {
            $this->rebuildLeaderboard($filters);
            $rows = $this->db->select('game_leaderboard_cache.*, students.admission_no, students.firstname, students.middlename, students.lastname, classes.class, sections.section')
                ->from('game_leaderboard_cache')
                ->join('student_session', 'student_session.id = game_leaderboard_cache.student_session_id')
                ->join('students', 'students.id = student_session.student_id')
                ->join('classes', 'classes.id = student_session.class_id')
                ->join('sections', 'sections.id = student_session.section_id')
                ->where('game_leaderboard_cache.scope_key', $scope_key)
                ->order_by('game_leaderboard_cache.rank_position', 'asc')
                ->get()
                ->result_array();
        }

        return $this->appendLevelData($rows, $session_id);
    }

    public function getStudentGames($current_class)
    {
        return $this->getStudentGameLibrary($current_class);
    }

    public function getStudentLibraryGameTypes()
    {
        return $this->listGameTypes(true);
    }

    public function getStudentGameLibrary($current_class, $filters = array())
    {
        $current_class = (array) $current_class;
        if (!$this->tablesReady(array('games', 'game_types', 'game_class_sections', 'game_participants', 'staff'))) {
            return array();
        }

        $session_id          = $this->current_sessionFromCurrentClass($current_class);
        $class_id            = isset($current_class['class_id']) ? (int) $current_class['class_id'] : 0;
        $section_id          = isset($current_class['section_id']) ? (int) $current_class['section_id'] : 0;
        $student_session_id  = isset($current_class['student_session_id']) ? (int) $current_class['student_session_id'] : 0;
        $participant_join    = 'student_participant.game_id = games.id AND student_participant.student_session_id = ' . $student_session_id . ' AND student_participant.is_active = 1';
        $challenge_join      = "primary_challenge.id = (SELECT gc.id FROM game_challenges gc WHERE gc.game_id = games.id AND gc.is_active = 1 AND gc.status = 'published' ORDER BY gc.id ASC LIMIT 1)";
        $question_count_sql  = $this->db->table_exists('game_questions') ? '(SELECT COUNT(*) FROM game_questions WHERE game_questions.game_id = games.id AND game_questions.is_active = 1)' : '0';

        $this->db->select('games.*, game_types.name as game_type_name, game_types.engine_key, staff.name as staff_name, staff.surname as staff_surname, student_participant.id as student_participant_id, primary_challenge.id as challenge_id, primary_challenge.time_limit_seconds, primary_challenge.start_at as challenge_start_at, primary_challenge.end_at as challenge_end_at')
            ->select($question_count_sql . ' as questions_count', false)
            ->select('(SELECT COUNT(*) FROM game_participants gp_count WHERE gp_count.game_id = games.id AND gp_count.session_id = games.session_id AND gp_count.is_active = 1) as participants_count', false)
            ->from('games')
            ->join('game_types', 'game_types.id = games.game_type_id', 'left')
            ->join('game_class_sections', 'game_class_sections.game_id = games.id AND game_class_sections.is_active = 1', 'left')
            ->join('game_participants student_participant', $participant_join, 'left')
            ->join('staff', 'staff.id = games.assigned_staff_id', 'left')
            ->join('game_challenges primary_challenge', $challenge_join, 'left', false)
            ->where('games.session_id', $session_id)
            ->where('games.is_active', 1)
            ->where('games.status', 'published')
            ->where('student_participant.id IS NOT NULL', null, false);

        if (!empty($filters['game_id'])) {
            $this->db->where('games.id', (int) $filters['game_id']);
        }
        if (!empty($filters['game_type_id'])) {
            $this->db->where('games.game_type_id', (int) $filters['game_type_id']);
        }
        if (!empty($filters['difficulty'])) {
            $this->db->where('games.difficulty', $filters['difficulty']);
        }
        if (!empty($filters['search'])) {
            $this->db->like('games.title', trim((string) $filters['search']));
        }

        $this->db->group_by('games.id');
        if (!empty($filters['sort']) && $filters['sort'] === 'most_played') {
            $this->db->order_by('participants_count', 'desc', false);
            $this->db->order_by('games.created_at', 'desc');
        } else {
            $this->db->order_by('games.created_at', 'desc');
        }

        $rows = $this->safeResultArray();
        $max_participants = 0;
        foreach ($rows as $row) {
            $max_participants = max($max_participants, (int) $row['participants_count']);
        }

        foreach ($rows as $index => $row) {
            $rows[$index]['teacher_name']   = trim((isset($row['staff_name']) ? $row['staff_name'] : '') . ' ' . (isset($row['staff_surname']) ? $row['staff_surname'] : ''));
            $rows[$index]['difficulty']     = !empty($row['difficulty']) ? $row['difficulty'] : 'easy';
            $rows[$index]['library_status'] = $this->gameRuntimeStatus($row);
            $rows[$index]['is_new']         = !empty($row['created_at']) && strtotime($row['created_at']) >= strtotime('-14 days') ? 1 : 0;
            $rows[$index]['is_most_played'] = $max_participants > 0 && (int) $row['participants_count'] === $max_participants ? 1 : 0;
            $rows[$index]['top_students']   = $this->getGameTopPreview($session_id, $row['id'], $class_id, $section_id, 3);
            $access_state = !empty($row['challenge_id'])
                ? $this->getStudentChallengeAccessState((int) $row['challenge_id'], $student_session_id)
                : array('allowed' => false, 'status' => 'inactive', 'message' => 'No published challenge is available for this game.');
            $rows[$index]['access_state']   = $access_state;
            $rows[$index]['access_status']  = isset($access_state['status']) ? $access_state['status'] : 'inactive';
            $rows[$index]['access_message'] = isset($access_state['message']) ? $access_state['message'] : '';
            $rows[$index]['can_enter']      = !empty($access_state['allowed']) ? 1 : 0;
        }

        $availability = !empty($filters['availability']) ? strtolower((string) $filters['availability']) : '';
        if ($availability !== '') {
            $rows = array_values(array_filter($rows, function ($row) use ($availability) {
                $status = isset($row['library_status']) ? strtolower((string) $row['library_status']) : 'active';
                if ($availability === 'closed') {
                    return $status === 'ended';
                }
                if ($availability === 'upcoming') {
                    return $status === 'upcoming';
                }
                if ($availability === 'available') {
                    return $status === 'active';
                }

                return true;
            }));
        }

        return array_values($rows);
    }

    public function getStudentGameDetails($current_class, $game_id)
    {
        $games = $this->getStudentGameLibrary($current_class, array('game_id' => $game_id));
        if (empty($games)) {
            return array();
        }

        $current_class = (array) $current_class;
        $game = $games[0];
        $game['challenges'] = $this->getStudentChallenges($current_class, $game_id);
        $game['featured_challenge'] = array();
        $game['featured_access_state'] = array('allowed' => false, 'status' => 'inactive', 'message' => 'No published challenge is available for this game.');
        foreach ((array) $game['challenges'] as $challenge) {
            $state = $this->getStudentChallengeAccessState($challenge['id'], $current_class['student_session_id']);
            if (empty($game['featured_challenge'])) {
                $game['featured_challenge'] = $challenge;
                $game['featured_access_state'] = $state;
            }
            if (!empty($state['allowed'])) {
                $game['featured_challenge'] = $challenge;
                $game['featured_access_state'] = $state;
                break;
            }
            if ($state['status'] === 'upcoming' && (!isset($game['featured_access_state']['status']) || $game['featured_access_state']['status'] !== 'upcoming')) {
                $game['featured_challenge'] = $challenge;
                $game['featured_access_state'] = $state;
            }
        }
        $game['leaderboard'] = $this->getLeaderboard(array(
            'session_id' => $this->current_sessionFromCurrentClass($current_class),
            'game_id'    => $game_id,
            'class_id'   => $current_class['class_id'],
            'section_id' => $current_class['section_id'],
        ));
        $game['questions'] = $this->db->table_exists('game_questions') ? $this->listQuestions($game_id, true) : array();
        $game['my_scores'] = $this->getStudentScoresForGame($current_class, $game_id);
        $game['has_hidden_scores'] = $this->studentHasHiddenScoresForGame($current_class, $game_id);
        $game['published_attempt_reviews'] = $this->getStudentPublishedAttemptReviews($current_class, $game_id);
        $student_result = $this->getGameStudentResult($game_id, $current_class['student_session_id']);
        $attempts = !empty($student_result['attempts']) ? $student_result['attempts'] : array();
        $pending_evaluation = 0;
        $submitted_attempts = 0;
        foreach ($attempts as $attempt) {
            if (!empty($attempt['submitted_at'])) {
                $submitted_attempts++;
            }
            if (!empty($attempt['score_row']['result_status']) && $attempt['score_row']['result_status'] === 'pending_evaluation') {
                $pending_evaluation++;
            } elseif (!empty($attempt['has_pending_descriptive'])) {
                $pending_evaluation++;
            }
        }
        $game['attempt_summary'] = array(
            'attempts_count'       => count($attempts),
            'submitted_count'      => $submitted_attempts,
            'pending_evaluation'   => $pending_evaluation,
            'has_submitted_attempt'=> $submitted_attempts > 0,
        );

        return $game;
    }

    public function getStudentScoresForGame($current_class, $game_id)
    {
        if (!$this->tablesReady(array('game_scores', 'game_challenges'))) {
            return array();
        }

        $this->backfillPublishedScoreMetadata(
            $this->current_sessionFromCurrentClass($current_class),
            $current_class['student_session_id'],
            $game_id
        );

        $result = $this->db->select('game_scores.*, game_challenges.title as challenge_title')
            ->from('game_scores')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->where('game_scores.student_session_id', $current_class['student_session_id'])
            ->where('game_scores.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_scores.game_id', $game_id)
            ->where('game_scores.result_status <>', 'pending_evaluation')
            ->where('(game_scores.is_published = 1 OR COALESCE(game_challenges.publish_result, 0) = 1)', null, false)
            ->order_by('COALESCE(game_scores.published_at, game_scores.updated_at, game_scores.created_at)', 'desc', false)
            ->get()
            ->result_array();
        return $result;
    }

    public function studentHasHiddenScoresForGame($current_class, $game_id)
    {
        if (!$this->tablesReady(array('game_scores', 'game_challenges'))) {
            return false;
        }

        $count = $this->db->from('game_scores')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->where('game_scores.student_session_id', $current_class['student_session_id'])
            ->where('game_scores.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_scores.game_id', (int) $game_id)
            ->group_start()
                ->where('game_scores.result_status', 'pending_evaluation')
                ->or_group_start()
                    ->where('game_scores.is_published', 0)
                    ->where('COALESCE(game_challenges.publish_result, 0) = 0', null, false)
                ->group_end()
            ->group_end()
            ->count_all_results();

        return $count > 0;
    }

    public function getStudentChallenges($current_class, $game_id = null)
    {
        if (!$this->tablesReady(array('game_challenges', 'games', 'game_participants'))) {
            return array();
        }

        $student_session_id = isset($current_class['student_session_id']) ? (int) $current_class['student_session_id'] : 0;
        $this->db->select('game_challenges.*, games.title as game_title')
            ->from('game_challenges')
            ->join('games', 'games.id = game_challenges.game_id')
            ->join('game_participants student_participant', 'student_participant.game_id = games.id AND student_participant.student_session_id = ' . $student_session_id . ' AND student_participant.is_active = 1')
            ->where('game_challenges.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_challenges.is_active', 1)
            ->where('game_challenges.status', 'published')
            ->order_by('game_challenges.start_at', 'desc');

        if (!empty($game_id)) {
            $this->db->where('game_challenges.game_id', $game_id);
        }

        return $this->safeResultArray();
    }

    public function getStudentScores($current_class)
    {
        if (!$this->tablesReady(array('game_scores', 'games', 'game_challenges'))) {
            return array();
        }

        $this->backfillPublishedScoreMetadata(
            $this->current_sessionFromCurrentClass($current_class),
            $current_class['student_session_id']
        );

        return $this->db->select('game_scores.*, games.title as game_title, game_challenges.title as challenge_title')
            ->from('game_scores')
            ->join('games', 'games.id = game_scores.game_id')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->where('game_scores.student_session_id', $current_class['student_session_id'])
            ->where('game_scores.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_scores.result_status <>', 'pending_evaluation')
            ->where('(game_scores.is_published = 1 OR COALESCE(game_challenges.publish_result, 0) = 1)', null, false)
            ->order_by('COALESCE(game_scores.published_at, game_scores.updated_at, game_scores.created_at)', 'desc', false)
            ->get()
            ->result_array();
    }

    public function getStudentLevelSummary($current_class)
    {
        $current_class = (array) $current_class;
        $session_id    = $this->current_sessionFromCurrentClass($current_class);
        $student_session_id = isset($current_class['student_session_id']) ? (int) $current_class['student_session_id'] : 0;
        $class_id      = isset($current_class['class_id']) ? (int) $current_class['class_id'] : 0;
        $section_id    = isset($current_class['section_id']) ? (int) $current_class['section_id'] : 0;
        $total_points  = $this->getStudentSessionTotalPoints($session_id, $student_session_id);
        $level         = $this->calculateLevel($total_points);
        $rank_info     = $this->getStudentClassLevelRank($session_id, $class_id, $section_id, $student_session_id);

        return array_merge($level, array(
            'student_session_id' => $student_session_id,
            'session_id'         => $session_id,
            'total_points'       => $total_points,
            'class_rank'         => $rank_info['rank'],
            'class_size'         => $rank_info['size'],
        ));
    }

    public function getClassLevelComparison($current_class, $limit = 10)
    {
        $current_class = (array) $current_class;
        $session_id    = $this->current_sessionFromCurrentClass($current_class);

        if (empty($current_class['class_id']) || empty($current_class['section_id'])) {
            return array();
        }

        $rows = $this->getClassLevelRows(
            $session_id,
            $current_class['class_id'],
            $current_class['section_id'],
            max(1, (int) $limit)
        );

        return $this->appendLevelData($rows, $session_id);
    }

    public function getStudentAchievements($current_class)
    {
        if (!$this->tablesReady(array('game_achievements', 'games', 'game_challenges'))) {
            return array();
        }

        $rows = $this->db->select('game_achievements.*, games.title as game_title, game_challenges.title as challenge_title')
            ->from('game_achievements')
            ->join('games', 'games.id = game_achievements.game_id', 'left')
            ->join('game_challenges', 'game_challenges.id = game_achievements.challenge_id', 'left')
            ->where('game_achievements.student_session_id', $current_class['student_session_id'])
            ->where('game_achievements.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_achievements.is_published', 1)
            ->order_by('game_achievements.awarded_at', 'desc')
            ->get()
            ->result_array();

        if (!empty($rows)) {
            return $rows;
        }

        return $this->deriveStudentAchievementsFromScores($current_class);
    }

    public function getReportSummary($filters = array())
    {
        $session_id = $this->filterSession($filters);

        return array(
            'games'        => $this->countTeacherScopedGames($session_id),
            'challenges'   => $this->countTeacherScopedChallenges($session_id),
            'participants' => $this->countTeacherScopedTable('game_participants', $session_id),
            'scores'       => $this->countTeacherScopedTable('game_scores', $session_id),
            'achievements' => $this->countTeacherScopedTable('game_achievements', $session_id),
        );
    }

    public function getGameReportData($filters)
    {
        if (!$this->validReportFilters($filters)) {
            return array(
                'participants' => array(),
                'leaderboard'  => array(),
                'achievements' => array(),
                'attempts'     => array(),
                'summary'      => array(),
            );
        }

        $this->rebuildLeaderboard(array(
            'session_id' => $this->filterSession($filters),
            'game_id'    => $filters['game_id'],
            'class_id'   => $filters['class_id'],
            'section_id' => $filters['section_id'],
        ));

        $participants = $this->getGameReportParticipants($filters);
        $leaderboard  = $this->getLeaderboard(array(
            'session_id' => $this->filterSession($filters),
            'game_id'    => $filters['game_id'],
            'class_id'   => $filters['class_id'],
            'section_id' => $filters['section_id'],
        ));
        $achievements = $this->getGameReportAchievements($filters);
        $attempts     = $this->getGameReportAttempts($filters);

        return array(
            'participants' => array_values($participants),
            'leaderboard'  => array_values($leaderboard),
            'achievements' => array_values($achievements),
            'attempts'     => array_values($attempts),
            'summary'      => array(
                'participants' => count($participants),
                'completed'    => $this->countReportStatus($participants, 'completed'),
                'pending'      => $this->countReportStatus($participants, 'pending') + $this->countReportStatus($participants, 'pending_evaluation'),
                'leaderboard'  => count($leaderboard),
                'achievements' => count($achievements),
                'attempts'     => count($attempts),
            ),
        );
    }

    private function validReportFilters($filters)
    {
        return !empty($filters['class_id'])
            && !empty($filters['section_id'])
            && !empty($filters['game_type_id'])
            && !empty($filters['game_id']);
    }

    private function getGameReportParticipants($filters)
    {
        if (!$this->tablesReady(array('student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $session_id = $this->filterSession($filters);
        $game_id    = (int) $filters['game_id'];
        $class_id   = (int) $filters['class_id'];
        $section_id = (int) $filters['section_id'];
        $scope_key  = $this->leaderboardScopeKey($session_id, $game_id, null, $class_id, $section_id);

        $leaderboard_map = $this->getReportLeaderboardMap($session_id, $game_id, $class_id, $section_id);

        $sql = 'SELECT student_session.id as student_session_id,
                    students.admission_no,
                    students.firstname,
                    students.middlename,
                    students.lastname,
                    classes.class,
                    sections.section,
                    game_participants.id as participant_id,
                    game_participants.status as participant_status,
                    game_participants.is_active as participant_is_active,
                    COALESCE(attempt_agg.attempts_count, 0) as attempts_count,
                    COALESCE(score_agg.pending_evaluation_count, 0) as pending_evaluation_count
                FROM student_session
                INNER JOIN students ON students.id = student_session.student_id
                INNER JOIN classes ON classes.id = student_session.class_id
                INNER JOIN sections ON sections.id = student_session.section_id
                LEFT JOIN game_participants ON game_participants.student_session_id = student_session.id
                    AND game_participants.game_id = ?
                    AND game_participants.session_id = ?
                    AND game_participants.is_active = 1
                LEFT JOIN (
                    SELECT student_session_id, COUNT(*) as attempts_count
                    FROM game_attempts
                    WHERE session_id = ? AND game_id = ?
                    GROUP BY student_session_id
                ) attempt_agg ON attempt_agg.student_session_id = student_session.id
                LEFT JOIN (
                    SELECT student_session_id, COUNT(*) as pending_evaluation_count
                    FROM game_scores
                    WHERE session_id = ? AND game_id = ? AND result_status = ?
                    GROUP BY student_session_id
                ) score_agg ON score_agg.student_session_id = student_session.id
                WHERE student_session.session_id = ?
                    AND student_session.class_id = ?
                    AND student_session.section_id = ?
                    AND students.is_active = ?
                ORDER BY students.firstname ASC, students.lastname ASC';

        $rows = $this->db->query($sql, array(
            $game_id,
            $session_id,
            $session_id,
            $game_id,
            $session_id,
            $game_id,
            'pending_evaluation',
            $session_id,
            $class_id,
            $section_id,
            'yes',
        ))->result_array();

        $rows = $this->appendLevelData($rows, $session_id);
        foreach ($rows as $index => $row) {
            $attempts = !empty($row['attempts_count']) ? (int) $row['attempts_count'] : 0;
            $is_assigned = !empty($row['participant_id']) && (int) $row['participant_is_active'] === 1;
            $leaderboard_row = isset($leaderboard_map[(int) $row['student_session_id']]) ? $leaderboard_map[(int) $row['student_session_id']] : array();
            $rows[$index]['assignment_status'] = $is_assigned ? 'assigned' : 'not_assigned';
            if (!$is_assigned) {
                $rows[$index]['status'] = 'not_assigned';
            } elseif (!empty($row['pending_evaluation_count'])) {
                $rows[$index]['status'] = 'pending_evaluation';
            } else {
                $rows[$index]['status'] = $attempts > 0 ? 'completed' : 'pending';
            }
            $rows[$index]['points'] = isset($leaderboard_row['points']) ? $leaderboard_row['points'] : 0;
            $rows[$index]['score'] = isset($leaderboard_row['score']) ? $leaderboard_row['score'] : 0;
            $rows[$index]['percentage'] = isset($leaderboard_row['percentage']) && $leaderboard_row['percentage'] !== null ? round((float) $leaderboard_row['percentage'], 2) : '';
            $rows[$index]['rank']   = !empty($leaderboard_row['rank_position']) ? $leaderboard_row['rank_position'] : '';
            $rows[$index]['student_name'] = $this->studentNameFromRow($row);
        }

        usort($rows, function ($a, $b) {
            $rankA = isset($a['rank']) && $a['rank'] !== '' ? (int) $a['rank'] : PHP_INT_MAX;
            $rankB = isset($b['rank']) && $b['rank'] !== '' ? (int) $b['rank'] : PHP_INT_MAX;
            if ($rankA === $rankB) {
                return strcasecmp((string) $a['student_name'], (string) $b['student_name']);
            }
            return $rankA <=> $rankB;
        });

        return $rows;
    }

    private function getReportLeaderboardMap($session_id, $game_id, $class_id, $section_id)
    {
        $rows = $this->getLeaderboard(array(
            'session_id' => $session_id,
            'game_id'    => $game_id,
            'class_id'   => $class_id,
            'section_id' => $section_id,
        ));

        $map = array();
        foreach ($rows as $row) {
            $map[(int) $row['student_session_id']] = $row;
        }

        return $map;
    }

    private function getGameReportAchievements($filters)
    {
        if (!$this->tablesReady(array('game_achievements', 'student_session', 'students'))) {
            return array();
        }

        $session_id = $this->filterSession($filters);
        $rows = $this->db->select('game_achievements.*, students.admission_no, students.firstname, students.middlename, students.lastname')
            ->from('game_achievements')
            ->join('student_session', 'student_session.id = game_achievements.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->where('game_achievements.session_id', $session_id)
            ->where('game_achievements.game_id', $filters['game_id'])
            ->where('game_achievements.class_id', $filters['class_id'])
            ->where('game_achievements.section_id', $filters['section_id'])
            ->order_by('game_achievements.awarded_at', 'desc')
            ->get()
            ->result_array();

        foreach ($rows as $index => $row) {
            $rows[$index]['student_name'] = $this->studentNameFromRow($row);
            $rows[$index]['rank'] = !empty($row['rank_position']) ? $row['rank_position'] : '';
        }

        if (!empty($rows)) {
            return $rows;
        }

        $derived = $this->deriveAchievementRowsFromScores($filters, null);
        foreach ($derived as $index => $row) {
            $derived[$index]['student_name'] = $this->studentNameFromRow($row);
            $derived[$index]['rank'] = !empty($row['rank_position']) ? $row['rank_position'] : '';
        }

        return $derived;
    }

    private function getGameReportAttempts($filters)
    {
        if (!$this->tablesReady(array('game_attempts', 'student_session', 'students'))) {
            return array();
        }

        $session_id = $this->filterSession($filters);
        $rows = $this->db->select('game_attempts.*, students.admission_no, students.firstname, students.middlename, students.lastname')
            ->from('game_attempts')
            ->join('student_session', 'student_session.id = game_attempts.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->where('game_attempts.session_id', $session_id)
            ->where('game_attempts.game_id', $filters['game_id'])
            ->where('student_session.class_id', $filters['class_id'])
            ->where('student_session.section_id', $filters['section_id'])
            ->order_by('game_attempts.submitted_at', 'desc')
            ->order_by('game_attempts.id', 'desc')
            ->get()
            ->result_array();

        foreach ($rows as $index => $row) {
            $rows[$index]['student_name'] = $this->studentNameFromRow($row);
        }

        return $rows;
    }

    public function getGameStudentResult($game_id, $student_session_id)
    {
        if (!$this->tablesReady(array('game_attempts', 'games', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $game = $this->getGame($game_id);
        if (empty($game)) {
            return array();
        }

        $student = $this->db->select('student_session.id as student_session_id, student_session.class_id, student_session.section_id, students.admission_no, students.firstname, students.middlename, students.lastname, students.father_name, classes.class, sections.section')
            ->from('student_session')
            ->join('students', 'students.id = student_session.student_id')
            ->join('classes', 'classes.id = student_session.class_id')
            ->join('sections', 'sections.id = student_session.section_id')
            ->where('student_session.id', (int) $student_session_id)
            ->get()
            ->row_array();

        if (empty($student)) {
            return array();
        }

        $attempt_rows = $this->db->select('game_attempts.*, game_challenges.title as challenge_title, game_challenges.instructions as challenge_instructions, game_challenges.publish_result, game_challenges.score_policy')
            ->from('game_attempts')
            ->join('game_challenges', 'game_challenges.id = game_attempts.challenge_id', 'left')
            ->where('game_attempts.game_id', $game_id)
            ->where('game_attempts.student_session_id', (int) $student_session_id)
            ->where('game_attempts.session_id', $game['session_id'])
            ->order_by('game_attempts.attempt_no', 'desc')
            ->order_by('game_attempts.id', 'desc')
            ->get()
            ->result_array();

        $score_rows = $this->db->where(array(
            'game_id'            => $game_id,
            'student_session_id' => (int) $student_session_id,
            'session_id'         => $game['session_id'],
        ))->order_by('created_at', 'desc')->get('game_scores')->result_array();
        $score_map = array();
        foreach ($score_rows as $score_row) {
            if (!empty($score_row['attempt_id'])) {
                $score_map[(int) $score_row['attempt_id']] = $score_row;
            }
        }

        $this->load->library('gameengine_lib');
        $questions_cache = array();
        foreach ($attempt_rows as $index => $attempt) {
            $challenge_id = (int) $attempt['challenge_id'];
            if (!isset($questions_cache[$challenge_id])) {
                $challenge = $this->getChallenge($challenge_id);
                $challenge['questions'] = $this->listQuestions($game_id, true);
                $questions_cache[$challenge_id] = $challenge;
            }

            $answer_rows = $this->getAttemptAnswerRows((int) $attempt['id']);

            $review = $this->gameengine_lib->buildAttemptReview(
                $questions_cache[$challenge_id],
                !empty($attempt['raw_result_json']) ? json_decode($attempt['raw_result_json'], true) : array(),
                $answer_rows
            );

            $attempt_rows[$index]['review'] = $review;
            $attempt_rows[$index]['answer_rows'] = $answer_rows;
            $attempt_rows[$index]['score_row'] = isset($score_map[(int) $attempt['id']]) ? $score_map[(int) $attempt['id']] : array();
            $attempt_rows[$index]['has_pending_descriptive'] = !empty($review['pending_manual_count']) ? 1 : 0;
        }

        $overall_summary = array(
            'attempts_count'      => count($attempt_rows),
            'completed_attempts'  => 0,
            'best_percentage'     => null,
            'average_percentage'  => null,
            'best_score'          => null,
            'best_points'         => null,
        );
        $percentage_total = 0;
        foreach ($attempt_rows as $attempt) {
            if (!isset($attempt['percentage']) || $attempt['percentage'] === null || $attempt['percentage'] === '') {
                continue;
            }
            $overall_summary['completed_attempts']++;
            $percentage = (float) $attempt['percentage'];
            $percentage_total += $percentage;
            if ($overall_summary['best_percentage'] === null || $percentage > $overall_summary['best_percentage']) {
                $overall_summary['best_percentage'] = $percentage;
                $overall_summary['best_score'] = isset($attempt['score']) ? (float) $attempt['score'] : null;
                $overall_summary['best_points'] = isset($attempt['review']['points']) ? (float) $attempt['review']['points'] : (isset($attempt['score']) ? (float) $attempt['score'] : null);
            }
        }
        if ($overall_summary['completed_attempts'] > 0) {
            $overall_summary['average_percentage'] = round($percentage_total / $overall_summary['completed_attempts'], 2);
            $overall_summary['best_percentage'] = round((float) $overall_summary['best_percentage'], 2);
            if ($overall_summary['best_score'] !== null) {
                $overall_summary['best_score'] = round((float) $overall_summary['best_score'], 2);
            }
            if ($overall_summary['best_points'] !== null) {
                $overall_summary['best_points'] = round((float) $overall_summary['best_points'], 2);
            }
        }

        return array(
            'game'       => $game,
            'student'    => $student,
            'attempts'   => $attempt_rows,
            'scores'     => $score_rows,
            'overall_summary' => $overall_summary,
            'participant' => $this->getParticipant($game_id, $student_session_id),
        );
    }

    public function getDescriptiveEvaluationRows($game_id, $filters = array(), $limit = null, $offset = null)
    {
        if (!$this->tablesReady(array('game_attempt_answers', 'game_attempts', 'game_questions', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $this->buildDescriptiveEvaluationQuery($game_id, $filters);
        $this->db->order_by('game_attempt_answers.evaluation_status', 'asc');
        $this->db->order_by('game_attempt_answers.id', 'desc');
        if ($limit !== null) {
            $this->db->limit((int) $limit, max(0, (int) $offset));
        }

        return $this->safeResultArray();
    }

    public function countDescriptiveEvaluationRows($game_id, $filters = array())
    {
        if (!$this->tablesReady(array('game_attempt_answers', 'game_attempts', 'game_questions', 'student_session', 'students', 'classes', 'sections'))) {
            return 0;
        }

        $this->buildDescriptiveEvaluationQuery($game_id, $filters, false);
        return (int) $this->db->count_all_results();
    }

    private function buildDescriptiveEvaluationQuery($game_id, $filters = array(), $select_fields = true)
    {
        if ($select_fields) {
            $this->db->select('game_attempt_answers.*, game_attempts.attempt_no, game_attempts.started_at, game_attempts.submitted_at, game_attempts.status as attempt_status, game_questions.question_text, game_questions.points as question_points, student_session.class_id, student_session.section_id, students.admission_no, students.firstname, students.middlename, students.lastname, classes.class, sections.section');
        }

        $this->db->from('game_attempt_answers')
            ->join('game_attempts', 'game_attempts.id = game_attempt_answers.attempt_id')
            ->join('game_questions', 'game_questions.id = game_attempt_answers.question_id')
            ->join('student_session', 'student_session.id = game_attempt_answers.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->join('classes', 'classes.id = student_session.class_id')
            ->join('sections', 'sections.id = student_session.section_id')
            ->where('game_attempt_answers.game_id', (int) $game_id)
            ->where('game_attempt_answers.question_type', 'descriptive');

        if (!empty($filters['question_id'])) {
            $this->db->where('game_attempt_answers.question_id', (int) $filters['question_id']);
        }
        if (!empty($filters['class_id'])) {
            $this->db->where('student_session.class_id', (int) $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $this->db->where('student_session.section_id', (int) $filters['section_id']);
        }
        if (!empty($filters['evaluation_status']) && in_array($filters['evaluation_status'], array('pending', 'evaluated'), true)) {
            $this->db->where('game_attempt_answers.evaluation_status', $filters['evaluation_status']);
        }
    }

    public function getStudentPublishedAttemptReviews($current_class, $game_id)
    {
        $result = $this->getGameStudentResult($game_id, $current_class['student_session_id']);
        if (empty($result['attempts'])) {
            return array();
        }

        $visible = array();
        foreach ((array) $result['attempts'] as $attempt) {
            $score_row = !empty($attempt['score_row']) ? $attempt['score_row'] : array();
            $is_visible = !empty($score_row['is_published']) || (!empty($attempt['publish_result']) && !empty($attempt['submitted_at']));
            if (!$is_visible) {
                continue;
            }

            $visible[] = $attempt;
        }

        return $visible;
    }

    private function countReportStatus($rows, $status)
    {
        $count = 0;
        foreach ($rows as $row) {
            if (isset($row['status']) && $row['status'] === $status) {
                $count++;
            }
        }

        return $count;
    }

    private function gameRuntimeStatus($game)
    {
        $now        = strtotime(date('Y-m-d H:i:s'));
        $start_time = !empty($game['challenge_start_at']) ? strtotime($game['challenge_start_at']) : (!empty($game['start_date']) ? strtotime($game['start_date'] . ' 00:00:00') : null);
        $end_time   = !empty($game['challenge_end_at']) ? strtotime($game['challenge_end_at']) : (!empty($game['end_date']) ? strtotime($game['end_date'] . ' 23:59:59') : null);

        if (!empty($start_time) && $start_time > $now) {
            return 'upcoming';
        }
        if (!empty($end_time) && $end_time < $now) {
            return 'ended';
        }

        return 'active';
    }

    private function buildChallengeAccessState($challenge, $game, $student_session, $participant)
    {
        $runtime_status = $this->gameRuntimeStatus(array(
            'challenge_start_at' => $challenge['start_at'],
            'challenge_end_at'   => $challenge['end_at'],
            'start_date'         => $game['start_date'],
            'end_date'           => $game['end_date'],
        ));

        if ($runtime_status === 'upcoming') {
            return array(
                'allowed'              => false,
                'status'               => 'upcoming',
                'message'              => !empty($challenge['start_at']) ? 'This game will open at ' . $challenge['start_at'] . '.' : 'This game will open at the scheduled time.',
                'attempts_used'        => 0,
                'attempts_allowed'     => max(1, (int) $challenge['max_attempts']),
                'attempts_remaining'   => max(1, (int) $challenge['max_attempts']),
                'time_window_seconds'  => $this->remainingWindowSeconds($challenge, $game),
            );
        }

        if ($runtime_status === 'ended') {
            return array(
                'allowed'              => false,
                'status'               => 'ended',
                'message'              => 'This game is closed.',
                'attempts_used'        => 0,
                'attempts_allowed'     => max(1, (int) $challenge['max_attempts']),
                'attempts_remaining'   => 0,
                'time_window_seconds'  => 0,
            );
        }

        $attempts_allowed = max(1, (int) $challenge['max_attempts']);
        $attempts_used = 0;
        $open_attempt = array();
        if ($this->db->table_exists('game_attempts')) {
            $attempts_used = $this->countChallengeAttempts($challenge['id'], $student_session['id'], $challenge['session_id']);
            $open_attempt = $this->getOpenAttempt($challenge['id'], $student_session['id']);
        }
        $attempts_remaining = max(0, $attempts_allowed - $attempts_used);

        if (!empty($open_attempt)) {
            if (!empty($challenge['time_limit_seconds']) && !empty($open_attempt['started_at'])) {
                $elapsed = strtotime(date('Y-m-d H:i:s')) - strtotime($open_attempt['started_at']);
                if ($elapsed >= (int) $challenge['time_limit_seconds']) {
                    return array(
                        'allowed'              => false,
                        'status'               => 'time_expired',
                        'message'              => 'This attempt has already reached its time limit.',
                        'attempts_used'        => $attempts_used,
                        'attempts_allowed'     => $attempts_allowed,
                        'attempts_remaining'   => $attempts_remaining,
                        'time_window_seconds'  => 0,
                        'active_attempt_id'    => (int) $open_attempt['id'],
                        'has_open_attempt'     => 1,
                    );
                }
            }

            return array(
                'allowed'              => true,
                'status'               => 'active',
                'message'              => 'Resume your current attempt.',
                'attempts_used'        => $attempts_used,
                'attempts_allowed'     => $attempts_allowed,
                'attempts_remaining'   => $attempts_remaining,
                'time_window_seconds'  => $this->remainingWindowSeconds($challenge, $game),
                'active_attempt_id'    => (int) $open_attempt['id'],
                'has_open_attempt'     => 1,
            );
        }

        if ($attempts_remaining <= 0) {
            return array(
                'allowed'              => false,
                'status'               => 'attempts_exhausted',
                'message'              => 'You have already used all allowed attempts for this game.',
                'attempts_used'        => $attempts_used,
                'attempts_allowed'     => $attempts_allowed,
                'attempts_remaining'   => 0,
                'time_window_seconds'  => $this->remainingWindowSeconds($challenge, $game),
                'active_attempt_id'    => 0,
                'has_open_attempt'     => 0,
            );
        }

        return array(
            'allowed'              => true,
            'status'               => 'active',
            'message'              => '',
            'attempts_used'        => $attempts_used,
            'attempts_allowed'     => $attempts_allowed,
            'attempts_remaining'   => $attempts_remaining,
            'time_window_seconds'  => $this->remainingWindowSeconds($challenge, $game),
            'active_attempt_id'    => 0,
            'has_open_attempt'     => 0,
        );
    }

    private function remainingWindowSeconds($challenge, $game)
    {
        $end_value = !empty($challenge['end_at']) ? $challenge['end_at'] : (!empty($game['end_date']) ? $game['end_date'] . ' 23:59:59' : null);
        if (empty($end_value)) {
            return 0;
        }

        $seconds = strtotime($end_value) - strtotime(date('Y-m-d H:i:s'));
        return $seconds > 0 ? (int) $seconds : 0;
    }

    private function getGameTopPreview($session_id, $game_id, $class_id, $section_id, $limit = 3)
    {
        $rows = $this->getLeaderboard(array(
            'session_id' => $session_id,
            'game_id'    => $game_id,
            'class_id'   => $class_id,
            'section_id' => $section_id,
        ));

        return array_slice($rows, 0, max(1, (int) $limit));
    }

    private function deriveAchievementRowsFromScores($filters = array(), $teacher_sections = null)
    {
        if (!$this->tablesReady(array('game_scores', 'games', 'game_challenges', 'student_session', 'students', 'classes', 'sections'))) {
            return array();
        }

        $this->db->select('game_scores.id, game_scores.session_id, game_scores.game_id, game_scores.challenge_id, game_scores.student_session_id, game_scores.class_id, game_scores.section_id, game_scores.points, game_scores.published_at as awarded_at, games.title as game_title, game_challenges.title as challenge_title, students.admission_no, students.firstname, students.middlename, students.lastname, classes.class, sections.section')
            ->from('game_scores')
            ->join('games', 'games.id = game_scores.game_id', 'left')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->join('student_session', 'student_session.id = game_scores.student_session_id')
            ->join('students', 'students.id = student_session.student_id')
            ->join('classes', 'classes.id = game_scores.class_id')
            ->join('sections', 'sections.id = game_scores.section_id')
            ->where('game_scores.session_id', $this->filterSession($filters))
            ->where('game_scores.is_published', 1)
            ->order_by('game_scores.points', 'desc')
            ->order_by('game_scores.id', 'desc');

        if (!empty($filters['student_session_id'])) {
            $this->db->where('game_scores.student_session_id', $filters['student_session_id']);
        }
        if (!empty($filters['game_id'])) {
            $this->db->where('game_scores.game_id', $filters['game_id']);
        }
        if (!empty($filters['class_id'])) {
            $this->db->where('game_scores.class_id', $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $this->db->where('game_scores.section_id', $filters['section_id']);
        }

        $this->applyTeacherClassSectionRowsFilter('game_scores', $teacher_sections);
        $rows = $this->safeResultArray();
        foreach ($rows as $index => $row) {
            $total_points = isset($row['session_id'], $row['student_session_id'])
                ? $this->getStudentSessionTotalPoints($row['session_id'], $row['student_session_id'])
                : 0;
            $level = $this->calculateLevel($total_points);
            $rows[$index]['achievement_type'] = 'score_milestone';
            $rows[$index]['title']            = 'Completed: ' . $row['game_title'];
            $rows[$index]['description']      = 'Generated from published game score.';
            $rows[$index]['badge_icon']       = $level['rank_title'];
            $rows[$index]['badge_icon_class'] = $level['rank_icon'];
            $rows[$index]['level_label']      = $level['level_label'];
            $rows[$index]['rank_title']       = $level['rank_title'];
            $rows[$index]['rank_position']    = null;
            $rows[$index]['is_published']     = 1;
            $rows[$index]['derived']          = 1;
        }

        return $rows;
    }

    private function deriveStudentAchievementsFromScores($current_class)
    {
        $rows = $this->deriveAchievementRowsFromScores(array(
            'session_id'         => $this->current_sessionFromCurrentClass($current_class),
            'student_session_id' => $current_class['student_session_id'],
        ), null);

        return $rows;
    }

    private function answerProvided($answer)
    {
        if (is_array($answer)) {
            foreach ($answer as $value) {
                if ($this->answerProvided($value)) {
                    return true;
                }
            }
            return false;
        }

        if (is_bool($answer)) {
            return true;
        }

        return trim((string) $answer) !== '';
    }

    private function stringAnswerValue($question_type, $answer)
    {
        if ($question_type === 'descriptive') {
            $descriptive = $this->decodeDescriptiveAnswer($answer);
            return trim((string) $descriptive['text']);
        }

        if (is_array($answer)) {
            if ($question_type === 'matching') {
                $pairs = array();
                foreach ($answer as $pair) {
                    $pairs[] = trim((string) (isset($pair['left']) ? $pair['left'] : '')) . ' => ' . trim((string) (isset($pair['right']) ? $pair['right'] : ''));
                }
                return implode("\n", array_filter($pairs));
            }

            $values = array_map(function ($item) {
                return is_scalar($item) ? (string) $item : json_encode($item);
            }, $answer);
            return implode("\n", array_filter($values, 'strlen'));
        }

        return trim((string) $answer);
    }

    private function jsonAnswerValue($answer)
    {
        if ($answer === null || $answer === '') {
            return null;
        }

        if (is_array($answer) || is_object($answer)) {
            return json_encode($answer);
        }

        return json_encode(array('value' => (string) $answer));
    }

    private function decodeDescriptiveAnswer($answer)
    {
        $data = array(
            'text'       => '',
            'attachment' => array(),
        );

        if (is_string($answer)) {
            $decoded = json_decode($answer, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $answer = $decoded;
            } else {
                $data['text'] = trim($answer);
                return $data;
            }
        }

        if (is_array($answer)) {
            if (isset($answer['value']) && !isset($answer['text'])) {
                $data['text'] = trim((string) $answer['value']);
            } else {
                $data['text'] = trim((string) (isset($answer['text']) ? $answer['text'] : ''));
            }
            $attachment = isset($answer['attachment']) && is_array($answer['attachment']) ? $answer['attachment'] : array();
            $data['attachment'] = !empty($attachment['path']) ? $attachment : array();
            return $data;
        }

        $data['text'] = trim((string) $answer);
        return $data;
    }

    private function attemptAnswerAttachment($answer_row)
    {
        if (empty($answer_row) || empty($answer_row['answer_json'])) {
            return array();
        }

        $decoded = $this->decodeDescriptiveAnswer($answer_row['answer_json']);
        return !empty($decoded['attachment']) ? $decoded['attachment'] : array();
    }

    private function deleteAnswerAttachmentPath($path)
    {
        $relative = trim((string) $path);
        if ($relative === '') {
            return;
        }

        $absolute = FCPATH . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $relative);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    private function deleteAttemptAnswerAttachments($attempt_id)
    {
        if (!$this->db->table_exists('game_attempt_answers')) {
            return;
        }

        $rows = $this->db->select('answer_json')
            ->from('game_attempt_answers')
            ->where('attempt_id', (int) $attempt_id)
            ->get()
            ->result_array();

        foreach ($rows as $row) {
            $attachment = $this->attemptAnswerAttachment($row);
            if (!empty($attachment['path'])) {
                $this->deleteAnswerAttachmentPath($attachment['path']);
            }
        }
    }

    private function saveRecord($table, $data, $label)
    {
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->trans_start();
        $this->db->trans_strict(false);

        if (isset($data['id']) && (int) $data['id'] > 0) {
            $id = $data['id'];
            $this->db->where('id', $id)->update($table, $data);
            $message = UPDATE_RECORD_CONSTANT . ' On ' . $label . ' id ' . $id;
            $action  = 'Update';
        } else {
            $this->db->insert($table, $data);
            $id      = $this->db->insert_id();
            $message = INSERT_RECORD_CONSTANT . ' On ' . $label . ' id ' . $id;
            $action  = 'Insert';
        }

        $this->log($message, $id, $action);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return $id;
    }

    private function purgeStudentGameData($game_id, $student_session_id, $participant_row = array())
    {
        if (empty($game_id) || empty($student_session_id)) {
            return false;
        }

        $game = $this->getGame($game_id);
        if (empty($game)) {
            return false;
        }

        $this->db->trans_start();
        $this->db->trans_strict(false);

        if ($this->db->table_exists('game_scores')) {
            $this->db->where('game_id', (int) $game_id)
                ->where('student_session_id', (int) $student_session_id)
                ->delete('game_scores');
        }

        if ($this->db->table_exists('game_attempts') && $this->db->table_exists('game_attempt_answers')) {
            $attempt_ids = $this->db->select('id')
                ->from('game_attempts')
                ->where('game_id', (int) $game_id)
                ->where('student_session_id', (int) $student_session_id)
                ->get()
                ->result_array();
            foreach ($attempt_ids as $attempt_row) {
                $this->deleteAttemptAnswerAttachments((int) $attempt_row['id']);
            }
            if (!empty($attempt_ids)) {
                $this->db->where('game_id', (int) $game_id)
                    ->where('student_session_id', (int) $student_session_id)
                    ->delete('game_attempt_answers');
            }
        }

        if ($this->db->table_exists('game_attempts')) {
            $this->db->where('game_id', (int) $game_id)
                ->where('student_session_id', (int) $student_session_id)
                ->delete('game_attempts');
        }

        if ($this->db->table_exists('game_achievements')) {
            $this->db->where('game_id', (int) $game_id)
                ->where('student_session_id', (int) $student_session_id)
                ->delete('game_achievements');
        }

        if ($this->db->table_exists('game_leaderboard_cache')) {
            $this->db->where('game_id', (int) $game_id)
                ->where('student_session_id', (int) $student_session_id)
                ->delete('game_leaderboard_cache');
        }

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $class_id   = !empty($participant_row['class_id']) ? (int) $participant_row['class_id'] : null;
        $section_id = !empty($participant_row['section_id']) ? (int) $participant_row['section_id'] : null;
        $this->rebuildLeaderboard(array(
            'session_id' => $game['session_id'],
            'game_id'    => $game_id,
            'class_id'   => $class_id,
            'section_id' => $section_id,
        ));

        return true;
    }

    private function deleteRecord($table, $id, $label)
    {
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->trans_start();
        $this->db->trans_strict(false);
        $this->db->where('id', $id)->delete($table);
        $this->log(DELETE_RECORD_CONSTANT . ' On ' . $label . ' id ' . $id, $id, 'Delete');
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return true;
    }

    private function filterSession($filters)
    {
        return !empty($filters['session_id']) ? $filters['session_id'] : $this->current_session;
    }

    private function applyCommonGameFilters($filters, $table)
    {
        if (!empty($filters['game_id'])) {
            $this->db->where($table . '.id', $filters['game_id']);
        }
        if (!empty($filters['status'])) {
            $this->db->where($table . '.status', $filters['status']);
        }
        if (!empty($filters['class_id'])) {
            $this->db->where('game_class_sections.class_id', $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $this->db->where('game_class_sections.section_id', $filters['section_id']);
        }
    }

    private function applyParticipantFilters($filters)
    {
        if (!empty($filters['game_id'])) {
            $this->db->where('game_participants.game_id', $filters['game_id']);
        }
        if (!empty($filters['class_id'])) {
            $this->db->where('game_participants.class_id', $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $this->db->where('game_participants.section_id', $filters['section_id']);
        }
        if (!empty($filters['student_session_id'])) {
            $this->db->where('game_participants.student_session_id', $filters['student_session_id']);
        }
    }

    private function applyScoreFilters($filters)
    {
        if (!empty($filters['game_id'])) {
            $this->db->where('game_scores.game_id', $filters['game_id']);
        }
        if (!empty($filters['challenge_id'])) {
            $this->db->where('game_scores.challenge_id', $filters['challenge_id']);
        }
        if (!empty($filters['class_id'])) {
            $this->db->where('game_scores.class_id', $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $this->db->where('game_scores.section_id', $filters['section_id']);
        }
        if (!empty($filters['student_session_id'])) {
            $this->db->where('game_scores.student_session_id', $filters['student_session_id']);
        }
    }

    private function leaderboardScopeKey($session_id, $game_id, $challenge_id = null, $class_id = null, $section_id = null)
    {
        return implode(':', array(
            'session',
            (int) $session_id,
            'game',
            (int) $game_id,
            'challenge',
            empty($challenge_id) ? 0 : (int) $challenge_id,
            'class',
            empty($class_id) ? 0 : (int) $class_id,
            'section',
            empty($section_id) ? 0 : (int) $section_id,
        ));
    }

    private function buildLeaderboardRows($score_rows)
    {
        $student_challenges = array();

        foreach ($score_rows as $row) {
            $student_id   = $row['student_session_id'];
            $challenge_id = empty($row['challenge_id']) ? 0 : $row['challenge_id'];
            if (!isset($student_challenges[$student_id])) {
                $student_challenges[$student_id] = array();
            }
            if (!isset($student_challenges[$student_id][$challenge_id])) {
                $student_challenges[$student_id][$challenge_id] = array();
            }
            $student_challenges[$student_id][$challenge_id][] = $row;
        }

        $rows = array();
        foreach ($student_challenges as $student_session_id => $challenge_groups) {
            $score      = 0;
            $points     = 0;
            $percentage = 0;
            $count      = 0;

            foreach ($challenge_groups as $attempts) {
                $canonical = $this->canonicalScoreRow($attempts);
                if ($canonical === null) {
                    continue;
                }
                $score += (float) $canonical['score'];
                $points += (float) $canonical['points'];
                $percentage += (float) $canonical['percentage'];
                $count++;
            }

            $rows[] = array(
                'student_session_id' => $student_session_id,
                'score'              => round($score, 2),
                'points'             => round($points, 2),
                'percentage'         => $count > 0 ? round($percentage / $count, 2) : null,
            );
        }

        usort($rows, function ($a, $b) {
            if ((float) $a['points'] === (float) $b['points']) {
                if ((float) $a['score'] === (float) $b['score']) {
                    return (float) $b['percentage'] <=> (float) $a['percentage'];
                }
                return (float) $b['score'] <=> (float) $a['score'];
            }
            return (float) $b['points'] <=> (float) $a['points'];
        });

        return $rows;
    }

    private function canonicalScoreRow($attempts)
    {
        if (empty($attempts)) {
            return null;
        }

        $policy = !empty($attempts[0]['score_policy']) ? $attempts[0]['score_policy'] : 'best_attempt';

        if ($policy === 'latest_attempt') {
            return end($attempts);
        }

        if ($policy === 'sum_attempts' || $policy === 'average_attempts') {
            $score      = 0;
            $max_score  = 0;
            $points     = 0;
            $percentage = 0;
            $count      = 0;

            foreach ($attempts as $attempt) {
                $score += (float) $attempt['score'];
                $max_score += (float) $attempt['max_score'];
                $points += (float) $attempt['points'];
                $percentage += (float) $attempt['percentage'];
                $count++;
            }

            if ($policy === 'average_attempts' && $count > 0) {
                $score = $score / $count;
                $max_score = $max_score / $count;
                $points = $points / $count;
                $percentage = $percentage / $count;
            }

            return array(
                'score'      => $score,
                'max_score'  => $max_score,
                'points'     => $points,
                'percentage' => $percentage,
            );
        }

        $best = null;
        foreach ($attempts as $attempt) {
            if ($best === null || (float) $attempt['points'] > (float) $best['points']) {
                $best = $attempt;
            }
        }

        return $best;
    }

    private function appendLevelData($rows, $session_id)
    {
        if (empty($rows)) {
            return array();
        }

        $student_session_ids = array();
        foreach ($rows as $row) {
            if (!empty($row['student_session_id'])) {
                $student_session_ids[] = (int) $row['student_session_id'];
            }
        }

        $totals = $this->getStudentSessionTotalPointsMap($session_id, $student_session_ids);
        foreach ($rows as $index => $row) {
            $student_session_id = !empty($row['student_session_id']) ? (int) $row['student_session_id'] : 0;
            $total_points       = isset($totals[$student_session_id]) ? $totals[$student_session_id] : 0;
            $level              = $this->calculateLevel($total_points);

            $rows[$index]['student_name']      = $this->studentNameFromRow($row);
            $rows[$index]['total_points']      = $total_points;
            $rows[$index]['level']             = $level['level'];
            $rows[$index]['level_label']       = $level['level_label'];
            $rows[$index]['level_number_label']= $level['level_number_label'];
            $rows[$index]['level_tier']        = $level['level_tier'];
            $rows[$index]['rank_title']        = $level['rank_title'];
            $rows[$index]['rank_icon']         = $level['rank_icon'];
            $rows[$index]['next_level']        = $level['next_level'];
            $rows[$index]['next_rank_title']   = $level['next_rank_title'];
            $rows[$index]['points_to_next']    = $level['points_to_next'];
            $rows[$index]['progress_percent']  = $level['progress_percent'];
            $rows[$index]['progress_label']    = $level['progress_label'];
            $rows[$index]['level_badge']       = $level['rank_title'];
            $rows[$index]['level_progress']    = $level['progress_percent'];
        }

        return $rows;
    }

    private function getStudentSessionTotalPoints($session_id, $student_session_id)
    {
        if (empty($student_session_id)) {
            return 0;
        }

        $totals = $this->getStudentSessionTotalPointsMap($session_id, array($student_session_id));
        return isset($totals[$student_session_id]) ? $totals[$student_session_id] : 0;
    }

    private function getStudentSessionTotalPointsMap($session_id, $student_session_ids = array())
    {
        if (!$this->db->table_exists('game_scores')) {
            return array();
        }

        $sql = 'SELECT score_by_game.student_session_id, COALESCE(SUM(score_by_game.best_points), 0) as total_points
                FROM (
                    SELECT student_session_id, game_id, MAX(points) as best_points
                    FROM game_scores
                    WHERE session_id = ?';
        $params = array($session_id);

        if (!empty($student_session_ids)) {
            $student_session_ids = array_values(array_unique(array_map('intval', $student_session_ids)));
            $sql .= ' AND student_session_id IN (' . implode(',', array_fill(0, count($student_session_ids), '?')) . ')';
            $params = array_merge($params, $student_session_ids);
        }

        $sql .= ' GROUP BY student_session_id, game_id
                ) score_by_game
                GROUP BY score_by_game.student_session_id';

        $rows   = $this->db->query($sql, $params)->result_array();
        $totals = array();
        foreach ($rows as $row) {
            $totals[(int) $row['student_session_id']] = (float) $row['total_points'];
        }

        return $totals;
    }

    private function getStudentClassLevelRank($session_id, $class_id, $section_id, $student_session_id)
    {
        $rows = $this->getClassLevelRows($session_id, $class_id, $section_id, 0);
        $rank = null;
        foreach ($rows as $row) {
            if ((int) $row['student_session_id'] === (int) $student_session_id) {
                $rank = (int) $row['rank_position'];
                break;
            }
        }

        return array(
            'rank' => $rank,
            'size' => count($rows),
        );
    }

    private function getClassLevelRows($session_id, $class_id, $section_id, $limit = 0)
    {
        if (!$this->tablesReady(array('student_session', 'students', 'game_scores'))) {
            return array();
        }

        $sql = 'SELECT student_session.id as student_session_id, students.admission_no, students.firstname, students.middlename, students.lastname, COALESCE(SUM(score_by_game.best_points), 0) as total_points
                FROM student_session
                INNER JOIN students ON students.id = student_session.student_id
                LEFT JOIN (
                    SELECT student_session_id, session_id, game_id, MAX(points) as best_points
                    FROM game_scores
                    GROUP BY student_session_id, session_id, game_id
                ) score_by_game ON score_by_game.student_session_id = student_session.id
                    AND score_by_game.session_id = student_session.session_id
                WHERE student_session.session_id = ?
                    AND student_session.class_id = ?
                    AND student_session.section_id = ?
                    AND students.is_active = ?
                GROUP BY student_session.id, students.admission_no, students.firstname, students.middlename, students.lastname
                ORDER BY total_points DESC, student_session.id ASC';

        if ((int) $limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $rows = $this->db->query($sql, array($session_id, $class_id, $section_id, 'yes'))->result_array();
        $rank = 1;
        foreach ($rows as $index => $row) {
            $rows[$index]['rank_position'] = $rank++;
            $rows[$index]['points']        = (float) $row['total_points'];
            $rows[$index]['score']         = (float) $row['total_points'];
        }

        return $rows;
    }

    private function studentNameFromRow($row)
    {
        $name = trim(implode(' ', array_filter(array(
            isset($row['firstname']) ? $row['firstname'] : '',
            isset($row['middlename']) ? $row['middlename'] : '',
            isset($row['lastname']) ? $row['lastname'] : '',
        ))));

        return $name !== '' ? $name : (isset($row['admission_no']) ? $row['admission_no'] : '');
    }

    private function levelTier($level)
    {
        if ($level >= 8) {
            return 'advanced';
        }

        if ($level >= 4) {
            return 'intermediate';
        }

        return 'basic';
    }

    private function current_sessionFromCurrentClass($current_class)
    {
        if (!empty($current_class['session_id'])) {
            return $current_class['session_id'];
        }

        if (empty($current_class['student_session_id']) || !$this->db->table_exists('student_session')) {
            return $this->current_session;
        }

        $student_session = $this->db->get_where('student_session', array('id' => $current_class['student_session_id']))->row_array();
        return !empty($student_session) ? $student_session['session_id'] : $this->current_session;
    }

    private function countTeacherScopedGames($session_id)
    {
        if (!$this->tablesReady(array('games', 'game_class_sections'))) {
            return 0;
        }

        $teacher_sections = $this->currentTeacherClassSections();

        $this->db->select('COUNT(DISTINCT games.id) as total')
            ->from('games')
            ->join('game_class_sections', 'game_class_sections.game_id = games.id', 'left')
            ->where('games.session_id', $session_id);
        $this->applyTeacherClassSectionRowsFilter('game_class_sections', $teacher_sections);
        $row = $this->safeRowArray();
        return !empty($row['total']) ? (int) $row['total'] : 0;
    }

    private function countTeacherScopedChallenges($session_id)
    {
        if (!$this->tablesReady(array('game_challenges', 'games', 'game_class_sections'))) {
            return 0;
        }

        $teacher_sections = $this->currentTeacherClassSections();

        $this->db->select('COUNT(DISTINCT game_challenges.id) as total')
            ->from('game_challenges')
            ->join('games', 'games.id = game_challenges.game_id')
            ->join('game_class_sections', 'game_class_sections.game_id = games.id', 'left')
            ->where('game_challenges.session_id', $session_id);
        $this->applyTeacherClassSectionRowsFilter('game_class_sections', $teacher_sections);
        $row = $this->safeRowArray();
        return !empty($row['total']) ? (int) $row['total'] : 0;
    }

    private function countTeacherScopedTable($table, $session_id)
    {
        if (!$this->db->table_exists($table)) {
            return 0;
        }

        $teacher_sections = $this->currentTeacherClassSections();

        $this->db->where('session_id', $session_id);
        $this->applyTeacherClassSectionRowsFilter($table, $teacher_sections);
        return (int) $this->db->count_all_results($table);
    }

    private function resolveCurrentSession()
    {
        $session_id = $this->setting_model->getCurrentSession();
        if (!empty($session_id)) {
            return $session_id;
        }

        if ($this->db->table_exists('sch_settings')) {
            $setting = $this->db->select('session_id')->from('sch_settings')->limit(1)->get()->row_array();
            if (!empty($setting['session_id'])) {
                return $setting['session_id'];
            }
        }

        return 0;
    }

    private function tablesReady($tables)
    {
        foreach ($tables as $table) {
            if (!$this->db->table_exists($table)) {
                log_message('error', 'Games module missing required table: ' . $table);
                return false;
            }
        }

        return true;
    }

    private function safeResultArray()
    {
        $query = $this->db->get();
        if ($query === false) {
            log_message('error', 'Games module query failed: ' . $this->db->last_query());
            return array();
        }

        return $query->result_array();
    }

    private function safeRowArray()
    {
        $query = $this->db->get();
        if ($query === false) {
            log_message('error', 'Games module query failed: ' . $this->db->last_query());
            return array();
        }

        $row = $query->row_array();
        return is_array($row) ? $row : array();
    }

    private function dedupeRowsById($rows)
    {
        $seen = array();
        $out  = array();

        foreach ($rows as $row) {
            if (!isset($row['id'])) {
                $out[] = $row;
                continue;
            }
            if (isset($seen[$row['id']])) {
                continue;
            }
            $seen[$row['id']] = true;
            $out[] = $row;
        }

        return $out;
    }

    protected function applyTeacherClassSectionFilter($tableAlias = 'student_session')
    {
        $this->applyTeacherClassSectionRowsFilter($tableAlias, $this->currentTeacherClassSections());
    }

    private function currentTeacherClassSections()
    {
        $userdata = $this->customlib->getUserData();
        if (empty($userdata) || empty($userdata['role_id']) || (int) $userdata['role_id'] !== 2) {
            return null;
        }

        if (!$this->teacherRestrictedModeEnabled()) {
            return null;
        }

        $staff_id = !empty($userdata['id']) ? (int) $userdata['id'] : 0;
        if (empty($staff_id)) {
            return array();
        }

        return $this->getStaffClassSections($staff_id, $this->current_session);
    }

    private function teacherRestrictedModeEnabled()
    {
        if ($this->teacher_restricted_mode_cache !== null) {
            return $this->teacher_restricted_mode_cache;
        }

        $userdata = $this->customlib->getUserData();
        if (!empty($userdata['class_teacher'])) {
            $flag = strtolower((string) $userdata['class_teacher']);
            if (in_array($flag, array('yes', 'no'), true)) {
                $this->teacher_restricted_mode_cache = ($flag === 'yes');
                return $this->teacher_restricted_mode_cache;
            }
        }

        if ($this->db->table_exists('sch_settings')) {
            $row = $this->db->select('class_teacher')->from('sch_settings')->limit(1)->get()->row_array();
            $this->teacher_restricted_mode_cache = !empty($row['class_teacher']) && strtolower((string) $row['class_teacher']) === 'yes';
            return $this->teacher_restricted_mode_cache;
        }

        $this->teacher_restricted_mode_cache = false;
        return false;
    }

    private function applyTeacherClassSectionRowsFilter($tableAlias, $class_sections)
    {
        if ($class_sections === null) {
            return;
        }

        if (empty($class_sections)) {
            $this->db->where('1 = 0', null, false);
            return;
        }

        $this->db->group_start();
        foreach ($class_sections as $class_section) {
            $this->db->or_group_start()
                ->where($tableAlias . '.class_id', $class_section['class_id'])
                ->where($tableAlias . '.section_id', $class_section['section_id'])
                ->group_end();
        }
        $this->db->group_end();
    }

    private function applyTeacherClassSectionCoalesceFilter($tableAlias, $studentSessionAlias, $class_sections)
    {
        if ($class_sections === null) {
            return;
        }

        if (empty($class_sections)) {
            $this->db->where('1 = 0', null, false);
            return;
        }

        $this->db->group_start();
        foreach ($class_sections as $class_section) {
            $this->db->or_group_start()
                ->where('COALESCE(' . $tableAlias . '.class_id, ' . $studentSessionAlias . '.class_id) = ' . (int) $class_section['class_id'], null, false)
                ->where('COALESCE(' . $tableAlias . '.section_id, ' . $studentSessionAlias . '.section_id) = ' . (int) $class_section['section_id'], null, false)
                ->group_end();
        }
        $this->db->group_end();
    }

    private function getStaffClassSections($staff_id, $session_id)
    {
        $sections = array();

        if ($this->db->table_exists('class_teacher')) {
            $rows = $this->db->query(
                'SELECT class_id, section_id FROM class_teacher WHERE staff_id = ? AND session_id = ?',
                array($staff_id, $session_id)
            )->result_array();

            foreach ($rows as $row) {
                $this->pushClassSection($sections, $row);
            }
        }

        if ($this->db->table_exists('subject_timetable')) {
            $rows = $this->db->query(
                'SELECT class_id, section_id FROM subject_timetable WHERE staff_id = ? AND session_id = ?',
                array($staff_id, $session_id)
            )->result_array();

            foreach ($rows as $row) {
                $this->pushClassSection($sections, $row);
            }
        }

        return array_values($sections);
    }

    private function pushClassSection(&$sections, $row)
    {
        if (empty($row['class_id']) || empty($row['section_id'])) {
            return;
        }

        $key = (int) $row['class_id'] . ':' . (int) $row['section_id'];
        $sections[$key] = array(
            'class_id'   => (int) $row['class_id'],
            'section_id' => (int) $row['section_id'],
        );
    }

    private function staffCanManageClassSection($staff_id, $class_id, $section_id, $session_id)
    {
        $class_teacher = $this->db->where(array(
            'staff_id'    => $staff_id,
            'class_id'    => $class_id,
            'section_id'  => $section_id,
            'session_id'  => $session_id,
        ))->get('class_teacher')->num_rows();

        if ($class_teacher > 0) {
            return true;
        }

        $subject_teacher = $this->db->where(array(
            'staff_id'    => $staff_id,
            'class_id'    => $class_id,
            'section_id'  => $section_id,
            'session_id'  => $session_id,
        ))->get('subject_timetable')->num_rows();

        return $subject_teacher > 0;
    }
}
