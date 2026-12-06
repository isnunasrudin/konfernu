<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Passkey_model extends CI_Model
{
	public function for_user($id)
	{
		return $this->db->where('user_id', $id)->order_by('created_at', 'DESC')->get('user_passkeys')->result_array();
	}

	public function add($data)
	{
		return $this->db->query('INSERT IGNORE INTO user_passkeys
			(credential_hash, credential_id, user_id, rp_id, public_key, sign_count, password_stamp, created_at)
			VALUES (?, UNHEX(?), ?, ?, ?, ?, ?, UTC_TIMESTAMP())', $data) && $this->db->affected_rows() === 1;
	}

	public function lock($hash, $rp_id)
	{
		return $this->db->query('SELECT * FROM user_passkeys WHERE credential_hash = ? AND rp_id = ? FOR UPDATE',
			array($hash, $rp_id))->row_array();
	}

	public function record_use($hash, $count)
	{
		return $this->db->where('credential_hash', $hash)->update('user_passkeys', array(
			'sign_count' => $count, 'last_used_at' => gmdate('Y-m-d H:i:s')
		));
	}

	public function revoke($hash, $user_id)
	{
		return $this->db->where('credential_hash', $hash)->where('user_id', $user_id)->delete('user_passkeys');
	}
}
