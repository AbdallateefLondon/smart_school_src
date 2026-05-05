<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Gamescores extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game_score', 'can_view');
        $this->session->set_userdata('sub_menu', 'admin/gamescores');
        $this->renderList('Scores', $this->games_model->listScores($this->filters()), array(
            'game_title'      => 'Game',
            'challenge_title' => 'Challenge',
            'admission_no'    => 'Admission No',
            'firstname'       => 'First Name',
            'lastname'        => 'Last Name',
            'score'           => 'Score',
            'points'          => 'Points',
            'result_status'   => 'Status',
        ));
    }

    public function create()
    {
        $this->guard('game_score', 'can_add');
        $data              = $this->payload();
        if (!$this->games_model->currentStaffCanManageClassSection($data['class_id'], $data['section_id'], $data['session_id'])) {
            access_denied();
        }
        $data['scored_by'] = $this->customlib->getStaffID();
        $id                = $this->games_model->saveManualScore($data);
        $this->json(array('status' => $id ? 1 : 0, 'id' => $id));
    }

    public function edit($id)
    {
        $this->guard('game_score', 'can_edit');
        $data       = $this->payload();
        if (!$this->games_model->currentStaffCanManageClassSection($data['class_id'], $data['section_id'], $data['session_id'])) {
            access_denied();
        }
        $data['id'] = $id;
        $saved_id   = $this->games_model->saveManualScore($data);
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    public function approve($id)
    {
        $this->guard('game_score', 'can_edit');
        $score = $this->games_model->getScore($id);
        if (empty($score) || !$this->games_model->currentStaffCanManageClassSection($score['class_id'], $score['section_id'], $score['session_id'])) {
            access_denied();
        }
        $saved_id = $this->games_model->updateScoreStatus($id, 'approved', $this->customlib->getStaffID());
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    public function publish($id)
    {
        $this->guard('game_score', 'can_edit');
        $score = $this->games_model->getScore($id);
        if (empty($score) || !$this->games_model->currentStaffCanManageClassSection($score['class_id'], $score['section_id'], $score['session_id'])) {
            access_denied();
        }
        $saved_id = $this->games_model->updateScoreStatus($id, 'published', $this->customlib->getStaffID(), true);
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    private function payload()
    {
        return array(
            'session_id'          => $this->input->post('session_id') ?: $this->games_model->getCurrentSessionId(),
            'game_id'             => $this->input->post('game_id'),
            'challenge_id'        => $this->input->post('challenge_id') ?: null,
            'participant_id'      => $this->input->post('participant_id'),
            'attempt_id'          => $this->input->post('attempt_id') ?: null,
            'student_session_id'  => $this->input->post('student_session_id'),
            'class_id'            => $this->input->post('class_id'),
            'section_id'          => $this->input->post('section_id'),
            'score'               => $this->input->post('score') ?: 0,
            'max_score'           => $this->input->post('max_score') ?: null,
            'percentage'          => $this->input->post('percentage') ?: null,
            'points'              => $this->input->post('points') ?: 0,
            'score_policy'        => $this->input->post('score_policy', true) ?: 'manual_only',
            'result_status'       => $this->input->post('result_status', true) ?: 'draft',
            'remarks'             => $this->input->post('remarks', true),
        );
    }

    private function filters()
    {
        return array(
            'session_id'          => $this->input->get('session_id'),
            'game_id'             => $this->input->get('game_id'),
            'challenge_id'        => $this->input->get('challenge_id'),
            'class_id'            => $this->input->get('class_id'),
            'section_id'          => $this->input->get('section_id'),
            'student_session_id'  => $this->input->get('student_session_id'),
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
