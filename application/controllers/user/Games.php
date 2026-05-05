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
            'availability' => $this->input->get('availability'),
            'difficulty'   => $this->input->get('difficulty'),
            'search'       => trim((string) $this->input->get('search')),
            'sort'         => $this->input->get('sort') ?: 'newest',
        );
        $data = array(
            'title'         => 'Quiz Library',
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
            $this->session->set_flashdata('msg', '<div class="alert alert-warning text-left">This game is no longer available or is not assigned to you.</div>');
            redirect('user/games');
            return;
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
        $message = !empty($access_state['message']) ? $access_state['message'] : 'You cannot access this quiz right now.';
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
            $this->session->set_flashdata('msg', '<div class="alert alert-warning text-left">Could not start the quiz attempt.</div>');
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
            'title'         => 'Play Quiz',
            'challenge'     => $challenge,
            'rules'         => is_array($rules) ? $rules : array(),
            'questions'     => $questions,
            'attempt'       => $attempt,
            'scores'        => $this->games_model->getStudentChallengeScores($current_class, $challenge_id),
            'leaderboard'   => $this->games_model->getLeaderboard($filters),
            'level_summary' => $this->games_model->getStudentLevelSummary($current_class),
            'remaining_seconds' => $remaining_seconds,
            'descriptive_upload_settings' => $this->games_model->getDescriptiveUploadSettings(),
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

        $prepared = $this->prepareSubmissionPayload($challenge_id, $current_class, $raw_result);
        if (empty($prepared['status'])) {
            if ($this->input->is_ajax_request()) {
                $this->json(array('status' => 0, 'message' => $prepared['message']));
                return;
            }

            $this->session->set_flashdata('msg', '<div class="alert alert-danger text-left">' . html_escape($prepared['message']) . '</div>');
            redirect('user/games/play/' . $challenge_id);
            return;
        }
        $raw_result = $prepared['raw_result'];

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
        $message = $attempt_id ? 'Quiz submitted successfully.' : 'Could not submit quiz.';
        $this->session->set_flashdata('msg', '<div class="alert ' . $class . ' text-left">' . $message . '</div>');
        redirect('user/games');
    }

    public function scores()
    {
        $this->guard('game_scores');
        $this->session->set_userdata('top_menu', 'Games');
        $this->session->set_userdata('sub_menu', 'user/games/scores');
        $current_class = $this->currentClass();
        $this->renderList('Quiz Scores', $this->games_model->getStudentScores($current_class), array(
            'game_title'      => 'Quiz',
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
        $this->renderList('Quiz Leaderboard', $records, array(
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

    private function prepareSubmissionPayload($challenge_id, $current_class, $raw_result)
    {
        $challenge = $this->games_model->getChallenge($challenge_id);
        if (empty($challenge)) {
            return array('status' => false, 'message' => 'The selected quiz activity could not be found.');
        }

        $raw_result['answers'] = isset($raw_result['answers']) && is_array($raw_result['answers']) ? $raw_result['answers'] : array();
        $questions = $this->games_model->listQuestions($challenge['game_id'], true);
        $uploaded_paths = array();
        foreach ((array) $questions as $question) {
            if (empty($question['question_type']) || $question['question_type'] !== 'descriptive') {
                continue;
            }

            $question_id = (int) $question['id'];
            $interaction = !empty($question['interaction_json']) ? json_decode($question['interaction_json'], true) : array();
            $interaction = is_array($interaction) ? $interaction : array();
            $allow_attachment = !empty($interaction['allow_attachment']);

            $answer = isset($raw_result['answers'][$question_id]) ? $raw_result['answers'][$question_id] : '';
            $text = (string) $this->security->xss_clean($this->descriptiveAnswerTextValue($answer));
            $attachment = array();

            if ($allow_attachment) {
                $upload = $this->uploadDescriptiveAttachment('attachment_' . $question_id, $current_class, $challenge, $question_id);
                if (empty($upload['status'])) {
                    foreach ($uploaded_paths as $path) {
                        $this->deleteUploadedAttachmentPath($path);
                    }
                    return array('status' => false, 'message' => $upload['message']);
                }
                $attachment = !empty($upload['file']) ? $upload['file'] : array();
                if (!empty($attachment['path'])) {
                    $uploaded_paths[] = $attachment['path'];
                }
            }

            $raw_result['answers'][$question_id] = array(
                'text'       => $text,
                'attachment' => $attachment,
            );
        }

        return array('status' => true, 'raw_result' => $raw_result);
    }

    private function descriptiveAnswerTextValue($answer)
    {
        if (is_array($answer)) {
            if (isset($answer['text'])) {
                return (string) $answer['text'];
            }
            if (isset($answer['value'])) {
                return (string) $answer['value'];
            }
        }

        return (string) $answer;
    }

    private function uploadDescriptiveAttachment($field_name, $current_class, $challenge, $question_id)
    {
        if (!isset($_FILES[$field_name]) || empty($_FILES[$field_name]['name'])) {
            return array('status' => true, 'file' => array());
        }

        $file = $_FILES[$field_name];
        if (!empty($file['error']) && (int) $file['error'] !== UPLOAD_ERR_OK) {
            return array('status' => false, 'message' => 'The attachment for descriptive question ' . $question_id . ' could not be uploaded.');
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return array('status' => false, 'message' => 'The uploaded attachment for descriptive question ' . $question_id . ' is invalid.');
        }

        $settings = $this->games_model->getDescriptiveUploadSettings();
        $original_name = (string) $file['name'];
        $file_size = isset($file['size']) ? (int) $file['size'] : 0;
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $mime_type = strtolower((string) (isset($file['type']) ? $file['type'] : ''));
        $allowed_extensions = !empty($settings['allowed_extensions']) ? $settings['allowed_extensions'] : array();
        $allowed_mime_types = array_map('strtolower', !empty($settings['allowed_mime_types']) ? $settings['allowed_mime_types'] : array());

        if ($original_name === '' || $file_size <= 0) {
            return array('status' => false, 'message' => 'The uploaded attachment for descriptive question ' . $question_id . ' is empty.');
        }
        if (!empty($allowed_extensions) && !in_array($extension, $allowed_extensions, true)) {
            return array('status' => false, 'message' => 'The attachment type for descriptive question ' . $question_id . ' is not allowed.');
        }
        if (!empty($allowed_mime_types) && !in_array($mime_type, $allowed_mime_types, true)) {
            return array('status' => false, 'message' => 'The attachment file type for descriptive question ' . $question_id . ' is not allowed.');
        }
        if (!empty($settings['max_size']) && $file_size > (int) $settings['max_size']) {
            return array('status' => false, 'message' => 'The attachment for descriptive question ' . $question_id . ' must be smaller than ' . number_format(((int) $settings['max_size']) / 1048576, 2) . ' MB.');
        }

        $relative_dir = 'uploads/quiz_descriptive_answers/';
        $absolute_dir = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative_dir);
        if (!is_dir($absolute_dir) && !@mkdir($absolute_dir, 0777, true)) {
            return array('status' => false, 'message' => 'Could not prepare storage for descriptive attachments.');
        }

        $student_session_id = !empty($current_class['student_session_id']) ? (int) $current_class['student_session_id'] : 0;
        $base_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', pathinfo($original_name, PATHINFO_FILENAME));
        $file_name = 'quiz_desc_' . (int) $challenge['game_id'] . '_' . $question_id . '_' . $student_session_id . '_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 8);
        if ($base_name !== '') {
            $file_name .= '_' . substr($base_name, 0, 30);
        }
        $file_name .= '.' . $extension;

        $absolute_path = $absolute_dir . $file_name;
        if (!@move_uploaded_file($file['tmp_name'], $absolute_path)) {
            return array('status' => false, 'message' => 'Could not store the descriptive attachment for question ' . $question_id . '.');
        }

        return array(
            'status' => true,
            'file'   => array(
                'path'        => $relative_dir . $file_name,
                'name'        => $original_name,
                'mime'        => $mime_type,
                'size'        => $file_size,
                'extension'   => $extension,
                'uploaded_at' => date('Y-m-d H:i:s'),
            ),
        );
    }

    private function deleteUploadedAttachmentPath($relative_path)
    {
        $relative_path = trim((string) $relative_path);
        if ($relative_path === '') {
            return;
        }

        $absolute_path = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative_path);
        if (is_file($absolute_path)) {
            @unlink($absolute_path);
        }
    }
}
