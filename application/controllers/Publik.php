<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Publik extends CI_Controller
{
	public function index($token = '')
	{
		$this->load->model('Credential_model');
		$this->load->model('Settings_model');
		$card = preg_match('/^[A-Za-z0-9_-]{32,64}$/', $token) ? $this->Credential_model->public_by_hash(hash('sha256', $token)) : FALSE;
		$fields = json_decode($this->Settings_model->get('public_profile_fields', '[]'), TRUE);
		$this->load->view('layouts/public_card', array(
			'conference_name' => $this->Settings_model->get('conference_name', 'Konferensi Cabang PCNU Trenggalek'),
			'conference_logo' => $this->Settings_model->get('conference_logo'),
			'card' => $card,
			'fields' => is_array($fields) ? $fields : array()
		));
	}
}
