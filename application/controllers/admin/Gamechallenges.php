<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Gamechallenges extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game_challenge', 'can_view');
        $this->session->set_userdata('sub_menu', 'admin/gamechallenges');
        $this->renderList('Challenges', $this->games_model->listChallenges($this->filters()), array(
            'title'          => 'Title',
            'game_title'     => 'Game',
            'challenge_type' => 'Type',
            'score_policy'   => 'Score Policy',
            'max_attempts'   => 'Max Attempts',
            'status'         => 'Status',
        ));
    }

    public function create()
    {
        $this->guard('game_challenge', 'can_add');
        $data               = $this->payload();
        if (!$this->games_model->currentStaffCanManageGame($data['game_id'])) {
            access_denied();
        }
        $data['created_by'] = $this->customlib->getStaffID();
        $id                 = $this->games_model->saveChallenge($data);
        $this->json(array('status' => $id ? 1 : 0, 'id' => $id));
    }

    public function edit($id)
    {
        $this->guard('game_challenge', 'can_edit');
        $challenge = $this->games_model->getChallenge($id);
        if (empty($challenge) || !$this->games_model->currentStaffCanManageGame($challenge['game_id'])) {
            access_denied();
        }
        $data       = $this->payload();
        $data['id'] = $id;
        $saved_id   = $this->games_model->saveChallenge($data);
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    public function publish($id)
    {
        $this->guard('game_challenge', 'can_edit');
        $challenge = $this->games_model->getChallenge($id);
        if (empty($challenge) || !$this->games_model->currentStaffCanManageGame($challenge['game_id'])) {
            access_denied();
        }
        $saved_id = $this->games_model->saveChallenge(array(
            'id'          => $id,
            'status'      => 'published',
            'approved_by' => $this->customlib->getStaffID(),
        ));
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    public function delete($id)
    {
        $this->guard('game_challenge', 'can_delete');
        $challenge = $this->games_model->getChallenge($id);
        if (empty($challenge) || !$this->games_model->currentStaffCanManageGame($challenge['game_id'])) {
            access_denied();
        }
        $this->json(array('status' => $this->games_model->deleteChallenge($id) ? 1 : 0));
    }

    private function payload()
    {
        return array(
            'session_id'          => $this->input->post('session_id') ?: $this->games_model->getCurrentSessionId(),
            'game_id'             => $this->input->post('game_id'),
            'title'               => $this->input->post('title', true),
            'description'         => $this->input->post('description', true),
            'instructions'        => $this->input->post('instructions', true),
            'challenge_type'      => $this->input->post('challenge_type', true) ?: 'standard',
            'scoring_mode'        => $this->input->post('scoring_mode', true) ?: 'points',
            'score_policy'        => $this->input->post('score_policy', true) ?: 'best_attempt',
            'max_attempts'        => $this->input->post('max_attempts') ?: 1,
            'time_limit_seconds'  => $this->input->post('time_limit_seconds') ?: null,
            'rules_json'          => $this->input->post('rules_json'),
            'rules_version'       => $this->input->post('rules_version') ?: 1,
            'score_policy_json'   => $this->input->post('score_policy_json'),
            'start_at'            => $this->input->post('start_at') ?: null,
            'end_at'              => $this->input->post('end_at') ?: null,
            'publish_result'      => $this->input->post('publish_result') ? 1 : 0,
            'status'              => $this->input->post('status', true) ?: 'draft',
            'is_active'           => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
        );
    }

    private function filters()
    {
        return array(
            'session_id' => $this->input->get('session_id'),
            'game_id'    => $this->input->get('game_id'),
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
