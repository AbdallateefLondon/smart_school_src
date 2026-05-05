<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Gameachievements extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game_achievement', 'can_view');
        $this->session->set_userdata('sub_menu', 'admin/gamereports');
        $this->renderList('Achievements', $this->games_model->listAchievements($this->filters()), array(
            'title'            => 'Title',
            'achievement_type' => 'Type',
            'game_title'       => 'Game',
            'admission_no'     => 'Admission No',
            'firstname'        => 'First Name',
            'lastname'         => 'Last Name',
            'points'           => 'Points',
            'is_published'     => 'Published',
        ));
    }

    public function create()
    {
        $this->guard('game_achievement', 'can_add');
        $data               = $this->payload();
        if (!$this->games_model->currentStaffCanManageClassSection($data['class_id'], $data['section_id'], $data['session_id'])) {
            access_denied();
        }
        $data['awarded_by'] = $this->customlib->getStaffID();
        $data['awarded_at'] = $this->input->post('awarded_at') ?: date('Y-m-d H:i:s');
        $id                 = $this->games_model->saveAchievement($data);
        $this->json(array('status' => $id ? 1 : 0, 'id' => $id));
    }

    public function edit($id)
    {
        $this->guard('game_achievement', 'can_edit');
        $data       = $this->payload();
        if (!$this->games_model->currentStaffCanManageClassSection($data['class_id'], $data['section_id'], $data['session_id'])) {
            access_denied();
        }
        $data['id'] = $id;
        $saved_id   = $this->games_model->saveAchievement($data);
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    public function publish($id)
    {
        $this->guard('game_achievement', 'can_edit');
        $achievement = $this->games_model->getAchievement($id);
        if (empty($achievement) || !$this->games_model->currentStaffCanManageClassSection($achievement['class_id'], $achievement['section_id'], $achievement['session_id'])) {
            access_denied();
        }
        $saved_id = $this->games_model->publishAchievement($id, true);
        $this->json(array('status' => $saved_id ? 1 : 0, 'id' => $saved_id));
    }

    private function payload()
    {
        return array(
            'session_id'          => $this->input->post('session_id') ?: $this->games_model->getCurrentSessionId(),
            'game_id'             => $this->input->post('game_id') ?: null,
            'challenge_id'        => $this->input->post('challenge_id') ?: null,
            'score_id'            => $this->input->post('score_id') ?: null,
            'student_session_id'  => $this->input->post('student_session_id'),
            'class_id'            => $this->input->post('class_id'),
            'section_id'          => $this->input->post('section_id'),
            'achievement_type'    => $this->input->post('achievement_type', true) ?: 'badge',
            'title'               => $this->input->post('title', true),
            'description'         => $this->input->post('description', true),
            'badge_icon'          => $this->input->post('badge_icon', true),
            'rank_position'       => $this->input->post('rank_position') ?: null,
            'points'              => $this->input->post('points') ?: 0,
            'is_published'        => $this->input->post('is_published') ? 1 : 0,
        );
    }

    private function filters()
    {
        return array(
            'session_id'          => $this->input->get('session_id'),
            'game_id'             => $this->input->get('game_id'),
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
