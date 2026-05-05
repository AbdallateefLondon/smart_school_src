<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Games extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->games_model->ensureQuizPermissions();
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game', 'can_view');
        $this->games_model->ensureDefaultGameTypes($this->customlib->getStaffID());
        $this->session->set_userdata('sub_menu', 'admin/games');
        $records = $this->games_model->listGames($this->filters());
        $buckets = $this->splitGamesByLifecycle($records);
        $this->renderIndex($buckets, $records);
    }

    public function create()
    {
        $this->guard('game', 'can_add');
        $this->games_model->ensureDefaultGameTypes($this->customlib->getStaffID());
        $this->session->set_userdata('sub_menu', 'admin/games');

        if (strtolower($this->input->method()) !== 'post') {
            $this->renderCreate(array(), array());
            return;
        }

        $result = $this->createGameFromPost();
        if ($this->input->is_ajax_request()) {
            $this->json($result);
            return;
        }

        if (!empty($result['status'])) {
            $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">Quiz created successfully.</div>');
            redirect('admin/games/questions/' . $result['id']);
            return;
        }

        $this->renderCreate($result['errors'], $this->input->post());
    }

    public function edit($id)
    {
        $this->guard('game', 'can_edit');
        if (!$this->games_model->currentStaffCanManageGame($id)) {
            access_denied();
        }

        $game = $this->games_model->getGame($id);
        if (empty($game)) {
            show_404();
        }

        if (strtolower($this->input->method()) !== 'post') {
            $this->renderEdit($game, array(), array());
            return;
        }

        $result = $this->updateGameFromPost($id);
        if ($this->input->is_ajax_request()) {
            $this->json($result);
            return;
        }

        if (!empty($result['status'])) {
            $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">Quiz updated successfully.</div>');
            redirect('admin/games/view/' . $id);
            return;
        }

        $this->renderEdit($game, $result['errors'], $this->input->post());
    }

    public function delete($id)
    {
        $this->guard('game', 'can_delete');
        if (!$this->games_model->currentStaffCanManageGame($id)) {
            access_denied();
        }

        $deleted = $this->games_model->deleteGame($id);
        if ($this->input->is_ajax_request()) {
            $this->json(array('status' => $deleted ? 1 : 0));
            return;
        }

        $message = $deleted ? 'Quiz deleted successfully.' : 'Could not delete quiz.';
        $class   = $deleted ? 'alert-success' : 'alert-danger';
        $this->session->set_flashdata('msg', '<div class="alert ' . $class . ' text-left">' . $message . '</div>');
        redirect('admin/games');
    }

    public function bulk_delete()
    {
        $this->guard('game', 'can_delete');

        $ids = $this->input->post('game_ids');
        if (!is_array($ids)) {
            $ids = array_filter(explode(',', (string) $ids));
        }

        $allowed_ids = array();
        foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
            if ($id > 0 && $this->games_model->currentStaffCanManageGame($id)) {
                $allowed_ids[] = $id;
            }
        }

        if (empty($allowed_ids)) {
            $this->session->set_flashdata('msg', '<div class="alert alert-danger text-left">Select at least one game you are allowed to delete.</div>');
            redirect('admin/games');
            return;
        }

        $deleted = $this->games_model->deleteGames($allowed_ids);
        $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">' . (int) $deleted . ' game(s) deleted successfully.</div>');
        redirect('admin/games');
    }

    public function view($id)
    {
        $this->guard('game', 'can_view');
        if (!$this->games_model->currentStaffCanManageGame($id)) {
            access_denied();
        }

        $game = $this->games_model->getGame($id);
        if (empty($game)) {
            show_404();
        }

        $data = array(
            'title'             => 'Quiz Details',
            'game'              => $game,
            'class_sections'    => $this->games_model->getGameClassSections($id),
            'challenges'        => $this->games_model->listChallenges(array('session_id' => $game['session_id'], 'game_id' => $id)),
            'questions'         => $this->games_model->listQuestions($id),
            'participant_count' => $this->games_model->getGameParticipantCount($id),
            'score_summary'     => $this->games_model->getGameScoreSummary($id),
            'achievements'      => $this->games_model->getGameAchievementRows($id, 10),
            'can_edit'          => $this->rbac->hasPrivilege('game', 'can_edit'),
            'can_delete'        => $this->rbac->hasPrivilege('game', 'can_delete'),
            'can_assign'        => $this->rbac->hasPrivilege('game_assign_view_student', 'can_view'),
            'can_questions'     => $this->rbac->hasPrivilege('game_challenge', 'can_edit'),
            'can_evaluation'    => $this->rbac->hasPrivilege('game_evaluation', 'can_view'),
            'can_reports'       => $this->rbac->hasPrivilege('game_report', 'can_view'),
        );

        $this->session->set_userdata('sub_menu', 'admin/games');
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/details', $data);
        $this->load->view('layout/footer', $data);
    }

    public function evaluation($game_id)
    {
        $this->guard('game_evaluation', 'can_view');
        $game = $this->games_model->getGame($game_id);
        if (empty($game) || !$this->games_model->currentStaffCanManageGame($game_id)) {
            show_404();
        }

        $question_id = (int) $this->input->get('question_id');
        $class_id    = (int) $this->input->get('class_id');
        $section_id  = (int) $this->input->get('section_id');
        $evaluation_status = trim((string) $this->input->get('evaluation_status'));
        if (!in_array($evaluation_status, array('', 'pending', 'evaluated'), true)) {
            $evaluation_status = '';
        }
        $per_page_raw = strtolower(trim((string) $this->input->get('per_page')));
        $allowed_per_page = array('10', '20', '50', 'all');
        $per_page_value = in_array($per_page_raw, $allowed_per_page, true) ? $per_page_raw : '10';
        $page = max(1, (int) $this->input->get('page'));

        $filters = array(
            'question_id'        => $question_id,
            'class_id'           => $class_id,
            'section_id'         => $section_id,
            'evaluation_status'  => $evaluation_status,
        );

        $total_rows = $this->games_model->countDescriptiveEvaluationRows($game_id, $filters);
        $per_page = $per_page_value === 'all' ? $total_rows : (int) $per_page_value;
        if ($per_page <= 0) {
            $per_page = max(1, $total_rows);
        }
        $total_pages = $per_page > 0 ? max(1, (int) ceil($total_rows / $per_page)) : 1;
        if ($page > $total_pages) {
            $page = $total_pages;
        }
        $offset = $per_page_value === 'all' ? 0 : (($page - 1) * $per_page);
        $rows = $this->games_model->getDescriptiveEvaluationRows(
            $game_id,
            $filters,
            $per_page_value === 'all' ? null : $per_page,
            $offset
        );

        $data = array(
            'title'                => 'Descriptive Evaluation',
            'game'                 => $game,
            'classlist'            => $this->class_model->get(),
            'questions'            => $this->games_model->listDescriptiveQuestions($game_id),
            'selected_question_id' => $question_id,
            'selected_class_id'    => $class_id,
            'selected_section_id'  => $section_id,
            'selected_evaluation_status' => $evaluation_status,
            'selected_per_page'    => $per_page_value,
            'current_page'         => $page,
            'total_pages'          => $total_pages,
            'total_rows'           => $total_rows,
            'per_page'             => $per_page,
            'page_start'           => $total_rows > 0 ? ($offset + 1) : 0,
            'page_end'             => $total_rows > 0 ? min($total_rows, $offset + count($rows)) : 0,
            'evaluation_rows'      => $rows,
            'sch_setting'          => $this->sch_setting_detail,
        );

        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/evaluation', $data);
        $this->load->view('layout/footer', $data);
    }

    public function save_evaluation()
    {
        $this->guard('game_evaluation', 'can_edit');
        $answer_id = (int) $this->input->post('answer_id');
        $marks     = $this->input->post('marks');
        $remark    = $this->input->post('remark');

        $answer_row = $this->games_model->getAttemptAnswerRow($answer_id);
        if (empty($answer_row)) {
            $this->json(array('status' => 0, 'message' => 'Answer record not found.'));
            return;
        }

        $game = $this->games_model->getGame($answer_row['game_id']);
        if (empty($game) || !$this->games_model->currentStaffCanManageGame($game['id'])) {
            access_denied();
        }

        if ($marks === '' || $marks === null || !preg_match('/^[+-]?([0-9]*[.])?[0-9]+$/', (string) $marks)) {
            $this->json(array('status' => 0, 'message' => 'Enter valid marks.'));
            return;
        }

        $marks = (float) $marks;
        if ($marks < 0 || $marks > (float) $answer_row['max_points']) {
            $this->json(array('status' => 0, 'message' => 'Marks must be between 0 and ' . $answer_row['max_points'] . '.'));
            return;
        }

        $saved = $this->games_model->saveDescriptiveEvaluation($answer_id, $marks, $remark, $this->customlib->getStaffID());
        $this->json(array(
            'status'  => $saved ? 1 : 0,
            'message' => $saved ? 'Evaluation saved successfully.' : 'Could not save evaluation.',
        ));
    }

    public function questions($game_id, $question_id = null)
    {
        $this->guard('game_challenge', 'can_edit');
        if (!$this->games_model->currentStaffCanManageGame($game_id)) {
            access_denied();
        }

        $game = $this->games_model->getGame($game_id);
        if (empty($game)) {
            show_404();
        }

        $challenge = $this->games_model->getPrimaryChallenge($game_id);
        if (empty($challenge)) {
            show_error('This game does not have a challenge record.');
        }

        $edit_question = !empty($question_id) ? $this->games_model->getQuestion($question_id) : array();
        if (!empty($edit_question) && (int) $edit_question['game_id'] !== (int) $game_id) {
            show_404();
        }

        $errors = array();
        if (strtolower($this->input->method()) === 'post') {
            $result = $this->saveQuestionFromPost($game, $challenge, $edit_question);
            if (!empty($result['status'])) {
                $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">Question saved successfully.</div>');
                redirect('admin/games/questions/' . $game_id);
                return;
            }
            $errors = $result['errors'];
        }

        $data = array(
            'title'         => 'Manage Quiz Questions',
            'game'          => $game,
            'challenge'     => $challenge,
            'questions'     => $this->games_model->listQuestions($game_id),
            'edit_question' => strtolower($this->input->method()) === 'post' ? $this->input->post() : $edit_question,
            'errors'        => $errors,
            'can_edit'      => $this->rbac->hasPrivilege('game_challenge', 'can_edit'),
            'can_delete'    => $this->rbac->hasPrivilege('game_challenge', 'can_delete'),
        );

        $this->session->set_userdata('sub_menu', 'admin/games');
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/questions', $data);
        $this->load->view('layout/footer', $data);
    }

    public function delete_question($question_id)
    {
        $this->guard('game_challenge', 'can_delete');
        $question = $this->games_model->getQuestion($question_id);
        if (empty($question) || !$this->games_model->currentStaffCanManageGame($question['game_id'])) {
            access_denied();
        }

        $this->games_model->deleteQuestion($question_id);
        $this->games_model->syncChallengeInteractionRules($question['challenge_id']);
        $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">Question deleted successfully.</div>');
        redirect('admin/games/questions/' . $question['game_id']);
    }

    public function move_question($question_id, $direction)
    {
        $this->guard('game_challenge', 'can_edit');
        $question = $this->games_model->getQuestion($question_id);
        if (empty($question) || !$this->games_model->currentStaffCanManageGame($question['game_id'])) {
            access_denied();
        }

        $this->games_model->moveQuestion($question_id, $direction === 'up' ? 'up' : 'down');
        $this->games_model->syncChallengeInteractionRules($question['challenge_id']);
        redirect('admin/games/questions/' . $question['game_id']);
    }

    public function assign_class_sections($id)
    {
        $this->guard('game', 'can_edit');
        if (!$this->games_model->currentStaffCanManageGame($id)) {
            access_denied();
        }
        $class_section_ids = $this->input->post('class_section_ids');
        if (!is_array($class_section_ids)) {
            $class_section_ids = array_filter(explode(',', (string) $class_section_ids));
        }

        $count = $this->games_model->assignClassSections(
            $id,
            $class_section_ids,
            $this->input->post('assigned_staff_id') ?: $this->customlib->getStaffID()
        );

        $this->json(array('status' => $count !== false ? 1 : 0, 'assigned' => $count));
    }

    public function assign($id)
    {
        $this->guard('game_assign_view_student', 'can_view');
        if (!$this->games_model->currentStaffCanManageGame($id)) {
            access_denied();
        }

        $game = $this->games_model->getGame($id);
        if (empty($game)) {
            show_404();
        }

        $assigned_sections = $this->games_model->getGameClassSections($id);
        $class_map = array();
        foreach ($assigned_sections as $section) {
            if (!isset($class_map[$section['class_id']])) {
                $class_map[$section['class_id']] = array(
                    'id'       => $section['class_id'],
                    'class'    => $section['class'],
                    'sections' => array(),
                );
            }
            $class_map[$section['class_id']]['sections'][] = array(
                'id'      => $section['section_id'],
                'section' => $section['section'],
            );
        }

        $data = array(
            'title'          => 'Assign Students',
            'id'             => $id,
            'game'           => $game,
            'class_sections' => $assigned_sections,
            'class_map'      => array_values($class_map),
            'class_id'       => $this->input->post('class_id'),
            'section_id'     => $this->input->post('section_id'),
            'resultlist'     => array(),
        );

        if ($this->input->server('REQUEST_METHOD') === 'POST') {
            $class_id = (int) $this->input->post('class_id');
            $section_id = (int) $this->input->post('section_id');
            if ($class_id > 0 && $section_id > 0 && $this->sectionAssignedToGame($assigned_sections, $class_id, $section_id)) {
                $data['resultlist'] = $this->games_model->searchAssignableStudents($id, $class_id, $section_id);
            } else {
                $data['error_message'] = 'Select a class and section already assigned to this game.';
            }
        }

        $this->session->set_userdata('sub_menu', 'admin/games');
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/assign', $data);
        $this->load->view('layout/footer', $data);
    }

    public function save_assignments()
    {
        $this->guard('game_assign_view_student', 'can_edit');

        $game_id = (int) $this->input->post('game_id');
        if (!$this->games_model->currentStaffCanManageGame($game_id)) {
            access_denied();
        }

        $game = $this->games_model->getGame($game_id);
        if (empty($game)) {
            $this->json(array('status' => false, 'message' => 'Invalid game selection.'));
            return;
        }

        $class_id = (int) $this->input->post('post_class_id');
        $section_id = (int) $this->input->post('post_section_id');
        $assigned_sections = $this->games_model->getGameClassSections($game_id);
        if (!$this->sectionAssignedToGame($assigned_sections, $class_id, $section_id)) {
            $this->json(array('status' => false, 'message' => 'This class and section is not assigned to the selected game.'));
            return;
        }

        $students_id = $this->input->post('students_id');
        if (!is_array($students_id)) {
            $students_id = array();
        }

        $saved = $this->games_model->syncAssignedStudents(
            $game_id,
            $class_id,
            $section_id,
            $students_id,
            $this->customlib->getStaffID()
        );

        $this->json(array(
            'status'  => $saved ? 1 : 0,
            'message' => $saved ? 'Student assignment updated successfully.' : 'Could not save student assignments.',
        ));
    }

    private function payload()
    {
        return array(
            'session_id'         => $this->input->post('session_id') ?: $this->games_model->getCurrentSessionId(),
            'game_type_id'       => $this->input->post('game_type_id') ?: null,
            'title'              => $this->input->post('title', true),
            'short_code'         => $this->input->post('short_code', true),
            'description'        => $this->input->post('description', true),
            'instructions'       => $this->input->post('instructions', true),
            'image'              => $this->input->post('image', true),
            'difficulty'         => $this->input->post('difficulty', true) ?: 'easy',
            'visibility'         => $this->input->post('visibility', true) ?: 'assigned',
            'status'             => $this->input->post('status', true) ?: 'draft',
            'start_date'         => $this->input->post('start_date') ?: null,
            'end_date'           => $this->input->post('end_date') ?: null,
            'assigned_staff_id'  => $this->input->post('assigned_staff_id') ?: null,
            'is_active'          => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
        );
    }

    private function createGameFromPost()
    {
        $errors            = array();
        $staff_id          = $this->customlib->getStaffID();
        $session_id        = $this->games_model->getCurrentSessionId();
        $game_type_id      = $this->input->post('game_type_id');
        $class_section_ids = $this->input->post('class_section_ids');
        $title             = trim((string) $this->input->post('title', true));
        $status            = $this->input->post('status', true) === 'published' ? 'published' : 'draft';
        $available_from    = $this->normalizeDateTimeInput($this->input->post('available_from'));
        $available_to      = $this->normalizeDateTimeInput($this->input->post('available_to'));
        $can_publish_result = $this->rbac->hasPrivilege('game_publish_result', 'can_edit');
        $publish_result    = ($can_publish_result && $status === 'published' && $this->input->post('publish_result')) ? 1 : 0;
        $score_policy      = $this->input->post('score_policy', true) ?: 'best_attempt';
        $submit_popup_mode = $this->input->post('submit_popup_mode', true) === 'confirm_only' ? 'confirm_only' : 'show_score';

        if (!is_array($class_section_ids)) {
            $class_section_ids = array_filter(explode(',', (string) $class_section_ids));
        }

        $game_type = !empty($game_type_id) ? $this->games_model->getGameType($game_type_id) : array();
        if (empty($game_type)) {
            $errors['game_type_id'] = 'Select a game template.';
        }
        if ($title === '') {
            $errors['title'] = 'Enter a game title.';
        }

        $allowed_class_sections = array();
        foreach ($this->games_model->getClassSectionOptions() as $class_section) {
            $allowed_class_sections[] = (int) $class_section['id'];
        }
        $class_section_ids = array_values(array_intersect(array_map('intval', $class_section_ids), $allowed_class_sections));
        if (empty($class_section_ids)) {
            $errors['class_section_ids'] = 'Select at least one class and section.';
        }
        if (!empty($available_from) && !empty($available_to) && strtotime($available_from) > strtotime($available_to)) {
            $errors['available_to'] = 'Available to must be after available from.';
        }

        if (!empty($errors)) {
            return array('status' => false, 'message' => 'Please review the form.', 'errors' => $errors);
        }

        $game_id = $this->games_model->saveGame(array(
            'session_id'        => $session_id,
            'game_type_id'      => $game_type['id'],
            'title'             => $title,
            'short_code'        => $this->gameShortCode($title),
            'description'       => $this->input->post('description', true),
            'instructions'      => $this->input->post('instructions', true),
            'image'             => $this->input->post('image', true),
            'difficulty'        => $this->input->post('difficulty', true) ?: 'easy',
            'visibility'        => 'assigned',
            'status'            => $status,
            'start_date'        => !empty($available_from) ? substr($available_from, 0, 10) : null,
            'end_date'          => !empty($available_to) ? substr($available_to, 0, 10) : null,
            'assigned_staff_id' => $staff_id,
            'created_by'        => $staff_id,
            'is_active'         => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
        ));

        if (empty($game_id)) {
            return array('status' => false, 'message' => 'Could not create quiz.', 'errors' => array('game' => 'Could not create quiz.'));
        }

        $this->games_model->assignClassSections($game_id, $class_section_ids, $staff_id);
        $challenge_id = $this->games_model->saveChallenge(array(
            'session_id'         => $session_id,
            'game_id'            => $game_id,
            'title'              => $title . ' Activity',
            'description'        => $this->input->post('description', true),
            'instructions'       => $this->input->post('instructions', true),
            'challenge_type'     => $game_type['engine_key'],
            'scoring_mode'       => $game_type['scoring_mode'],
            'score_policy'       => $score_policy,
            'max_attempts'       => max(1, (int) $this->input->post('max_attempts')),
            'time_limit_seconds' => $this->input->post('time_limit_seconds') !== '' ? (int) $this->input->post('time_limit_seconds') : null,
            'rules_json'         => json_encode(array('engine' => $game_type['engine_key'], 'questions' => array())),
            'rules_version'      => 1,
            'score_policy_json'  => json_encode(array('policy' => $score_policy, 'points_per_item' => 1, 'submit_popup_mode' => $submit_popup_mode)),
            'start_at'           => $available_from,
            'end_at'             => $available_to,
            'publish_result'     => $publish_result,
            'status'             => $status,
            'created_by'         => $staff_id,
            'approved_by'        => $status === 'published' ? $staff_id : null,
            'is_active'          => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
        ));

        return array(
            'status'       => !empty($challenge_id),
            'message'      => !empty($challenge_id) ? 'Quiz created successfully.' : 'Quiz created, but content could not be attached.',
            'id'           => $game_id,
            'challenge_id' => $challenge_id,
        );
    }

    private function updateGameFromPost($id)
    {
        $errors            = array();
        $staff_id          = $this->customlib->getStaffID();
        $class_section_ids = $this->input->post('class_section_ids');
        $title             = trim((string) $this->input->post('title', true));
        $status            = $this->input->post('status', true) === 'published' ? 'published' : 'draft';
        $available_from    = $this->normalizeDateTimeInput($this->input->post('available_from'));
        $available_to      = $this->normalizeDateTimeInput($this->input->post('available_to'));
        $existing_challenge = $this->games_model->getPrimaryChallenge($id);
        $can_publish_result = $this->rbac->hasPrivilege('game_publish_result', 'can_edit');
        $publish_result    = $can_publish_result
            ? (($status === 'published' && $this->input->post('publish_result')) ? 1 : 0)
            : (!empty($existing_challenge['publish_result']) ? (int) $existing_challenge['publish_result'] : 0);
        $score_policy      = $this->input->post('score_policy', true) ?: 'best_attempt';
        $submit_popup_mode = $this->input->post('submit_popup_mode', true) === 'confirm_only' ? 'confirm_only' : 'show_score';

        if (!is_array($class_section_ids)) {
            $class_section_ids = array_filter(explode(',', (string) $class_section_ids));
        }

        if ($title === '') {
            $errors['title'] = 'Enter a game title.';
        }

        $allowed_class_sections = array();
        foreach ($this->games_model->getClassSectionOptions() as $class_section) {
            $allowed_class_sections[] = (int) $class_section['id'];
        }
        $class_section_ids = array_values(array_intersect(array_map('intval', $class_section_ids), $allowed_class_sections));
        if (empty($class_section_ids)) {
            $errors['class_section_ids'] = 'Select at least one class and section.';
        }
        if (!empty($available_from) && !empty($available_to) && strtotime($available_from) > strtotime($available_to)) {
            $errors['available_to'] = 'Available to must be after available from.';
        }

        if (!empty($errors)) {
            return array('status' => false, 'message' => 'Please review the form.', 'errors' => $errors);
        }

        $saved_id = $this->games_model->saveGame(array(
            'id'                => $id,
            'title'             => $title,
            'description'       => $this->input->post('description', true),
            'instructions'      => $this->input->post('instructions', true),
            'image'             => $this->input->post('image', true),
            'difficulty'        => $this->input->post('difficulty', true) ?: 'easy',
            'status'            => $status,
            'start_date'        => !empty($available_from) ? substr($available_from, 0, 10) : null,
            'end_date'          => !empty($available_to) ? substr($available_to, 0, 10) : null,
            'assigned_staff_id' => $staff_id,
            'is_active'         => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
        ));

        if ($saved_id) {
            $this->games_model->replaceClassSections($id, $class_section_ids, $staff_id);
            $challenge = $existing_challenge;
            $game = $this->games_model->getGame($id);
            if (!empty($game)) {
                $game_type = $this->games_model->getGameType($game['game_type_id']);
                $has_attempt_history = $this->games_model->gameHasAttempts($id);
                $effective_score_policy = $has_attempt_history && !empty($challenge['score_policy'])
                    ? $challenge['score_policy']
                    : $score_policy;
                $challenge_payload = array(
                    'title'              => $title . ' Activity',
                    'description'        => $this->input->post('description', true),
                    'instructions'       => $this->input->post('instructions', true),
                    'challenge_type'     => !empty($challenge['challenge_type']) ? $challenge['challenge_type'] : (!empty($game_type['engine_key']) ? $game_type['engine_key'] : 'mcq_engine'),
                    'scoring_mode'       => !empty($challenge['scoring_mode']) ? $challenge['scoring_mode'] : (!empty($game_type['scoring_mode']) ? $game_type['scoring_mode'] : 'points'),
                    'score_policy'       => $effective_score_policy,
                    'max_attempts'       => max(1, (int) $this->input->post('max_attempts')),
                    'time_limit_seconds' => $this->input->post('time_limit_seconds') !== '' ? (int) $this->input->post('time_limit_seconds') : null,
                    'rules_json'         => !empty($challenge['rules_json']) ? $challenge['rules_json'] : json_encode(array('engine' => !empty($game_type['engine_key']) ? $game_type['engine_key'] : 'mcq_engine', 'questions' => array())),
                    'rules_version'      => !empty($challenge['rules_version']) ? $challenge['rules_version'] : 1,
                    'score_policy_json'  => json_encode(array('policy' => $effective_score_policy, 'points_per_item' => 1, 'submit_popup_mode' => $submit_popup_mode)),
                    'start_at'           => $available_from,
                    'end_at'             => $available_to,
                    'publish_result'     => $publish_result,
                    'status'             => $status,
                    'approved_by'        => $status === 'published' ? $staff_id : null,
                    'is_active'          => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
                );

                if (!empty($challenge)) {
                    $challenge_payload['id'] = $challenge['id'];
                } else {
                    $challenge_payload['session_id'] = $game['session_id'];
                    $challenge_payload['game_id'] = $id;
                    $challenge_payload['created_by'] = $staff_id;
                }

                $saved_challenge_id = $this->games_model->saveChallenge($challenge_payload);
                if (!empty($saved_challenge_id)) {
                    $this->games_model->syncGameScorePublication($id, $publish_result);
                }
            }
        }

        return array(
            'status'  => !empty($saved_id),
            'message' => !empty($saved_id) ? 'Quiz updated successfully.' : 'Could not update quiz.',
            'id'      => $saved_id,
        );
    }

    private function saveQuestionFromPost($game, $challenge, $edit_question = array())
    {
        $errors        = array();
        $question_type = $this->input->post('question_type', true);
        $question_text = trim((string) $this->input->post('question_text', true));
        $points        = max(1, (float) $this->input->post('points'));
        $correct_json  = null;
        $correct       = '';

        if (!in_array($question_type, array('mcq', 'image_choice', 'true_false', 'fill_blank', 'fill_blank_drag', 'drag_drop', 'word_arrangement', 'sentence_ordering', 'sequencing', 'matching', 'flashcard', 'descriptive'), true)) {
            $errors['question_type'] = 'Select a valid question type.';
        }

        if ($question_text === '') {
            $errors['question_text'] = 'Enter the question.';
        }

        $interaction = array(
            'type' => $question_type,
            'data' => array(),
        );
        $ui_config = array(
            'show_timer'  => !empty($challenge['time_limit_seconds']),
            'enable_drag' => in_array($question_type, array('fill_blank_drag', 'drag_drop', 'word_arrangement', 'sentence_ordering', 'sequencing', 'matching'), true),
            'use_images'  => trim((string) $this->input->post('media_url', true)) !== '',
        );

        if ($question_type === 'mcq' || $question_type === 'image_choice') {
            $correct_options = (array) $this->input->post('correct_option');
            $correct_options = array_values(array_unique(array_filter(array_map(function ($value) {
                return strtoupper(trim((string) $value));
            }, $correct_options))));
            $choice_options = $this->choiceOptionsFromPost();
            $valid_option_keys = array();
            foreach ($choice_options as $choice_option) {
                if (!empty($choice_option['key'])) {
                    $valid_option_keys[] = strtoupper($choice_option['key']);
                }
            }
            $correct_options = array_values(array_intersect($correct_options, $valid_option_keys));
            $correct         = implode('|', $correct_options);

            if (($question_type === 'mcq' && (trim((string) $this->input->post('option_a', true)) === '' || trim((string) $this->input->post('option_b', true)) === '')) || count($choice_options) < 2 || empty($correct_options)) {
                $errors['answers'] = 'Add at least two options and choose one or more correct answers.';
            }

            $correct_json = json_encode(array('correct' => $correct_options));
            $interaction['data'] = array(
                'options' => $choice_options,
                'correct' => $correct_options,
            );
            $ui_config['use_images'] = $ui_config['use_images'] || $question_type === 'image_choice';
        } elseif ($question_type === 'true_false') {
            $correct = $this->input->post('true_false_answer', true);
            if ($correct !== 'true' && $correct !== 'false') {
                $errors['answers'] = 'Choose True or False.';
            }
            $interaction['data'] = array('correct' => $correct);
        } elseif ($question_type === 'fill_blank') {
            $correct = trim((string) $this->input->post('fill_blank_answer', true));
            if ($correct === '') {
                $errors['answers'] = 'Enter the missing answer.';
            }
            $interaction['data'] = array('mode' => 'text', 'answer' => $correct);
        } elseif ($question_type === 'fill_blank_drag') {
            $correct = trim((string) $this->input->post('fill_blank_drag_answer', true));
            $options = $this->linesFromPost('option_bank');
            if ($correct === '' || count($options) < 2) {
                $errors['answers'] = 'Enter the missing answer and at least two draggable choices.';
            }
            $interaction['data'] = array('mode' => 'drag', 'options' => $options, 'answer' => $correct);
        } elseif (in_array($question_type, array('drag_drop', 'sentence_ordering', 'sequencing'), true)) {
            $items = $this->valuesFromPost('order_sequence_items');
            if (empty($items)) {
                $items = $this->linesFromPost('order_items');
            }
            if (empty($items)) {
                $items = preg_split('/\s+/', trim((string) $this->input->post('sentence_answer', true)));
                $items = array_values(array_filter(array_map('trim', $items)));
            }
            $correct = implode("\n", $items);
            if ($correct === '' || count($items) < 2) {
                $errors['answers'] = 'Enter at least two ordered items.';
            }
            $interaction['data'] = array('items' => $items, 'correct_order' => $items);
        } elseif ($question_type === 'word_arrangement') {
            $correct = trim((string) $this->input->post('word_answer', true));
            $items = $this->valuesFromPost('word_arrangement_items');
            if (empty($items)) {
                $items = $this->linesFromPost('order_items');
            }
            if (empty($items) && $correct !== '') {
                $items = preg_split('//u', $correct, -1, PREG_SPLIT_NO_EMPTY);
                $items = is_array($items) ? $items : array();
            }
            if ($correct === '' || count($items) < 2) {
                $errors['answers'] = 'Enter the correct word or phrase to arrange.';
            }
            $interaction['data'] = array('items' => array_values($items), 'correct_order' => array_values($items));
        } elseif ($question_type === 'matching') {
            $left  = (array) $this->input->post('match_left');
            $right = (array) $this->input->post('match_right');
            $right_media = (array) $this->input->post('match_right_media');
            $pairs = array();
            foreach ($left as $index => $value) {
                $term  = trim((string) $value);
                $match = isset($right[$index]) ? trim((string) $right[$index]) : '';
                $media = isset($right_media[$index]) ? trim((string) $right_media[$index]) : '';
                if ($term !== '' && $match !== '') {
                    $pairs[] = array('left' => $term, 'right' => $match, 'right_media' => $media);
                }
            }
            if (count($pairs) < 2) {
                $errors['answers'] = 'Add at least two matching pairs.';
            }
            $correct_json = json_encode(array('pairs' => $pairs));
            $interaction['data'] = array('pairs' => $pairs);
            $ui_config['use_images'] = $ui_config['use_images'] || count(array_filter(array_column($pairs, 'right_media'))) > 0;
        } elseif ($question_type === 'flashcard') {
            $left_values       = (array) $this->input->post('flashcard_left');
            $right_values      = (array) $this->input->post('flashcard_right');
            $right_media_items = (array) $this->input->post('flashcard_right_media');
            $pairs             = array();
            $preview_seconds   = max(1, min(60, (int) $this->input->post('flashcard_preview_seconds')));

            foreach ($left_values as $index => $left_value) {
                $left  = trim((string) $left_value);
                $right = isset($right_values[$index]) ? trim((string) $right_values[$index]) : '';
                $media = isset($right_media_items[$index]) ? trim((string) $right_media_items[$index]) : '';
                if ($left !== '' && ($right !== '' || $media !== '')) {
                    $pairs[] = array(
                        'left'        => $left,
                        'right'       => $right,
                        'right_media' => $media,
                    );
                }
            }

            if (count($pairs) < 2) {
                $errors['answers'] = 'Add at least two card pairs for the memory activity.';
            }

            $correct     = 'completed';
            $correct_json = json_encode(array('pairs' => $pairs));
            $interaction['data'] = array(
                'pairs'           => $pairs,
                'preview_seconds' => $preview_seconds,
                'match_mode'      => 'memory',
            );
            $ui_config['use_images'] = $ui_config['use_images'] || count(array_filter(array_column($pairs, 'right_media'))) > 0;
        } elseif ($question_type === 'descriptive') {
            $word_limit = (int) $this->input->post('descriptive_word_limit');
            $answer_guidance = trim((string) $this->input->post('descriptive_guidance', true));
            $placeholder = trim((string) $this->input->post('descriptive_placeholder', true));
            $allow_attachment = $this->input->post('descriptive_allow_attachment') ? 1 : 0;

            if ($word_limit < 0) {
                $word_limit = 0;
            }

            $interaction['data'] = array(
                'word_limit'        => $word_limit,
                'answer_guidance'   => $answer_guidance,
                'placeholder'       => $placeholder,
                'allow_attachment'  => $allow_attachment,
                'manual_evaluation' => true,
            );
        }

        if (!empty($errors)) {
            return array('status' => false, 'errors' => $errors);
        }

        $data = array(
            'session_id'     => $game['session_id'],
            'game_id'        => $game['id'],
            'challenge_id'   => $challenge['id'],
            'question_type'  => $question_type,
            'question_text'  => $question_text,
            'media_url'      => $this->input->post('media_url', true),
            'option_a'       => $this->input->post('option_a', true),
            'option_image_a' => $this->input->post('option_image_a', true),
            'option_b'       => $this->input->post('option_b', true),
            'option_image_b' => $this->input->post('option_image_b', true),
            'option_c'       => $this->input->post('option_c', true),
            'option_image_c' => $this->input->post('option_image_c', true),
            'option_d'       => $this->input->post('option_d', true),
            'option_image_d' => $this->input->post('option_image_d', true),
            'correct_answer' => $correct,
            'correct_json'   => $correct_json,
            'interaction_json' => json_encode(array_merge($interaction, $interaction['data'])),
            'ui_config_json' => json_encode($ui_config),
            'explanation'    => $this->input->post('explanation', true),
            'points'         => $points,
            'sort_order'     => $this->input->post('sort_order') ?: null,
            'is_active'      => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
            'created_by'     => $this->customlib->getStaffID(),
        );

        if (!empty($edit_question['id'])) {
            $data['id'] = $edit_question['id'];
            unset($data['created_by']);
        }

        $id = $this->games_model->saveQuestion($data);
        if (!empty($id)) {
            $this->games_model->syncChallengeInteractionRules($challenge['id']);
        }
        return array('status' => !empty($id), 'errors' => empty($id) ? array('question' => 'Could not save question.') : array());
    }

    private function choiceOptionsFromPost()
    {
        $options = array();
        foreach (array('A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd') as $key => $suffix) {
            $label = trim((string) $this->input->post('option_' . $suffix, true));
            $image = trim((string) $this->input->post('option_image_' . $suffix, true));
            if ($label !== '' || $image !== '') {
                $options[] = array(
                    'key'   => $key,
                    'label' => $label,
                    'image' => $image,
                );
            }
        }

        return $options;
    }

    private function linesFromPost($field)
    {
        $value = $this->input->post($field, true);
        if (is_array($value)) {
            return $this->normalizePostedRows($value);
        }

        $value = (string) $value;
        $lines = preg_split('/\r\n|\r|\n/', $value);
        return $this->normalizePostedRows($lines);
    }

    private function valuesFromPost($field)
    {
        $value = $this->input->post($field, true);
        if (is_array($value)) {
            return $this->normalizePostedRows($value);
        }

        if ($value === null) {
            return array();
        }

        return $this->normalizePostedRows(array($value));
    }

    private function normalizePostedRows($rows)
    {
        $out = array();
        foreach ((array) $rows as $row) {
            $row = trim((string) $row);
            if ($row !== '') {
                $out[] = $row;
            }
        }

        return array_values($out);
    }

    private function buildRulesFromPost($game_type)
    {
        $engine = $game_type['engine_key'];
        if ($engine === 'mcq_engine' || $engine === 'timed_quiz_engine') {
            $question = trim((string) $this->input->post('question', true));
            $options  = array(
                'A' => trim((string) $this->input->post('option_a', true)),
                'B' => trim((string) $this->input->post('option_b', true)),
                'C' => trim((string) $this->input->post('option_c', true)),
                'D' => trim((string) $this->input->post('option_d', true)),
            );
            $answer = $this->input->post('correct_option', true);
            if ($question === '' || empty($options['A']) || empty($options['B']) || empty($answer)) {
                return array('valid' => false, 'message' => 'Add a question, at least two options, and the correct answer.');
            }
            return array('valid' => true, 'rules' => array('engine' => $engine, 'items' => array(array('question' => $question, 'options' => $options, 'answer' => $answer))));
        }

        if ($engine === 'sentence_builder') {
            $sentence = trim((string) $this->input->post('sentence_text', true));
            if ($sentence === '') {
                return array('valid' => false, 'message' => 'Add the sentence students should arrange.');
            }
            return array('valid' => true, 'rules' => array('engine' => $engine, 'sentence' => $sentence, 'words' => preg_split('/\s+/', $sentence)));
        }

        if ($engine === 'flashcard_engine') {
            $front = trim((string) $this->input->post('card_front', true));
            $back  = trim((string) $this->input->post('card_back', true));
            if ($front === '' || $back === '') {
                return array('valid' => false, 'message' => 'Add the front and back of the flash card.');
            }
            return array('valid' => true, 'rules' => array('engine' => $engine, 'cards' => array(array('front' => $front, 'back' => $back))));
        }

        if ($engine === 'matching_engine') {
            $left  = (array) $this->input->post('match_left');
            $right = (array) $this->input->post('match_right');
            $pairs = array();
            foreach ($left as $index => $value) {
                $term = trim((string) $value);
                $match = isset($right[$index]) ? trim((string) $right[$index]) : '';
                if ($term !== '' && $match !== '') {
                    $pairs[] = array('left' => $term, 'right' => $match);
                }
            }
            if (count($pairs) < 2) {
                return array('valid' => false, 'message' => 'Add at least two matching pairs.');
            }
            return array('valid' => true, 'rules' => array('engine' => $engine, 'pairs' => $pairs));
        }

        if ($engine === 'cloze_engine') {
            $sentence = trim((string) $this->input->post('cloze_sentence', true));
            $answer   = trim((string) $this->input->post('cloze_answer', true));
            if ($sentence === '' || $answer === '') {
                return array('valid' => false, 'message' => 'Add a sentence and the missing answer.');
            }
            return array('valid' => true, 'rules' => array('engine' => $engine, 'sentence' => $sentence, 'answer' => $answer));
        }

        if ($engine === 'ordering_engine') {
            $items = $this->valuesFromPost('order_sequence_items');
            if (empty($items)) {
                $items = $this->linesFromPost('order_items');
            }
            if (count($items) < 2) {
                return array('valid' => false, 'message' => 'Add at least two ordered items.');
            }
            return array('valid' => true, 'rules' => array('engine' => $engine, 'items' => array_values($items)));
        }

        return array('valid' => false, 'message' => 'This template is not supported by the builder yet.');
    }

    private function gameShortCode($title)
    {
        $code = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $title));
        $code = trim($code, '_');
        return ($code !== '' ? $code : 'game') . '_' . time();
    }

    private function filters()
    {
        return array(
            'session_id' => $this->input->get('session_id'),
            'game_id'    => $this->input->get('game_id'),
            'class_id'   => $this->input->get('class_id'),
            'section_id' => $this->input->get('section_id'),
            'status'     => $this->input->get('status'),
        );
    }

    private function guard($category, $permission)
    {
        if (!$this->games_model->moduleActive() || !$this->rbac->hasPrivilege($category, $permission)) {
            access_denied();
        }
    }

    private function json($payload)
    {
        $payload = $this->normalizeResponse($payload);
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }

    private function renderList($title, $records, $columns)
    {
        $data = array(
            'title'       => $title,
            'records'     => $records,
            'columns'     => $columns,
            'can_add'     => $this->rbac->hasPrivilege('game', 'can_add'),
            'can_delete'  => $this->rbac->hasPrivilege('game', 'can_delete'),
            'bulk_delete_url' => $this->rbac->hasPrivilege('game', 'can_delete') ? site_url('admin/games/bulk_delete') : null,
            'row_actions' => array(
                'view'   => site_url('admin/games/view/'),
                'edit'   => $this->rbac->hasPrivilege('game', 'can_edit') ? site_url('admin/games/edit/') : null,
                'questions' => $this->rbac->hasPrivilege('game_challenge', 'can_edit') ? site_url('admin/games/questions/') : null,
                'delete' => $this->rbac->hasPrivilege('game', 'can_delete') ? site_url('admin/games/delete/') : null,
            ),
        );
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/list', $data);
        $this->load->view('layout/footer', $data);
    }

    private function renderIndex($buckets, $records)
    {
        $data = array(
            'title'          => 'Quiz',
            'upcoming_games' => $buckets['upcoming'],
            'closed_games'   => $buckets['closed'],
            'all_games'      => $records,
            'can_add'        => $this->rbac->hasPrivilege('game', 'can_add'),
            'can_edit'       => $this->rbac->hasPrivilege('game', 'can_edit'),
            'can_delete'     => $this->rbac->hasPrivilege('game', 'can_delete'),
            'can_assign'     => $this->rbac->hasPrivilege('game_assign_view_student', 'can_view'),
            'can_questions'  => $this->rbac->hasPrivilege('game_challenge', 'can_edit'),
            'can_evaluation' => $this->rbac->hasPrivilege('game_evaluation', 'can_view'),
            'can_reports'    => $this->rbac->hasPrivilege('game_report', 'can_view'),
            'bulk_delete_url' => $this->rbac->hasPrivilege('game', 'can_delete') ? site_url('admin/games/bulk_delete') : null,
        );

        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/index', $data);
        $this->load->view('layout/footer', $data);
    }

    private function renderCreate($errors, $old)
    {
        $data = array(
            'title'          => 'Create Quiz',
            'templates'      => $this->games_model->getTemplateGameTypes(),
            'class_sections' => $this->games_model->getClassSectionOptions(),
            'errors'         => $errors,
            'old'            => is_array($old) ? $old : array(),
            'form_action'    => site_url('admin/games/create'),
            'submit_label'   => 'Create Quiz',
            'is_edit'        => false,
            'score_policies' => $this->scorePolicies(),
            'can_publish_result' => $this->rbac->hasPrivilege('game_publish_result', 'can_edit'),
        );
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/create', $data);
        $this->load->view('layout/footer', $data);
    }

    private function renderEdit($game, $errors, $old)
    {
        $assigned_sections = array();
        foreach ($this->games_model->getGameClassSections($game['id']) as $section) {
            $assigned_sections[] = (string) $section['class_section_id'];
        }

        if (empty($old)) {
            $old = $game;
            $old['class_section_ids'] = $assigned_sections;
        }
        if (strtolower($this->input->method()) === 'post' && !array_key_exists('publish_result', $old)) {
            $old['publish_result'] = 0;
        }
        $challenge = $this->games_model->getPrimaryChallenge($game['id']);
        if (!empty($challenge)) {
            if (empty($old['available_from'])) {
                $old['available_from'] = $this->formatDateTimeInput($challenge['start_at']);
            }
            if (empty($old['available_to'])) {
                $old['available_to'] = $this->formatDateTimeInput($challenge['end_at']);
            }
            if (!isset($old['max_attempts'])) {
                $old['max_attempts'] = $challenge['max_attempts'];
            }
            if (!isset($old['time_limit_seconds'])) {
                $old['time_limit_seconds'] = $challenge['time_limit_seconds'];
            }
            if (!isset($old['publish_result'])) {
                $old['publish_result'] = $challenge['publish_result'];
            }
            if (empty($old['score_policy'])) {
                $old['score_policy'] = $challenge['score_policy'];
            }
            if (empty($old['submit_popup_mode'])) {
                $score_settings = !empty($challenge['score_policy_json']) ? json_decode($challenge['score_policy_json'], true) : array();
                $old['submit_popup_mode'] = !empty($score_settings['submit_popup_mode']) ? $score_settings['submit_popup_mode'] : 'show_score';
            }
        }

        $data = array(
            'title'          => 'Edit Quiz',
            'game'           => $game,
            'templates'      => $this->games_model->getTemplateGameTypes(),
            'class_sections' => $this->games_model->getClassSectionOptions(),
            'errors'         => $errors,
            'old'            => is_array($old) ? $old : array(),
            'form_action'    => site_url('admin/games/edit/' . $game['id']),
            'submit_label'   => 'Update Quiz',
            'is_edit'        => true,
            'score_policies' => $this->scorePolicies(),
            'can_publish_result' => $this->rbac->hasPrivilege('game_publish_result', 'can_edit'),
        );
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/create', $data);
        $this->load->view('layout/footer', $data);
    }

    private function splitGamesByLifecycle($records)
    {
        $buckets = array(
            'upcoming' => array(),
            'closed'   => array(),
        );

        foreach ((array) $records as $record) {
            $status = isset($record['runtime_status']) ? $record['runtime_status'] : 'active';
            if ($status === 'ended') {
                $buckets['closed'][] = $record;
            } else {
                $buckets['upcoming'][] = $record;
            }
        }

        return $buckets;
    }

    private function scorePolicies()
    {
        return array(
            'best_attempt'    => 'Best Attempt',
            'latest_attempt'  => 'Latest Attempt',
            'average_attempts'=> 'Average Attempts',
            'sum_attempts'    => 'Sum Attempts',
        );
    }

    private function normalizeDateTimeInput($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $timezone_name = $this->schoolTimezone();
        try {
            $timezone = new DateTimeZone($timezone_name);
        } catch (Exception $e) {
            $timezone = new DateTimeZone(date_default_timezone_get());
        }

        $school_format = $this->customlib->getSchoolDateFormat();
        $candidate_formats = array(
            $school_format . ' g:i a',
            $school_format . ' g:i A',
            $school_format . ' h:i a',
            $school_format . ' h:i A',
            'Y-m-d\TH:i',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
        );

        foreach ($candidate_formats as $format) {
            $date = DateTime::createFromFormat('!' . $format, $value, $timezone);
            if ($date instanceof DateTime) {
                $errors = DateTime::getLastErrors();
                if (empty($errors['warning_count']) && empty($errors['error_count'])) {
                    return $date->format('Y-m-d H:i:s');
                }
            }
        }

        $timestamp = $this->customlib->dateTimeformatTwentyfourhour($value, false);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    private function formatDateTimeInput($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $timezone_name = $this->schoolTimezone();
        try {
            $date = new DateTime($value, new DateTimeZone($timezone_name));
        } catch (Exception $e) {
            return $this->customlib->dateyyyymmddToDateTimeformat($value, false);
        }

        return $date->format($this->phpDateTimeInputFormat());
    }

    private function phpDateTimeInputFormat()
    {
        $school_format = $this->customlib->getSchoolDateFormat();
        $map = array(
            'd-m-Y' => 'd-m-Y',
            'd/m/Y' => 'd/m/Y',
            'd-M-Y' => 'd-M-Y',
            'd.m.Y' => 'd.m.Y',
            'm-d-Y' => 'm-d-Y',
            'm/d/Y' => 'm/d/Y',
            'm.d.Y' => 'm.d.Y',
            'Y/m/d' => 'Y/m/d',
        );

        $date_format = isset($map[$school_format]) ? $map[$school_format] : 'm/d/Y';
        return $date_format . ' h:i a';
    }

    private function schoolTimezone()
    {
        $timezone = $this->customlib->getTimeZone();
        return !empty($timezone) ? $timezone : date_default_timezone_get();
    }

    private function sectionAssignedToGame($assigned_sections, $class_id, $section_id)
    {
        foreach ((array) $assigned_sections as $assigned_section) {
            if ((int) $assigned_section['class_id'] === (int) $class_id && (int) $assigned_section['section_id'] === (int) $section_id) {
                return true;
            }
        }

        return false;
    }

    private function normalizeResponse($payload)
    {
        $payload['status']  = isset($payload['status']) ? (bool) $payload['status'] : true;
        $payload['message'] = isset($payload['message']) ? $payload['message'] : '';
        return $payload;
    }
}
