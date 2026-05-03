<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Simulations extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('simulation_lab_lib');
        $this->session->set_userdata('top_menu', 'Games');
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
            'title'       => $this->lang->line('simulation_library') ? $this->lang->line('simulation_library') : 'Simulation Library',
            'simulations' => $this->simulation_lab_lib->filtered($filters),
            'categories'  => $this->simulation_lab_lib->categories(),
            'filters'     => $filters,
            'library_url' => site_url('admin/simulations'),
            'play_url'    => site_url('admin/simulations/play/'),
            'staff_view'  => true,
        );

        $this->session->set_userdata('sub_menu', 'admin/simulations');
        $this->load->view('layout/header', $data);
        $this->load->view('user/simulations/library', $data);
        $this->load->view('layout/footer', $data);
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
            'library_url' => site_url('admin/simulations'),
            'staff_view'  => true,
        );

        $this->session->set_userdata('sub_menu', 'admin/simulations');
        $this->load->view('layout/header', $data);
        $this->load->view('user/simulations/player', $data);
        $this->load->view('layout/footer', $data);
    }

    private function guard()
    {
        if (method_exists($this->module_lib, 'hasModule') && !$this->module_lib->hasModule('games')) {
            access_denied();
        }

        if (!$this->module_lib->hasActive('games')) {
            access_denied();
        }

        if (!$this->rbac->hasPrivilege('simulation_library', 'can_view') && !$this->rbac->hasPrivilege('game', 'can_view')) {
            access_denied();
        }
    }
}
