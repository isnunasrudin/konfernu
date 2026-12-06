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
		if ( ! $participant || $participant['kind'] !== 'participant') {
			show_404();
		}

		$error = NULL;
		$conflicts = array();
		$active = $this->Credential_model->active_nfc($participant['id']);
		$this->load->helper('nfc');
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('uid', 'Serial ID reader USB', 'trim|max_length[64]|regex_match[/^[0-9]+$/]');
			$web_serial = $this->input->post('web_uid');
			$web_uid = nfc_web_uid($web_serial);
			if ($this->form_validation->run()) {
				$uid = trim((string) $this->input->post('uid'));
				$uid = $uid === '' ? NULL : $uid;
				if ($web_serial !== NULL && $web_serial !== '' && ! $web_uid) {
					$error = 'Serial NFC dari HP tidak valid.';
				} elseif ($uid === NULL && ! $web_uid) {
					$error = 'Pindai kartu dengan reader USB atau NFC HP.';
				} elseif ( ! $participant['is_active']) {
					$error = 'Aktifkan partisipan terlebih dahulu untuk mendaftarkan kartu.';
				} elseif ($this->Credential_model->register_nfc($participant['id'], $uid, $this->current_user['id'], $web_uid)) {
					$this->session->set_flashdata('success', 'Kartu NFC berhasil didaftarkan.');
					redirect('partisipan');
				} else {
					$conflicts = $this->Credential_model->nfc_serial_matches($uid, $web_uid);
					$error = 'Pendaftaran kartu gagal. Coba lagi.';
					if (count($conflicts) > 1) {
						$error = 'Serial USB dan NFC HP terdaftar pada dua kredensial berbeda. Kosongkan kedua kolom lalu pindai kartu fisik yang sama.';
					} elseif ($conflicts) {
						$match = $conflicts[0];
						if ((int) $match['participant_id'] !== (int) $participant['id']) {
							$error = 'Serial NFC masih terikat ke partisipan lain.';
						} elseif ( ! $match['is_active']) {
							$error = 'Serial NFC masih tercatat pada kartu lama yang sudah dicabut.';
						} elseif (($uid !== NULL && $match['nfc_uid'] !== NULL && $uid !== $match['nfc_uid'])
							|| ($web_uid !== NULL && $match['nfc_web_uid'] !== NULL && $web_uid !== $match['nfc_web_uid'])) {
							$error = 'Serial USB dan NFC HP tidak cocok dengan pasangan yang tersimpan. Pindai kembali kartu fisik yang sama.';
						}
					}
				}
			}
		}
		$this->render('credentials/nfc', array(
			'title' => 'Daftarkan kartu NFC',
			'participant' => $participant,
			'active' => $active,
			'conflicts' => $conflicts,
			'error' => $error
		));
	}

	public function qr($participant_id)
	{
		if ($this->input->method() !== 'post') {
			show_404();
		}
		$participant = $this->Credential_model->participant((int) $participant_id);
		if ( ! $participant || ! in_array($participant['kind'], array('guest', 'committee'), TRUE)) {
			show_404();
		}

		try {
			$issued = $this->Credential_model->issue_qr($participant['id'], $this->current_user['id']);
		} catch (RuntimeException $exception) {
			$issued = FALSE;
		}
		if ( ! $issued) {
			$this->session->set_flashdata('error', 'QR tidak dapat diterbitkan. Pastikan partisipan masih aktif.');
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
			'title' => 'Cetak kode QR',
			'classification' => $credential['kind'] === 'committee' ? 'Panitia' : 'Tamu undangan',
			'issued' => array('name' => $credential['name'], 'token' => 'KNU-GUEST-' . $token)
		), 'print');
	}

	public function revoke($id)
	{
		if ($this->input->method() !== 'post') {
			show_404();
		}
		$saved = $this->Credential_model->revoke((int) $id);
		$this->session->set_flashdata($saved ? 'success' : 'error', $saved
			? 'Kredensial berhasil dicabut.'
			: 'Kredensial tidak dapat dicabut. Periksa apakah kartu masih terdaftar.');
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
