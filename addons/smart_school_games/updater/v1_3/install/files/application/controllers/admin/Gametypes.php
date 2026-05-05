<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Gametypes extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game_type', 'can_view');
        $this->session->set_userdata('sub_menu', 'admin/gametypes');
        $this->renderList('Game Types', $this->games_model->listGameTypes(), array(
            'name'               => 'Name',
            'short_code'         => 'Short Code',
            'engine_key'         => 'Engine',
            'scoring_mode'       => 'Scoring',
            'participation_mode' => 'Participation',
            'is_active'          => 'Active',
        ));
    }

    public function create()
    {
        $this->guard('game_type', 'can_add');
        $id = $this->games_model->saveGameType($this->payload());
        $this->json(array('status' => $id ? 1 : 0, 'id' => $id));
    }

    public function edit($id)
    {
        $this->guard('game_type', 'can_edit');
        $data       = $this->payload();
        $data['id'] = $id;
        $saved_id   = $this->games_model->saveGameType($data);
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    public function delete($id)
    {
        $this->guard('game_type', 'can_delete');
        $this->json(array('status' => $this->games_model->deleteGameType($id) ? 1 : 0));
    }

    private function payload()
    {
        return array(
            'name'               => $this->input->post('name', true),
            'short_code'         => $this->input->post('short_code', true),
            'description'        => $this->input->post('description', true),
            'engine_key'         => $this->input->post('engine_key', true),
            'scoring_mode'       => $this->input->post('scoring_mode', true) ?: 'points',
            'participation_mode' => $this->input->post('participation_mode', true) ?: 'individual',
            'is_active'          => $this->input->post('is_active') === null ? 1 : (int) $this->input->post('is_active'),
            'created_by'         => $this->customlib->getStaffID(),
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
