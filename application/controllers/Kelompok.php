<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kelompok extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Group_model');
	}

	public function index()
	{
		$this->render('groups/index', array(
			'title' => 'Kelompok',
			'groups' => $this->Group_model->all()
		));
	}
}
