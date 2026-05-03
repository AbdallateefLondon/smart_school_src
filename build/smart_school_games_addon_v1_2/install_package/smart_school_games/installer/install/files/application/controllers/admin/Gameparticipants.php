<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Gameparticipants extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('games_model');
        $this->session->set_userdata('top_menu', 'Games');
    }

    public function index()
    {
        $this->guard('game_participation', 'can_view');
        $this->session->set_userdata('sub_menu', 'admin/gameparticipants');
        $this->renderList('Participation', $this->games_model->listParticipants($this->filters()), array(
            'game_title'   => 'Game',
            'admission_no' => 'Admission No',
            'firstname'    => 'First Name',
            'lastname'     => 'Last Name',
            'class'        => 'Class',
            'section'      => 'Section',
            'status'       => 'Status',
        ));
    }

    public function assign()
    {
        $this->guard('game_participation', 'can_add');

        $game_id = $this->input->post('game_id');
        if (!$this->games_model->currentStaffCanManageGame($game_id)) {
            access_denied();
        }
        $count   = 0;

        if ($this->input->post('class_id') && $this->input->post('section_id')) {
            $count = $this->games_model->assignClassStudents(
                $game_id,
                $this->input->post('class_id'),
                $this->input->post('section_id'),
                $this->customlib->getStaffID()
            );
        } else {
            $student_session_ids = $this->input->post('student_session_ids');
            if (!is_array($student_session_ids)) {
                $student_session_ids = array_filter(explode(',', (string) $student_session_ids));
            }
            $count = $this->games_model->assignStudentSessions($game_id, $student_session_ids, $this->customlib->getStaffID());
        }

        $this->json(array('status' => $count !== false ? 1 : 0, 'assigned' => $count));
    }

    private function filters()
    {
        return array(
            'session_id'          => $this->input->get('session_id'),
            'game_id'             => $this->input->get('game_id'),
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
