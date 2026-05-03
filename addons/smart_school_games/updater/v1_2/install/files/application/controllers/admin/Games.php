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
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game', 'can_view');
        $this->games_model->ensureDefaultGameTypes($this->customlib->getStaffID());
        $this->session->set_userdata('sub_menu', 'admin/games');
        $records = $this->games_model->listGames($this->filters());
        $this->renderList('Games', $records, array(
            'title'          => 'Title',
            'game_type_name' => 'Type',
            'difficulty'     => 'Difficulty',
            'status'         => 'Status',
            'start_date'     => 'Start Date',
            'end_date'       => 'End Date',
            'is_active'      => 'Active',
        ));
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
            $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">Game created successfully.</div>');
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
            $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">Game updated successfully.</div>');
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

        $message = $deleted ? 'Game deleted successfully.' : 'Could not delete game.';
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
            'title'             => 'Game Details',
            'game'              => $game,
            'class_sections'    => $this->games_model->getGameClassSections($id),
            'challenges'        => $this->games_model->listChallenges(array('session_id' => $game['session_id'], 'game_id' => $id)),
            'questions'         => $this->games_model->listQuestions($id),
            'participant_count' => $this->games_model->getGameParticipantCount($id),
            'score_summary'     => $this->games_model->getGameScoreSummary($id),
            'achievements'      => $this->games_model->getGameAchievementRows($id, 10),
            'can_edit'          => $this->rbac->hasPrivilege('game', 'can_edit'),
            'can_delete'        => $this->rbac->hasPrivilege('game', 'can_delete'),
        );

        $this->session->set_userdata('sub_menu', 'admin/games');
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/details', $data);
        $this->load->view('layout/footer', $data);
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
            'title'         => 'Manage Questions',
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
            'start_date'        => $this->input->post('start_date') ?: null,
            'end_date'          => $this->input->post('end_date') ?: null,
            'assigned_staff_id' => $staff_id,
            'created_by'        => $staff_id,
            'is_active'         => 1,
        ));

        if (empty($game_id)) {
            return array('status' => false, 'message' => 'Could not create game.', 'errors' => array('game' => 'Could not create game.'));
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
            'score_policy'       => 'best_attempt',
            'max_attempts'       => max(1, (int) $this->input->post('max_attempts')),
            'time_limit_seconds' => $this->input->post('time_limit_seconds') !== '' ? (int) $this->input->post('time_limit_seconds') : null,
            'rules_json'         => json_encode(array('engine' => $game_type['engine_key'], 'questions' => array())),
            'rules_version'      => 1,
            'score_policy_json'  => json_encode(array('policy' => 'best_attempt', 'points_per_item' => 1)),
            'start_at'           => $this->dateTimeBoundary($this->input->post('start_date'), '00:00:00'),
            'end_at'             => $this->dateTimeBoundary($this->input->post('end_date'), '23:59:59'),
            'publish_result'     => $status === 'published' ? 1 : 0,
            'status'             => $status,
            'created_by'         => $staff_id,
            'approved_by'        => $status === 'published' ? $staff_id : null,
            'is_active'          => 1,
        ));

        return array(
            'status'       => !empty($challenge_id),
            'message'      => !empty($challenge_id) ? 'Game created successfully.' : 'Game created, but content could not be attached.',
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
            'start_date'        => $this->input->post('start_date') ?: null,
            'end_date'          => $this->input->post('end_date') ?: null,
            'assigned_staff_id' => $staff_id,
            'is_active'         => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
        ));

        if ($saved_id) {
            $this->games_model->replaceClassSections($id, $class_section_ids, $staff_id);
        }

        return array(
            'status'  => !empty($saved_id),
            'message' => !empty($saved_id) ? 'Game updated successfully.' : 'Could not update game.',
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

        if (!in_array($question_type, array('mcq', 'image_choice', 'true_false', 'fill_blank', 'fill_blank_drag', 'drag_drop', 'word_arrangement', 'sentence_ordering', 'sequencing', 'matching', 'flashcard'), true)) {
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
            $correct = $this->input->post('correct_option', true);
            $choice_options = $this->choiceOptionsFromPost();
            if (($question_type === 'mcq' && (trim((string) $this->input->post('option_a', true)) === '' || trim((string) $this->input->post('option_b', true)) === '')) || count($choice_options) < 2 || $correct === '') {
                $errors['answers'] = 'Add at least two options and choose the correct option.';
            }
            $interaction['data'] = array(
                'options' => $choice_options,
                'correct' => $correct,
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
            $correct = 'completed';
            $back = trim((string) $this->input->post('flashcard_back', true));
            if ($back === '') {
                $errors['answers'] = 'Enter the back side of the flashcard.';
            }
            $interaction['data'] = array('front' => $question_text, 'back' => $back);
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

    private function dateTimeBoundary($date, $time)
    {
        return !empty($date) ? $date . ' ' . $time : null;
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

    private function renderCreate($errors, $old)
    {
        $data = array(
            'title'          => 'Create Game',
            'templates'      => $this->games_model->getTemplateGameTypes(),
            'class_sections' => $this->games_model->getClassSectionOptions(),
            'errors'         => $errors,
            'old'            => is_array($old) ? $old : array(),
            'form_action'    => site_url('admin/games/create'),
            'submit_label'   => 'Create Game',
            'is_edit'        => false,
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

        $data = array(
            'title'          => 'Edit Game',
            'game'           => $game,
            'templates'      => $this->games_model->getTemplateGameTypes(),
            'class_sections' => $this->games_model->getClassSectionOptions(),
            'errors'         => $errors,
            'old'            => is_array($old) ? $old : array(),
            'form_action'    => site_url('admin/games/edit/' . $game['id']),
            'submit_label'   => 'Update Game',
            'is_edit'        => true,
        );
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/create', $data);
        $this->load->view('layout/footer', $data);
    }

    private function normalizeResponse($payload)
    {
        $payload['status']  = isset($payload['status']) ? (bool) $payload['status'] : true;
        $payload['message'] = isset($payload['message']) ? $payload['message'] : '';
        return $payload;
    }
}
