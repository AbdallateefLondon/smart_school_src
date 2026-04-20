<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Gameleaderboard extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game_leaderboard', 'can_view');
        $this->session->set_userdata('sub_menu', 'admin/gameleaderboard');
        $filters = $this->filters();
        $this->guardScope($filters);
        $this->renderList('Leaderboard', $this->games_model->getLeaderboard($filters), array(
            'rank_position' => 'Rank',
            'student_name'   => 'Student Name',
            'class'          => 'Class',
            'section'        => 'Section',
            'points'         => 'Points',
            'total_points'   => 'Total Points',
            'level_badge'    => 'Level',
            'level_progress' => 'Progress',
        ));
    }

    public function rebuild()
    {
        $this->guard('game_leaderboard', 'can_view');
        $filters = $this->filters();
        $this->guardScope($filters);
        $count = $this->games_model->rebuildLeaderboard($filters);
        $this->json(array('status' => $count !== false ? 1 : 0, 'rows' => $count));
    }

    private function filters()
    {
        return array(
            'session_id'   => $this->input->get_post('session_id'),
            'game_id'      => $this->input->get_post('game_id'),
            'challenge_id' => $this->input->get_post('challenge_id'),
            'class_id'     => $this->input->get_post('class_id'),
            'section_id'   => $this->input->get_post('section_id'),
        );
    }

    private function guard($category, $permission)
    {
        if (!$this->games_model->moduleActive() || !$this->rbac->hasPrivilege($category, $permission)) {
            access_denied();
        }
    }

    private function guardScope($filters)
    {
        if (!empty($filters['game_id']) && !$this->games_model->currentStaffCanManageGame($filters['game_id'])) {
            access_denied();
        }

        if (!empty($filters['class_id']) && !empty($filters['section_id'])) {
            $session_id = !empty($filters['session_id']) ? $filters['session_id'] : $this->games_model->getCurrentSessionId();
            if (!$this->games_model->currentStaffCanManageClassSection($filters['class_id'], $filters['section_id'], $session_id)) {
                access_denied();
            }
        }
    }

    private function json($payload)
    {
        $payload = $this->normalizeResponse($payload);
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }

    private function renderList($title, $records, $columns)
    {
        $data = array('title' => $title, 'records' => $records, 'columns' => $columns);
        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/list', $data);
        $this->load->view('layout/footer', $data);
    }

    private function normalizeResponse($payload)
    {
        $payload['status']  = isset($payload['status']) ? (bool) $payload['status'] : true;
        $payload['message'] = isset($payload['message']) ? $payload['message'] : '';
        return $payload;
    }
}
