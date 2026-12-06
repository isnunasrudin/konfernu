<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Publik extends CI_Controller
{
	public function logo($filename = '')
	{
		if ( ! preg_match('/\A[a-f0-9]{32}(?:[0-9]{1,3})?\.(?:jpe?g|png|webp)\z/i', $filename)) show_404();
		$this->load->library('private_documents');
		$path = $this->private_documents->absolute_path('logos/' . $filename);
		if ( ! $path) show_404();
		$mime = mime_content_type($path);
		if ( ! in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), TRUE)) show_404();
		$this->output->set_content_type($mime)
			->set_header('X-Content-Type-Options: nosniff')
			->set_output(file_get_contents($path));
	}

	public function index($token = '')
	{
		$this->load->model('Credential_model');
		$this->load->model('Settings_model');
		$card = preg_match('/^[A-Za-z0-9_-]{32,64}$/', $token) ? $this->Credential_model->public_by_hash(hash('sha256', $token)) : FALSE;
		$fields = json_decode($this->Settings_model->get('public_profile_fields', '[]'), TRUE);
		$fields = is_array($fields) ? $fields : array();
		$activities = NULL;
		if ($card && in_array('activities', $fields, TRUE)) {
			$this->load->model('Event_model');
			$activities = $this->Event_model->public_enrollments((int) $card['participant_id']);
		}
		$this->load->view('layouts/public_card', array(
			'conference_name' => $this->Settings_model->get('conference_name', KONFERNU_APP_NAME),
			'conference_logo' => $this->Settings_model->get('conference_logo'),
			'card' => $card,
			'fields' => $fields,
			'activities' => $activities
		));
	}
}
