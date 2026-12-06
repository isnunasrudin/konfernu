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

		return array(
			'id' => (int) $user['id'],
			'name' => $user['name'],
			'email' => $user['email'],
			'role' => $user['role']
		);
	}
}
