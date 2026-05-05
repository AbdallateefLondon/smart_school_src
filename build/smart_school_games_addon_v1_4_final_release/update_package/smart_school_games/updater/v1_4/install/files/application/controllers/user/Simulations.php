<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Simulations extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('simulation_lab_lib');
    }

    public function index()
    {
        $this->guard();
        $filters = array(
            'category'   => $this->input->get('category', true),
            'difficulty' => $this->input->get('difficulty', true),
            'search'     => $this->input->get('search', true),
        );

        $data = array(
            'title'       => 'Simulation Library',
            'simulations' => $this->simulation_lab_lib->filtered($filters),
            'categories'  => $this->simulation_lab_lib->categories(),
            'filters'     => $filters,
            'library_url' => site_url('user/simulations'),
            'play_url'    => site_url('user/simulations/play/'),
        );

        $this->session->set_userdata('top_menu', 'Simulations');
        $this->session->set_userdata('sub_menu', 'user/simulations');
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/simulations/library', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function play($slug = null)
    {
        $this->guard();
        $simulation = $this->simulation_lab_lib->get($slug);
        if (empty($simulation)) {
            show_404();
        }

        $data = array(
            'title'       => $simulation['title'],
            'simulation'  => $simulation,
            'library_url' => site_url('user/simulations'),
        );

        $this->session->set_userdata('top_menu', 'Simulations');
        $this->session->set_userdata('sub_menu', 'user/simulations');
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/simulations/player', $data);
        $this->load->view('layout/student/footer', $data);
    }

    private function guard()
    {
        if (method_exists($this->module_lib, 'hasModule') && !$this->module_lib->hasModule('games')) {
            redirect('user/user/unauthorized');
        }

        if (!$this->module_lib->hasActive('games') || !$this->studentmodule_lib->hasActive('games')) {
            redirect('user/user/unauthorized');
        }

        if ($this->studentmodule_lib->hasModule('simulation_library') && !$this->studentmodule_lib->hasActive('simulation_library')) {
            redirect('user/user/unauthorized');
        }
    }
}
