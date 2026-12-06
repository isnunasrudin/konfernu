<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin extends MY_Controller
{
	public function index()
	{
		$this->require_role('admin');
		$this->render('admin/dashboard', array('title' => 'Ringkasan'));
	}
}
