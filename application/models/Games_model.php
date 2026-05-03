<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Games_model extends MY_Model
{
    protected $current_session;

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

    public function calculateLevel($points)
    {
        $points     = max(0, (float) $points);
        $thresholds = $this->levelThresholds();
        $level      = 1;

        foreach ($thresholds as $candidate_level => $range) {
            if ($points >= $range['min']) {
                $level = $candidate_level;
            }
        }

        $range       = $thresholds[$level];
        $next_level  = $level < 10 ? $level + 1 : null;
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
            'level_label'       => 'Level ' . $level,
            'level_tier'        => $this->levelTier($level),
            'level_min_points'  => $range['min'],
            'level_max_points'  => $range['max'],
            'next_level'        => $next_level,
            'points_to_next'    => $points_next,
            'progress_percent'  => $progress,
            'progress_label'    => $next_level === null ? 'Level 10 reached' : 'Level ' . $level . ' to Level ' . $next_level,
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
        if (empty($userdata['role_id']) || (int) $userdata['role_id'] !== 2) {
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
        if (empty($userdata['role_id']) || (int) $userdata['role_id'] !== 2) {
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

        $this->db->select('games.*, game_types.name as game_type_name, classes.class, sections.section, staff.name as staff_name, staff.surname as staff_surname')
            ->from('games')
            ->where('games.session_id', $this->filterSession($filters))
            ->order_by('games.id', 'desc');

        $this->db->join('game_types', 'game_types.id = games.game_type_id', 'left')
            ->join('game_class_sections', 'game_class_sections.game_id = games.id', 'left')
            ->join('classes', 'classes.id = game_class_sections.class_id', 'left')
            ->join('sections', 'sections.id = game_class_sections.section_id', 'left')
            ->join('staff', 'staff.id = games.assigned_staff_id', 'left');

        $this->applyCommonGameFilters($filters, 'games');
        $this->applyTeacherClassSectionRowsFilter('game_class_sections', $teacher_sections);

        return $this->dedupeRowsById($this->safeResultArray());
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

            $exists = $this->db->where(array(
                'session_id'          => $game['session_id'],
                'game_id'             => $game_id,
                'student_session_id'  => $student_session_id,
            ))->get('game_participants')->num_rows();

            if ($exists > 0) {
                continue;
            }

            $class_section = $this->db->get_where('class_sections', array(
                'class_id'   => $session['class_id'],
                'section_id' => $session['section_id'],
            ))->row_array();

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
        ))->row_array();
    }

    public function studentCanAccessChallenge($challenge_id, $student_session_id)
    {
        $challenge = $this->getChallenge($challenge_id);
        if (empty($challenge) || (int) $challenge['is_active'] !== 1 || $challenge['status'] !== 'published') {
            return false;
        }

        $student_session = $this->db->get_where('student_session', array('id' => $student_session_id))->row_array();
        if (empty($student_session) || (int) $student_session['session_id'] !== (int) $challenge['session_id']) {
            return false;
        }

        $target = $this->db->where(array(
            'session_id' => $challenge['session_id'],
            'game_id'    => $challenge['game_id'],
            'class_id'   => $student_session['class_id'],
            'section_id' => $student_session['section_id'],
            'is_active'  => 1,
        ))->get('game_class_sections')->num_rows();

        return $target > 0;
    }

    public function submitAttempt($challenge_id, $student_session_id, $raw_result, $request_meta = array())
    {
        if (!$this->studentCanAccessChallenge($challenge_id, $student_session_id)) {
            return false;
        }

        $challenge = $this->getChallenge($challenge_id);
        $challenge['questions'] = $this->listQuestions($challenge['game_id'], true);
        $participant = $this->getParticipant($challenge['game_id'], $student_session_id);

        if (empty($participant)) {
            $this->assignStudentSessions($challenge['game_id'], array($student_session_id));
            $participant = $this->getParticipant($challenge['game_id'], $student_session_id);
        }

        $attempt_count = $this->db->where(array(
            'participant_id' => $participant['id'],
            'challenge_id'   => $challenge_id,
        ))->get('game_attempts')->num_rows();

        $this->load->library('gameengine_lib');
        $started_at   = isset($request_meta['started_at']) ? $request_meta['started_at'] : date('Y-m-d H:i:s');
        $submitted_at = date('Y-m-d H:i:s');
        $validation   = $this->gameengine_lib->validateAttempt(
            $challenge,
            $attempt_count,
            $started_at,
            $submitted_at,
            isset($request_meta['duration_seconds']) ? $request_meta['duration_seconds'] : null
        );

        if (!$validation['valid']) {
            return false;
        }

        $score = $this->gameengine_lib->calculateAttemptScore($challenge, $raw_result);

        $attempt = array(
            'session_id'         => $challenge['session_id'],
            'game_id'            => $challenge['game_id'],
            'challenge_id'       => $challenge_id,
            'participant_id'     => $participant['id'],
            'student_session_id' => $student_session_id,
            'attempt_no'         => $attempt_count + 1,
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
        $this->db->insert('game_attempts', $attempt);
        $attempt_id = $this->db->insert_id();
        $score_id = $this->upsertScoreFromAttempt($attempt_id, $score);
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

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return $attempt_id;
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
            'score_source'       => 'auto',
            'result_status'      => $publish ? 'published' : 'submitted',
            'is_published'       => $publish ? 1 : 0,
            'published_at'       => $publish ? date('Y-m-d H:i:s') : null,
        );

        $existing = $this->db->get_where('game_scores', array('attempt_id' => $attempt_id))->row_array();
        if (!empty($existing)) {
            $data['id'] = $existing['id'];
        }

        return $this->saveRecord('game_scores', $data, 'game score');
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
            ->where('game_scores.is_published', 1);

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
            ->where('games.status', 'published');

        $this->db->group_start()
            ->group_start()
                ->where('game_class_sections.class_id', $class_id)
                ->where('game_class_sections.section_id', $section_id)
            ->group_end()
            ->or_where('student_participant.id IS NOT NULL', null, false)
        ->group_end();

        if (!empty($filters['game_id'])) {
            $this->db->where('games.id', (int) $filters['game_id']);
        }
        if (!empty($filters['game_type_id'])) {
            $this->db->where('games.game_type_id', (int) $filters['game_type_id']);
        }
        if (!empty($filters['difficulty'])) {
            $this->db->where('games.difficulty', $filters['difficulty']);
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
        $game['leaderboard'] = $this->getLeaderboard(array(
            'session_id' => $this->current_sessionFromCurrentClass($current_class),
            'game_id'    => $game_id,
            'class_id'   => $current_class['class_id'],
            'section_id' => $current_class['section_id'],
        ));
        $game['questions'] = $this->db->table_exists('game_questions') ? $this->listQuestions($game_id, true) : array();
        $game['my_scores'] = $this->getStudentScoresForGame($current_class, $game_id);

        return $game;
    }

    public function getStudentScoresForGame($current_class, $game_id)
    {
        if (!$this->tablesReady(array('game_scores', 'game_challenges'))) {
            return array();
        }

        return $this->db->select('game_scores.*, game_challenges.title as challenge_title')
            ->from('game_scores')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->where('game_scores.student_session_id', $current_class['student_session_id'])
            ->where('game_scores.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_scores.game_id', $game_id)
            ->where('game_scores.is_published', 1)
            ->order_by('game_scores.published_at', 'desc')
            ->get()
            ->result_array();
    }

    public function getStudentChallenges($current_class, $game_id = null)
    {
        if (!$this->tablesReady(array('game_challenges', 'games', 'game_class_sections'))) {
            return array();
        }

        $this->db->select('game_challenges.*, games.title as game_title')
            ->from('game_challenges')
            ->join('games', 'games.id = game_challenges.game_id')
            ->join('game_class_sections', 'game_class_sections.game_id = games.id')
            ->where('game_challenges.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_class_sections.class_id', $current_class['class_id'])
            ->where('game_class_sections.section_id', $current_class['section_id'])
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

        return $this->db->select('game_scores.*, games.title as game_title, game_challenges.title as challenge_title')
            ->from('game_scores')
            ->join('games', 'games.id = game_scores.game_id')
            ->join('game_challenges', 'game_challenges.id = game_scores.challenge_id', 'left')
            ->where('game_scores.student_session_id', $current_class['student_session_id'])
            ->where('game_scores.session_id', $this->current_sessionFromCurrentClass($current_class))
            ->where('game_scores.is_published', 1)
            ->order_by('game_scores.published_at', 'desc')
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
                'pending'      => $this->countReportStatus($participants, 'pending'),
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

        $sql = 'SELECT student_session.id as student_session_id,
                    students.admission_no,
                    students.firstname,
                    students.middlename,
                    students.lastname,
                    classes.class,
                    sections.section,
                    game_participants.status as participant_status,
                    COALESCE(score_agg.points, 0) as points,
                    COALESCE(score_agg.score, 0) as score,
                    score_agg.percentage,
                    COALESCE(attempt_agg.attempts_count, 0) as attempts_count,
                    game_leaderboard_cache.rank_position
                FROM student_session
                INNER JOIN students ON students.id = student_session.student_id
                INNER JOIN classes ON classes.id = student_session.class_id
                INNER JOIN sections ON sections.id = student_session.section_id
                LEFT JOIN game_participants ON game_participants.student_session_id = student_session.id
                    AND game_participants.game_id = ?
                    AND game_participants.session_id = ?
                    AND game_participants.is_active = 1
                LEFT JOIN (
                    SELECT student_session_id, SUM(points) as points, SUM(score) as score, AVG(percentage) as percentage
                    FROM game_scores
                    WHERE session_id = ? AND game_id = ? AND class_id = ? AND section_id = ?
                    GROUP BY student_session_id
                ) score_agg ON score_agg.student_session_id = student_session.id
                LEFT JOIN (
                    SELECT student_session_id, COUNT(*) as attempts_count
                    FROM game_attempts
                    WHERE session_id = ? AND game_id = ?
                    GROUP BY student_session_id
                ) attempt_agg ON attempt_agg.student_session_id = student_session.id
                LEFT JOIN game_leaderboard_cache ON game_leaderboard_cache.student_session_id = student_session.id
                    AND game_leaderboard_cache.scope_key = ?
                WHERE student_session.session_id = ?
                    AND student_session.class_id = ?
                    AND student_session.section_id = ?
                    AND students.is_active = ?
                ORDER BY game_leaderboard_cache.rank_position IS NULL ASC, game_leaderboard_cache.rank_position ASC, students.firstname ASC';

        $rows = $this->db->query($sql, array(
            $game_id,
            $session_id,
            $session_id,
            $game_id,
            $class_id,
            $section_id,
            $session_id,
            $game_id,
            $scope_key,
            $session_id,
            $class_id,
            $section_id,
            'yes',
        ))->result_array();

        $rows = $this->appendLevelData($rows, $session_id);
        foreach ($rows as $index => $row) {
            $attempts = !empty($row['attempts_count']) ? (int) $row['attempts_count'] : 0;
            $rows[$index]['status'] = $attempts > 0 ? 'completed' : 'pending';
            $rows[$index]['rank']   = !empty($row['rank_position']) ? $row['rank_position'] : '';
            $rows[$index]['percentage'] = $row['percentage'] === null ? '' : round((float) $row['percentage'], 2);
        }

        return $rows;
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
        $now        = time();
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
            $rows[$index]['achievement_type'] = 'score_milestone';
            $rows[$index]['title']            = 'Completed: ' . $row['game_title'];
            $rows[$index]['description']      = 'Generated from published game score.';
            $rows[$index]['badge_icon']       = 'fa fa-star';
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
            $rows[$index]['level_tier']        = $level['level_tier'];
            $rows[$index]['next_level']        = $level['next_level'];
            $rows[$index]['points_to_next']    = $level['points_to_next'];
            $rows[$index]['progress_percent']  = $level['progress_percent'];
            $rows[$index]['progress_label']    = $level['progress_label'];
            $rows[$index]['level_badge']       = $level['level_label'];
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

        $this->db->select('student_session_id, COALESCE(SUM(points), 0) as total_points')
            ->from('game_scores')
            ->where('session_id', $session_id);

        if (!empty($student_session_ids)) {
            $this->db->where_in('student_session_id', array_values(array_unique(array_map('intval', $student_session_ids))));
        }

        $rows   = $this->db->group_by('student_session_id')->get()->result_array();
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

        $sql = 'SELECT student_session.id as student_session_id, students.admission_no, students.firstname, students.middlename, students.lastname, COALESCE(SUM(game_scores.points), 0) as total_points
                FROM student_session
                INNER JOIN students ON students.id = student_session.student_id
                LEFT JOIN game_scores ON game_scores.student_session_id = student_session.id
                    AND game_scores.session_id = student_session.session_id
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

        if (empty($userdata['class_teacher']) || $userdata['class_teacher'] !== 'yes') {
            return null;
        }

        $staff_id = !empty($userdata['id']) ? (int) $userdata['id'] : 0;
        if (empty($staff_id)) {
            return array();
        }

        return $this->getStaffClassSections($staff_id, $this->current_session);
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
