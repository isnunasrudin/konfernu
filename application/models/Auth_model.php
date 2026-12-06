<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth_model extends CI_Model
{
	public function authenticate($email, $password)
	{
		$user = $this->db->get_where('users', array(
			'email' => strtolower(trim($email)),
			'is_active' => 1
		))->row_array();

		if ( ! $user || ! password_verify($password, $user['password_hash'])) {
			return FALSE;
		}

		return $this->session_user($user);
	}

	public function active_user($id)
	{
		$user = $this->db->get_where('users', array('id' => $id, 'is_active' => 1))->row_array();
		return $user ? $this->session_user($user) : FALSE;
	}

	public function start_session($user)
	{
		$this->session->unset_userdata('passkey_challenge');
		$this->session->sess_regenerate(TRUE);
		$this->session->set_userdata('user', $user);
	}

	private function session_user($user)
	{
		return array(
			'id' => (int) $user['id'],
			'name' => $user['name'],
			'email' => $user['email'],
			'role' => $user['role'],
			'password_stamp' => hash('sha256', $user['password_hash'])
		);
	}
}
