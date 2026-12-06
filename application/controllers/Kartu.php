<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kartu extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Credential_model');
		$this->load->model('Settings_model');
	}

	public function index()
	{
		redirect('partisipan');
	}

	public function nfc($participant_id)
	{
		$participant = $this->Credential_model->participant((int) $participant_id);
		if ( ! $participant || ! in_array($participant['kind'], array('participant', 'committee'), TRUE)) {
			show_404();
		}

		$error = NULL;
		$active = $this->Credential_model->active_nfc($participant['id']);
		$this->load->helper('nfc');
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('uid', 'Serial ID reader USB', 'trim|max_length[64]|regex_match[/^[0-9]+$/]');
			$web_serial = $this->input->post('web_uid');
			$web_uid = nfc_web_uid($web_serial);
			if ($this->form_validation->run()) {
				$uid = trim((string) $this->input->post('uid'));
				if ($web_serial !== NULL && $web_serial !== '' && ! $web_uid) {
					$error = 'Serial NFC dari HP tidak valid.';
				} elseif ($uid === '' && ! $web_uid) {
					$error = 'Pindai kartu dengan reader USB atau NFC HP.';
				} elseif ($this->Credential_model->register_nfc($participant['id'], $uid === '' ? NULL : $uid, $this->current_user['id'], $web_uid)) {
					$this->session->set_flashdata('success', 'Kartu NFC berhasil didaftarkan.');
					redirect('partisipan');
				} else {
					$error = 'Serial sudah digunakan kartu lain atau kedua serial tidak cocok dengan pasangan yang tersimpan.';
				}
			}
		}
		$this->render('credentials/nfc', array(
			'title' => 'Daftarkan kartu NFC',
			'participant' => $participant,
			'active' => $active,
			'error' => $error
		));
	}

	public function qr($participant_id)
	{
		if ($this->input->method() !== 'post') {
			show_404();
		}
		$participant = $this->Credential_model->participant((int) $participant_id);
		if ( ! $participant || $participant['kind'] !== 'guest') {
			show_404();
		}

		try {
			$issued = $this->Credential_model->issue_qr($participant['id'], $this->current_user['id']);
		} catch (RuntimeException $exception) {
			$issued = FALSE;
		}
		if ( ! $issued) {
			$this->session->set_flashdata('error', 'QR tidak dapat diterbitkan. Pastikan tamu undangan masih aktif.');
			redirect('partisipan');
		}
		redirect('kartu/cetak_qr/' . (int) $participant['id']);
	}

	public function cetak_qr($participant_id = 0)
	{
		$credential = $this->Credential_model->printable_qr((int) $participant_id);
		if ( ! $credential) show_404();
		try {
			$token = $this->Settings_model->decrypt_value($credential['qr_token_ciphertext']);
		} catch (RuntimeException $exception) {
			show_error('QR tidak dapat dibuka. Terbitkan ulang QR dari daftar Partisipan.', 500);
		}
		$this->output->set_header('Cache-Control: private, no-store');
		$this->render('credentials/print_qr', array(
			'title' => 'Cetak QR tamu',
			'issued' => array('name' => $credential['name'], 'token' => 'KNU-GUEST-' . $token)
		), 'print');
	}

	public function revoke($id)
	{
		if ($this->input->method() !== 'post') {
			show_404();
		}
		$this->Credential_model->revoke((int) $id);
		$this->session->set_flashdata('success', 'Kredensial berhasil dicabut.');
		redirect('partisipan');
	}

	public function publik($id)
	{
		$credential = $this->Credential_model->public_credential((int) $id);
		if ( ! $credential || ! $credential['is_active']) show_404();
		$error = NULL;
		if ($this->input->method() === 'post') {
			$action = (string) $this->input->post('action', TRUE);
			try {
				if ($action === 'generate' && ( ! $credential['public_token_hash'] || ! $credential['public_token_ciphertext'])) {
					$token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
					$this->Credential_model->set_public_link($credential['id'], hash('sha256', $token), $this->Settings_model->encrypt_value($token));
				} elseif ($action === 'enable' || $action === 'disable') {
					$this->Credential_model->set_public_enabled($credential['id'], $action === 'enable');
				} elseif ($action === 'ndef_written') {
					$this->Credential_model->mark_ndef_written($credential['id']);
					return $this->json(array('ok' => TRUE));
				}
				$this->session->set_flashdata('success', 'Pengaturan halaman publik kartu berhasil diperbarui.');
				redirect('kartu/publik/' . (int) $id);
			} catch (Throwable $exception) {
				$error = $exception->getMessage();
			}
			$credential = $this->Credential_model->public_credential((int) $id);
		}
		$url = NULL;
		if ($credential['public_token_ciphertext']) {
			$token = $this->Settings_model->decrypt_value($credential['public_token_ciphertext']);
			$base = $this->Settings_model->get('public_base_url');
			$url = $base ? rtrim($base, '/') . '/p/' . rawurlencode($token) : site_url('p/' . rawurlencode($token));
		}
		$fields = json_decode($this->Settings_model->get('public_profile_fields', '[]'), TRUE);
		$this->render('credentials/public_admin', array(
			'title' => 'Halaman publik kartu', 'credential' => $credential, 'url' => $url,
			'profile_fields' => is_array($fields) ? $fields : array(), 'error' => $error
		));
	}

	private function json($data)
	{
		$this->output->set_content_type('application/json')->set_output(json_encode($data));
	}
}
