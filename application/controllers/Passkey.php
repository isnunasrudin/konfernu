<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Passkey extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->library('passkey_service');
		$this->load->model(array('Passkey_model', 'Auth_model'));
	}

	public function index()
	{
		$this->require_role(array('admin', 'operator'));
		$this->render('auth/passkeys', array(
			'title' => 'Passkey akun',
			'passkeys' => $this->Passkey_model->for_user($this->current_user['id']),
			'passkey_available' => $this->passkey_service->available()
		), $this->current_user['role'] === 'admin' ? 'admin' : 'operator');
	}

	public function options($action = '')
	{
		if ( ! $this->allowed($action)) return;
		$this->session->unset_userdata('passkey_challenge');
		$webauthn = $this->passkey_service->verifier();
		if ($action === 'register') {
			$password = $this->input->post('password');
			$user = $this->current_user;
			if ( ! is_string($password) || ! $this->Auth_model->authenticate($user['email'], $password)) {
				return $this->respond(array('message' => 'Kata sandi akun tidak sesuai.'), 403);
			}
			$credentials = array();
			foreach ($this->Passkey_model->for_user($user['id']) as $credential) {
				if ($credential['rp_id'] === $this->passkey_service->relying_party()
					&& hash_equals($credential['password_stamp'], $user['password_stamp'])) {
					$credentials[] = $credential['credential_id'];
				}
			}
			$options = $webauthn->getCreateArgs($this->passkey_service->user_handle($user['id']), $user['email'],
				$user['name'], 90, TRUE, TRUE, NULL, $credentials);
		} else {
			$options = $webauthn->getGetArgs(array(), 90, TRUE, TRUE, TRUE, TRUE, TRUE, TRUE);
		}
		$this->session->set_userdata('passkey_challenge', array(
			'action' => $action,
			'user_id' => $this->current_user['id'] ?? NULL,
			'password_stamp' => $this->current_user['password_stamp'] ?? NULL,
			'rp_id' => $this->passkey_service->relying_party(),
			'expires' => time() + 120,
			'challenge' => base64_encode($webauthn->getChallenge()->getBinaryString())
		));
		$this->respond(array('publicKey' => $options->publicKey));
	}

	public function finish($action = '')
	{
		if ( ! $this->allowed($action)) return;
		$state = $this->session->userdata('passkey_challenge');
		$this->session->unset_userdata('passkey_challenge');
		if ( ! $state || $state['expires'] < time() || $state['action'] !== $action
			|| $state['user_id'] !== ($this->current_user['id'] ?? NULL)
			|| $state['password_stamp'] !== ($this->current_user['password_stamp'] ?? NULL)
			|| $state['rp_id'] !== $this->passkey_service->relying_party()) {
			return $this->respond(array('message' => 'Verifikasi passkey kedaluwarsa. Mulai kembali.'), 403);
		}

		try {
			$client = $this->passkey_service->client_data($this->input->post('clientDataJSON'));
			$id = $this->passkey_service->decode($this->input->post('rawId'), 1023);
			$challenge = base64_decode($state['challenge'], TRUE);
			$webauthn = $this->passkey_service->verifier();
			if ($action === 'register') {
				$attestation = $this->passkey_service->decode($this->input->post('attestationObject'), 16384);
				$key = $webauthn->processCreate($client, $attestation, $challenge, TRUE, TRUE);
				if ( ! hash_equals($key->credentialId, $id) || ! $this->Passkey_model->add(array(
					hash('sha256', $id), bin2hex($id), $state['user_id'], $state['rp_id'],
					$key->credentialPublicKey, $key->signatureCounter ?? 0, $state['password_stamp']
				))) throw new RuntimeException('Pendaftaran passkey gagal.');

				return $this->respond(array('redirect' => site_url('passkey')));
			}

			$user = $this->authenticate($webauthn, $client, $id, $challenge);
			$this->Auth_model->start_session($user);
			return $this->respond(array('redirect' => site_url($user['role'] === 'admin' ? 'admin' : 'operator')));
		} catch (Throwable $failure) {
			return $this->respond(array('message' => $action === 'login'
				? 'Passkey gagal diverifikasi. Coba lagi atau masuk dengan kata sandi.'
				: 'Passkey gagal didaftarkan. Coba lagi.'), 403);
		}
	}

	public function revoke($hash = '')
	{
		$this->require_role(array('admin', 'operator'));
		if ($this->input->method() !== 'post' || ! preg_match('/\A[a-f0-9]{64}\z/', $hash)) show_404();
		$this->Passkey_model->revoke($hash, $this->current_user['id']);
		redirect('passkey');
	}

	private function authenticate($webauthn, $client, $id, $challenge)
	{
		$hash = hash('sha256', $id);
		$data = $this->passkey_service->decode($this->input->post('authenticatorData'), 4096);
		$signature = $this->passkey_service->decode($this->input->post('signature'), 2048);
		$handle = $this->passkey_service->decode($this->input->post('userHandle'), 64);
		$this->db->trans_begin();
		try {
			$key = $this->Passkey_model->lock($hash, $this->passkey_service->relying_party());
			$user = $key ? $this->Auth_model->active_user($key['user_id']) : FALSE;
			if ( ! $user || ! hash_equals($key['credential_id'], $id)
				|| ! hash_equals($key['password_stamp'], $user['password_stamp'])
				|| ! hash_equals($this->passkey_service->user_handle($user['id']), $handle)) {
				throw new RuntimeException('Kredensial passkey tidak berlaku.');
			}
			$verified = $webauthn->processGet($client, $data, $signature, $key['public_key'], $challenge, (int) $key['sign_count'], TRUE, TRUE);
			if ( ! $verified || ! $this->Passkey_model->record_use($hash, $webauthn->getSignatureCounter() ?? 0)
				|| ! $this->db->trans_status() || ! $this->db->trans_commit()) {
				throw new RuntimeException('Login passkey gagal.');
			}
			return $user;
		} catch (Throwable $failure) {
			$this->db->trans_rollback();
			throw $failure;
		}
	}

	private function allowed($action)
	{
		if ($this->input->method() !== 'post' || ! in_array($action, array('register', 'login'), TRUE)) show_404();
		if (($action === 'register') !== (bool) $this->current_user) {
			$this->respond(array('message' => 'Sesi saat ini tidak dapat digunakan untuk aksi ini.'), 403);
			return FALSE;
		}
		if ( ! $this->passkey_service->available()) {
			$this->respond(array('message' => 'Passkey memerlukan HTTPS atau localhost.'), 503);
			return FALSE;
		}
		return TRUE;
	}

	private function respond($payload, $status = 200)
	{
		$this->output->set_status_header($status)->set_content_type('application/json')
			->set_header('Cache-Control: no-store')->set_output(json_encode($payload));
	}
}
