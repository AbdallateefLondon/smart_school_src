<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Games extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
    }

    public function index()
    {
        $this->guard('games');
        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games');
        $current_class = $this->currentClass();
        $filters = array(
            'game_type_id' => $this->input->get('game_type_id'),
            'difficulty'   => $this->input->get('difficulty'),
            'sort'         => $this->input->get('sort') ?: 'newest',
        );
        $data = array(
            'title'         => 'Game Library',
            'games'         => $this->games_model->getStudentGameLibrary($current_class, $filters),
            'game_types'    => $this->games_model->getStudentLibraryGameTypes(),
            'filters'       => $filters,
            'level_summary' => $this->games_model->getStudentLevelSummary($current_class),
        );
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/games/library', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function view($game_id)
    {
        $this->guard('games');
        $current_class = $this->currentClass();
        $game = $this->games_model->getStudentGameDetails($current_class, $game_id);
        if (empty($game)) {
            show_404();
        }

        $data = array(
            'title'         => $game['title'],
            'game'          => $game,
            'level_summary' => $this->games_model->getStudentLevelSummary($current_class),
        );
        if (!empty($game['featured_challenge'])) {
            $data['access_state'] = !empty($game['featured_access_state']) ? $game['featured_access_state'] : $this->games_model->getStudentChallengeAccessState($game['featured_challenge']['id'], $current_class['student_session_id']);
        } else {
            $data['access_state'] = array('allowed' => false, 'status' => 'inactive', 'message' => 'No published challenge is available for this game.');
        }
        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games');
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/games/details', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function challenges($game_id = null)
    {
        $this->guard('game_challenges');
        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games/challenges');
        $current_class = $this->currentClass();
        $this->renderList('Challenges', $this->games_model->getStudentChallenges($current_class, $game_id), array(
            'title'          => 'Title',
            'game_title'     => 'Game',
            'challenge_type' => 'Type',
            'max_attempts'   => 'Max Attempts',
            'start_at'       => 'Start',
            'end_at'         => 'End',
        ), array(
            'row_actions' => array(
                'play' => site_url('user/games/play/'),
            ),
        ));
    }

    public function play($challenge_id)
    {
        $this->guard('play_games');
        $current_class = $this->currentClass();
        $access_state = $this->games_model->getStudentChallengeAccessState($challenge_id, $current_class['student_session_id']);
        if (empty($access_state['allowed'])) {
            $challenge = $this->games_model->getChallenge($challenge_id);
            $message = !empty($access_state['message']) ? $access_state['message'] : 'You cannot access this game right now.';
            $this->session->set_flashdata('msg', '<div class="alert alert-warning text-left">' . html_escape($message) . '</div>');
            if (!empty($challenge['game_id'])) {
                redirect('user/games/view/' . $challenge['game_id']);
                return;
            }
            redirect('user/user/unauthorized');
        }

        $challenge = $this->games_model->getChallenge($challenge_id);
        $attempt = $this->games_model->beginAttempt($challenge_id, $current_class['student_session_id'], array(
            'ip_address' => $this->input->ip_address(),
            'user_agent' => $this->input->user_agent(),
        ));
        if (empty($attempt)) {
            $this->session->set_flashdata('msg', '<div class="alert alert-warning text-left">Could not start the game attempt.</div>');
            redirect('user/games/view/' . $challenge['game_id']);
            return;
        }
        $rules     = !empty($challenge['rules_json']) ? json_decode($challenge['rules_json'], true) : array();
        $questions = $this->games_model->listQuestions($challenge['game_id'], true);
        $started_at = !empty($attempt['started_at']) ? $attempt['started_at'] : date('Y-m-d H:i:s');
        $elapsed_seconds = max(0, strtotime(date('Y-m-d H:i:s')) - strtotime($started_at));
        $remaining_seconds = !empty($challenge['time_limit_seconds'])
            ? max(0, (int) $challenge['time_limit_seconds'] - $elapsed_seconds)
            : 0;
        if (!empty($challenge['end_at'])) {
            $window_remaining = max(0, strtotime($challenge['end_at']) - strtotime(date('Y-m-d H:i:s')));
            $remaining_seconds = $remaining_seconds > 0 ? min($remaining_seconds, $window_remaining) : $window_remaining;
        }
        $filters   = array(
            'session_id' => $this->games_model->getCurrentClassSessionId($current_class),
            'game_id'    => $challenge['game_id'],
            'class_id'   => $current_class['class_id'],
            'section_id' => $current_class['section_id'],
        );

        $data = array(
            'title'         => 'Play Challenge',
            'challenge'     => $challenge,
            'rules'         => is_array($rules) ? $rules : array(),
            'questions'     => $questions,
            'attempt'       => $attempt,
            'scores'        => $this->games_model->getStudentChallengeScores($current_class, $challenge_id),
            'leaderboard'   => $this->games_model->getLeaderboard($filters),
            'level_summary' => $this->games_model->getStudentLevelSummary($current_class),
            'remaining_seconds' => $remaining_seconds,
        );

        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games/challenges');
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/games/play', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function submit($challenge_id)
    {
        $this->guard('play_games');
        $current_class = $this->currentClass();

        $raw_result = $this->input->post('raw_result');
        if (is_string($raw_result)) {
            $decoded = json_decode($raw_result, true);
            $raw_result = is_array($decoded) ? $decoded : array();
        } elseif (!is_array($raw_result)) {
            $raw_result = array(
                'score'     => $this->input->post('score'),
                'max_score' => $this->input->post('max_score'),
                'points'    => $this->input->post('points'),
            );
        }

        $attempt_id = $this->games_model->submitAttempt($challenge_id, $current_class['student_session_id'], $raw_result, array(
            'attempt_id'       => (int) $this->input->post('attempt_id'),
            'duration_seconds' => $this->input->post('duration_seconds'),
            'ip_address'       => $this->input->ip_address(),
            'user_agent'       => $this->input->user_agent(),
        ));

        if ($this->input->is_ajax_request()) {
            $this->json(array('status' => $attempt_id ? 1 : 0, 'attempt_id' => $attempt_id));
            return;
        }

        $class   = $attempt_id ? 'alert-success' : 'alert-danger';
        $message = $attempt_id ? 'Challenge submitted successfully.' : 'Could not submit challenge.';
        $this->session->set_flashdata('msg', '<div class="alert ' . $class . ' text-left">' . $message . '</div>');
        redirect('user/games');
    }

    public function scores()
    {
        $this->guard('game_scores');
        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games/scores');
        $current_class = $this->currentClass();
        $this->renderList('Scores', $this->games_model->getStudentScores($current_class), array(
            'game_title'      => 'Game',
            'challenge_title' => 'Challenge',
            'score'           => 'Score',
            'points'          => 'Points',
            'percentage'      => 'Percentage',
            'published_at'    => 'Published',
        ), array(
            'level_summary'    => $this->games_model->getStudentLevelSummary($current_class),
            'level_comparison' => $this->games_model->getClassLevelComparison($current_class, 10),
        ));
    }

    public function achievements()
    {
        $this->guard('game_achievements');
        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games/achievements');
        $this->renderList('Achievements', $this->games_model->getStudentAchievements($this->currentClass()), array(
            'title'            => 'Title',
            'achievement_type' => 'Type',
            'game_title'       => 'Game',
            'points'           => 'Points',
            'awarded_at'       => 'Awarded',
        ));
    }

    public function leaderboard($game_id)
    {
        $this->guard('game_leaderboard');
        $current_class = $this->currentClass();
        $filters = array(
            'session_id' => $this->games_model->getCurrentClassSessionId($current_class),
            'game_id'    => $game_id,
            'class_id'   => $current_class['class_id'],
            'section_id' => $current_class['section_id'],
        );
        $records = $this->games_model->getLeaderboard($filters);

        if ($this->input->is_ajax_request() || $this->input->get('format') === 'json') {
            $this->json(array('status' => 1, 'data' => $records));
            return;
        }

        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games/leaderboard');
        $this->renderList('Leaderboard', $records, array(
            'rank_position' => 'Rank',
            'student_name'   => 'Student Name',
            'points'         => 'Points',
            'total_points'   => 'Total Points',
            'level_badge'    => 'Level',
            'level_progress' => 'Progress',
        ), array(
            'level_summary' => $this->games_model->getStudentLevelSummary($current_class),
        ));
    }

    private function guard($student_permission)
    {
        if (!$this->games_model->moduleActive() || !$this->studentmodule_lib->hasActive($student_permission)) {
            redirect('user/user/unauthorized');
        }
    }

    private function currentClass()
    {
        if (!$this->session->has_userdata('current_class')) {
            redirect('user/user/choose');
        }

        $current_class = $this->session->userdata('current_class');
        return (array) $current_class;
    }

    private function json($payload)
    {
        $payload = $this->normalizeResponse($payload);
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }

    private function renderList($title, $records, $columns, $extra = array())
    {
        $data = array('title' => $title, 'records' => $records, 'columns' => $columns);
        if (!empty($extra) && is_array($extra)) {
            $data = array_merge($data, $extra);
        }
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/games/list', $data);
        $this->load->view('layout/student/footer', $data);
    }

    private function normalizeResponse($payload)
    {
        $payload['status']  = isset($payload['status']) ? (bool) $payload['status'] : true;
        $payload['message'] = isset($payload['message']) ? $payload['message'] : '';
        return $payload;
    }
}
