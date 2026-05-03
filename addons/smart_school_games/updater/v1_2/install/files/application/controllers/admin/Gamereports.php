<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Gamereports extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game_report', 'can_view');
        $this->session->set_userdata('sub_menu', 'admin/gamereports');

        $options = $this->games_model->getReportFilterOptions();
        $data = array(
            'title'          => 'Game Reports',
            'class_sections' => $options['class_sections'],
            'game_types'     => $options['game_types'],
        );

        $this->load->view('layout/header', $data);
        $this->load->view('admin/games/reports', $data);
        $this->load->view('layout/footer', $data);
    }

    public function games()
    {
        $this->guard('game_report', 'can_view');
        $filters = $this->filters();
        if (empty($filters['class_id']) || empty($filters['section_id']) || empty($filters['game_type_id'])) {
            $this->json(array('status' => true, 'data' => array()));
            return;
        }

        $this->json(array('status' => true, 'data' => $this->games_model->getReportGames($filters)));
    }

    public function data()
    {
        $this->guard('game_report', 'can_view');
        $filters = $this->filters();
        if (empty($filters['class_id']) || empty($filters['section_id']) || empty($filters['game_type_id']) || empty($filters['game_id'])) {
            $this->json(array(
                'status'  => false,
                'message' => 'Select class, section, game type, and game.',
                'data'    => array(),
            ));
            return;
        }

        if (!$this->games_model->currentStaffCanManageClassSection($filters['class_id'], $filters['section_id'], $filters['session_id'])) {
            access_denied();
        }

        $game = $this->games_model->getGame($filters['game_id']);
        if (empty($game) || (int) $game['game_type_id'] !== (int) $filters['game_type_id']) {
            $this->json(array('status' => false, 'message' => 'Invalid game selection.', 'data' => array()));
            return;
        }

        $assigned_games = $this->games_model->getReportGames($filters);
        $assigned_ids   = array_map('intval', array_column($assigned_games, 'id'));
        if (!in_array((int) $filters['game_id'], $assigned_ids, true)) {
            $this->json(array('status' => false, 'message' => 'This game is not assigned to the selected class and section.', 'data' => array()));
            return;
        }

        $this->json(array(
            'status' => true,
            'data'   => $this->games_model->getGameReportData($filters),
        ));
    }

    private function filters()
    {
        return array(
            'session_id'    => $this->input->get_post('session_id') ?: $this->games_model->getCurrentSessionId(),
            'class_id'      => $this->input->get_post('class_id'),
            'section_id'    => $this->input->get_post('section_id'),
            'game_type_id'  => $this->input->get_post('game_type_id'),
            'game_id'       => $this->input->get_post('game_id'),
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

    private function normalizeResponse($payload)
    {
        $payload['status']  = isset($payload['status']) ? (bool) $payload['status'] : true;
        $payload['message'] = isset($payload['message']) ? $payload['message'] : '';
        return $payload;
    }
}
